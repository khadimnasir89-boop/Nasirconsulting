<?php
/**
 * Référencement : titre, description, adresse officielle, partage, robots et fil d'Ariane.
 *
 * Si une extension SEO est active (Yoast, Rank Math…), elle garde la main sur les balises :
 * ce module lui fournit seulement ce qui manque. Jamais deux balises pour la même chose.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Seo {

	/** Page qui sert de sommaire à chaque type de contenu. */
	const SOMMAIRES = array(
		'nc_service'    => 'nos-services',
		'n360_solution' => 'solutions',
		'nc_project'    => 'nos-realisations',
		'n360_film'     => 'films',
	);

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'brancher' ), 0 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		// Yoast, quand il est là.
		add_filter( 'wpseo_title', array( __CLASS__, 'yoast_titre' ), 20 );
		add_filter( 'wpseo_metadesc', array( __CLASS__, 'yoast_description' ), 20 );
		add_filter( 'wpseo_add_opengraph_additional_images', array( __CLASS__, 'yoast_image' ) );
	}

	/**
	 * Nom de l'extension SEO active, ou une chaîne vide.
	 *
	 * @return string
	 */
	public static function externe() {
		$connues = array(
			'WPSEO_VERSION'             => 'Yoast SEO',
			'RANK_MATH_VERSION'         => 'Rank Math',
			'AIOSEO_VERSION'            => 'All in One SEO',
			'SEOPRESS_VERSION'          => 'SEOPress',
			'THE_SEO_FRAMEWORK_VERSION' => 'The SEO Framework',
		);
		foreach ( $connues as $constante => $nom ) {
			if ( defined( $constante ) ) {
				return $nom;
			}
		}
		return '';
	}

	/**
	 * Sans autre extension SEO, nos balises prennent place dans l'en-tête.
	 */
	public static function brancher() {
		if ( self::externe() ) {
			return;
		}
		remove_action( 'wp_head', 'rel_canonical' );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'titre' ), 15 );
		add_action( 'wp_head', array( __CLASS__, 'balises' ), 2 );
	}

	/**
	 * Contenu affiché : page, article, service… ou null.
	 *
	 * @return WP_Post|null
	 */
	private static function contenu() {
		if ( is_front_page() && get_option( 'page_on_front' ) ) {
			return get_post( (int) get_option( 'page_on_front' ) );
		}
		if ( is_home() && get_option( 'page_for_posts' ) ) {
			return get_post( (int) get_option( 'page_for_posts' ) );
		}
		$o = is_singular() ? get_queried_object() : null;
		return $o instanceof WP_Post ? $o : null;
	}

	/**
	 * Titre d'un contenu en texte simple, sans code HTML ni entités.
	 *
	 * @param WP_Post|int $p Contenu.
	 * @return string
	 */
	public static function nom( $p ) {
		return trim( html_entity_decode( wp_strip_all_tags( (string) get_post_field( 'post_title', $p, 'raw' ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Titre de la page dans Google.
	 *
	 * @param string $titre Titre de WordPress.
	 * @return string
	 */
	public static function titre( $titre = '' ) {
		$marque = n360_reglage( 'marque', get_bloginfo( 'name' ) );
		$p      = self::contenu();
		if ( $p ) {
			$choisi = trim( (string) n360_champ( $p->ID, 'seo_titre' ) );
			$base   = $choisi ? $choisi : self::nom( $p );
			if ( ! $choisi || false === mb_stripos( $choisi, $marque ) ) {
				// Le nom de l'agence s'ajoute seulement si le titre reste lisible en entier.
				$base = mb_strlen( $base . ' | ' . $marque ) <= 65 ? $base . ' | ' . $marque : $base;
			}
		} elseif ( is_search() ) {
			$base = 'Recherche : ' . get_search_query( false ) . ' | ' . $marque;
		} elseif ( is_404() ) {
			$base = 'Page introuvable | ' . $marque;
		} elseif ( is_archive() ) {
			$base = wp_strip_all_tags( get_the_archive_title() ) . ' | ' . $marque;
		} else {
			$base = $titre ? $titre : $marque;
		}
		$n = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		return esc_html( $n > 1 ? $base . ', page ' . $n : $base );
	}

	/**
	 * Description de la page dans Google.
	 *
	 * @return string
	 */
	public static function description() {
		$p = self::contenu();
		if ( $p ) {
			$d = trim( (string) n360_champ( $p->ID, 'seo_description' ) );
			if ( ! $d ) {
				$d = has_excerpt( $p ) ? $p->post_excerpt : strip_shortcodes( $p->post_content );
			}
		} elseif ( is_archive() ) {
			$d = get_the_archive_description();
		} else {
			$d = n360_reglage( 'description', get_bloginfo( 'description' ) );
		}
		$d = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $d ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( mb_strlen( $d ) > 160 ) {
			$d = preg_replace( '/\s+\S*$/u', '', mb_substr( $d, 0, 158 ) );
			$d = rtrim( $d, ' ,;:.' ) . '…';
		}
		return $d;
	}

	/**
	 * Adresse officielle de la page : une page, une seule adresse.
	 *
	 * @return string
	 */
	public static function canonique() {
		$n = (int) get_query_var( 'paged' );
		if ( is_404() || is_search() ) {
			return '';
		}
		if ( is_front_page() ) {
			$url = home_url( '/' );
		} elseif ( self::contenu() ) {
			$url = get_permalink( self::contenu() );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$url = get_term_link( get_queried_object() );
		} else {
			return '';
		}
		if ( ! is_string( $url ) ) {
			return '';
		}
		return $n > 1 ? trailingslashit( $url ) . user_trailingslashit( 'page/' . $n ) : $url;
	}

	/**
	 * Image de partage : celle de la page, l'image à la une, puis l'image par défaut.
	 *
	 * @return array{url:string,largeur:int,hauteur:int,alt:string}|null
	 */
	public static function image() {
		$p         = self::contenu();
		$candidats = array();
		if ( $p ) {
			$candidats[] = (int) n360_champ( $p->ID, 'seo_image' );
			if ( ! in_array( $p->post_type, array( 'nc_project', 'n360_solution' ), true ) || 'plein' === n360_champ( $p->ID, 'cadrage' ) ) {
				$candidats[] = (int) get_post_thumbnail_id( $p );
			}
		}
		$candidats[] = (int) n360_reglage( 'image_partage', '0' );
		foreach ( array_filter( $candidats ) as $id ) {
			$i = wp_get_attachment_image_src( $id, 'n360-partage' );
			if ( $i && $i[1] >= 200 ) {
				return array( 'url' => $i[0], 'largeur' => (int) $i[1], 'hauteur' => (int) $i[2], 'alt' => N360_Medias::alt( $id ) );
			}
		}
		return null;
	}

	/**
	 * Écrit les balises de l'en-tête.
	 */
	public static function balises() {
		$titre = html_entity_decode( self::titre(), ENT_QUOTES, 'UTF-8' );
		$desc  = self::description();
		$url   = self::canonique();
		$image = self::image();
		$p     = self::contenu();
		$meta  = function ( $cle, $valeur, $attr = 'property' ) {
			if ( '' !== (string) $valeur ) {
				printf( "<meta %s=\"%s\" content=\"%s\">\n", esc_attr( $attr ), esc_attr( $cle ), esc_attr( $valeur ) );
			}
		};
		if ( ! is_404() ) {
			$meta( 'description', $desc, 'name' );
		}
		if ( $url ) {
			printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
		}
		$meta( 'og:locale', 'fr_FR' );
		$meta( 'og:site_name', n360_reglage( 'marque', get_bloginfo( 'name' ) ) );
		$meta( 'og:type', $p && 'post' === $p->post_type ? 'article' : ( $p && 'n360_film' === $p->post_type ? 'video.other' : 'website' ) );
		$meta( 'og:title', $titre );
		$meta( 'og:description', $desc );
		$meta( 'og:url', $url ? $url : home_url( add_query_arg( array() ) ) );
		if ( $image ) {
			$meta( 'og:image', $image['url'] );
			$meta( 'og:image:width', $image['largeur'] );
			$meta( 'og:image:height', $image['hauteur'] );
			$meta( 'og:image:alt', $image['alt'] );
		}
		if ( $p && 'post' === $p->post_type ) {
			$meta( 'article:published_time', get_the_date( 'c', $p ) );
			$meta( 'article:modified_time', get_the_modified_date( 'c', $p ) );
		}
		if ( $p && 'n360_film' === $p->post_type ) {
			$f = N360_Medias::film( $p->ID );
			$meta( 'og:video', $f['url'] );
			$meta( 'og:video:type', $f['url'] ? 'video/mp4' : '' );
		}
		$meta( 'twitter:card', 'summary_large_image', 'name' );
		$meta( 'google-site-verification', n360_reglage( 'google_verif' ), 'name' );
		$meta( 'msvalidate.01', n360_reglage( 'bing_verif' ), 'name' );
	}

	/**
	 * Pages sans intérêt pour Google : résultats de recherche, auteurs, dates, fichiers.
	 *
	 * @param array $r Consignes.
	 * @return array
	 */
	public static function robots( $r ) {
		$p = self::contenu();
		if ( is_search() || is_404() || is_author() || is_date() || is_attachment() || ( $p && n360_champ( $p->ID, 'seo_cacher' ) ) ) {
			unset( $r['max-image-preview'], $r['index'] );
			$r['noindex'] = true;
			$r['follow']  = true;
		} elseif ( get_option( 'blog_public' ) ) {
			$r['max-image-preview'] = 'large';
			$r['max-snippet']       = '-1';
			$r['max-video-preview'] = '-1';
		}
		return $r;
	}

	/**
	 * Titre fourni à Yoast quand rien n'a été saisi dans son champ.
	 *
	 * @param string $titre Titre de Yoast.
	 * @return string
	 */
	public static function yoast_titre( $titre ) {
		$p = self::contenu();
		if ( $p && ! get_post_meta( $p->ID, '_yoast_wpseo_title', true ) && n360_champ( $p->ID, 'seo_titre' ) ) {
			return html_entity_decode( self::titre(), ENT_QUOTES, 'UTF-8' );
		}
		return $titre;
	}

	/**
	 * Description fournie à Yoast quand la sienne est vide.
	 *
	 * @param string $d Description de Yoast.
	 * @return string
	 */
	public static function yoast_description( $d ) {
		return $d ? $d : self::description();
	}

	/**
	 * Image de partage fournie à Yoast.
	 *
	 * @param object $images Images de Yoast.
	 */
	public static function yoast_image( $images ) {
		$i = self::image();
		if ( $i && is_object( $images ) && method_exists( $images, 'has_images' ) && ! $images->has_images() ) {
			$images->add_image( $i['url'] );
		}
	}

	/**
	 * Fil d'Ariane de la page : [ [ nom, adresse ], … ].
	 *
	 * @return array[]
	 */
	public static function fil() {
		$fil = array( array( 'Accueil', home_url( '/' ) ) );
		if ( is_front_page() ) {
			return $fil;
		}
		$p = self::contenu();
		if ( $p && isset( self::SOMMAIRES[ $p->post_type ] ) ) {
			$s = get_page_by_path( self::SOMMAIRES[ $p->post_type ] );
			if ( $s ) {
				$fil[] = array( self::nom( $s ), get_permalink( $s ) );
			}
		} elseif ( ( $p && 'post' === $p->post_type ) || ( ! $p && ( is_category() || is_tag() ) ) ) {
			$b = (int) get_option( 'page_for_posts' );
			if ( $b ) {
				$fil[] = array( self::nom( $b ), get_permalink( $b ) );
			}
		} elseif ( $p && 'page' === $p->post_type ) {
			foreach ( array_reverse( get_post_ancestors( $p ) ) as $id ) {
				$fil[] = array( self::nom( $id ), get_permalink( $id ) );
			}
		}
		if ( $p ) {
			$fil[] = array( self::nom( $p ), get_permalink( $p ) );
		} elseif ( is_search() ) {
			$fil[] = array( 'Recherche', '' );
		} elseif ( is_404() ) {
			$fil[] = array( 'Page introuvable', '' );
		} elseif ( is_archive() ) {
			$fil[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
		}
		return $fil;
	}

	/**
	 * Fil d'Ariane en HTML.
	 *
	 * @return string
	 */
	public static function fil_html() {
		$fil = self::fil();
		if ( count( $fil ) < 2 ) {
			return '';
		}
		$html = '';
		$fin  = count( $fil ) - 1;
		foreach ( $fil as $i => $f ) {
			$html .= $i === $fin
				? '<li><span aria-current="page">' . esc_html( $f[0] ) . '</span></li>'
				: '<li><a href="' . esc_url( $f[1] ) . '">' . esc_html( $f[0] ) . '</a></li>';
		}
		return '<nav class="n360-fil" aria-label="Fil d’Ariane"><ol>' . $html . '</ol></nav>';
	}
}
