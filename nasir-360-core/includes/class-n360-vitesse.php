<?php
/**
 * Vitesse : des pages prêtes à l'avance, et des fichiers gardés par le navigateur.
 *
 * La première visite d'une page en garde une copie, styles compris. Les visites suivantes reçoivent
 * cette copie sans démarrer WordPress. Toute modification du site efface les copies, puis les prépare à nouveau.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Vitesse {

	/** Une copie vit une semaine au plus. */
	const DUREE = WEEK_IN_SECONDS;

	const ETAT   = 'n360_vitesse';
	const MARQUE = 'Nasir 360';

	/** Paramètres ajoutés par les réseaux sociaux et les publicités : la page reste la même. */
	const SUIVI = 'utm_[a-z_]+|fbclid|gclid|gbraid|wbraid|msclkid|ttclid|igshid|mc_cid|mc_eid|_gl';

	/** Visiteurs reconnus : ils reçoivent toujours la page du moment. */
	const TEMOINS = 'wordpress_logged_in_|wp-postpass_|comment_author_';

	/** @var bool Les copies seront effacées à la fin de cette requête. */
	private static $vider = false;

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'commencer' ), PHP_INT_MAX );
		add_action( 'shutdown', array( __CLASS__, 'fin' ) );
		add_action( 'n360_prechauffer', array( __CLASS__, 'prechauffer' ) );

		// Tout ce qui change ce que voit un visiteur.
		add_action( 'transition_post_status', array( __CLASS__, 'contenu' ), 10, 3 );
		foreach ( array( 'edit_attachment', 'delete_attachment', 'wp_update_nav_menu', 'customize_save_after', 'switch_theme', 'activated_plugin', 'deactivated_plugin', 'upgrader_process_complete', 'wp_set_comment_status', 'created_term', 'edited_term', 'delete_term', 'permalink_structure_changed', 'n360_tarifs_enregistres', 'n360_installe', 'elementor/core/files/clear_cache' ) as $a ) {
			add_action( $a, array( __CLASS__, 'noter' ), 10, 0 );
		}
		foreach ( array( 'added_option', 'updated_option', 'deleted_option' ) as $a ) {
			add_action( $a, array( __CLASS__, 'option' ) );
		}
		add_action( 'comment_post', array( __CLASS__, 'commentaire' ), 10, 2 );

		add_action( 'admin_init', array( __CLASS__, 'ecran' ), 1 );
		add_action( 'admin_init', array( __CLASS__, 'veiller' ), 20 );
		add_action( 'admin_post_n360_vitesse', array( __CLASS__, 'agir' ) );
		add_action( 'wp_ajax_n360_vitesse', array( __CLASS__, 'ajax' ) );
	}

	/* ---------------------------------------------------------------- Où et quand */

	/**
	 * Dossier des copies.
	 *
	 * @return string
	 */
	private static function dossier() {
		return WP_CONTENT_DIR . '/cache/nasir-360';
	}

	/**
	 * Autre cache de pages déjà en place : il garde la main.
	 *
	 * @return string Son nom, ou rien.
	 */
	public static function autre() {
		foreach ( array( 'WP_ROCKET_VERSION' => 'WP Rocket', 'LSCWP_V' => 'LiteSpeed Cache', 'W3TC' => 'W3 Total Cache', 'WPCACHEHOME' => 'WP Super Cache', 'WPFC_MAIN_PATH' => 'WP Fastest Cache', 'BREEZE_VERSION' => 'Breeze', 'CACHE_ENABLER_VERSION' => 'Cache Enabler', 'WPO_VERSION' => 'WP-Optimize', 'FLYING_PRESS_VERSION' => 'FlyingPress', 'NITROPACK_VERSION' => 'NitroPack', 'SG_CACHEPRESS_VERSION' => 'SiteGround Optimizer' ) as $c => $nom ) {
			if ( defined( $c ) ) {
				return $nom;
			}
		}
		return '';
	}

	/**
	 * @return bool
	 */
	public static function active() {
		return n360_reglage( 'vitesse' ) && ! is_multisite() && ! self::autre();
	}

	/**
	 * Chemin de la copie d'une adresse.
	 *
	 * @param string $hote   Domaine, avec son port s'il en a un.
	 * @param string $chemin Chemin demandé.
	 * @return string
	 */
	private static function copie( $hote, $chemin ) {
		$hote   = strtolower( (string) $hote );
		$chemin = rawurldecode( (string) strtok( (string) $chemin, '?' ) );
		if ( ! preg_match( '/^[a-z0-9.-]+(:\d+)?$/', $hote ) || ! preg_match( '~^/(?:[^/\\\\\x00-\x1f"<>|*?]+/)*$~u', $chemin ) || false !== strpos( $chemin, '/.' ) || strlen( $chemin ) > 400 ) {
			return '';
		}
		return self::dossier() . '/' . $hote . $chemin . 'index.html';
	}

	/**
	 * Visite ordinaire : une simple lecture, par quelqu'un que le site ne connaît pas, sur l'adresse officielle.
	 *
	 * @param bool $stricte Refuse aussi les paramètres de suivi : la page contient alors l'adresse complète.
	 * @return bool
	 */
	private static function visite( $stricte ) {
		if ( 'cli' === PHP_SAPI || ! isset( $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_SERVER['HTTP_HOST'] ) || ! in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) {
			return false;
		}
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- Comparés, jamais affichés.
		$q = strpos( $_SERVER['REQUEST_URI'], '?' );
		if ( false !== $q && ( $stricte || ! preg_match( '/^(?:(?:' . self::SUIVI . ')=[^&]*&?)+$/i', substr( $_SERVER['REQUEST_URI'], $q + 1 ) ) ) ) {
			return false;
		}
		foreach ( array_keys( $_COOKIE ) as $c ) {
			if ( preg_match( '/^(?:' . self::TEMOINS . ')/', (string) $c ) ) {
				return false;
			}
		}
		$officiel = wp_parse_url( (string) get_option( 'home' ) );
		$https    = is_ssl() || ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === strtolower( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) );
		$hote     = isset( $officiel['host'] ) ? strtolower( $officiel['host'] ) . ( empty( $officiel['port'] ) ? '' : ':' . $officiel['port'] ) : '';
		return strtolower( $_SERVER['HTTP_HOST'] ) === $hote && ( isset( $officiel['scheme'] ) && 'https' === $officiel['scheme'] ) === $https;
		// phpcs:enable
	}

	/* ---------------------------------------------------------------- Donner une copie */

	/**
	 * Donne la copie sans charger la suite de WordPress. Le serveur s'en charge lui-même quand il le peut.
	 */
	public static function servir() {
		if ( is_admin() || wp_doing_cron() || ! self::visite( false ) ) {
			return;
		}
		$f = self::copie( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Contrôlés par copie().
		$t = $f && is_readable( $f ) ? (int) filemtime( $f ) : 0;
		if ( ! $t || $t < time() - self::DUREE ) {
			return;
		}
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'Cache-Control: max-age=0, must-revalidate' );
		header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $t ) . ' GMT' );
		header( 'X-Nasir-360: wordpress' );
		if ( isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) && strtotime( sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ) ) >= $t ) {
			status_header( 304 );
			exit;
		}
		readfile( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Copie écrite par cette extension.
		exit;
	}

	/* ---------------------------------------------------------------- Garder une copie */

	/**
	 * Avant l'affichage : la page qui s'écrit sera gardée.
	 *
	 * @param string $modele Modèle choisi par WordPress.
	 * @return string
	 */
	public static function commencer( $modele ) {
		if ( self::active() && self::visite( true ) && ! is_user_logged_in() && ! is_404() && ! is_search() && ! is_feed() && ! is_preview() && ! is_embed() && ! is_customize_preview() && ! ( is_singular() && post_password_required() ) && self::officielle() ) {
			ob_start( array( __CLASS__, 'garder' ) );
		}
		return $modele;
	}

	/**
	 * La page est-elle demandée à son adresse officielle ? WordPress répond aussi à des variantes sans fin
	 * (majuscules, /page/3/, /page/4/…) : elles n'ont pas de copie, pour que personne ne puisse remplir le disque.
	 *
	 * @return bool
	 */
	private static function officielle() {
		$url = '';
		if ( is_paged() || get_query_var( 'page' ) ) {
			return false;
		}
		if ( is_front_page() ) {
			$url = home_url( '/' );
		} elseif ( is_home() ) {
			$url = get_permalink( (int) get_option( 'page_for_posts' ) );
		} elseif ( is_singular() ) {
			$url = get_permalink( get_queried_object_id() );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$url = get_term_link( get_queried_object() );
		} elseif ( is_post_type_archive() ) {
			$url = get_post_type_archive_link( (string) get_post_type() );
		}
		$chemin = is_string( $url ) ? (string) wp_parse_url( $url, PHP_URL_PATH ) : '';
		return '' !== $chemin && isset( $_SERVER['REQUEST_URI'] ) && rawurldecode( $chemin ) === rawurldecode( (string) strtok( $_SERVER['REQUEST_URI'], '?' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Comparé, jamais affiché.
	}

	/**
	 * Écrit la copie, puis laisse partir la page.
	 *
	 * @param string $html  Page.
	 * @param int    $phase Étape de la sortie.
	 * @return string
	 */
	public static function garder( $html, $phase ) {
		$entiere = ( $phase & PHP_OUTPUT_HANDLER_START ) && ( $phase & PHP_OUTPUT_HANDLER_FINAL );
		if ( ! $entiere || 200 !== http_response_code() || ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) || false === stripos( substr( $html, -400 ), '</html>' ) ) {
			return $html;
		}
		foreach ( headers_list() as $h ) {
			if ( preg_match( '/^(?:set-cookie|location):/i', $h ) || preg_match( '/^content-type:(?!\s*text\/html)/i', $h ) ) {
				return $html;
			}
		}
		// Une page commencée avant la dernière modification du site ne vaut plus rien.
		$vide = self::dossier() . '/vide';
		if ( is_file( $vide ) && isset( $_SERVER['REQUEST_TIME'] ) && filemtime( $vide ) >= (int) $_SERVER['REQUEST_TIME'] ) {
			return $html;
		}
		try {
			$prete = N360_Styles::dedans( $html );
			$f     = self::copie( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Contrôlés par copie().
			if ( $f && self::ecrire( $f, $prete . "\n<!-- Page prête, " . wp_date( 'd/m/Y H:i' ) . ' -->' ) ) {
				return $prete;
			}
		} catch ( \Throwable $e ) {
			return $html; // La page d'origine part toujours.
		}
		return $html;
	}

	/**
	 * Écrit un fichier d'un seul coup : un visiteur ne reçoit jamais une copie à moitié écrite.
	 *
	 * @param string $f     Fichier.
	 * @param string $texte Contenu.
	 * @return bool
	 */
	private static function ecrire( $f, $texte ) {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- Dossier de cache de l'extension, écrit pendant une visite.
		if ( ! wp_mkdir_p( dirname( $f ) ) ) {
			return false;
		}
		$essai = $f . '.' . wp_generate_password( 8, false ) . '.tmp';
		if ( strlen( $texte ) !== file_put_contents( $essai, $texte ) ) {
			wp_delete_file( $essai );
			return false;
		}
		return rename( $essai, $f );
		// phpcs:enable
	}

	/* ---------------------------------------------------------------- Effacer et préparer */

	/**
	 * Les copies seront effacées une fois l'enregistrement terminé.
	 */
	public static function noter() {
		self::$vider = true;
	}

	/**
	 * Un contenu visible change, apparaît ou disparaît.
	 *
	 * @param string  $neuf  Nouvel état.
	 * @param string  $avant État d'avant.
	 * @param WP_Post $p     Contenu.
	 */
	public static function contenu( $neuf, $avant, $p ) {
		if ( ( 'publish' === $neuf || 'publish' === $avant || 'inherit' === $neuf ) && ! in_array( $p->post_type, array( 'revision', N360_Contact::TYPE, 'customize_changeset', 'oembed_cache', 'user_request' ), true ) ) {
			self::noter();
		}
	}

	/**
	 * Un réglage du site ou d'une extension change.
	 *
	 * @param string $nom Option.
	 */
	public static function option( $nom ) {
		// Réglage d'une autre extension, enregistré par l'administrateur : page en travaux, bandeau, script de mesure.
		if ( ! self::$vider && self::administre() && ! preg_match( '/^(?:_|n360_|cron$|rewrite_rules$|recently_|elementor_(?:log|events|tracker|connect|remote))|_(?:lock|logs?|usage|version|notices?|dismissed)$/', (string) $nom ) ) {
			self::noter();
		}
		if ( preg_match( '/^(?:n360_(?:reglages|tarifs|tarifs_mention|menus)|blogname|blogdescription|home|siteurl|blog_public|show_on_front|page_on_front|page_for_posts|posts_per_page|permalink_structure|date_format|timezone_string|site_icon|sidebars_widgets|widget_.+|theme_mods_.+|elementor_(?:active_kit|css_print_method|experiment-.+|maintenance_mode_.+)|googlesitekit_.*settings)$/', (string) $nom ) ) {
			self::noter();
		}
	}

	/**
	 * L'administrateur est-il en train d'enregistrer quelque chose ?
	 *
	 * @return bool
	 */
	private static function administre() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Ici, seules des copies sont effacées.
		$veille = isset( $_POST['action'] ) && 'heartbeat' === $_POST['action'];
		return ! $veille && isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && did_action( 'init' ) && current_user_can( 'manage_options' );
	}

	/**
	 * Un enregistrement fait dans les écrans de Nasir 360 : ordre des films, tarifs, retour arrière.
	 */
	public static function ecran() {
		$quoi = isset( $_POST['action'] ) && is_string( $_POST['action'] ) ? sanitize_key( $_POST['action'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Chaque écran vérifie son jeton. Ici, seules des copies sont effacées.
		if ( 0 === strpos( $quoi, 'n360_' ) && ! in_array( $quoi, array( 'n360_devis', 'n360_vitesse' ), true ) && current_user_can( 'edit_posts' ) ) {
			self::noter();
		}
	}

	/**
	 * Un commentaire publié tout de suite.
	 *
	 * @param int        $id    Commentaire.
	 * @param int|string $etat  1 s'il est approuvé.
	 */
	public static function commentaire( $id, $etat ) {
		if ( 1 === (int) $etat ) {
			self::noter();
		}
	}

	/**
	 * Fin de la requête. Même sans modification, les copies sont refaites chaque semaine :
	 * le serveur, lui, ne regarde pas leur âge.
	 */
	public static function fin() {
		$vide = self::dossier() . '/vide';
		if ( ! self::$vider && is_file( $vide ) && filemtime( $vide ) < time() - self::DUREE && self::active() ) {
			self::$vider = true;
		}
		if ( self::$vider ) {
			self::$vider = false;
			self::vider();
			if ( self::active() && ! wp_next_scheduled( 'n360_prechauffer' ) ) {
				wp_schedule_single_event( time() + 20, 'n360_prechauffer' );
			}
		}
	}

	/**
	 * Efface toutes les copies.
	 */
	public static function vider() {
		$d = self::dossier();
		if ( is_dir( $d ) ) {
			self::effacer( $d );
			touch( $d . '/vide' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Heure de la dernière modification du site.
		}
	}

	/**
	 * Vide un dossier de copies, sans en sortir.
	 *
	 * @param string $d Dossier.
	 */
	private static function effacer( $d ) {
		foreach ( (array) scandir( $d ) as $n ) {
			if ( '.' === $n || '..' === $n || '.htaccess' === $n ) {
				continue;
			}
			$f = $d . '/' . $n;
			if ( is_dir( $f ) && ! is_link( $f ) ) {
				self::effacer( $f );
				@rmdir( $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions -- Un visiteur peut y écrire au même moment.
			} elseif ( preg_match( '/(?:^index\.html|\.tmp|^vide)$/', $n ) ) {
				wp_delete_file( $f );
			}
		}
	}

	/**
	 * Adresses à préparer.
	 *
	 * @return string[]
	 */
	public static function adresses() {
		$l = array( home_url( '/' ) );
		foreach ( N360_Plan::contenus() as $p ) {
			$l[] = get_permalink( $p );
		}
		return array_values( array_unique( $l ) );
	}

	/**
	 * La copie d'une adresse existe-t-elle ?
	 *
	 * @param string $url Adresse.
	 * @return bool
	 */
	private static function prete( $url ) {
		$u = wp_parse_url( $url );
		$f = self::copie( $u['host'] . ( empty( $u['port'] ) ? '' : ':' . $u['port'] ), isset( $u['path'] ) ? $u['path'] : '/' );
		return $f && is_file( $f );
	}

	/**
	 * Visite les pages une à une, en tâche de fond, pour que personne n'attende.
	 */
	public static function prechauffer() {
		if ( ! self::active() ) {
			return;
		}
		$debut  = time();
		$echecs = 0;
		foreach ( self::adresses() as $url ) {
			if ( self::prete( $url ) ) {
				continue;
			}
			if ( time() - $debut > 20 ) {
				wp_schedule_single_event( time() + 30, 'n360_prechauffer' );
				return;
			}
			$r       = self::demander( $url );
			$echecs += 200 === $r['code'] ? 0 : 1;
			if ( $echecs > 3 ) {
				return; // Le serveur ne peut pas se visiter lui-même : les visiteurs s'en chargeront.
			}
		}
	}

	/**
	 * Demande une adresse du site au site lui-même.
	 *
	 * @param string $url    Adresse.
	 * @param array  $entete En-têtes.
	 * @return array Code, en-têtes et texte.
	 */
	private static function demander( $url, $entete = array() ) {
		$r = wp_remote_get( $url, array( 'timeout' => 15, 'redirection' => 0, 'decompress' => false, 'sslverify' => false, 'headers' => $entete, 'user-agent' => 'Nasir 360' ) ); // phpcs:ignore WordPressVIPMinimum.Performance.RemoteRequestTimeout -- Le site se visite lui-même.
		return is_wp_error( $r ) ? array( 'code' => 0, 'tetes' => array(), 'texte' => '' ) : array( 'code' => (int) wp_remote_retrieve_response_code( $r ), 'tetes' => wp_remote_retrieve_headers( $r ), 'texte' => (string) wp_remote_retrieve_body( $r ) );
	}

	/* ---------------------------------------------------------------- Règles du serveur */

	/**
	 * Bloc à poser en tête du fichier .htaccess.
	 *
	 * @param array $besoins Ce que le serveur ne fait pas déjà : garder, serrer.
	 * @return string
	 */
	private static function bloc( $besoins ) {
		$home  = wp_parse_url( home_url( '/' ) );
		$racine = isset( $home['path'] ) ? $home['path'] : '/';
		$vers  = (string) wp_parse_url( content_url( '/cache/nasir-360/' ), PHP_URL_PATH );
		$l     = array( '# BEGIN ' . self::MARQUE, '# Écrit par Nasir 360 Core. Se retire en décochant « Pages prêtes » dans Nasir 360 > Réglages.' );
		if ( self::active() ) {
			$l[] = '<IfModule mod_rewrite.c>';
			$l[] = 'RewriteEngine On';
			$l[] = 'RewriteBase ' . $racine;
			if ( isset( $home['scheme'] ) && 'https' === $home['scheme'] ) {
				$l[] = 'RewriteCond %{HTTPS} =on [NC,OR]';
				$l[] = 'RewriteCond %{HTTP:X-Forwarded-Proto} =https [NC]';
			}
			$l[] = 'RewriteCond %{REQUEST_METHOD} ^(?:GET|HEAD)$';
			$l[] = 'RewriteCond %{QUERY_STRING} ^(?:(?:' . self::SUIVI . ')=[^&]*&?)*$ [NC]';
			$l[] = 'RewriteCond %{HTTP_COOKIE} !(?:' . self::TEMOINS . ')';
			$l[] = 'RewriteCond "' . self::dossier() . '/%{HTTP_HOST}' . $racine . '$1index.html" -f';
			$l[] = 'RewriteRule ^((?:[^/]+/)*)$ "' . $vers . '%{HTTP_HOST}' . $racine . '$1index.html" [L]';
			$l[] = '</IfModule>';
		}
		if ( ! empty( $besoins['garder'] ) ) {
			$l[] = '<IfModule mod_headers.c>';
			$l[] = '<FilesMatch "\.(?:css|js|woff2?|webp|avif|jpe?g|png|gif|svg|ico|mp4|webm|vtt)$">';
			$l[] = 'Header set Cache-Control "public, max-age=31536000"';
			$l[] = '</FilesMatch>';
			$l[] = '</IfModule>';
		}
		if ( ! empty( $besoins['serrer'] ) ) {
			$l[] = '<IfModule mod_deflate.c>';
			$l[] = 'AddOutputFilterByType DEFLATE text/html text/css text/plain text/vtt text/xml application/xml application/javascript text/javascript application/json image/svg+xml';
			$l[] = '</IfModule>';
		}
		$l[] = '# END ' . self::MARQUE;
		return implode( "\n", $l ) . "\n";
	}

	/**
	 * Fichier .htaccess du site, s'il existe et si le serveur le lit.
	 *
	 * @return string
	 */
	private static function htaccess() {
		global $is_apache;
		if ( ! $is_apache ) {
			return '';
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$f = get_home_path() . '.htaccess';
		return is_file( $f ) && wp_is_writable( $f ) ? $f : '';
	}

	/**
	 * Pose, met à jour ou retire le bloc. Après chaque écriture, le site est essayé :
	 * s'il ne répond plus, le fichier d'avant est remis aussitôt.
	 *
	 * @param bool $retirer Retire le bloc.
	 * @return string État : ok, php (WordPress envoie les copies), sans, essai, refus.
	 */
	public static function regles( $retirer = false ) {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- Lecture et écriture d'un seul bloc, avec retour arrière immédiat.
		$f = self::htaccess();
		if ( ! $f ) {
			return 'sans';
		}
		$avant = (string) file_get_contents( $f );
		$nu    = preg_replace( '/^# BEGIN ' . preg_quote( self::MARQUE, '/' ) . '\R.*?^# END ' . preg_quote( self::MARQUE, '/' ) . '\R*/ms', '', $avant );
		if ( ! is_string( $nu ) ) {
			return 'refus';
		}
		if ( $retirer ) {
			return $nu === $avant || false !== file_put_contents( $f, $nu, LOCK_EX ) ? 'ok' : 'refus';
		}
		$etat = self::etat();
		if ( $nu === $avant || ! isset( $etat['besoins'], $etat['ici'] ) || home_url() !== $etat['ici'] ) {
			// Sur le fichier d'origine : ce que le serveur fait déjà n'est pas répété.
			if ( $nu !== $avant ) {
				file_put_contents( $f, $nu, LOCK_EX );
				$avant = $nu;
			}
			$essai = self::demander( N360_URL . 'assets/css/sections.css?n360=' . time(), array( 'Accept-Encoding' => 'gzip, deflate, br' ) );
			if ( 200 !== $essai['code'] || ! self::repond() ) {
				return 'essai';
			}
			$duree           = preg_match( '/max-age=(\d+)/', (string) $essai['tetes']['cache-control'], $m ) ? (int) $m[1] : max( 0, (int) strtotime( (string) $essai['tetes']['expires'] ) - time() );
			$etat['besoins'] = array( 'garder' => $duree < MONTH_IN_SECONDS, 'serrer' => ! $essai['tetes']['content-encoding'] );
			$etat['ici']     = home_url();
			update_option( self::ETAT, $etat, false );
		}
		$bloc = self::bloc( $etat['besoins'] );
		if ( 3 === substr_count( $bloc, "\n" ) ) {
			$bloc = ''; // Rien à demander au serveur.
		}
		$neuf = $bloc . $nu;
		if ( $neuf === $avant ) {
			return 'ok';
		}
		if ( false === file_put_contents( $f, $neuf, LOCK_EX ) ) {
			return 'refus';
		}
		$essai = self::repond() ? self::essai() : 'panne';
		if ( 'panne' !== $essai ) {
			return $essai;
		}
		// Le serveur refuse une consigne : tout redevient comme avant, WordPress enverra les copies.
		file_put_contents( $f, $avant, LOCK_EX );
		wp_delete_file( self::dossier() . '/.htaccess' );
		return 'refus';
		// phpcs:enable
	}

	/**
	 * Pose une copie d'essai et la demande : qui répond ?
	 *
	 * @return string ok si le serveur l'envoie lui-même, php si c'est WordPress, panne si rien ne vient.
	 */
	private static function essai() {
		if ( ! self::active() ) {
			return 'ok';
		}
		$url = home_url( '/n360-essai/' );
		$u   = wp_parse_url( $url );
		$f   = self::copie( $u['host'] . ( empty( $u['port'] ) ? '' : ':' . $u['port'] ), $u['path'] );
		if ( ! $f || ! self::ecrire( $f, 'n360-essai-reussi' ) ) {
			return 'php';
		}
		$r = self::demander( $url );
		wp_delete_file( $f );
		if ( 200 !== $r['code'] ) {
			return 'panne'; // Dossier interdit, consigne refusée : les visiteurs auraient la même réponse.
		}
		return 'wordpress' !== $r['tetes']['x-nasir-360'] && false !== strpos( $r['texte'], 'n360-essai-reussi' ) ? 'ok' : 'php';
	}

	/**
	 * Le site répond-il, pages et fichiers ?
	 *
	 * @return bool
	 */
	private static function repond() {
		$page = self::demander( add_query_arg( 'n360', time(), home_url( '/' ) ) );
		$css  = self::demander( N360_URL . 'assets/css/sections.css?n360=' . wp_rand() );
		return $page['code'] >= 200 && $page['code'] < 400 && 200 === $css['code'];
	}

	/**
	 * @return array
	 */
	private static function etat() {
		$e = get_option( self::ETAT );
		return is_array( $e ) ? $e : array();
	}

	/**
	 * Une fois par version et par adresse : dossier des copies et règles du serveur.
	 */
	public static function veiller() {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$etat = self::etat();
		$voulu = N360_VERSION . '|' . home_url() . '|' . ( self::active() ? 1 : 0 ) . '|' . WP_CONTENT_DIR;
		if ( isset( $etat['vu'] ) && $voulu === $etat['vu'] ) {
			return;
		}
		$etat['vu'] = $voulu;
		update_option( self::ETAT, $etat, false );
		self::preparer_serveur();
	}

	/**
	 * Dossier et règles.
	 */
	public static function preparer_serveur() {
		if ( ! self::active() ) {
			self::vider();
		} elseif ( wp_mkdir_p( self::dossier() ) ) {
			// Seulement des consignes que WordPress utilise déjà : un hébergeur strict refuse les autres.
			// phpcs:disable WordPress.WP.AlternativeFunctions -- Dossier de cache de l'extension.
			file_put_contents( self::dossier() . '/.htaccess', "# Pages prêtes de Nasir 360\nAddDefaultCharset UTF-8\n<IfModule mod_headers.c>\nHeader set Cache-Control \"max-age=0, must-revalidate\"\nHeader set X-Nasir-360 \"serveur\"\n</IfModule>\n" );
			file_put_contents( self::dossier() . '/index.php', "<?php\n// Rien à voir ici.\ndefined( 'ABSPATH' ) || exit;\n" );
			// phpcs:enable
			self::noter();
		}
		$r              = self::regles();
		$etat           = self::etat();
		$etat['regles'] = $r;
		update_option( self::ETAT, $etat, false );
	}

	/**
	 * Désactivation ou suppression : le site redevient comme avant.
	 */
	public static function retirer() {
		wp_clear_scheduled_hook( 'n360_prechauffer' );
		self::regles( true );
		self::vider();
		delete_option( self::ETAT );
	}

	/* ---------------------------------------------------------------- Écran « Mise en ligne » */

	/**
	 * État pour l'administration.
	 *
	 * @return array
	 */
	public static function bilan() {
		$l = self::active() ? self::adresses() : array();
		$e = self::etat();
		return array(
			'active'   => self::active(),
			'autre'    => self::autre(),
			'adresses' => $l,
			'pretes'   => count( array_filter( $l, array( __CLASS__, 'prete' ) ) ),
			'regles'   => isset( $e['regles'] ) ? $e['regles'] : '',
			'garde'    => isset( $e['besoins']['garder'] ) && ! $e['besoins']['garder'],
		);
	}

	/**
	 * Boutons de l'écran.
	 */
	public static function agir() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Action réservée aux administrateurs.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'n360_vitesse' );
		self::vider();
		$etat = self::etat();
		unset( $etat['besoins'] );
		update_option( self::ETAT, $etat, false );
		self::preparer_serveur();
		wp_safe_redirect( add_query_arg( array( 'page' => 'nasir-360-lancement', 'fait' => 'vitesse' ), admin_url( 'admin.php' ) ) . '#vitesse' );
		exit;
	}

	/**
	 * Adresses qui n'ont pas encore leur copie, pour les préparer depuis l'administration.
	 */
	public static function ajax() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'n360_vitesse', 'jeton', false ) ) {
			wp_send_json_error( 'Session expirée. Rechargez la page.' );
		}
		$l = self::active() ? self::adresses() : array();
		wp_send_json_success( array( 'total' => count( $l ), 'reste' => array_values( array_filter( $l, function ( $u ) { return ! self::prete( $u ); } ) ) ) );
	}
}
