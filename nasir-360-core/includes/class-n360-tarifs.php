<?php
/**
 * Tarifs : une seule grille pour la page Tarifs, les pages de service, le formulaire de devis,
 * Google et les assistants IA. Elle se modifie dans Nasir 360 > Tarifs.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Tarifs {

	const OPTION = 'n360_tarifs';

	/** Unités de prix. */
	const UNITES = array(
		'projet'     => 'par projet',
		'prestation' => 'par prestation',
		'mois'       => 'par mois',
	);

	/** @var array|null */
	private static $grille = null;

	/** @var array|null */
	private static $lignes = null;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'charger' ) );
		add_shortcode( 'n360_prix', array( __CLASS__, 'code_court' ) );
	}

	/**
	 * [n360_prix cle="site-vitrine"] : un prix de la grille dans un texte. Il suit les changements.
	 *
	 * @param array|string $a Attributs.
	 * @return string
	 */
	public static function code_court( $a ) {
		$a      = shortcode_atts( array( 'cle' => '' ), $a, 'n360_prix' );
		$lignes = self::lignes();
		return isset( $lignes[ $a['cle'] ] ) && $lignes[ $a['cle'] ]['prix'] ? esc_html( self::prix( $lignes[ $a['cle'] ]['prix'], true ) ) : 'un prix sur devis';
	}

	/**
	 * Style et script, seulement sur les pages qui montrent la grille.
	 */
	public static function assets() {
		$p = is_singular() ? get_queried_object() : null;
		if ( $p && ( false !== strpos( (string) get_post_meta( $p->ID, '_elementor_data', true ), '"n360-tarifs' ) || has_shortcode( (string) $p->post_content, 'n360' ) && false !== strpos( $p->post_content, 'tarifs' ) ) ) {
			self::charger();
		}
	}

	public static function charger() {
		if ( ! wp_style_is( 'n360-sections', 'registered' ) ) {
			return; // Page enregistrée ou bloc prévisualisé : l'affichage n'est pas en cours.
		}
		wp_enqueue_style( 'n360-tarifs', N360_URL . 'assets/css/tarifs.css', array( 'n360-sections' ), N360_Sections::version( 'assets/css/tarifs.css' ) );
		wp_enqueue_script( 'n360-tarifs', N360_URL . 'assets/js/tarifs.js', array( 'n360-sections' ), N360_Sections::version( 'assets/js/tarifs.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	/* ---------------------------------------------------------------- Lecture */

	/**
	 * Grille en cours : celle enregistrée dans l'administration, sinon celle d'origine.
	 *
	 * @return array[]
	 */
	public static function grille() {
		if ( null === self::$grille ) {
			$g            = get_option( self::OPTION );
			self::$grille = apply_filters( 'n360_tarifs', is_array( $g ) && $g ? $g : self::origine() );
		}
		return self::$grille;
	}

	/**
	 * Grille d'origine.
	 *
	 * @return array[]
	 */
	public static function origine() {
		return require N360_CHEMIN . 'contenu/tarifs.php';
	}

	/**
	 * Mention facultative sous les prix, par exemple « Prix hors taxes ».
	 *
	 * @return string
	 */
	public static function mention() {
		return trim( (string) get_option( self::OPTION . '_mention', '' ) );
	}

	/**
	 * Oublie la lecture en mémoire, après un enregistrement.
	 */
	public static function relire() {
		self::$grille = null;
		self::$lignes = null;
	}

	/**
	 * Noms courts des rubriques.
	 *
	 * @return string[]
	 */
	public static function rubriques() {
		return wp_list_pluck( self::grille(), 'court' );
	}

	/**
	 * Toutes les prestations, à plat : clé => ligne, avec son groupe et son nom complet.
	 *
	 * @return array[]
	 */
	public static function lignes() {
		if ( null === self::$lignes ) {
			self::$lignes = array();
			foreach ( self::grille() as $r => $rubrique ) {
				foreach ( $rubrique['groupes'] as $g => $groupe ) {
					foreach ( $groupe['lignes'] as $cle => $l ) {
						$services              = array_values( array_filter( array_map( 'trim', explode( ',', empty( $l['services'] ) ? ( isset( $groupe['services'] ) ? $groupe['services'] : '' ) : $l['services'] ) ) ) );
						self::$lignes[ $cle ] = array(
							'cle'      => $cle,
							'a_part'   => ! empty( $groupe['a_part'] ),
							'rubrique' => $r,
							'groupe'   => $g,
							'unite'    => $groupe['unite'],
							'complet'  => ( empty( $groupe['famille'] ) ? '' : $groupe['famille'] . ' ' ) . $l['nom'],
							'services' => $services,
							'prix'     => (int) $l['prix'],
						) + $l;
					}
				}
			}
		}
		return self::$lignes;
	}

	/**
	 * Prestations d'un service, dans l'ordre de la grille.
	 *
	 * @param string $slug Service.
	 * @return array[]
	 */
	public static function pour_service( $slug ) {
		return array_filter(
			self::lignes(),
			function ( $l ) use ( $slug ) {
				return isset( $l['services'][0] ) && $slug === $l['services'][0] && ! $l['a_part'];
			}
		);
	}

	/**
	 * Garde les prestations connues parmi des clés reçues d'un visiteur.
	 *
	 * @param string|string[] $cles Clés, ou liste séparée par des virgules.
	 * @return array[]
	 */
	public static function choisies( $cles ) {
		$cles = array_map( 'sanitize_key', is_array( $cles ) ? array_filter( $cles, 'is_string' ) : explode( ',', (string) $cles ) );
		return array_intersect_key( self::lignes(), array_flip( $cles ) );
	}

	/* ---------------------------------------------------------------- Écriture des prix */

	/**
	 * Prix lisible : « 100 000 », ou « Sur devis ».
	 *
	 * @param int  $prix  Montant en FCFA.
	 * @param bool $unite Ajouter « FCFA ».
	 * @return string
	 */
	public static function prix( $prix, $unite = false ) {
		return (int) $prix > 0 ? number_format( (int) $prix, 0, '', "\xC2\xA0" ) . ( $unite ? "\xC2\xA0FCFA" : '' ) : 'Sur devis';
	}

	/**
	 * Prix d'une prestation avec son rythme : « 35 000 FCFA par mois ».
	 *
	 * @param array $l Prestation.
	 * @return string
	 */
	public static function prix_complet( $l ) {
		return self::prix( $l['prix'], true ) . ( $l['prix'] && 'mois' === $l['unite'] ? " par\xC2\xA0mois" : '' );
	}

	/**
	 * Totaux d'une sélection : ce qui se paie une fois, ce qui revient chaque mois, ce qui reste à chiffrer.
	 *
	 * @param array[] $lignes Prestations.
	 * @return int[]
	 */
	public static function totaux( $lignes ) {
		$t = array( 'une' => 0, 'mois' => 0, 'devis' => 0 );
		foreach ( $lignes as $l ) {
			if ( ! $l['prix'] ) {
				++$t['devis'];
			} else {
				$t[ 'mois' === $l['unite'] ? 'mois' : 'une' ] += $l['prix'];
			}
		}
		return $t;
	}

	/**
	 * Totaux en une phrase.
	 *
	 * @param int[] $t Totaux.
	 * @return string
	 */
	public static function phrase( $t ) {
		$p = array();
		if ( $t['une'] ) {
			$p[] = self::prix( $t['une'], true );
		}
		if ( $t['mois'] ) {
			$p[] = ( $p ? 'puis ' : '' ) . self::prix( $t['mois'], true ) . " par\xC2\xA0mois";
		}
		$texte = implode( ', ', $p );
		if ( $t['devis'] ) {
			$texte .= ( $texte ? ', et ' : '' ) . ( $t['devis'] > 1 ? $t['devis'] . ' prestations' : 'une prestation' ) . ' sur devis';
		}
		return $texte;
	}

	/**
	 * Totaux en lignes, comme en bas d'une facture.
	 *
	 * @param int[] $t Totaux.
	 * @return string[]
	 */
	public static function bas_de_facture( $t ) {
		$l = array();
		if ( $t['une'] ) {
			$l['Total de départ'] = self::prix( $t['une'], true );
		}
		if ( $t['mois'] ) {
			$l[ $t['une'] ? 'Puis chaque mois' : 'Total par mois' ] = self::prix( $t['mois'], true );
		}
		if ( $t['devis'] ) {
			$l['À chiffrer'] = $t['devis'] . ( $t['devis'] > 1 ? ' prestations' : ' prestation' );
		}
		return $l;
	}

	/**
	 * Sélection décrite pour l'e-mail et l'administration, avec les prix de la grille, jamais ceux du navigateur.
	 *
	 * @param array[] $lignes Prestations.
	 * @return string
	 */
	public static function resume( $lignes ) {
		$t = array();
		foreach ( $lignes as $l ) {
			$t[] = '- ' . $l['complet'] . ' : ' . self::prix_complet( $l );
		}
		return $t ? implode( "\n", $t ) . "\nTotal de départ : " . self::phrase( self::totaux( $lignes ) ) : '';
	}

	/**
	 * Prix en vigueur, pour rafraîchir une sélection gardée depuis plusieurs jours.
	 *
	 * @return string
	 */
	public static function en_vigueur() {
		return (string) wp_json_encode( (object) wp_list_pluck( self::lignes(), 'prix' ) );
	}

	/**
	 * Attributs lus par le script de sélection.
	 *
	 * @param array $l Prestation.
	 * @return string
	 */
	public static function donnees( $l ) {
		$noms     = N360_Contact::choix();
		$services = array();
		foreach ( $l['services'] as $s ) {
			if ( isset( $noms[ $s ] ) ) {
				$services[ $s ] = $noms[ $s ];
			}
		}
		return sprintf(
			' data-tarif="%s" data-nom="%s" data-prix="%d" data-unite="%s" data-services="%s"',
			esc_attr( $l['cle'] ),
			esc_attr( $l['complet'] ),
			$l['prix'],
			esc_attr( $l['unite'] ),
			esc_attr( wp_json_encode( (object) $services, JSON_UNESCAPED_UNICODE ) )
		);
	}

	/**
	 * Adresse de la page Tarifs, si elle est en ligne.
	 *
	 * @param string $ancre Rubrique.
	 * @return string
	 */
	public static function page( $ancre = '' ) {
		static $url = null;
		if ( null === $url ) {
			$p   = get_page_by_path( 'tarifs' );
			$url = $p && 'publish' === $p->post_status ? (string) get_permalink( $p ) : '';
		}
		return $url && $ancre ? $url . '#' . $ancre : $url;
	}

	/* ---------------------------------------------------------------- Google et assistants IA */

	/**
	 * Catalogue de prix, pour les données structurées de la page Tarifs.
	 *
	 * @return array
	 */
	public static function catalogue() {
		$agence    = array( '@id' => home_url( '/#organization' ) );
		$catalogue = array();
		foreach ( self::grille() as $r => $rubrique ) {
			$offres = array();
			foreach ( self::lignes() as $l ) {
				if ( $r !== $l['rubrique'] ) {
					continue;
				}
				$o = array(
					'@type'       => 'Offer',
					'itemOffered' => array( '@type' => 'Service', 'name' => $l['complet'], 'provider' => $agence ),
					'url'         => self::page( $r ),
				);
				if ( ! empty( $l['texte'] ) ) {
					$o['itemOffered']['description'] = implode( ', ', n360_lignes( $l['texte'] ) );
				}
				if ( $l['prix'] ) {
					$o['priceSpecification'] = array( '@type' => 'UnitPriceSpecification', 'minPrice' => $l['prix'], 'priceCurrency' => 'XOF', 'unitText' => $l['unite'] );
				}
				$offres[] = $o;
			}
			$catalogue[] = array( '@type' => 'OfferCatalog', 'name' => $rubrique['court'], 'itemListElement' => $offres );
		}
		return array( '@type' => 'OfferCatalog', '@id' => self::page() . '#grille', 'name' => 'Tarifs de ' . n360_reglage( 'marque' ), 'itemListElement' => $catalogue );
	}

	/**
	 * Fourchette de prix d'un service, pour ses données structurées.
	 *
	 * @param string $slug Service.
	 * @return array|null
	 */
	public static function fourchette( $slug ) {
		$prix = array_filter( wp_list_pluck( self::pour_service( $slug ), 'prix' ) );
		return $prix && self::page() ? array( '@type' => 'AggregateOffer', 'lowPrice' => min( $prix ), 'highPrice' => max( $prix ), 'offerCount' => count( $prix ), 'priceCurrency' => 'XOF', 'url' => self::page() ) : null;
	}

	/**
	 * Lignes du fichier llms.txt.
	 *
	 * @return string[]
	 */
	public static function pour_llms() {
		if ( ! self::page() ) {
			return array();
		}
		$t = array( '', '## Tarifs de départ, en FCFA', '', 'Source : ' . self::page(), '' );
		foreach ( self::lignes() as $l ) {
			$t[] = '- ' . $l['complet'] . ' : ' . self::prix_complet( $l ) . ( $l['prix'] && 'mois' !== $l['unite'] ? ' ' . self::UNITES[ $l['unite'] ] : '' );
		}
		return $t;
	}
}
