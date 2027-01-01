<?php
/**
 * Contenu du site public : textes de l'accueil, contact, table de démonstration.
 *
 * Les textes sont enregistrés ici et non dans le thème : ils restent si vous changez de thème.
 * Le thème fournit la mise en page (dossier nasir-resto/sections/). Sans lui, chaque section
 * s'affiche simplement avec templates/section.php.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Site {

	const OPTION = 'nresto_site';

	/** Ordre des sections, sections masquées et sections ajoutées : array( order, hidden, custom ). */
	const PLAN = 'nresto_site_plan';

	/** Réglages sans affichage sur la page d'accueil. */
	const SETTINGS = array( 'coordonnees', 'partage' );

	/** Valeurs envoyées par l'écran de modification pour l'aperçu, jamais enregistrées. */
	private static $preview = array( 'section' => '', 'values' => array() );

	public static function init() {
		add_shortcode( 'nresto_section', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_scripts' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'start_preview' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'share_tags' ), 3 );
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'hide_dead_links' ) );
	}

	/** Le générateur de QR code, à charger par le thème quand il affiche une table de démonstration. */
	public static function register_scripts() {
		wp_register_script( 'nresto-qrcode', NRESTO_URL . 'assets/js/vendor-qrcode.js', array(), NRESTO_VERSION, true );
		NResto_Video::register();
	}

	/**
	 * Sections de l'accueil, dans l'ordre d'affichage, avec leurs textes de départ.
	 *
	 * points : une ligne par élément, « Titre | Texte ».
	 */
	public static function sections() {
		$all = array(
			'accueil'    => array(
				'label'  => 'Accueil',
				'title'  => 'Vos clients commandent depuis leur table',
				'text'   => 'Ils scannent le QR code, choisissent leurs plats et suivent leur commande jusqu’au service. Vous recevez tout sur un seul écran.',
				'button' => 'Demander une démonstration',
				'image'  => 0,
				'screen' => 0,
			),
			'video'      => array(
				'label' => 'La vidéo',
				'title' => 'TerangaScan en vidéo',
				'text'  => '',
				'video' => '',
				'image' => 0,
			),
			'client'     => array(
				'label'  => 'Le téléphone du client',
				'title'  => 'Tout se passe sur le téléphone du client',
				'text'   => 'Le menu s’ouvre dans le navigateur. Il n’y a pas d’application à installer.',
				'points' => "Il choisit en photo | Il voit vos plats, vos prix et ceux que vous conseillez. Il peut aussi chercher un plat par son nom.\nIl précise | « Sans piment », « bien cuit » : la cuisine lit sa demande sous le nom du plat.\nIl suit sa commande | Reçue, en cuisine, prête, servie. Son écran change de couleur à chaque étape.\nIl paie | Par mobile money ou en espèces, tout de suite ou à la fin du repas.",
				'screen_1' => 0,
				'screen_2' => 0,
				'screen_3' => 0,
				'screen_4' => 0,
			),
			'simulateur' => array(
				'label' => 'Le simulateur',
				'title' => 'Faites avancer une commande',
				'text'  => 'Vous êtes au comptoir. Appuyez sur le bouton du ticket et regardez le téléphone du client.',
			),
			'gerant'     => array(
				'label'  => 'L’écran du restaurant',
				'title'  => 'Le restaurant voit toutes ses tables sur un écran',
				'text'   => 'Une tablette au comptoir suffit.',
				'points' => "Une sonnerie à chaque commande | La table, les plats et les précisions du client s’affichent aussitôt.\nUn bouton par étape | Envoyer en cuisine, commande prête, servie à table. Le client le voit en même temps.\nLe temps d’attente sur chaque ticket | Il passe au rouge quand une table attend trop longtemps.",
				'image'  => 0,
				'video'  => '',
			),
			'cuisine'    => array(
				'label' => 'L’écran de la cuisine',
				'title' => 'La cuisine sait quoi préparer d’abord',
				'text'  => 'Sur un second écran, la commande la plus ancienne passe en premier. Les plats sont écrits en grand, avec les précisions du client.',
				'image' => 0,
				'video' => '',
			),
			'carte'      => array(
				'label' => 'Le menu et les prix',
				'title' => 'Un prix change, le menu est à jour tout de suite',
				'text'  => 'Le gérant modifie lui-même ses plats, ses prix et ses photos. Quand un plat est fini, il le marque « Épuisé » et personne ne peut plus le commander.',
				'image' => 0,
				'video' => '',
			),
			'tables'     => array(
				'label' => 'Les cartes QR à imprimer',
				'title' => 'Imprimez une carte par table',
				'text'  => 'Les cartes sont aux couleurs du restaurant, quatre par feuille A4. Vous pouvez changer le menu et les prix sans les réimprimer.',
				'image' => 0,
				'video' => '',
			),
			'paiement'   => array(
				'label'  => 'Le paiement',
				'title'  => 'Chaque restaurant encaisse sur son propre compte',
				'text'   => 'Le client paie depuis la page où il suit sa commande. Le restaurant choisit les moyens qu’il accepte.',
				'points' => "Sur le numéro du restaurant | Wave, Orange Money et Mixx by Yas. Le client paie, le gérant vérifie et confirme. Aucun compte à ouvrir.\nAvec confirmation automatique | Avec un compte Wave Business ou PayTech, la commande passe à « payée » sans intervention.\nEn espèces | Le client prévient depuis son téléphone et un serveur vient encaisser.",
			),
			'caisse'     => array(
				'label' => 'La caisse du jour',
				'title' => 'La caisse du jour se remplit toute seule',
				'text'  => 'Le gérant voit le total encaissé par moyen de paiement, les heures les plus chargées et les plats les plus commandés.',
				'image' => 0,
				'video' => '',
			),
			'essai'      => array(
				'label'  => 'La table de démonstration',
				'title'  => 'Essayez comme un client à table',
				'text'   => 'Scannez ce code avec votre téléphone, ou ouvrez le menu avec le bouton. Vous pouvez passer une commande de démonstration.',
				'button' => 'Ouvrir le menu de démonstration',
				'table'  => 0,
			),
			'questions'  => array(
				'label'  => 'Les questions fréquentes',
				'title'  => 'Questions fréquentes',
				'points' => "Faut-il installer une application ? | Non. Le client scanne le QR code avec son appareil photo et le menu s’ouvre. Le restaurant utilise une page web, sur une tablette, un téléphone ou un ordinateur.\nFaut-il une connexion internet ? | Oui, pour le restaurant comme pour le client : le réseau mobile ou le Wi-Fi du restaurant. Vos serveurs peuvent toujours prendre une commande comme d’habitude.\nQui peut changer le menu et les prix ? | Le gérant, depuis son espace, quand il veut. Il n’a besoin de personne.\nPeut-on arrêter les commandes un moment ? | Oui. Un bouton ferme les commandes. Le menu reste visible et un message prévient les clients.\nQue se passe-t-il si un client garde l’adresse du QR code ? | Le gérant change le code de la table et imprime une nouvelle carte. L’ancien code ne marche plus.",
			),
			'contact'    => array(
				'label'  => 'La demande de démonstration',
				'title'  => 'Demandez une démonstration',
				'text'   => 'Écrivez-nous sur WhatsApp avec le nom de votre restaurant et le nombre de tables.',
				'button' => 'Écrire sur WhatsApp',
			),
			'coordonnees' => array(
				'label'    => 'Vos coordonnées',
				'whatsapp' => '+221 77 592 43 33',
				'phone'    => '+221 77 592 43 33',
				'email'    => 'partners@nasirconsulting.com',
				'address'  => '',
				'message'  => 'Bonjour, je souhaite une démonstration de TerangaScan pour mon restaurant.',
				'facebook'  => '',
				'instagram' => '',
				'tiktok'    => '',
				'youtube'   => '',
				'linkedin'  => '',
				'signature' => 'Une application de',
				'signature_image' => 0,
			),
			'partage'     => array(
				'label'       => 'Google et partages',
				'description' => '',
				'image'       => 0,
			),
		);
		foreach ( self::plan()['custom'] as $name => $label ) {
			$all[ $name ] = array( 'label' => $label ) + self::custom_fields();
		}
		return $all;
	}

	/** Champs d'une section ajoutée par l'administrateur. */
	public static function custom_fields() {
		return array( 'title' => '', 'text' => '', 'button' => '', 'url' => '', 'image' => 0, 'video' => '', 'place' => 'droite', 'background' => 'blanc' );
	}

	/** Choix proposés pour un champ à liste. */
	public static function choices( $field ) {
		$all = array(
			'place'      => array( 'droite' => 'À droite du texte', 'gauche' => 'À gauche du texte', 'dessous' => 'Sous le texte, en grand' ),
			'background' => array( 'blanc' => 'Blanc', 'clair' => 'Gris clair', 'bleu' => 'Bleu', 'nuit' => 'Nuit' ),
		);
		return isset( $all[ $field ] ) ? $all[ $field ] : array();
	}

	public static function plan() {
		$plan = get_option( self::PLAN, array() );
		return array_merge( array( 'order' => array(), 'hidden' => array(), 'custom' => array() ), is_array( $plan ) ? $plan : array() );
	}

	/** Toutes les sections de l'accueil dans l'ordre choisi, y compris les sections masquées. */
	public static function ordered() {
		$names = array_values( array_diff( array_keys( self::sections() ), self::SETTINGS ) );
		$plan  = self::plan();
		$order = array_values( array_intersect( $plan['order'], $names ) );
		foreach ( $names as $i => $name ) {
			if ( in_array( $name, $order, true ) ) {
				continue;
			}
			// Une section absente de l'ordre enregistré prend place après sa voisine d'origine, une section ajoutée avant le contact.
			$at = array_search( isset( $plan['custom'][ $name ] ) ? 'contact' : ( $i ? $names[ $i - 1 ] : '' ), $order, true );
			$at = isset( $plan['custom'][ $name ] ) ? ( false === $at ? count( $order ) : $at ) : ( false === $at ? 0 : $at + 1 );
			array_splice( $order, $at, 0, array( $name ) );
		}
		return $order;
	}

	/** Sections à afficher sur l'accueil, dans l'ordre. */
	public static function home() {
		$out = array();
		foreach ( self::ordered() as $name ) {
			if ( '' === self::why_hidden( $name ) || $name === self::$preview['section'] ) {
				$out[] = $name;
			}
		}
		return $out;
	}

	/** Raison pour laquelle une section ne s'affiche pas, ou chaîne vide. */
	public static function why_hidden( $name ) {
		if ( in_array( $name, self::plan()['hidden'], true ) ) {
			return 'Masquée';
		}
		if ( '' === trim( (string) self::get( $name, 'title' ) ) ) {
			return 'Masquée : le titre est vide';
		}
		if ( 'video' === $name && ! NResto_Video::parse( self::get( 'video', 'video' ) ) ) {
			return 'Masquée : aucune vidéo choisie';
		}
		if ( 'essai' === $name && ! self::demo() ) {
			return 'Masquée : aucune table choisie';
		}
		return '';
	}

	/** Nettoie une valeur reçue selon le champ. */
	public static function clean( $field, $value ) {
		if ( is_array( $value ) ) {
			return '';
		}
		if ( 0 === strpos( $field, 'image' ) || 0 === strpos( $field, 'screen' ) || in_array( $field, array( 'table', 'signature_image' ), true ) ) {
			return absint( $value );
		}
		if ( 'email' === $field ) {
			return sanitize_email( $value );
		}
		if ( 'video' === $field ) {
			return NResto_Video::clean( $value );
		}
		if ( 'url' === $field ) {
			$value = trim( $value );
			return preg_match( '/^[#\/]/', $value ) ? sanitize_text_field( $value ) : esc_url_raw( $value, array( 'http', 'https', 'mailto', 'tel' ) );
		}
		if ( in_array( $field, array( 'facebook', 'instagram', 'tiktok', 'youtube', 'linkedin' ), true ) ) {
			return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
		}
		$choices = self::choices( $field );
		if ( $choices ) {
			return isset( $choices[ $value ] ) ? $value : key( $choices );
		}
		return sanitize_textarea_field( $value );
	}

	/** Enregistre une section. Un champ identique au texte de départ n'est pas stocké. */
	public static function save( $section, $values ) {
		$all = self::sections();
		if ( ! isset( $all[ $section ] ) ) {
			return;
		}
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		foreach ( $values as $field => $value ) {
			if ( 'label' === $field || ! isset( $all[ $section ][ $field ] ) ) {
				continue;
			}
			$value = self::clean( $field, $value );
			if ( $value === $all[ $section ][ $field ] ) {
				unset( $saved[ $section ][ $field ] );
			} else {
				$saved[ $section ][ $field ] = $value;
			}
		}
		update_option( self::OPTION, $saved );
	}

	/** Aperçu demandé par l'écran de modification : seul un administrateur peut l'ouvrir. */
	public static function start_preview() {
		// phpcs:disable WordPress.Security.NonceVerification -- vérifié juste après.
		if ( ! isset( $_REQUEST['nresto_apercu'], $_REQUEST['_wpnonce'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'nresto_site' ) ) {
			return;
		}
		$name = sanitize_key( $_REQUEST['nresto_apercu'] );
		$all  = self::sections();
		if ( ! isset( $all[ $name ] ) ) {
			return;
		}
		self::$preview['section'] = $name;
		foreach ( self::posted() as $field => $value ) {
			if ( isset( $all[ $name ][ $field ] ) ) {
				self::$preview['values'][ $field ] = self::clean( $field, $value );
			}
		}
		// phpcs:enable
		add_filter( 'show_admin_bar', '__return_false' );
		nocache_headers();
	}

	/** Champs envoyés par l'écran de modification. Les points arrivent ligne par ligne. */
	public static function posted() {
		$values = isset( $_POST['f'] ) && is_array( $_POST['f'] ) ? wp_unslash( $_POST['f'] ) : array(); // phpcs:ignore WordPress.Security -- jeton vérifié par l'appelant, valeurs nettoyées par clean().
		if ( isset( $values['points'] ) && is_array( $values['points'] ) ) {
			$lines = array();
			foreach ( $values['points'] as $point ) {
				$title = isset( $point['title'] ) && is_string( $point['title'] ) ? trim( preg_replace( '/[\s|]+/u', ' ', $point['title'] ) ) : '';
				$text  = isset( $point['text'] ) && is_string( $point['text'] ) ? trim( preg_replace( '/\s+/u', ' ', $point['text'] ) ) : '';
				if ( '' !== $title ) {
					$lines[] = $title . ( '' !== $text ? ' | ' . $text : '' );
				}
			}
			$values['points'] = implode( "\n", $lines );
		}
		return $values;
	}

	/** Description et image montrées par Google, WhatsApp et Facebook. Une extension de référencement garde la main. */
	public static function share_tags() {
		if ( ! is_front_page() || defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
			return;
		}
		$text  = trim( preg_replace( '/\s+/u', ' ', (string) self::get( 'partage', 'description' ) ) );
		$image = (int) self::get( 'partage', 'image' );
		$image = $image ? wp_get_attachment_image_src( $image, 'large' ) : false;
		if ( '' !== $text ) {
			echo '<meta name="description" content="' . esc_attr( $text ) . '">' . "\n";
		}
		if ( '' === $text && ! $image ) {
			return;
		}
		$tags = array( 'og:type' => 'website', 'og:title' => get_bloginfo( 'name' ), 'og:url' => home_url( '/' ), 'og:description' => $text, 'og:image' => $image ? $image[0] : '' );
		foreach ( array_filter( $tags ) as $name => $content ) {
			echo '<meta property="' . esc_attr( $name ) . '" content="' . esc_attr( $content ) . '">' . "\n";
		}
	}

	/** Un lien de menu vers une section masquée ne s'affiche pas. */
	public static function hide_dead_links( $items ) {
		$home  = untrailingslashit( home_url() );
		$known = self::ordered();
		$shown = null;
		foreach ( $items as $i => $item ) {
			$parts = explode( '#', $item->url, 2 );
			if ( 'custom' !== $item->type || empty( $parts[1] ) || ! in_array( $parts[1], $known, true ) || ! in_array( untrailingslashit( $parts[0] ), array( '', $home ), true ) ) {
				continue;
			}
			$shown = null === $shown ? self::home() : $shown;
			if ( ! in_array( $parts[1], $shown, true ) ) {
				unset( $items[ $i ] );
			}
		}
		return $items;
	}

	/** Valeur d'un champ : celle enregistrée, sinon celle de départ. Un champ vidé reste vide. */
	public static function get( $section, $field ) {
		if ( $section === self::$preview['section'] && isset( self::$preview['values'][ $field ] ) ) {
			return self::$preview['values'][ $field ];
		}
		$saved = get_option( self::OPTION, array() );
		if ( isset( $saved[ $section ][ $field ] ) ) {
			return $saved[ $section ][ $field ];
		}
		$all = self::sections();
		return isset( $all[ $section ][ $field ] ) ? $all[ $section ][ $field ] : '';
	}

	/** Transforme les lignes « Titre | Texte » en liste. */
	public static function points( $text ) {
		if ( is_array( $text ) ) {
			return $text;
		}
		$out = array();
		foreach ( preg_split( '/\R/u', (string) $text ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( '' !== $parts[0] ) {
				$out[] = array( 'title' => $parts[0], 'text' => isset( $parts[1] ) ? $parts[1] : '' );
			}
		}
		return $out;
	}

	/** Espace insécable avant « ? ! : ; » : le signe ne passe jamais seul à la ligne. */
	private static function spacing( &$value ) {
		if ( is_string( $value ) ) {
			$value = preg_replace( array( '/ (?=[?!:;»%])/u', '/« /u' ), array( "\u{00A0}", "«\u{00A0}" ), $value );
		}
	}

	/** Lien WhatsApp avec le message prérempli, ou chaîne vide si aucun numéro n'est renseigné. */
	public static function whatsapp_url() {
		$number = preg_replace( '/\D/', '', self::get( 'coordonnees', 'whatsapp' ) );
		if ( '' === $number ) {
			return '';
		}
		if ( 9 === strlen( $number ) ) {
			$number = '221' . $number;
		}
		$message = self::get( 'coordonnees', 'message' );
		return 'https://wa.me/' . $number . ( '' !== $message ? '?text=' . rawurlencode( $message ) : '' );
	}

	/** Table de démonstration choisie, ou null si elle n'est pas définie ou plus utilisable. */
	public static function demo() {
		global $wpdb;
		$id    = (int) self::get( 'essai', 'table' );
		$table = $id ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'tables' ) . ' WHERE id = %d', $id ) ) : null; // phpcs:ignore
		$resto = $table ? NResto_Restaurants::get( $table->restaurant_id ) : null;
		if ( ! $resto || 'active' !== $resto->status ) {
			return null;
		}
		return array( 'url' => NResto_Router::url( 'table', $table->token ), 'table' => $table->name, 'restaurant' => $resto->name );
	}

	/**
	 * Affiche une section.
	 *
	 * @param string $name Nom de la section.
	 * @param array  $args Valeurs qui remplacent celles du site (widget Elementor, shortcode).
	 */
	public static function section( $name, $args = array() ) {
		$all = self::sections();
		if ( in_array( $name, self::SETTINGS, true ) || ! isset( $all[ $name ] ) ) {
			return;
		}
		$s = array( 'name' => $name );
		foreach ( array_keys( $all[ $name ] ) as $field ) {
			$s[ $field ] = isset( $args[ $field ] ) ? $args[ $field ] : self::get( $name, $field );
		}
		if ( '' === trim( (string) $s['title'] ) ) {
			return; // Un titre vide masque la section.
		}
		$s['points'] = self::points( isset( $s['points'] ) ? $s['points'] : '' );
		array_walk_recursive( $s, array( __CLASS__, 'spacing' ) );
		$s = array_merge( array( 'text' => '', 'button' => '', 'image' => 0, 'video' => '', 'demo' => null, 'link' => '' ), $s );
		if ( 'video' === $name && ! NResto_Video::parse( $s['video'] ) ) {
			if ( current_user_can( 'manage_options' ) && ( $args || $name === self::$preview['section'] ) ) {
				echo '<p id="video" style="padding:2rem;text-align:center">Choisissez une vidéo pour afficher cette section.</p>';
			}
			return;
		}
		$template = $name;
		if ( isset( self::plan()['custom'][ $name ] ) ) {
			$template  = 'libre';
			$s['link'] = $s['url'];
		}
		if ( 'essai' === $name ) {
			$s['demo'] = self::demo();
			if ( ! $s['demo'] ) {
				if ( current_user_can( 'manage_options' ) && ( $args || $name === self::$preview['section'] ) ) {
					echo '<p id="essai" style="padding:2rem;text-align:center">Choisissez une table de démonstration dans TerangaScan &gt; Page d’accueil.</p>';
				}
				return;
			}
			$s['link'] = $s['demo']['url'];
		} elseif ( in_array( $name, array( 'accueil', 'contact' ), true ) ) {
			$s['link'] = self::whatsapp_url();
		}
		if ( ! NResto_View::render( 'sections/' . $template, array( 's' => $s ) ) ) {
			NResto_View::render( 'section', array( 's' => $s ) );
		}
	}

	/** [nresto_section nom="paiement"], avec titre="…" et texte="…" facultatifs. */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'nom' => '', 'titre' => null, 'texte' => null ), $atts, 'nresto_section' );
		$args = array_filter( array( 'title' => $atts['titre'], 'text' => $atts['texte'] ), 'is_string' );
		ob_start();
		self::section( sanitize_key( $atts['nom'] ), $args );
		return ob_get_clean();
	}
}
