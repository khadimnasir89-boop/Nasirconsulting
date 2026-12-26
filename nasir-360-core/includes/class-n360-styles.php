<?php
/**
 * Styles placés dans la page : le téléphone n'attend plus sept fichiers avant d'afficher l'écran.
 * Seules les règles qui servent à la page sont gardées. En cas de doute, une règle reste.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Styles {

	/** Scripts dont les classes ajoutées sont connues. */
	const NOTRES = array( '/nasir-360-core/', '/nasir-360-theme/' );

	/** Scripts de WordPress qui n'ajoutent aucune classe de mise en page. */
	const NEUTRES = array( '/wp-includes/js/jquery/', '/wp-includes/js/comment-reply' );

	/** Chaînes de caractères, à ne jamais toucher. */
	const CHAINE = '"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'';

	/**
	 * Remplace les feuilles de style du site par leurs règles utiles, au même endroit et dans le même ordre.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function dedans( $html ) {
		if ( ! preg_match_all( '~<link\b[^>]*\brel=(["\'])stylesheet\1[^>]*>~i', $html, $liens ) ) {
			return $html;
		}
		$seul     = true;
		$presents = self::presents( $html, $seul );
		$rempl    = array();
		foreach ( array_unique( $liens[0] ) as $lien ) {
			$src = self::attribut( $lien, 'href' );
			// Un composant d'Elementor animé par son propre script garde ses styles entiers.
			if ( ! self::contient( $src, self::NOTRES ) && ! ( $seul && self::contient( $src, array( '/elementor/', '/wp-includes/css/dist/block-library/' ) ) ) ) {
				continue;
			}
			$fichier = self::fichier( $src, 'css' );
			$css     = $fichier ? self::alleger( (string) file_get_contents( $fichier ), $presents, (string) wp_parse_url( $src, PHP_URL_PATH ) ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- Fichier local.
			if ( null === $css ) {
				continue;
			}
			$id             = self::attribut( $lien, 'id' );
			$media          = self::attribut( $lien, 'media' );
			$rempl[ $lien ] = '' === $css ? '' : '<style' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . ( $media && 'all' !== $media ? ' media="' . esc_attr( $media ) . '"' : '' ) . '>' . $css . '</style>';
		}
		return $rempl ? strtr( $html, $rempl ) : $html;
	}

	/**
	 * Valeur d'un attribut dans une balise.
	 *
	 * @param string $balise Balise.
	 * @param string $nom    Attribut.
	 * @return string
	 */
	private static function attribut( $balise, $nom ) {
		return preg_match( '~\s' . $nom . '=(?:"([^"]*)"|\'([^\']*)\')~i', $balise, $m ) ? html_entity_decode( isset( $m[2] ) ? $m[2] : $m[1], ENT_QUOTES, 'UTF-8' ) : '';
	}

	/**
	 * @param string   $texte    Texte.
	 * @param string[] $morceaux Morceaux cherchés.
	 * @return bool
	 */
	private static function contient( $texte, $morceaux ) {
		foreach ( $morceaux as $m ) {
			if ( false !== strpos( $texte, $m ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Fichier local d'une adresse du site, s'il est dans wp-content ou dans WordPress.
	 *
	 * @param string $url Adresse.
	 * @param string $ext Extension attendue.
	 * @return string
	 */
	private static function fichier( $url, $ext ) {
		$url = preg_replace( '~^https?:~', '', (string) strtok( $url, '?' ) );
		foreach ( array( content_url( '/' ) => WP_CONTENT_DIR . '/', includes_url() => ABSPATH . WPINC . '/' ) as $base => $dossier ) {
			$base = preg_replace( '~^https?:~', '', $base );
			if ( 0 === strpos( $url, $base ) && false === strpos( $url, '..' ) ) {
				$f = $dossier . rawurldecode( substr( $url, strlen( $base ) ) );
				return '.' . $ext === substr( $f, -1 - strlen( $ext ) ) && is_readable( $f ) && filesize( $f ) < 600000 ? $f : '';
			}
		}
		return '';
	}

	/**
	 * Classes et identifiants que la page contient, ou que ses scripts peuvent ajouter.
	 *
	 * @param string $html Page.
	 * @param bool   $seul Faux si la page charge un script qui n'est pas du site.
	 * @return array Nom => vrai.
	 */
	private static function presents( $html, &$seul ) {
		$mots = array();
		if ( preg_match_all( '~\s(?:class|id)=(?:"([^"]*)"|\'([^\']*)\')~i', $html, $m ) ) {
			$mots = preg_split( '/\s+/', implode( ' ', $m[1] ) . ' ' . implode( ' ', $m[2] ), -1, PREG_SPLIT_NO_EMPTY );
		}
		$js = '';
		preg_match_all( '~<script\b([^>]*)>(.*?)</script>~is', $html, $s, PREG_SET_ORDER );
		foreach ( $s as $balise ) {
			$src  = self::attribut( ' ' . $balise[1], 'src' );
			$type = self::attribut( ' ' . $balise[1], 'type' );
			if ( ! $src ) {
				$js .= '' === $type || false !== strpos( $type, 'javascript' ) || 'module' === $type ? ' ' . $balise[2] : '';
			} elseif ( self::contient( $src, self::NOTRES ) ) {
				$f   = self::fichier( $src, 'js' );
				$js .= $f ? ' ' . file_get_contents( $f ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions -- Fichier local.
				$seul = $seul && $f;
			} elseif ( ! self::contient( $src, self::NEUTRES ) && false !== strpos( $src, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
				$seul = false;
			}
		}
		if ( preg_match_all( '/[A-Za-z_][\w-]{2,}/', $js, $m ) ) {
			$mots = array_merge( $mots, $m[0] );
		}
		return array_fill_keys( $mots, true );
	}

	/* ---------------------------------------------------------------- Lecture d'une feuille */

	/**
	 * Feuille réduite aux règles possibles sur la page.
	 *
	 * @param string $css      Feuille.
	 * @param array  $presents Classes et identifiants présents.
	 * @param string $adresse  Chemin de la feuille, pour ses images et ses polices.
	 * @return string|null Rien si la feuille ne peut pas être placée dans la page.
	 */
	public static function alleger( $css, $presents, $adresse ) {
		if ( false !== stripos( $css, '</style' ) || false !== stripos( $css, '@import' ) ) {
			return null;
		}
		// Commentaires et blancs, sans toucher aux chaînes de caractères.
		$css = preg_replace_callback(
			'~(' . self::CHAINE . ')|/\*.*?\*/|\s+~s',
			function ( $m ) {
				return isset( $m[1] ) && '' !== $m[1] ? $m[1] : ( '/' === $m[0][0] ? '' : ' ' );
			},
			$css
		);
		$css = is_string( $css ) ? self::trier( $css, $presents ) : null;
		if ( ! is_string( $css ) ) {
			return null;
		}
		$dossier = preg_replace( '~[^/]*$~', '', $adresse );
		return preg_replace_callback(
			'~url\(\s*(["\']?)(?!["\']|data:|https?:|/|#)([^"\')]+)\1\s*\)~i',
			function ( $m ) use ( $dossier ) {
				$url = $dossier . trim( $m[2] );
				while ( preg_match( '~/[^/]+/\.\./~', $url ) ) {
					$url = preg_replace( '~/[^/]+/\.\./~', '/', $url, 1 );
				}
				return 'url(' . $url . ')';
			},
			$css
		);
	}

	/**
	 * Garde les règles utiles d'une suite de blocs.
	 *
	 * @param string $css      Règles.
	 * @param array  $presents Noms présents.
	 * @return string|null
	 */
	private static function trier( $css, $presents ) {
		$sortie = '';
		foreach ( self::blocs( $css ) as $b ) {
			list( $tete, $corps ) = $b;
			if ( null === $corps ) {
				continue; // @charset, ou point-virgule isolé.
			}
			if ( '' !== $tete && '@' === $tete[0] ) {
				if ( preg_match( '~^@(media|supports|container|layer)\b~i', $tete ) ) {
					$dedans  = self::trier( $corps, $presents );
					$sortie .= '' !== $dedans ? $tete . '{' . $dedans . '}' : '';
				} else {
					$sortie .= $tete . '{' . self::serrer( $corps ) . '}';
				}
				continue;
			}
			$gardes = array_filter(
				self::selecteurs( $tete ),
				function ( $s ) use ( $presents ) {
					return self::possible( $s, $presents );
				}
			);
			if ( $gardes && '' !== trim( $corps ) ) {
				$sortie .= implode( ',', $gardes ) . '{' . self::serrer( $corps ) . '}';
			}
		}
		return $sortie;
	}

	/**
	 * Retire les blancs inutiles d'une suite de déclarations.
	 *
	 * @param string $corps Déclarations.
	 * @return string
	 */
	private static function serrer( $corps ) {
		$t = preg_replace_callback(
			'~(' . self::CHAINE . ')|\s*([{};])\s*|(:)\s+|(,)\s+~',
			function ( $m ) {
				return '' !== $m[1] ? $m[1] : trim( $m[0] );
			},
			trim( $corps )
		);
		return rtrim( is_string( $t ) ? $t : trim( $corps ), ';' );
	}

	/**
	 * Découpe une feuille en blocs : [ ce qui précède l'accolade, contenu ].
	 *
	 * @param string $css Feuille sans commentaire.
	 * @return array[]
	 */
	private static function blocs( $css ) {
		$b     = array();
		$n     = strlen( $css );
		$debut = 0;
		for ( $i = 0; $i < $n; ) {
			$i = self::suivant( $css, $i, '{};' );
			if ( $i >= $n ) {
				break;
			}
			$tete = trim( substr( $css, $debut, $i - $debut ) );
			if ( '{' === $css[ $i ] ) {
				$fin = $i + 1;
				for ( $niveau = 1; $fin < $n; $fin++ ) {
					$fin = self::suivant( $css, $fin, '{}' );
					if ( $fin >= $n ) {
						break;
					}
					$niveau += '{' === $css[ $fin ] ? 1 : -1;
					if ( ! $niveau ) {
						break;
					}
				}
				$b[] = array( $tete, substr( $css, $i + 1, $fin - $i - 1 ) );
				$i   = $fin;
			} elseif ( ';' === $css[ $i ] ) {
				$b[] = array( $tete, null );
			}
			$debut = ++$i;
		}
		return $b;
	}

	/**
	 * Position du prochain signe cherché, hors des chaînes et des adresses url().
	 *
	 * @param string $css    Feuille.
	 * @param int    $i      Départ.
	 * @param string $signes Signes cherchés.
	 * @return int
	 */
	private static function suivant( $css, $i, $signes ) {
		$n = strlen( $css );
		while ( $i < $n ) {
			$i += strcspn( $css, $signes . '"\'(', $i );
			if ( $i >= $n ) {
				return $n;
			}
			$c = $css[ $i ];
			if ( '"' === $c || "'" === $c ) {
				for ( ++$i; $i < $n && $css[ $i ] !== $c; $i++ ) {
					$i += '\\' === $css[ $i ] ? 1 : 0;
				}
				++$i;
			} elseif ( '(' === $c ) {
				$url = $i >= 3 && 0 === substr_compare( $css, 'url', $i - 3, 3, true ) && ! in_array( substr( ltrim( substr( $css, $i + 1, 8 ) ), 0, 1 ), array( '"', "'" ), true );
				$fin = $url ? strpos( $css, ')', $i ) : false;
				$i   = $url && false !== $fin ? $fin + 1 : $i + 1;
			} else {
				return $i;
			}
		}
		return $n;
	}

	/**
	 * Sépare une liste de sélecteurs, sans couper dans les parenthèses.
	 *
	 * @param string $tete Sélecteurs.
	 * @return string[]
	 */
	private static function selecteurs( $tete ) {
		$l = array();
		$p = 0;
		$t = '';
		foreach ( preg_split( '/([(),\[\]])/', $tete, -1, PREG_SPLIT_DELIM_CAPTURE ) as $m ) {
			$p += '(' === $m || '[' === $m ? 1 : ( ')' === $m || ']' === $m ? -1 : 0 );
			if ( ',' === $m && ! $p ) {
				$l[] = trim( $t );
				$t   = '';
			} else {
				$t .= $m;
			}
		}
		$l[] = trim( $t );
		return array_filter( $l, 'strlen' );
	}

	/**
	 * Un sélecteur peut-il désigner quelque chose dans la page ?
	 *
	 * @param string $s        Sélecteur.
	 * @param array  $presents Noms présents.
	 * @return bool
	 */
	private static function possible( $s, $presents ) {
		// Ce qui est entre parenthèses ou entre crochets est supposé vrai.
		do {
			$avant = $s;
			$s     = preg_replace( '/:[a-z-]+\([^()]*\)|\[[^\]]*\]/i', '', $s );
		} while ( is_string( $s ) && $s !== $avant );
		if ( ! is_string( $s ) || ! preg_match_all( '/[.#]((?:[\w\x80-\xff-]|\\\\.)+)/', $s, $m ) ) {
			return true;
		}
		foreach ( $m[1] as $nom ) {
			$nom = stripslashes( $nom );
			// Les états posés par nos scripts commencent tous par « est- ».
			if ( ! isset( $presents[ $nom ] ) && 0 !== strpos( $nom, 'est-' ) ) {
				return false;
			}
		}
		return true;
	}
}
