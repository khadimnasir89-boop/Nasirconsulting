<?php
/**
 * QR codes dessinés par le serveur, en SVG net à toutes les tailles.
 *
 * Mode octet, correction M, versions 1 à 10 (jusqu'à 213 caractères). Aucune bibliothèque ni service externe.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Qr {

	/** Pour chaque version : codes de correction par bloc, puis [ nombre de blocs, codes de données ] par groupe. */
	private static $blocs = array(
		1  => array( 10, array( array( 1, 16 ) ) ),
		2  => array( 16, array( array( 1, 28 ) ) ),
		3  => array( 26, array( array( 1, 44 ) ) ),
		4  => array( 18, array( array( 2, 32 ) ) ),
		5  => array( 24, array( array( 2, 43 ) ) ),
		6  => array( 16, array( array( 4, 27 ) ) ),
		7  => array( 18, array( array( 4, 31 ) ) ),
		8  => array( 22, array( array( 2, 38 ), array( 2, 39 ) ) ),
		9  => array( 22, array( array( 3, 36 ), array( 2, 37 ) ) ),
		10 => array( 26, array( array( 4, 43 ), array( 1, 44 ) ) ),
	);

	/** Centres des repères d'alignement. */
	private static $reperes = array(
		1  => array(),
		2  => array( 6, 18 ),
		3  => array( 6, 22 ),
		4  => array( 6, 26 ),
		5  => array( 6, 30 ),
		6  => array( 6, 34 ),
		7  => array( 6, 22, 38 ),
		8  => array( 6, 24, 42 ),
		9  => array( 6, 26, 46 ),
		10 => array( 6, 28, 50 ),
	);

	/** @var int[] */
	private static $exp = array();

	/** @var int[] */
	private static $log = array();

	/**
	 * Tables du corps fini utilisé par la correction d'erreurs.
	 */
	private static function tables() {
		if ( self::$exp ) {
			return;
		}
		$x = 1;
		for ( $i = 0; $i < 255; $i++ ) {
			self::$exp[ $i ] = $x;
			self::$log[ $x ] = $i;
			$x <<= 1;
			if ( $x & 0x100 ) {
				$x ^= 0x11D;
			}
		}
		for ( $i = 255; $i < 512; $i++ ) {
			self::$exp[ $i ] = self::$exp[ $i - 255 ];
		}
	}

	/**
	 * Codes de correction d'un bloc.
	 *
	 * @param int[] $donnees Codes de données.
	 * @param int   $n       Nombre de codes de correction.
	 * @return int[]
	 */
	private static function correction( $donnees, $n ) {
		self::tables();
		$gen = array( 1 );
		for ( $i = 0; $i < $n; $i++ ) {
			$suivant = array_fill( 0, count( $gen ) + 1, 0 );
			foreach ( $gen as $j => $g ) {
				$suivant[ $j ] ^= $g;
				if ( $g ) {
					$suivant[ $j + 1 ] ^= self::$exp[ self::$log[ $g ] + $i ];
				}
			}
			$gen = $suivant;
		}
		$reste = array_merge( $donnees, array_fill( 0, $n, 0 ) );
		$total = count( $donnees );
		for ( $i = 0; $i < $total; $i++ ) {
			$c = $reste[ $i ];
			if ( ! $c ) {
				continue;
			}
			foreach ( $gen as $j => $g ) {
				if ( $g ) {
					$reste[ $i + $j ] ^= self::$exp[ self::$log[ $g ] + self::$log[ $c ] ];
				}
			}
		}
		return array_slice( $reste, $total );
	}

	/**
	 * Grille du QR code : true pour un carré noir.
	 *
	 * @param string $texte Texte ou adresse.
	 * @return array|null
	 */
	public static function grille( $texte ) {
		$octets  = array_values( unpack( 'C*', $texte ) );
		$n       = count( $octets );
		$version = 0;
		foreach ( self::$blocs as $v => $b ) {
			$capacite = 0;
			foreach ( $b[1] as $g ) {
				$capacite += $g[0] * $g[1];
			}
			if ( $n + ( $v < 10 ? 2 : 3 ) <= $capacite ) {
				$version = $v;
				break;
			}
		}
		if ( ! $version ) {
			return null;
		}

		// Données : mode, longueur, octets, puis remplissage.
		$bits = '0100' . str_pad( decbin( $n ), $version < 10 ? 8 : 16, '0', STR_PAD_LEFT );
		foreach ( $octets as $o ) {
			$bits .= str_pad( decbin( $o ), 8, '0', STR_PAD_LEFT );
		}
		$bits .= str_repeat( '0', min( 4, $capacite * 8 - strlen( $bits ) ) );
		$bits .= str_repeat( '0', ( 8 - strlen( $bits ) % 8 ) % 8 );
		$codes = array_map( 'bindec', str_split( $bits, 8 ) );
		for ( $i = 0; count( $codes ) < $capacite; $i++ ) {
			$codes[] = $i % 2 ? 0x11 : 0xEC;
		}

		// Blocs, correction, entrelacement.
		list( $nc, $groupes ) = self::$blocs[ $version ];
		$d   = array();
		$e   = array();
		$pos = 0;
		foreach ( $groupes as $g ) {
			for ( $i = 0; $i < $g[0]; $i++ ) {
				$bloc = array_slice( $codes, $pos, $g[1] );
				$pos += $g[1];
				$d[]  = $bloc;
				$e[]  = self::correction( $bloc, $nc );
			}
		}
		$suite = array();
		$max   = max( array_map( 'count', $d ) );
		for ( $i = 0; $i < $max; $i++ ) {
			foreach ( $d as $bloc ) {
				if ( isset( $bloc[ $i ] ) ) {
					$suite[] = $bloc[ $i ];
				}
			}
		}
		for ( $i = 0; $i < $nc; $i++ ) {
			foreach ( $e as $bloc ) {
				$suite[] = $bloc[ $i ];
			}
		}
		$flux = '';
		foreach ( $suite as $c ) {
			$flux .= str_pad( decbin( $c ), 8, '0', STR_PAD_LEFT );
		}

		// Motifs fixes. null : case libre.
		$t = 17 + 4 * $version;
		$m = array_fill( 0, $t, array_fill( 0, $t, null ) );
		foreach ( array( array( 0, 0 ), array( 0, $t - 7 ), array( $t - 7, 0 ) ) as $coin ) {
			for ( $y = -1; $y <= 7; $y++ ) {
				for ( $x = -1; $x <= 7; $x++ ) {
					$yy = $coin[0] + $y;
					$xx = $coin[1] + $x;
					if ( $yy < 0 || $xx < 0 || $yy >= $t || $xx >= $t ) {
						continue;
					}
					$dedans        = $y >= 0 && $y <= 6 && $x >= 0 && $x <= 6;
					$m[ $yy ][ $xx ] = $dedans && ( 0 === $y || 6 === $y || 0 === $x || 6 === $x || ( $y >= 2 && $y <= 4 && $x >= 2 && $x <= 4 ) );
				}
			}
		}
		foreach ( self::$reperes[ $version ] as $cy ) {
			foreach ( self::$reperes[ $version ] as $cx ) {
				if ( null !== $m[ $cy ][ $cx ] ) {
					continue;
				}
				for ( $y = -2; $y <= 2; $y++ ) {
					for ( $x = -2; $x <= 2; $x++ ) {
						$m[ $cy + $y ][ $cx + $x ] = 2 === max( abs( $y ), abs( $x ) ) || ( 0 === $y && 0 === $x );
					}
				}
			}
		}
		for ( $i = 8; $i < $t - 8; $i++ ) {
			if ( null === $m[6][ $i ] ) {
				$m[6][ $i ] = 0 === $i % 2;
			}
			if ( null === $m[ $i ][6] ) {
				$m[ $i ][6] = 0 === $i % 2;
			}
		}
		$m[ $t - 8 ][8] = true;

		// Cases réservées au format et à la version.
		$reserve = function ( $y, $x ) use ( &$m ) {
			if ( null === $m[ $y ][ $x ] ) {
				$m[ $y ][ $x ] = false;
			}
		};
		for ( $i = 0; $i < 9; $i++ ) {
			$reserve( 8, $i );
			$reserve( $i, 8 );
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$reserve( 8, $t - 1 - $i );
			$reserve( $t - 1 - $i, 8 );
		}
		if ( $version >= 7 ) {
			$reste = $version << 12;
			for ( $i = 5; $i >= 0; $i-- ) {
				if ( $reste & ( 1 << ( $i + 12 ) ) ) {
					$reste ^= 0x1F25 << $i;
				}
			}
			$info = ( $version << 12 ) | $reste;
			for ( $i = 0; $i < 18; $i++ ) {
				$bit = (bool) ( ( $info >> $i ) & 1 );
				$m[ (int) floor( $i / 3 ) ][ $t - 11 + $i % 3 ] = $bit;
				$m[ $t - 11 + $i % 3 ][ (int) floor( $i / 3 ) ] = $bit;
			}
		}

		// Placement en zigzag, en notant les cases de données.
		$libre  = array();
		$p      = 0;
		$montee = true;
		for ( $x = $t - 1; $x > 0; $x -= 2 ) {
			if ( 6 === $x ) {
				--$x;
			}
			for ( $k = 0; $k < $t; $k++ ) {
				$y = $montee ? $t - 1 - $k : $k;
				foreach ( array( $x, $x - 1 ) as $xx ) {
					if ( null === $m[ $y ][ $xx ] ) {
						$m[ $y ][ $xx ] = isset( $flux[ $p ] ) && '1' === $flux[ $p ];
						$libre[]        = array( $y, $xx );
						++$p;
					}
				}
			}
			$montee = ! $montee;
		}

		// Le masque qui donne le dessin le plus lisible.
		$meilleur = null;
		for ( $masque = 0; $masque < 8; $masque++ ) {
			$g = $m;
			foreach ( $libre as $c ) {
				if ( self::masque( $masque, $c[0], $c[1] ) ) {
					$g[ $c[0] ][ $c[1] ] = ! $g[ $c[0] ][ $c[1] ];
				}
			}
			self::format( $g, $masque, $t );
			$note = self::penalite( $g, $t );
			if ( null === $meilleur || $note < $meilleur[0] ) {
				$meilleur = array( $note, $g );
			}
		}
		return $meilleur[1];
	}

	/**
	 * Règle d'un masque.
	 *
	 * @param int $k Numéro.
	 * @param int $y Ligne.
	 * @param int $x Colonne.
	 * @return bool
	 */
	private static function masque( $k, $y, $x ) {
		switch ( $k ) {
			case 0:
				return 0 === ( $y + $x ) % 2;
			case 1:
				return 0 === $y % 2;
			case 2:
				return 0 === $x % 3;
			case 3:
				return 0 === ( $y + $x ) % 3;
			case 4:
				return 0 === ( (int) floor( $y / 2 ) + (int) floor( $x / 3 ) ) % 2;
			case 5:
				return 0 === ( $y * $x ) % 2 + ( $y * $x ) % 3;
			case 6:
				return 0 === ( ( $y * $x ) % 2 + ( $y * $x ) % 3 ) % 2;
			default:
				return 0 === ( ( $y + $x ) % 2 + ( $y * $x ) % 3 ) % 2;
		}
	}

	/**
	 * Écrit le niveau de correction et le masque.
	 *
	 * @param array $g      Grille.
	 * @param int   $masque Masque.
	 * @param int   $t      Taille.
	 */
	private static function format( &$g, $masque, $t ) {
		$donnee = $masque; // Correction M : 00.
		$reste  = $donnee << 10;
		for ( $i = 4; $i >= 0; $i-- ) {
			if ( $reste & ( 1 << ( $i + 10 ) ) ) {
				$reste ^= 0x537 << $i;
			}
		}
		$info = ( ( $donnee << 10 ) | $reste ) ^ 0x5412;
		for ( $i = 0; $i < 15; $i++ ) {
			$bit = (bool) ( ( $info >> $i ) & 1 );
			// Autour du coin en haut à gauche.
			if ( $i < 6 ) {
				$g[ $i ][8] = $bit;
			} elseif ( $i < 8 ) {
				$g[ $i + 1 ][8] = $bit;
			} elseif ( 8 === $i ) {
				$g[8][7] = $bit;
			} else {
				$g[8][ 14 - $i ] = $bit;
			}
			// Copie le long des deux autres coins.
			if ( $i < 8 ) {
				$g[8][ $t - 1 - $i ] = $bit;
			} else {
				$g[ $t - 15 + $i ][8] = $bit;
			}
		}
		$g[ $t - 8 ][8] = true;
	}

	/**
	 * Note de lisibilité : plus elle est basse, mieux le code se lit.
	 *
	 * @param array $g Grille.
	 * @param int   $t Taille.
	 * @return int
	 */
	private static function penalite( $g, $t ) {
		$note = 0;
		$noir = 0;
		for ( $sens = 0; $sens < 2; $sens++ ) {
			for ( $a = 0; $a < $t; $a++ ) {
				$ligne = '';
				for ( $b = 0; $b < $t; $b++ ) {
					$ligne .= ( $sens ? $g[ $b ][ $a ] : $g[ $a ][ $b ] ) ? '1' : '0';
				}
				if ( preg_match_all( '/0{5,}|1{5,}/', $ligne, $s ) ) {
					foreach ( $s[0] as $x ) {
						$note += strlen( $x ) - 2;
					}
				}
				$note += 40 * ( substr_count( $ligne, '10111010000' ) + substr_count( $ligne, '00001011101' ) );
				if ( ! $sens ) {
					$noir += substr_count( $ligne, '1' );
				}
			}
		}
		for ( $y = 0; $y < $t - 1; $y++ ) {
			for ( $x = 0; $x < $t - 1; $x++ ) {
				$v = $g[ $y ][ $x ];
				if ( $v === $g[ $y ][ $x + 1 ] && $v === $g[ $y + 1 ][ $x ] && $v === $g[ $y + 1 ][ $x + 1 ] ) {
					$note += 3;
				}
			}
		}
		return $note + 10 * (int) floor( abs( $noir * 100 / ( $t * $t ) - 50 ) / 5 );
	}

	/**
	 * QR code en SVG.
	 *
	 * @param string $texte Texte ou adresse.
	 * @return string
	 */
	public static function svg( $texte ) {
		$cle  = 'n360_qr_' . md5( N360_VERSION . $texte );
		$html = get_transient( $cle );
		if ( is_string( $html ) && $html ) {
			return $html;
		}
		$g = self::grille( $texte );
		if ( ! $g ) {
			return '';
		}
		$t = count( $g );
		$d = '';
		for ( $y = 0; $y < $t; $y++ ) {
			for ( $x = 0; $x < $t; $x++ ) {
				if ( ! $g[ $y ][ $x ] ) {
					continue;
				}
				$l = 1;
				while ( $x + $l < $t && $g[ $y ][ $x + $l ] ) {
					++$l;
				}
				$d .= "M$x {$y}h{$l}v1h-{$l}z";
				$x += $l - 1;
			}
		}
		// Quatre cases blanches autour : la norme, pour que tous les téléphones le lisent.
		$html = '<svg class="n360-qr" viewBox="-4 -4 ' . ( $t + 8 ) . ' ' . ( $t + 8 ) . '" shape-rendering="crispEdges" role="img" aria-label="' . esc_attr( 'QR code vers ' . $texte ) . '"><path fill="#fff" d="M-4-4h' . ( $t + 8 ) . 'v' . ( $t + 8 ) . 'H-4z"/><path fill="#10183F" d="' . $d . '"/></svg>';
		set_transient( $cle, $html, MONTH_IN_SECONDS );
		return $html;
	}

	/**
	 * Le chevalet posé sur la table.
	 *
	 * @param string $adresse Adresse ouverte.
	 * @param string $titre   Titre.
	 * @param string $texte   Texte.
	 * @return string
	 */
	public static function chevalet( $adresse, $titre, $texte ) {
		$svg = self::svg( $adresse );
		if ( ! $svg ) {
			return '';
		}
		return '<div class="n360-chevalet"><p class="n360-chevalet__titre">' . esc_html( $titre ) . '</p><a' . n360_attributs_lien( $adresse ) . '>' . $svg . '</a><p class="n360-chevalet__texte"><span class="n360-chevalet__scanner">' . esc_html( $texte ) . '</span><span class="n360-chevalet__toucher">Touchez le code</span></p></div>';
	}
}
