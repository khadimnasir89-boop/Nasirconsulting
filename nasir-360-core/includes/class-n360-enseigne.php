<?php
/**
 * Le titre « enseigne ».
 *
 * Comme sur une devanture peinte, chaque ligne est étirée ou resserrée jusqu'à remplir le panneau.
 * Le calcul se fait ici, avec les mesures de la police : la page arrive déjà composée, sans JavaScript.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Enseigne {

	/** Hauteur d'une capitale, en cadratins. */
	const CAPITALE = 0.686;

	/** Largeur du monogramme quand il a la hauteur d'une capitale. */
	const NC = 1.0069;

	/** Espace après le monogramme. */
	const NC_ESPACE = 0.115;

	/** Texte voisin du monogramme : taille par rapport à l'interligne, et blanc avant lui (part de la largeur). */
	const VOISIN        = 0.8;
	const VOISIN_ESPACE = 0.036;

	const MIN = 62;
	const MAX = 125;

	/** @var array|null */
	private static $mesures = null;

	/** @var array Repères du dernier titre composé, en centièmes de sa largeur. */
	private static $reperes = array();

	/**
	 * Hauteurs du dernier titre : r (sans place libre), rp (avec), haut et taille de la ligne du monogramme.
	 *
	 * @return float[]
	 */
	public static function reperes() {
		return self::$reperes;
	}

	/**
	 * Largeur d'un texte, en cadratins, pour une largeur de police donnée.
	 *
	 * @param string[] $lettres Lettres en capitales.
	 * @param int      $wd      Largeur de police, de 62 à 125.
	 * @return float[] Avance totale, blanc à gauche, blanc à droite.
	 */
	private static function largeur( $lettres, $wd ) {
		if ( null === self::$mesures ) {
			self::$mesures = require N360_CHEMIN . 'data/archivo-metriques.php';
		}
		$m = self::$mesures;
		$l = $m['largeurs'];
		$i = 0;
		while ( $i < count( $l ) - 2 && $wd > $l[ $i + 1 ] ) {
			++$i;
		}
		$t = ( $wd - $l[ $i ] ) / ( $l[ $i + 1 ] - $l[ $i ] );
		$v = function ( $serie ) use ( $i, $t ) {
			return $serie[ $i ] + ( $serie[ $i + 1 ] - $serie[ $i ] ) * $t;
		};

		$total = 0;
		$avant = '';
		foreach ( $lettres as $c ) {
			$total += isset( $m['avances'][ $c ] ) ? $v( $m['avances'][ $c ] ) : 640 * $wd / 100;
			if ( '' !== $avant && isset( $m['crenage'][ $avant . $c ] ) ) {
				$total += $v( $m['crenage'][ $avant . $c ] );
			}
			$avant = $c;
		}
		$g = isset( $m['marges'][ $lettres[0] ] ) ? $v( $m['marges'][ $lettres[0] ][0] ) : 0;
		$d = isset( $m['marges'][ $avant ] ) ? $v( $m['marges'][ $avant ][1] ) : 0;
		return array( $total / 1000, $g / 1000, $d / 1000 );
	}

	/**
	 * Découpe une ligne : monogramme éventuel, puis lettres en capitales.
	 *
	 * @param string $texte Ligne saisie.
	 * @return array{nc:bool,lettres:string[]}
	 */
	private static function lettres( $texte ) {
		$nc    = false !== strpos( $texte, '{nc}' );
		$texte = trim( str_replace( array( '{nc}', "\xE2\x80\xAF" ), array( '', ' ' ), $texte ) );
		$texte = str_replace( "\xC2\xA0", ' ', $texte );
		return array(
			'nc'      => $nc,
			'lettres' => '' === $texte ? array() : preg_split( '//u', mb_strtoupper( $texte, 'UTF-8' ), -1, PREG_SPLIT_NO_EMPTY ),
		);
	}

	/**
	 * Taille d'une ligne pour qu'elle remplisse 100 % de la largeur.
	 *
	 * @param string $texte Ligne.
	 * @param int    $wd    Largeur de police.
	 * @return float[] Taille (en centièmes de la largeur du panneau) et retrait (en cadratins).
	 */
	private static function taille( $texte, $wd ) {
		$l = self::lettres( $texte );
		if ( ! $l['lettres'] ) {
			return array( 100 / self::NC, 0 );
		}
		list( $total, $g, $d ) = self::largeur( $l['lettres'], $wd );
		if ( $l['nc'] ) {
			return array( 99.9 / ( self::NC + self::NC_ESPACE + $total - $d ), 0 );
		}
		return array( 99.9 / ( $total - $g - $d ), -$g );
	}

	/**
	 * Choisit, pour chaque ligne, la largeur de police qui rapproche les hauteurs.
	 *
	 * @param string[] $lignes  Lignes.
	 * @param float    $facteur Moins de 1 : titre plus bas. Plus de 1 : titre plus haut.
	 * @return array[] Taille, largeur et retrait de chaque ligne.
	 */
	public static function composer( $lignes, $facteur = 1.0 ) {
		$naturel = array();
		foreach ( $lignes as $ligne ) {
			$t         = self::taille( $ligne, 100 );
			$naturel[] = $t[0];
		}
		sort( $naturel );
		$n     = count( $naturel );
		$cible = $n ? ( $naturel[ (int) floor( ( $n - 1 ) / 2 ) ] + $naturel[ (int) ceil( ( $n - 1 ) / 2 ) ] ) / 2 : 10;
		$cible = $cible * $facteur;

		$sortie = array();
		foreach ( $lignes as $ligne ) {
			$mieux = null;
			for ( $wd = self::MIN; $wd <= self::MAX; $wd += 3 ) {
				$t     = self::taille( $ligne, $wd );
				$ecart = abs( log( $t[0] / $cible ) );
				if ( null === $mieux || $ecart < $mieux[0] - 1e-9 ) {
					$mieux = array( $ecart, $t[0], $wd, $t[1] );
				}
			}
			$sortie[] = array( 'k' => $mieux[1], 'w' => $mieux[2], 'd' => $mieux[3] );
		}
		return $sortie;
	}

	/**
	 * Vrai si la ligne porte une capitale accentuée, qui dépasse au-dessus.
	 *
	 * @param string $texte Ligne.
	 * @return bool
	 */
	private static function accentuee( $texte ) {
		return (bool) preg_match( '/[ÀÂÄÉÈÊËÎÏÔÖÙÛÜŸÑ]/u', mb_strtoupper( $texte, 'UTF-8' ) );
	}

	/**
	 * Code HTML du titre.
	 *
	 * @param string $texte Lignes saisies.
	 * @param array  $args  balise, classe, hauteur (0.75, 1, 1.3), attributs, nc (HTML du monogramme),
	 *                      voisin (texte à loger à droite du monogramme sur grand écran : nombre de lignes et largeur en cadratins).
	 * @return string
	 */
	public static function html( $texte, $args = array() ) {
		$args   = wp_parse_args(
			$args,
			array(
				'balise'    => 'h2',
				'classe'    => '',
				'hauteur'   => 1.0,
				'attributs' => '',
				'nc'        => '',
				'voisin'    => null,
			)
		);
		$balise = in_array( $args['balise'], array( 'h1', 'h2', 'h3', 'h4', 'p', 'div' ), true ) ? $args['balise'] : 'h2';
		$lignes = n360_lignes( wp_strip_all_tags( (string) $texte ) );
		if ( ! $lignes ) {
			return '';
		}

		$bureau    = array();
		$fragments = array();
		foreach ( $lignes as $ligne ) {
			$morceaux    = array_values( array_filter( array_map( 'trim', explode( '|', $ligne ) ), 'strlen' ) );
			$bureau[]    = implode( ' ', $morceaux );
			$fragments[] = $morceaux;
		}
		$facteur = max( 0.4, min( 2.5, (float) $args['hauteur'] ) );
		$grand   = self::composer( $bureau, $facteur );
		$petit   = self::composer( array_merge( ...$fragments ), 1.0 );

		$html  = '';
		$j     = 0;
		// Hauteurs du titre, en centièmes de sa largeur : la page réserve la bonne place dès le premier calcul.
		$haut  = 1.75 * ( count( $lignes ) - 1 );
		$haut2 = 2.6 * ( count( $petit ) - 1 );
		$repos = array( 'gain' => 0, 'y' => 0, 'h' => 0 );
		$bas   = 0;
		foreach ( $fragments as $i => $morceaux ) {
			$g     = $grand[ $i ];
			$ligne = $g['k'] * ( self::accentuee( $bureau[ $i ] ) ? 0.895 : 0.7 );
			$libre = $args['voisin'] && ! $repos['h'] && false !== strpos( $bureau[ $i ], '{nc}' );
			if ( $libre ) {
				// La ligne se resserre juste assez pour que le texte voisin finisse au bord du panneau.
				$part  = $args['voisin'][1] * self::VOISIN * self::CAPITALE * $g['k'] / 100 / max( 1, $args['voisin'][0] );
				$place = min( 0.3, ( self::VOISIN_ESPACE + $part ) / ( 1 + $part ) );
				$repos = array( 'gain' => $ligne * $place, 'y' => $bas, 'h' => $g['k'] * ( 1 - $place ) * self::CAPITALE );
			}
			$haut += $ligne;
			$bas  += $ligne + 1.75;
			$html .= sprintf(
				'<span class="n360-ens__l%s" style="--k:%.3F;--w:%d;--d:%.3Fem%s">',
				( self::accentuee( $bureau[ $i ] ) ? ' n360-ens__l--a' : '' ) . ( $libre ? ' n360-ens__l--place' : '' ),
				$g['k'],
				$g['w'],
				$g['d'],
				$libre ? sprintf( ';--kp:%.3F', $g['k'] * ( 1 - $place ) ) : ''
			);
			foreach ( $morceaux as $x => $morceau ) {
				$p      = $petit[ $j++ ];
				$haut2 += $p['k'] * ( self::accentuee( $morceau ) ? 0.895 : 0.7 );
				$html  .= ( $x ? ' ' : '' ) . sprintf(
					'<span class="n360-ens__f%s" style="--fk:%.3F;--fw:%d;--fd:%.3Fem">%s</span>',
					self::accentuee( $morceau ) ? ' n360-ens__f--a' : '',
					$p['k'],
					$p['w'],
					$p['d'],
					self::fragment( $morceau, $args['nc'] )
				);
			}
			$html .= '</span> ';
		}

		self::$reperes = array(
			'r'  => $haut / 100,
			'rp' => ( $haut - $repos['gain'] ) / 100,
			'y'  => $repos['y'],
			'h'  => $repos['h'],
		);
		return sprintf(
			'<%1$s class="n360-ens %2$s" style="--r:%5$.4F;--rf:%6$.4F"%3$s>%4$s</%1$s>',
			$balise,
			esc_attr( trim( $args['classe'] ) ),
			$args['attributs'] ? ' ' . $args['attributs'] : '',
			trim( $html ),
			$haut / 100,
			$haut2 / 100
		);
	}

	/**
	 * Texte d'un fragment, avec le monogramme à sa place.
	 *
	 * @param string $morceau Fragment.
	 * @param string $nc      HTML du monogramme, ou vide pour le tracé simple.
	 * @return string
	 */
	private static function fragment( $morceau, $nc ) {
		$texte = esc_html( trim( str_replace( '{nc}', '', $morceau ) ) );
		if ( false === strpos( $morceau, '{nc}' ) ) {
			return $texte;
		}
		return ( $nc ? $nc : '<span class="n360-ens__nc">' . n360_svg_nc() . '</span>' ) . $texte;
	}
}
