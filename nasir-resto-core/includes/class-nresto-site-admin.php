<?php
/**
 * Administrateur : le site lui-même. Page d'accueil, pages, menu, médias et vidéos, réglages.
 *
 * Les pages, les menus et les fichiers restent ceux de WordPress : rien n'est perdu si vous changez de thème.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Site_Admin {

	/** Écrans : adresse => titre. */
	const SCREENS = array(
		'nresto-accueil'  => 'Page d’accueil',
		'nresto-pages'    => 'Pages',
		'nresto-menu'     => 'Menu du site',
		'nresto-medias'   => 'Images et vidéos',
		'nresto-reglages' => 'Réglages du site',
	);

	const MESSAGES = array(
		'enregistre'   => 'Enregistré. Le site est à jour.',
		'retabli'      => 'Les textes et les images de départ sont rétablis.',
		'ajoute'       => 'Section ajoutée. Remplissez-la, puis enregistrez : elle s’affichera dès qu’elle aura un titre.',
		'supprime'     => 'Section supprimée.',
		'publie'       => 'Page publiée.',
		'brouillon'    => 'Page retirée du site. Elle est gardée en brouillon.',
		'corbeille'    => 'Page mise à la corbeille. Vous pouvez la restaurer pendant 30 jours.',
		'menu'         => 'Menu enregistré.',
		'au_menu'      => 'Page ajoutée au menu.',
		'hors_menu'    => 'Page retirée du menu.',
		'actualites'   => 'La page Actualités est créée. Vos articles s’y afficheront.',
		'video'        => 'Enregistré, sauf la vidéo : ce lien n’est pas reconnu. Collez un lien YouTube ou Vimeo, ou choisissez un fichier MP4.',
		'erreur'       => 'Cette action n’a pas abouti. Rechargez la page et réessayez.',
		'titre'        => 'Donnez un titre à la page.',
	);

	const ERRORS = array( 'video', 'erreur', 'titre' );

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		foreach ( self::SCREENS as $slug => $title ) {
			$hook = add_submenu_page( 'nresto', $title, $title, 'manage_options', $slug, array( __CLASS__, 'page' ) );
			add_action( 'load-' . $hook, array( __CLASS__, 'handle' ) );
		}
	}

	private static function screen() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return isset( self::SCREENS[ $page ] ) ? $page : '';
	}

	public static function assets() {
		if ( ! self::screen() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'nresto-site-admin', NRESTO_URL . 'assets/css/admin-site.css', array(), NRESTO_VERSION );
		wp_enqueue_script( 'nresto-site-admin', NRESTO_URL . 'assets/js/admin-site.js', array( 'media-editor' ), NRESTO_VERSION, true );
	}

	public static function url( $screen, $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . $screen ) );
	}

	/** Le thème affiche-t-il les sections sur l'accueil ? Chaque thème répond par le filtre nresto_home_sections. */
	public static function home_uses_sections() {
		return (bool) apply_filters( 'nresto_home_sections', false );
	}

	private static function post( $name ) {
		return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- vérifié dans handle().
	}

	/** Début de formulaire avec protection contre les envois forgés. */
	public static function form( $action, $class = '' ) {
		echo '<form method="post" class="' . esc_attr( $class ) . '">';
		wp_nonce_field( 'nresto_site' );
		echo '<input type="hidden" name="nresto_site_action" value="' . esc_attr( $action ) . '">';
	}

	/** Traite un formulaire, puis recharge l'écran : actualiser la page ne renvoie jamais le formulaire. */
	public static function handle() {
		$action = self::post( 'nresto_site_action' );
		if ( '' === $action ) {
			return;
		}
		check_admin_referer( 'nresto_site' );
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$method = 'do_' . $action;
		$done   = in_array( $action, array( 'section', 'reset', 'plan', 'add', 'remove', 'media', 'page_new', 'page', 'blog', 'menu', 'settings' ), true ) ? self::$method() : array( 'erreur' );
		$args   = isset( $done[1] ) ? $done[1] : array();
		wp_safe_redirect( self::url( self::screen(), $args + array( 'fait' => $done[0] ) ) );
		exit;
	}

	/* ---------- Page d'accueil ---------- */

	/** Le lien vidéo envoyé est-il illisible ? */
	private static function bad_video( $values ) {
		return isset( $values['video'] ) && is_string( $values['video'] ) && '' !== trim( $values['video'] ) && '' === NResto_Video::clean( $values['video'] );
	}

	private static function do_section() {
		$name   = sanitize_key( self::post( 'section' ) );
		$values = NResto_Site::posted();
		$bad    = self::bad_video( $values );
		if ( $bad ) {
			unset( $values['video'] );
		}
		NResto_Site::save( $name, $values );
		$plan = NResto_Site::plan();
		if ( isset( $plan['custom'][ $name ] ) ) {
			$title = trim( NResto_Site::get( $name, 'title' ) );
			$plan['custom'][ $name ] = '' !== $title ? $title : 'Section sans titre';
			update_option( NResto_Site::PLAN, $plan );
		}
		return array( $bad ? 'video' : 'enregistre', array( 'section' => $name ) );
	}

	private static function do_reset() {
		$name  = sanitize_key( self::post( 'section' ) );
		$saved = get_option( NResto_Site::OPTION, array() );
		unset( $saved[ $name ] );
		update_option( NResto_Site::OPTION, $saved );
		return array( 'retabli', array( 'section' => $name ) );
	}

	/** Ordre des sections et sections masquées. */
	private static function do_plan() {
		$known = NResto_Site::ordered();
		$order = isset( $_POST['order'] ) && is_array( $_POST['order'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['order'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		$shown = isset( $_POST['shown'] ) && is_array( $_POST['shown'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['shown'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		$plan  = NResto_Site::plan();
		$order = array_values( array_unique( array_intersect( $order, $known ) ) );
		$plan['order']  = $order;
		$plan['hidden'] = array_values( array_diff( $order, $shown ) );
		update_option( NResto_Site::PLAN, $plan );
		return array( 'enregistre' );
	}

	private static function do_add() {
		$plan = NResto_Site::plan();
		$i    = 1;
		while ( isset( $plan['custom'][ 'section-' . $i ] ) ) {
			++$i;
		}
		$plan['custom'][ 'section-' . $i ] = 'Section sans titre';
		update_option( NResto_Site::PLAN, $plan );
		return array( 'ajoute', array( 'section' => 'section-' . $i ) );
	}

	private static function do_remove() {
		$name = sanitize_key( self::post( 'section' ) );
		$plan = NResto_Site::plan();
		if ( ! isset( $plan['custom'][ $name ] ) ) {
			return array( 'erreur' );
		}
		unset( $plan['custom'][ $name ] );
		$plan['order']  = array_values( array_diff( $plan['order'], array( $name ) ) );
		$plan['hidden'] = array_values( array_diff( $plan['hidden'], array( $name ) ) );
		update_option( NResto_Site::PLAN, $plan );
		$saved = get_option( NResto_Site::OPTION, array() );
		unset( $saved[ $name ] );
		update_option( NResto_Site::OPTION, $saved );
		return array( 'supprime' );
	}

	/* ---------- Images et vidéos ---------- */

	private static function do_media() {
		$name  = sanitize_key( self::post( 'section' ) );
		$field = sanitize_key( self::post( 'field' ) );
		if ( ! in_array( $field, self::media_fields( $name ), true ) ) {
			return array( 'erreur' );
		}
		$values = array( $field => self::post( 'value' ) );
		if ( self::bad_video( $values ) ) {
			return array( 'video' );
		}
		NResto_Site::save( $name, $values );
		return array( 'enregistre' );
	}

	/** Champs image et vidéo d'une section. */
	public static function media_fields( $name ) {
		$all = NResto_Site::sections();
		$out = array();
		foreach ( isset( $all[ $name ] ) ? array_keys( $all[ $name ] ) : array() as $field ) {
			if ( 'video' === $field || 0 === strpos( $field, 'image' ) || 0 === strpos( $field, 'screen' ) || 'signature_image' === $field ) {
				$out[] = $field;
			}
		}
		return $out;
	}

	/* ---------- Pages ---------- */

	/** Modèles de départ. Les zones à remplir sont des indications de l'éditeur : elles ne sont jamais publiées. */
	public static function models() {
		$text = function ( $hint ) {
			return '<!-- wp:paragraph {"placeholder":"' . $hint . '"} --><p></p><!-- /wp:paragraph -->';
		};
		$head = function ( $hint ) {
			return '<!-- wp:heading {"placeholder":"' . $hint . '"} --><h2 class="wp-block-heading"></h2><!-- /wp:heading -->';
		};
		$call = '<!-- wp:shortcode -->[nresto_section nom="contact"]<!-- /wp:shortcode -->';
		return array(
			'vide'         => array( 'Page vide', '' ),
			'presentation' => array( 'Texte et photo', $text( 'Présentez le sujet en deux ou trois phrases.' ) . '<!-- wp:image {"align":"wide"} --><figure class="wp-block-image alignwide"><img alt=""/></figure><!-- /wp:image -->' . $head( 'Titre de la partie' ) . $text( 'Votre texte' ) . $call ),
			'videos'       => array( 'Vidéos', $text( 'Dites ce que montrent ces vidéos.' ) . '<!-- wp:video --><figure class="wp-block-video"></figure><!-- /wp:video -->' . $text( 'Pour une vidéo YouTube, collez son lien sur une ligne vide.' ) ),
			'contact'      => array( 'Contact', $text( 'Indiquez comment vous joindre et vos horaires.' ) . $call ),
			'questions'    => array( 'Questions fréquentes', '<!-- wp:shortcode -->[nresto_section nom="questions"]<!-- /wp:shortcode -->' ),
		);
	}

	private static function do_page_new() {
		$title = self::post( 'title' );
		if ( '' === $title ) {
			return array( 'titre' );
		}
		$models = self::models();
		$model  = self::post( 'model' );
		$id     = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'draft',
				'post_title'     => wp_slash( $title ),
				'post_content'   => wp_slash( isset( $models[ $model ] ) ? $models[ $model ][1] : '' ),
				'comment_status' => 'closed',
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return array( 'erreur' );
		}
		wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
		exit;
	}

	private static function do_page() {
		$id   = (int) self::post( 'id' );
		$page = $id ? get_post( $id ) : null;
		if ( ! $page || 'page' !== $page->post_type || ! current_user_can( 'edit_post', $id ) ) {
			return array( 'erreur' );
		}
		switch ( self::post( 'do' ) ) {
			case 'publish':
				wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
				return array( 'publie' );
			case 'draft':
				self::remove_from_menu( $id );
				wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
				return array( 'brouillon' );
			case 'trash':
				self::remove_from_menu( $id );
				wp_trash_post( $id );
				return array( 'corbeille' );
			case 'menu_add':
				$menu = self::menu_of( self::main_location(), true );
				if ( ! $menu ) {
					return array( 'erreur' );
				}
				if ( ! in_array( $id, self::pages_in_menu(), true ) ) {
					self::save_item( $menu, 0, array( 'page' => $id, 'position' => count( wp_get_nav_menu_items( $menu ) ) + 1 ) );
				}
				return array( 'au_menu' );
			case 'menu_remove':
				self::remove_from_menu( $id );
				return array( 'hors_menu' );
		}
		return array( 'erreur' );
	}

	/** Page Actualités : WordPress y affiche les articles, l'accueil garde ses sections. */
	private static function do_blog() {
		if ( get_option( 'page_for_posts' ) ) {
			return array( 'erreur' );
		}
		if ( 'page' !== get_option( 'show_on_front' ) || ! get_option( 'page_on_front' ) ) {
			$home = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Accueil', 'comment_status' => 'closed' ) );
			if ( ! $home ) {
				return array( 'erreur' );
			}
			update_option( 'page_on_front', $home );
			update_option( 'show_on_front', 'page' );
		}
		update_option( 'page_for_posts', wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Actualités', 'comment_status' => 'closed' ) ) );
		return array( 'actualites' );
	}

	/* ---------- Menu ---------- */

	/** Emplacement du menu principal : le premier déclaré par le thème. Chaîne vide si le thème n'en a pas. */
	public static function main_location() {
		$all = get_registered_nav_menus();
		return $all ? (string) key( $all ) : '';
	}

	/** Numéro du menu affiché à cet emplacement. $create : le créer avec les liens que le site montre déjà. */
	public static function menu_of( $location, $create = false ) {
		$places = get_nav_menu_locations();
		if ( ! empty( $places[ $location ] ) && wp_get_nav_menu_object( $places[ $location ] ) ) {
			return (int) $places[ $location ];
		}
		$all = get_registered_nav_menus();
		if ( ! $create || ! isset( $all[ $location ] ) ) {
			return 0;
		}
		$name = $all[ $location ];
		$i    = 2;
		while ( wp_get_nav_menu_object( $name ) ) {
			$name = $all[ $location ] . ' ' . $i++;
		}
		$menu = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu ) ) {
			return 0;
		}
		$position = 0;
		foreach ( self::default_links() as $link ) {
			self::save_item( $menu, 0, $link + array( 'position' => ++$position ) );
		}
		$places              = is_array( $places ) ? $places : array();
		$places[ $location ] = $menu;
		set_theme_mod( 'nav_menu_locations', $places );
		return (int) $menu;
	}

	/** Liens montrés par le thème tant qu'aucun menu n'existe. */
	public static function default_links() {
		$out = array();
		foreach ( (array) apply_filters( 'nresto_default_menu', array() ) as $url => $label ) {
			$out[] = array( 'label' => $label, 'url' => $url );
		}
		return $out;
	}

	private static function save_item( $menu, $item_id, $link ) {
		$data = array( 'menu-item-status' => 'publish', 'menu-item-position' => $link['position'] );
		if ( ! empty( $link['page'] ) ) {
			$data += array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $link['page'], 'menu-item-title' => isset( $link['label'] ) ? $link['label'] : '' );
		} else {
			$data += array( 'menu-item-type' => 'custom', 'menu-item-url' => $link['url'], 'menu-item-title' => $link['label'] );
		}
		return wp_update_nav_menu_item( $menu, $item_id, $data );
	}

	/** Pages présentes dans le menu principal. */
	public static function pages_in_menu() {
		$menu = self::menu_of( self::main_location() );
		$out  = array();
		foreach ( $menu ? (array) wp_get_nav_menu_items( $menu ) : array() as $item ) {
			if ( 'page' === $item->object ) {
				$out[] = (int) $item->object_id;
			}
		}
		return $out;
	}

	private static function remove_from_menu( $page_id ) {
		$menu = self::menu_of( self::main_location() );
		foreach ( $menu ? (array) wp_get_nav_menu_items( $menu ) : array() as $item ) {
			if ( 'page' === $item->object && (int) $item->object_id === $page_id ) {
				wp_delete_post( $item->ID, true );
			}
		}
	}

	private static function do_menu() {
		$location = sanitize_key( self::post( 'location' ) );
		$all      = get_registered_nav_menus();
		if ( ! isset( $all[ $location ] ) ) {
			return array( 'erreur' );
		}
		$menu    = self::menu_of( $location, true );
		if ( ! $menu ) {
			return array( 'erreur' );
		}
		$items = array();
		foreach ( (array) wp_get_nav_menu_items( $menu, array( 'post_status' => 'any' ) ) as $item ) {
			$items[ $item->ID ] = $item;
		}
		$rows = isset( $_POST['rows'] ) && is_array( $_POST['rows'] ) ? wp_unslash( $_POST['rows'] ) : array(); // phpcs:ignore WordPress.Security -- chaque valeur est nettoyée ci-dessous.
		$keep = array();
		$at   = 0;
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$id    = isset( $row['id'] ) ? (int) $row['id'] : 0;
			$label = isset( $row['label'] ) && is_string( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
			$url   = isset( $row['url'] ) && is_string( $row['url'] ) ? NResto_Site::clean( 'url', $row['url'] ) : '';
			$page  = isset( $row['page'] ) ? (int) $row['page'] : 0;
			if ( $id && isset( $items[ $id ] ) ) {
				$item = $items[ $id ];
				$data = array(
					'menu-item-type'        => $item->type,
					'menu-item-object'      => $item->object,
					'menu-item-object-id'   => $item->object_id,
					'menu-item-parent-id'   => isset( $keep[ (int) $item->menu_item_parent ] ) ? $item->menu_item_parent : 0,
					'menu-item-title'       => wp_slash( '' !== $label ? $label : $item->title ),
					'menu-item-url'         => 'custom' === $item->type && '' !== $url ? $url : $item->url,
					'menu-item-target'      => $item->target,
					'menu-item-classes'     => implode( ' ', (array) $item->classes ),
					'menu-item-description' => wp_slash( $item->description ),
					'menu-item-attr-title'  => wp_slash( $item->attr_title ),
					'menu-item-xfn'         => $item->xfn,
					'menu-item-position'    => ++$at,
					'menu-item-status'      => 'publish',
				);
				wp_update_nav_menu_item( $menu, $id, $data );
				$keep[ $id ] = true;
			} elseif ( $page && 'page' === get_post_type( $page ) ) {
				$keep[ self::save_item( $menu, 0, array( 'page' => $page, 'label' => wp_slash( $label ), 'position' => ++$at ) ) ] = true;
			} elseif ( '' !== $label && '' !== $url ) {
				$keep[ self::save_item( $menu, 0, array( 'url' => $url, 'label' => wp_slash( $label ), 'position' => ++$at ) ) ] = true;
			}
		}
		foreach ( array_diff_key( $items, $keep ) as $id => $item ) {
			wp_delete_post( $id, true );
		}
		return array( 'menu', array( 'ou' => $location ) );
	}

	/* ---------- Réglages ---------- */

	private static function do_settings() {
		$name = self::post( 'blogname' );
		if ( '' !== $name ) {
			update_option( 'blogname', $name );
		}
		update_option( 'blogdescription', self::post( 'blogdescription' ) );
		update_option( 'site_icon', self::image_id( 'site_icon' ) );
		if ( current_theme_supports( 'custom-logo' ) ) {
			$logo = self::image_id( 'custom_logo' );
			$logo ? set_theme_mod( 'custom_logo', $logo ) : remove_theme_mod( 'custom_logo' );
		}
		foreach ( NResto_Site::SETTINGS as $section ) {
			$values = isset( $_POST[ $section ] ) && is_array( $_POST[ $section ] ) ? wp_unslash( $_POST[ $section ] ) : array(); // phpcs:ignore WordPress.Security -- nettoyé par NResto_Site::save().
			NResto_Site::save( $section, $values );
		}
		return array( 'enregistre' );
	}

	private static function image_id( $name ) {
		$id = absint( self::post( $name ) );
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	/* ---------- Affichage ---------- */

	public static function page() {
		$screen = self::screen();
		echo '<div class="wrap nresto-site">';
		require NRESTO_PATH . 'templates/admin-site-' . str_replace( 'nresto-', '', $screen ) . '.php';
		echo '</div>';
	}

	public static function notice() {
		$code = isset( $_GET['fait'] ) ? sanitize_key( $_GET['fait'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( self::MESSAGES[ $code ] ) ) {
			echo '<div class="notice is-dismissible notice-' . ( in_array( $code, self::ERRORS, true ) ? 'error' : 'success' ) . '"><p>' . esc_html( self::MESSAGES[ $code ] ) . '</p></div>';
		}
	}

	/** Un champ de formulaire avec son étiquette et son aide. */
	public static function field( $name, $field, $value, $args = array() ) {
		$args  = array_merge( array( 'label' => isset( NResto_Customizer::LABELS[ $field ] ) ? NResto_Customizer::LABELS[ $field ] : $field, 'help' => isset( NResto_Customizer::HELP[ $field ] ) ? NResto_Customizer::HELP[ $field ] : '', 'kind' => '' ), $args );
		$id    = 'nr-' . preg_replace( '/[^a-z0-9_-]+/', '-', $name );
		$help  = $args['help'] ? ' aria-describedby="' . esc_attr( $id ) . '-aide"' : '';
		$image = 'image' === $args['kind'] || 0 === strpos( $field, 'image' ) || 0 === strpos( $field, 'screen' ) || 'signature_image' === $field;
		echo '<div class="nrs-field">';
		echo $image || 'points' === $field ? '<span class="nrs-label">' . esc_html( $args['label'] ) . '</span>' : '<label class="nrs-label" for="' . esc_attr( $id ) . '">' . esc_html( $args['label'] ) . '</label>';
		if ( $image ) {
			self::image_picker( $name, (int) $value );
		} elseif ( 'points' === $field ) {
			self::points_editor( $name, NResto_Site::points( $value ) );
		} elseif ( 'video' === $field ) {
			echo '<div class="nrs-pick"><input type="text" inputmode="url" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( NResto_Video::url( $value ) ) . '" placeholder="https://"' . $help . '><button type="button" class="button" data-pick="video">Choisir un fichier</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $help est échappé ci-dessus.
		} elseif ( 'table' === $field || NResto_Site::choices( $field ) ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $help . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( 'table' === $field ? NResto_Customizer::tables() : NResto_Site::choices( $field ) as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '"' . selected( (string) $key, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} elseif ( in_array( $field, array( 'text', 'message', 'description', 'address', 'title' ), true ) ) {
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . ( in_array( $field, array( 'title', 'address' ), true ) ? 2 : 4 ) . '"' . $help . '>' . esc_textarea( $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			$type = 'email' === $field ? 'email' : ( in_array( $field, array( 'phone', 'whatsapp' ), true ) ? 'tel' : 'text' );
			echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $help . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $args['help'] && 'points' !== $field ) {
			echo '<p class="nrs-help" id="' . esc_attr( $id ) . '-aide">' . esc_html( $args['help'] ) . '</p>';
		}
		echo '</div>';
	}

	/** Choix d'une image dans la médiathèque. */
	public static function image_picker( $name, $id ) {
		$src = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		echo '<div class="nrs-image' . ( $src ? ' has-image' : '' ) . '"><input type="hidden" name="' . esc_attr( $name ) . '" value="' . ( $src ? (int) $id : 0 ) . '">';
		echo '<img src="' . esc_url( $src ) . '" alt="">';
		echo '<button type="button" class="button" data-pick="image">' . ( $src ? 'Changer l’image' : 'Choisir une image' ) . '</button> <button type="button" class="button-link nrs-clear" data-clear>Retirer</button></div>';
	}

	private static function points_editor( $name, $points ) {
		echo '<div class="nrs-points" data-rows><div data-list>';
		foreach ( $points as $i => $point ) {
			self::point_row( $name, $i, $point );
		}
		echo '</div><template>';
		self::point_row( $name, '__i__', array( 'title' => '', 'text' => '' ) );
		echo '</template><button type="button" class="button" data-add>Ajouter un point</button></div>';
	}

	private static function point_row( $name, $i, $point ) {
		$base = $name . '[' . $i . ']';
		echo '<div class="nrs-point" data-row><div class="nrs-point-fields">';
		echo '<label><span class="screen-reader-text">Titre du point</span><input type="text" name="' . esc_attr( $base ) . '[title]" value="' . esc_attr( $point['title'] ) . '" placeholder="Titre"></label>';
		echo '<label><span class="screen-reader-text">Texte du point</span><textarea name="' . esc_attr( $base ) . '[text]" rows="2" placeholder="Texte">' . esc_textarea( $point['text'] ) . '</textarea></label></div>';
		self::row_tools();
		echo '</div>';
	}

	/** Boutons Monter, Descendre et Supprimer d'une ligne. */
	public static function row_tools( $remove = true ) {
		echo '<span class="nrs-tools"><button type="button" class="nrs-tool" data-up aria-label="Monter" title="Monter"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button><button type="button" class="nrs-tool" data-down aria-label="Descendre" title="Descendre"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>';
		if ( $remove ) {
			echo '<button type="button" class="nrs-tool is-remove" data-remove aria-label="Supprimer" title="Supprimer"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>';
		}
		echo '</span>';
	}
}
