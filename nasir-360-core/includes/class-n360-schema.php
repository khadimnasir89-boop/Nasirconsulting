<?php
/**
 * Données structurées : ce que Google et les assistants IA lisent pour comprendre l'agence,
 * ses services, ses solutions, ses réalisations et ses films.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Schema {

	/** @var array[] Questions affichées sur la page. */
	private static $faq = array();

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'ecrire' ), 30 );
		add_action( 'wp_footer', array( __CLASS__, 'ecrire_faq' ), 30 );
		add_filter( 'wpseo_schema_graph', array( __CLASS__, 'completer_yoast' ), 20 );
	}

	/**
	 * Note les questions affichées, pour les décrire en bas de page.
	 *
	 * @param array $questions Questions et réponses.
	 */
	public static function faq( $questions ) {
		self::$faq = array_merge( self::$faq, $questions );
	}

	/**
	 * L'agence.
	 *
	 * @return array
	 */
	public static function agence() {
		$logo   = N360_URL . 'assets/img/logo-nasir-consulting.png';
		$reseau = array_values( array_filter( array_map( 'n360_reglage', array( 'linkedin', 'facebook', 'instagram', 'x', 'tiktok', 'youtube' ) ) ) );
		$ville  = array_map( 'trim', explode( ',', n360_reglage( 'ville' ) ) );
		$o      = array(
			'@type'       => array( 'Organization', 'ProfessionalService' ),
			'@id'         => home_url( '/#organization' ),
			'name'        => n360_reglage( 'nom', get_bloginfo( 'name' ) ),
			'alternateName' => n360_reglage( 'marque' ),
			'url'         => home_url( '/' ),
			'logo'        => array( '@type' => 'ImageObject', '@id' => home_url( '/#logo' ), 'url' => $logo, 'contentUrl' => $logo, 'width' => 1200, 'height' => 630 ),
			'image'       => $logo,
			'description' => n360_reglage( 'description' ),
			'telephone'   => n360_reglage( 'telephone' ),
			'email'       => n360_reglage( 'email' ),
			'address'     => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => n360_reglage( 'adresse' ),
				'addressLocality' => $ville[0],
				'addressRegion'   => isset( $ville[1] ) ? $ville[1] : $ville[0],
				'addressCountry'  => 'SN',
			),
			'areaServed'  => array( '@type' => 'Country', 'name' => 'Sénégal' ),
			'knowsLanguage' => array( 'fr' ),
			'sameAs'      => $reseau,
		);
		$offres = array();
		foreach ( N360_Types::liste( 'nc_service' ) as $s ) {
			$offres[] = array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', '@id' => get_permalink( $s ) . '#service', 'name' => $s->post_title, 'url' => get_permalink( $s ) ) );
		}
		if ( $offres ) {
			$o['hasOfferCatalog'] = array( '@type' => 'OfferCatalog', 'name' => 'Services de communication', 'itemListElement' => $offres );
		}
		$prix = array_filter( wp_list_pluck( N360_Tarifs::lignes(), 'prix' ) );
		if ( $prix && N360_Tarifs::page() ) {
			$o['priceRange'] = N360_Tarifs::prix( min( $prix ) ) . ' à ' . N360_Tarifs::prix( max( $prix ), true );
		}
		return array_filter( $o );
	}

	/**
	 * Ce que décrit la page elle-même : service, solution, réalisation, film ou article.
	 *
	 * @return array[]
	 */
	public static function sujet() {
		if ( ! is_singular() ) {
			return array();
		}
		$p     = get_queried_object();
		$url   = get_permalink( $p );
		$image = N360_Seo::image();
		$base  = array(
			'name'        => N360_Seo::nom( $p ),
			'description' => N360_Seo::description(),
			'url'         => $url,
		);
		if ( $image ) {
			$base['image'] = $image['url'];
		}
		$agence = array( '@id' => home_url( '/#organization' ) );

		switch ( $p->post_type ) {
			case 'nc_service':
				return array( array_filter( array( '@type' => 'Service', '@id' => $url . '#service', 'serviceType' => $base['name'], 'provider' => $agence, 'areaServed' => array( '@type' => 'Country', 'name' => 'Sénégal' ), 'offers' => N360_Tarifs::fourchette( $p->post_name ) ) ) + $base );
			case 'page':
				return N360_Tarifs::page() === $url ? array( N360_Tarifs::catalogue() ) : array();
			case 'n360_solution':
				return array(
					array(
						'@type'               => 'SoftwareApplication',
						'@id'                 => $url . '#logiciel',
						'applicationCategory' => 'BusinessApplication',
						'operatingSystem'     => 'Navigateur web',
						'inLanguage'          => 'fr',
						'creator'             => $agence,
					) + $base,
				);
			case 'nc_project':
				$client = n360_champ( $p->ID, 'client' );
				$o      = array( '@type' => 'CreativeWork', '@id' => $url . '#realisation', 'creator' => $agence ) + $base;
				if ( $client ) {
					$o['about'] = array( '@type' => 'Organization', 'name' => $client );
				}
				return array( $o );
			case 'n360_film':
				$f = self::film( $p );
				return $f ? array( $f ) : array();
			case 'post':
				return array(
					array(
						'@type'            => 'BlogPosting',
						'@id'              => $url . '#article',
						'headline'         => $base['name'],
						'datePublished'    => get_the_date( 'c', $p ),
						'dateModified'     => get_the_modified_date( 'c', $p ),
						'author'           => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', $p->post_author ) ),
						'publisher'        => $agence,
						'mainEntityOfPage' => $url,
						'inLanguage'       => 'fr',
					) + $base,
				);
		}
		return array();
	}

	/**
	 * Un film.
	 *
	 * @param WP_Post $p Film.
	 * @return array|null
	 */
	public static function film( $p ) {
		$f       = N360_Medias::film( $p->ID );
		$affiche = $f['affiche'] ? wp_get_attachment_image_url( $f['affiche'], 'large' ) : '';
		if ( ! $affiche || ( ! $f['url'] && ! $f['youtube'] ) ) {
			return null; // Google exige une image et une vidéo.
		}
		$o = array(
			'@type'        => 'VideoObject',
			'@id'          => get_permalink( $p ) . '#film',
			'name'         => $p->post_title,
			'description'  => $p->post_excerpt ? $p->post_excerpt : $p->post_title,
			'thumbnailUrl' => array( $affiche ),
			'uploadDate'   => get_the_date( 'c', $p ),
			'url'          => get_permalink( $p ),
			'inLanguage'   => 'fr',
			'publisher'    => array( '@id' => home_url( '/#organization' ) ),
		);
		if ( $f['duree'] ) {
			$o['duration'] = 'PT' . ( $f['duree'] >= 60 ? floor( $f['duree'] / 60 ) . 'M' : '' ) . ( $f['duree'] % 60 ) . 'S';
		}
		if ( $f['youtube'] ) {
			$o['embedUrl'] = 'https://www.youtube.com/embed/' . $f['youtube'];
		} else {
			$o['contentUrl'] = $f['url'];
		}
		$t = trim( (string) n360_champ( $p->ID, 'transcription' ) );
		if ( $t ) {
			$o['transcript'] = $t;
		}
		return $o;
	}

	/**
	 * Fil d'Ariane.
	 *
	 * @return array|null
	 */
	private static function fil() {
		$fil = N360_Seo::fil();
		if ( count( $fil ) < 2 ) {
			return null;
		}
		$liste = array();
		foreach ( $fil as $i => $f ) {
			$e = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $f[0] );
			if ( $f[1] ) {
				$e['item'] = $f[1];
			}
			$liste[] = $e;
		}
		return array( '@type' => 'BreadcrumbList', '@id' => ( N360_Seo::canonique() ? N360_Seo::canonique() : home_url( '/' ) ) . '#fil', 'itemListElement' => $liste );
	}

	/**
	 * Écrit le graphe quand aucune autre extension SEO n'est là.
	 */
	public static function ecrire() {
		if ( is_404() || is_search() ) {
			return;
		}
		if ( N360_Seo::externe() ) {
			// Yoast reçoit ces éléments dans son propre graphe ; les autres extensions, dans un bloc à part.
			if ( ! defined( 'WPSEO_VERSION' ) && self::sujet() ) {
				self::sortie( self::sujet() );
			}
			return;
		}
		$url    = N360_Seo::canonique();
		$types  = array( 'contact' => 'ContactPage', 'agence' => 'AboutPage', 'equipe' => 'AboutPage', 'nos-services' => 'CollectionPage', 'nos-realisations' => 'CollectionPage', 'films' => 'CollectionPage', 'solutions' => 'CollectionPage' );
		$slug   = is_page() ? get_post_field( 'post_name', get_queried_object_id() ) : '';
		$graphe = array(
			self::agence(),
			array( '@type' => 'WebSite', '@id' => home_url( '/#website' ), 'url' => home_url( '/' ), 'name' => n360_reglage( 'marque', get_bloginfo( 'name' ) ), 'inLanguage' => 'fr', 'publisher' => array( '@id' => home_url( '/#organization' ) ) ),
		);
		if ( $url ) {
			$page = array(
				'@type'       => isset( $types[ $slug ] ) ? $types[ $slug ] : ( is_home() ? 'CollectionPage' : 'WebPage' ),
				'@id'         => $url . '#page',
				'url'         => $url,
				'name'        => html_entity_decode( N360_Seo::titre(), ENT_QUOTES, 'UTF-8' ),
				'description' => N360_Seo::description(),
				'isPartOf'    => array( '@id' => home_url( '/#website' ) ),
				'about'       => array( '@id' => home_url( '/#organization' ) ),
				'inLanguage'  => 'fr',
			);
			$image = N360_Seo::image();
			if ( $image ) {
				$page['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $image['url'], 'width' => $image['largeur'], 'height' => $image['hauteur'] );
			}
			$graphe[] = $page;
		}
		$fil = self::fil();
		if ( $fil ) {
			$graphe[] = $fil;
		}
		self::sortie( array_merge( $graphe, self::sujet() ) );
	}

	/**
	 * Ajoute nos éléments au graphe de Yoast et complète la fiche de l'agence.
	 *
	 * @param array $graphe Graphe de Yoast.
	 * @return array
	 */
	public static function completer_yoast( $graphe ) {
		$agence = self::agence();
		$trouve = false;
		foreach ( $graphe as $i => $e ) {
			if ( isset( $e['@id'] ) && false !== strpos( $e['@id'], '#organization' ) ) {
				$graphe[ $i ]          = array_merge( $agence, $e );
				$graphe[ $i ]['@type'] = $agence['@type'];
				$trouve                = true;
			}
		}
		if ( ! $trouve ) {
			$graphe[] = $agence;
		}
		foreach ( self::sujet() as $s ) {
			if ( 'BlogPosting' !== $s['@type'] ) { // Yoast décrit déjà les articles.
				$graphe[] = $s;
			}
		}
		return $graphe;
	}

	/**
	 * Questions fréquentes, en bas de page.
	 */
	public static function ecrire_faq() {
		if ( ! self::$faq ) {
			return;
		}
		$liste = array();
		foreach ( self::$faq as $q ) {
			$liste[] = array( '@type' => 'Question', 'name' => wp_strip_all_tags( $q['question'] ), 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $q['reponse'] ) ) );
		}
		self::sortie( array( array( '@type' => 'FAQPage', 'mainEntity' => $liste ) ) );
	}

	/**
	 * Écrit un bloc JSON-LD.
	 *
	 * @param array $graphe Éléments.
	 */
	private static function sortie( $graphe ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => array_values( $graphe ) ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON avec chevrons neutralisés.
	}
}
