<?php
/**
 * Types de contenu.
 *
 * Les noms nc_service, nc_project, nc_testimonial, nc_partner, nc_team et nc_sector sont ceux
 * du site d'origine : les contenus déjà publiés restent donc en place, avec les mêmes adresses.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Types {

	/**
	 * Types affichés sur le site, avec leur adresse.
	 */
	const PUBLICS = array( 'nc_service', 'n360_solution', 'nc_project', 'n360_film' );

	public static function init() {
		// Après l'ancienne extension, si elle est encore active : nos réglages l'emportent.
		add_action( 'init', array( __CLASS__, 'declarer' ), 20 );
		add_action( 'init', array( __CLASS__, 'actualiser_adresses' ), 99 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'ordre_admin' ) );
		add_filter( 'get_edit_post_link', array( __CLASS__, 'fiche_film' ), 10, 3 );
		foreach ( array( 'nc_project', 'n360_film', 'nc_partner', 'nc_team' ) as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'colonne_visuel' ) );
			add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'contenu_visuel' ), 10, 2 );
		}
	}

	/**
	 * Déclare les types et la taxonomie des secteurs.
	 */
	public static function declarer() {
		$publics = array(
			'nc_service'    => array( 'Services', 'Service', 'services', 'dashicons-screenoptions', array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'custom-fields' ) ),
			'n360_solution' => array( 'Solutions', 'Solution', 'solutions', 'dashicons-lightbulb', array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'custom-fields' ) ),
			'nc_project'    => array( 'Réalisations', 'Réalisation', 'realisations', 'dashicons-portfolio', array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'custom-fields' ) ),
			'n360_film'     => array( 'Films', 'Film', 'films', 'dashicons-video-alt3', array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ) ),
		);
		$feminin = array( 'n360_solution', 'nc_project' );
		foreach ( $publics as $type => $t ) {
			register_post_type(
				$type,
				array(
					'labels'        => self::libelles( $t[0], $t[1], in_array( $type, $feminin, true ) ),
					'public'        => true,
					'has_archive'   => false,
					'rewrite'       => array( 'slug' => $t[2], 'with_front' => false ),
					'menu_icon'     => $t[3],
					'menu_position' => 21,
					// Les films ont leur propre page dans le menu : voir N360_Films.
					'show_in_menu'  => 'n360_film' === $type ? false : 'nasir-360',
					'show_in_admin_bar' => true,
					'supports'      => $t[4],
					'show_in_rest'  => true,
					'taxonomies'    => 'nc_project' === $type ? array( 'nc_sector' ) : array(),
				)
			);
			add_post_type_support( $type, 'elementor' );
		}

		$prives = array(
			'nc_partner'     => array( 'Références', 'Référence', true, array( 'title', 'thumbnail', 'page-attributes' ) ),
			'nc_testimonial' => array( 'Témoignages', 'Témoignage', false, array( 'title', 'editor', 'thumbnail', 'page-attributes' ) ),
			'nc_team'        => array( 'Équipe', 'Membre', false, array( 'title', 'editor', 'thumbnail', 'page-attributes' ) ),
			'n360_demande'   => array( 'Demandes reçues', 'Demande', true, array( 'title' ) ),
		);
		foreach ( $prives as $type => $t ) {
			$args = array(
				'labels'              => self::libelles( $t[0], $t[1], $t[2] ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'nasir-360',
				'supports'            => $t[3],
				'has_archive'         => false,
				'rewrite'             => false,
				'show_in_rest'        => false,
			);
			if ( 'n360_demande' === $type ) {
				// Les demandes contiennent des coordonnées : réservées aux administrateurs, jamais créées à la main.
				$args['capability_type'] = 'post';
				$args['map_meta_cap']    = true;
				$args['capabilities']    = array(
					'create_posts'       => 'do_not_allow',
					'edit_posts'         => 'manage_options',
					'edit_others_posts'  => 'manage_options',
					'read_private_posts' => 'manage_options',
					'delete_posts'       => 'manage_options',
				);
			}
			register_post_type( $type, $args );
		}

		register_taxonomy(
			'nc_sector',
			array( 'nc_project' ),
			array(
				'labels'             => array(
					'name'          => 'Secteurs',
					'singular_name' => 'Secteur',
					'add_new_item'  => 'Ajouter un secteur',
					'edit_item'     => 'Modifier le secteur',
					'search_items'  => 'Chercher un secteur',
					'all_items'     => 'Tous les secteurs',
				),
				// Pas de page par secteur : elles faisaient doublon avec la page Réalisations.
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_admin_column'  => true,
				'hierarchical'       => true,
				'show_in_rest'       => true,
				'rewrite'            => false,
			)
		);
	}

	/**
	 * Libellés de l'administration.
	 *
	 * @param string $pluriel  Nom au pluriel.
	 * @param string $un       Nom au singulier.
	 * @param bool   $feminin  Accord.
	 * @return array
	 */
	private static function libelles( $pluriel, $un, $feminin ) {
		$e = $feminin ? 'e' : '';
		$b = mb_strtolower( $un );
		return array(
			'name'               => $pluriel,
			'singular_name'      => $un,
			'menu_name'          => $pluriel,
			'all_items'          => $pluriel,
			'add_new'            => 'Ajouter',
			'add_new_item'       => 'Ajouter ' . ( $feminin ? 'une ' : 'un ' ) . $b,
			'edit_item'          => 'Modifier',
			'new_item'           => ( $feminin ? 'Nouvelle ' : 'Nouveau ' ) . $b,
			'view_item'          => 'Voir sur le site',
			'search_items'       => 'Chercher',
			'not_found'          => 'Rien pour le moment.',
			'not_found_in_trash' => 'La corbeille est vide.',
			'item_updated'       => $un . ' mis' . $e . ' à jour.',
			'item_published'     => $un . ' publié' . $e . '.',
		);
	}

	/**
	 * Réécrit les adresses une seule fois après une activation ou une mise à jour.
	 */
	public static function actualiser_adresses() {
		if ( get_option( 'n360_regles' ) !== N360_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'n360_regles', N360_VERSION );
		}
	}

	/**
	 * Messages après enregistrement.
	 *
	 * @param array $messages Messages de WordPress.
	 * @return array
	 */
	public static function messages( $messages ) {
		foreach ( array_merge( self::PUBLICS, array( 'nc_partner', 'nc_testimonial', 'nc_team' ) ) as $type ) {
			$messages[ $type ] = array_fill( 0, 11, 'Enregistré.' );
			if ( in_array( $type, self::PUBLICS, true ) && get_the_ID() ) {
				$lien                  = ' <a href="' . esc_url( get_permalink() ) . '">Voir la page</a>';
				$messages[ $type ][1] .= $lien;
				$messages[ $type ][6]  = 'Publié.' . $lien;
			}
		}
		return $messages;
	}

	/**
	 * Dans l'administration, les listes suivent l'ordre du site.
	 *
	 * @param WP_Query $requete Requête.
	 */
	public static function ordre_admin( $requete ) {
		if ( ! is_admin() || ! $requete->is_main_query() || $requete->get( 'orderby' ) ) {
			return;
		}
		if ( in_array( $requete->get( 'post_type' ), array( 'nc_service', 'n360_solution', 'nc_project', 'n360_film', 'nc_partner', 'nc_testimonial', 'nc_team' ), true ) ) {
			$requete->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
		}
	}

	/**
	 * « Modifier » ouvre la fiche du film dans Nasir 360, pas l'écran de WordPress.
	 *
	 * @param string $lien    Adresse.
	 * @param int    $id      Contenu.
	 * @param string $contexte display ou raw.
	 * @return string
	 */
	public static function fiche_film( $lien, $id, $contexte ) {
		if ( ! $lien || 'n360_film' !== get_post_type( $id ) || ! current_user_can( 'edit_others_posts' ) ) {
			return $lien;
		}
		$fiche = admin_url( 'admin.php?page=nasir-360-films&film=' . (int) $id );
		return 'display' === $contexte ? esc_url( $fiche ) : $fiche;
	}

	/**
	 * Colonne « Visuel » dans les listes.
	 *
	 * @param array $colonnes Colonnes.
	 * @return array
	 */
	public static function colonne_visuel( $colonnes ) {
		return array_slice( $colonnes, 0, 1, true ) + array( 'n360_visuel' => 'Visuel' ) + array_slice( $colonnes, 1, null, true );
	}

	/**
	 * Contenu de la colonne « Visuel ».
	 *
	 * @param string $colonne Colonne.
	 * @param int    $id      Contenu.
	 */
	public static function contenu_visuel( $colonne, $id ) {
		if ( 'n360_visuel' === $colonne ) {
			echo get_the_post_thumbnail( $id, 'medium', array( 'style' => 'width:72px;height:48px;object-fit:contain' ) );
		}
	}

	/**
	 * Contenus publiés d'un type, dans l'ordre choisi.
	 *
	 * @param string $type  Type.
	 * @param array  $args  Arguments ajoutés à la requête.
	 * @return WP_Post[]
	 */
	public static function liste( $type, $args = array() ) {
		return get_posts(
			array_merge(
				array(
					'post_type'        => $type,
					'post_status'      => 'publish',
					'numberposts'      => 60,
					'orderby'          => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
					'suppress_filters' => false,
				),
				$args
			)
		);
	}
}
