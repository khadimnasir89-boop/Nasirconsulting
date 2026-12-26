<?php
/**
 * Page « Films » : tout se fait ici, sans passer par l'écran de modification de WordPress.
 * Envoi des vidéos par morceaux, image choisie dans la vidéo, fiche, ordre, mise en ligne.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Films {

	const PAGE    = 'nasir-360-films';
	const TYPE    = 'n360_film';
	const DOSSIER = 'n360-envois';

	/** Formats lus par tous les navigateurs. */
	const VIDEOS = array(
		'mp4'  => 'video/mp4',
		'webm' => 'video/webm',
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'load-edit.php', array( __CLASS__, 'rediriger' ) );
		add_action( 'load-post-new.php', array( __CLASS__, 'rediriger' ) );
		add_filter( 'parent_file', array( __CLASS__, 'menu_ouvert' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'admin_post_n360_film', array( __CLASS__, 'enregistrer' ) );
		add_action( 'admin_post_n360_film_etat', array( __CLASS__, 'etat' ) );
		foreach ( array( 'debut', 'morceau', 'fin', 'creer', 'ordre' ) as $action ) {
			add_action( 'wp_ajax_n360_film_' . $action, array( __CLASS__, 'ajax_' . $action ) );
		}
		add_action( 'n360_menage', array( __CLASS__, 'nettoyer_envois' ) );
	}

	/**
	 * Qui peut gérer les films : administrateurs et éditeurs.
	 *
	 * @return bool
	 */
	public static function peut() {
		return current_user_can( 'edit_others_posts' ) && current_user_can( 'publish_posts' ) && current_user_can( 'upload_files' );
	}

	/**
	 * Adresse de la page, ou de la fiche d'un film.
	 *
	 * @param array $args Paramètres.
	 * @return string
	 */
	public static function url( $args = array() ) {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Range la page dans le menu, juste avant les références.
	 */
	public static function menu() {
		global $submenu;
		$place = null;
		foreach ( array_values( isset( $submenu['nasir-360'] ) ? $submenu['nasir-360'] : array() ) as $i => $s ) {
			if ( 'edit.php?post_type=nc_partner' === $s[2] ) {
				$place = $i;
			}
		}
		add_submenu_page( 'nasir-360', 'Films', 'Films', 'edit_others_posts', self::PAGE, array( __CLASS__, 'page' ), $place );
	}

	/**
	 * La liste et l'ajout de WordPress mènent à cette page. La corbeille garde son écran.
	 */
	public static function rediriger() {
		$type = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Lecture seule.
		if ( self::TYPE !== $type || isset( $_GET['post_status'] ) || ! self::peut() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_safe_redirect( self::url() . ( 'load-post-new.php' === current_action() ? '#ajouter' : '' ) );
		exit;
	}

	/**
	 * Garde le menu Films ouvert sur la fiche WordPress d'un film.
	 *
	 * @param string $ouvert Menu ouvert.
	 * @return string
	 */
	public static function menu_ouvert( $ouvert ) {
		$ecran = get_current_screen();
		if ( $ecran && self::TYPE === $ecran->post_type ) {
			$GLOBALS['submenu_file'] = self::PAGE; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Seul moyen prévu par WordPress.
			return 'nasir-360';
		}
		return $ouvert;
	}

	/**
	 * Script de la page.
	 *
	 * @param string $ecran Écran courant.
	 */
	public static function assets( $ecran ) {
		if ( false === strpos( $ecran, self::PAGE ) ) {
			return;
		}
		wp_enqueue_script( 'n360-films', N360_URL . 'assets/js/films.js', array(), N360_Sections::version( 'assets/js/films.js' ), true );
		wp_localize_script(
			'n360-films',
			'n360Films',
			array(
				'jeton'   => wp_create_nonce( 'n360_films' ),
				'morceau' => self::taille_morceau(),
				'webp'    => wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ),
				'fiche'   => self::url( array( 'film' => '' ) ),
			)
		);
	}

	/**
	 * Taille d'un morceau : sous la limite d'envoi de l'hébergement, 2 Mo au plus.
	 *
	 * @return int
	 */
	private static function taille_morceau() {
		$max = (int) wp_max_upload_size();
		return $max > 0 ? max( 200 * KB_IN_BYTES, min( 2 * MB_IN_BYTES, $max - 100 * KB_IN_BYTES ) ) : 2 * MB_IN_BYTES;
	}

	/* ---------------------------------------------------------------- Envoi par morceaux */

	/**
	 * Dossier d'attente des vidéos en cours d'envoi, fermé au public.
	 *
	 * @return string Chemin, ou une chaîne vide s'il ne peut pas être créé.
	 */
	private static function dossier() {
		$envoi = wp_upload_dir( null, false );
		$d     = trailingslashit( $envoi['basedir'] ) . self::DOSSIER;
		if ( ! wp_mkdir_p( $d ) || ! wp_is_writable( $d ) ) {
			return '';
		}
		if ( ! file_exists( $d . '/index.php' ) ) {
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Petits fichiers de protection dans notre dossier.
			file_put_contents( $d . '/index.php', "<?php\n// Rien à voir ici.\n" );
			file_put_contents( $d . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
			// phpcs:enable
		}
		return $d . '/';
	}

	/**
	 * Contrôles communs aux appels de la page.
	 */
	private static function garde() {
		if ( ! check_ajax_referer( 'n360_films', 'jeton', false ) || ! self::peut() ) {
			wp_send_json_error( 'Votre session a expiré. Rechargez la page, puis choisissez à nouveau la vidéo : l’envoi reprendra où il s’est arrêté.', 403 );
		}
	}

	/**
	 * Envoi en cours de l'utilisateur, ou arrêt.
	 *
	 * @return array Clé, chemin et informations.
	 */
	private static function envoi() {
		$cle   = isset( $_POST['envoi'] ) ? sanitize_key( $_POST['envoi'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Vérifié dans garde().
		$infos = preg_match( '/^[a-f0-9]{32}$/', $cle ) ? get_transient( 'n360_envoi_' . $cle ) : false;
		$d     = self::dossier();
		if ( ! is_array( $infos ) || get_current_user_id() !== $infos['qui'] || ! $d || ! file_exists( $d . $cle . '.part' ) ) {
			wp_send_json_error( 'Cet envoi n’existe plus. Choisissez à nouveau la vidéo.', 410 );
		}
		return array( $cle, $d . $cle . '.part', $infos );
	}

	/**
	 * Ouvre un envoi. La même vidéo choisie une seconde fois reprend l'envoi interrompu.
	 */
	public static function ajax_debut() {
		self::garde();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Vérifié dans garde().
		$nom    = isset( $_POST['nom'] ) ? sanitize_file_name( wp_unslash( $_POST['nom'] ) ) : '';
		$taille = isset( $_POST['taille'] ) ? absint( $_POST['taille'] ) : 0;
		$date   = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		// phpcs:enable
		$type = wp_check_filetype( $nom, self::VIDEOS );
		if ( ! $type['ext'] ) {
			wp_send_json_error( 'Ce format ne se lit pas sur tous les téléphones. Exportez la vidéo en MP4 (H.264), puis recommencez.', 415 );
		}
		$max = (int) apply_filters( 'n360_film_poids_max', 500 * MB_IN_BYTES );
		if ( ! $taille || $taille > $max ) {
			wp_send_json_error( 'Cette vidéo est trop lourde : ' . size_format( $max ) . ' au plus.', 413 );
		}
		$d = self::dossier();
		if ( ! $d ) {
			wp_send_json_error( 'Le dossier « uploads » n’est pas ouvert en écriture. Demandez à votre hébergeur de corriger ses droits.', 500 );
		}
		$libre = function_exists( 'disk_free_space' ) ? @disk_free_space( $d ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Souvent restreint en mutualisé.
		if ( $libre && $libre < $taille * 1.1 ) {
			wp_send_json_error( 'Il ne reste pas assez de place sur l’hébergement pour cette vidéo.', 507 );
		}
		self::nettoyer_envois();

		$cle    = md5( implode( '|', array( get_current_user_id(), $nom, $taille, $date, wp_salt( 'nonce' ) ) ) );
		$chemin = $d . $cle . '.part';
		if ( ! file_exists( $chemin ) || filesize( $chemin ) > $taille ) {
			file_put_contents( $chemin, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		clearstatcache( true, $chemin );
		set_transient( 'n360_envoi_' . $cle, array( 'nom' => $nom, 'taille' => $taille, 'qui' => get_current_user_id() ), DAY_IN_SECONDS );
		wp_send_json_success( array( 'envoi' => $cle, 'recu' => (int) filesize( $chemin ) ) );
	}

	/**
	 * Ajoute un morceau à la suite. S'il est déjà là, répond seulement où reprendre.
	 */
	public static function ajax_morceau() {
		self::garde();
		list( , $chemin, $infos ) = self::envoi();
		$position = isset( $_POST['position'] ) ? absint( $_POST['position'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Vérifié dans garde().
		$recu     = (int) filesize( $chemin );
		if ( $position !== $recu ) {
			wp_send_json_success( array( 'recu' => $recu ) );
		}
		$f = isset( $_FILES['morceau'] ) ? $_FILES['morceau'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Contenu binaire, contrôlé à la fin de l'envoi.
		if ( ! $f || UPLOAD_ERR_OK !== $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
			wp_send_json_error( 'Un morceau n’est pas arrivé.', $f && in_array( $f['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ? 413 : 400 );
		}
		if ( $recu + (int) $f['size'] > $infos['taille'] ) {
			wp_send_json_error( 'La vidéo reçue ne correspond pas au fichier annoncé. Recommencez l’envoi.', 409 );
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions -- Écriture à la suite d'un gros fichier : WP_Filesystem chargerait tout en mémoire.
		$sortie = fopen( $chemin, 'ab' );
		$entree = fopen( $f['tmp_name'], 'rb' );
		$ecrit  = $sortie && $entree && flock( $sortie, LOCK_EX ) ? stream_copy_to_stream( $entree, $sortie ) : false;
		if ( $entree ) {
			fclose( $entree );
		}
		if ( $sortie ) {
			fflush( $sortie );
			flock( $sortie, LOCK_UN );
			fclose( $sortie );
		}
		// phpcs:enable
		clearstatcache( true, $chemin );
		if ( false === $ecrit || $ecrit !== (int) $f['size'] ) {
			wp_send_json_error( 'L’hébergement n’a pas pu écrire la vidéo. Vérifiez l’espace disponible.', 507 );
		}
		wp_send_json_success( array( 'recu' => (int) filesize( $chemin ) ) );
	}

	/**
	 * Tout est arrivé : contrôle du fichier, puis rangement dans la médiathèque.
	 */
	public static function ajax_fin() {
		self::garde();
		list( $cle, $chemin, $infos ) = self::envoi();
		if ( (int) filesize( $chemin ) !== $infos['taille'] ) {
			wp_send_json_success( array( 'recu' => (int) filesize( $chemin ) ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 120 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Lecture des informations d'une longue vidéo.
		}
		$id = self::ranger_video( $chemin, $infos['nom'] );
		delete_transient( 'n360_envoi_' . $cle );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $chemin );
			wp_send_json_error( $id->get_error_message(), 415 );
		}
		wp_send_json_success( array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) ) );
	}

	/**
	 * Vérifie que le fichier est bien une vidéo, puis l'ajoute à la médiathèque.
	 *
	 * @param string $chemin Fichier reçu.
	 * @param string $nom    Nom d'origine.
	 * @return int|WP_Error Média.
	 */
	private static function ranger_video( $chemin, $nom ) {
		$debut = (string) file_get_contents( $chemin, false, null, 0, 12 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Douze octets d'un fichier local.
		$type  = wp_check_filetype_and_ext( $chemin, $nom, self::VIDEOS );
		$signe = 'webm' === $type['ext'] ? "\x1A\x45\xDF\xA3" === substr( $debut, 0, 4 ) : 'ftyp' === substr( $debut, 4, 4 );
		if ( ! $type['type'] || ! $signe ) {
			return new WP_Error( 'n360_video', 'Ce fichier n’est pas une vidéo MP4 lisible. Exportez-la à nouveau, puis recommencez.' );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		// Le bon en-tête ne suffit pas : il faut au moins une durée ou une image.
		$lu = wp_read_video_metadata( $chemin );
		if ( empty( $lu['length'] ) && empty( $lu['width'] ) ) {
			return new WP_Error( 'n360_video', 'Cette vidéo est incomplète ou abîmée. Exportez-la à nouveau, puis recommencez.' );
		}
		$envoi = wp_upload_dir();
		if ( ! empty( $envoi['error'] ) ) {
			return new WP_Error( 'n360_video', $envoi['error'] );
		}
		$cible = trailingslashit( $envoi['path'] ) . wp_unique_filename( $envoi['path'], $nom );
		if ( ! @rename( $chemin, $cible ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged -- Copie en repli.
			if ( ! copy( $chemin, $cible ) ) {
				return new WP_Error( 'n360_video', 'La vidéo n’a pas pu être rangée dans la médiathèque.' );
			}
			wp_delete_file( $chemin );
		}
		$droits = stat( dirname( $cible ) );
		chmod( $cible, $droits['mode'] & 0000666 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Mêmes droits que les autres médias.
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => $type['type'],
				'post_title'     => self::titre_lisible( $nom ),
				'post_status'    => 'inherit',
			),
			$cible,
			0,
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $cible );
			return $id;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $cible ) );
		return (int) $id;
	}

	/**
	 * Efface les envois abandonnés depuis plus d'un jour.
	 */
	public static function nettoyer_envois() {
		$envoi = wp_upload_dir( null, false );
		foreach ( (array) glob( trailingslashit( $envoi['basedir'] ) . self::DOSSIER . '/*.part' ) as $f ) {
			if ( $f && filemtime( $f ) < time() - DAY_IN_SECONDS ) {
				wp_delete_file( $f );
			}
		}
	}

	/**
	 * « 2026-12_film-restaurant_V3-final.mp4 » devient « Film restaurant ».
	 *
	 * @param string $nom Nom de fichier.
	 * @return string
	 */
	public static function titre_lisible( $nom ) {
		$t = preg_replace( '/\.[a-z0-9]+$/i', '', $nom );
		$t = preg_replace( '/[\s_-]+/', ' ', $t );
		$t = preg_replace( '/\b(v\d+|final(e)?|export|def|hd|4k|1080p?|720p?|1080x1920|1920x1080|h26[45]|\d{4,})\b/i', ' ', $t );
		$t = trim( preg_replace( '/\s+/', ' ', $t ), ' .-_()' );
		return '' === $t ? 'Nouveau film' : ucfirst( $t );
	}

	/* ---------------------------------------------------------------- Fiches */

	/**
	 * Crée une fiche masquée pour une vidéo envoyée avec d'autres.
	 */
	public static function ajax_creer() {
		self::garde();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Vérifié dans garde().
		$d  = array(
			'titre'   => isset( $_POST['nom'] ) ? self::titre_lisible( sanitize_file_name( wp_unslash( $_POST['nom'] ) ) ) : '',
			'video'   => isset( $_POST['video'] ) ? absint( $_POST['video'] ) : 0,
			'duree'   => isset( $_POST['duree'] ) ? absint( $_POST['duree'] ) : 0,
			'largeur' => isset( $_POST['largeur'] ) ? absint( $_POST['largeur'] ) : 0,
			'hauteur' => isset( $_POST['hauteur'] ) ? absint( $_POST['hauteur'] ) : 0,
			'apercu'  => isset( $_POST['apercu'] ) ? absint( $_POST['apercu'] ) : 0,
		);
		// phpcs:enable
		$id = self::ecrire( 0, $d, 'draft' );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( $id->get_error_message(), 500 );
		}
		wp_send_json_success( array( 'id' => $id, 'titre' => get_the_title( $id ), 'fiche' => self::url( array( 'film' => $id ) ) ) );
	}

	/**
	 * Enregistre la fiche envoyée par le formulaire.
	 */
	public static function enregistrer() {
		if ( ! self::peut() ) {
			wp_die( 'Action réservée aux administrateurs et aux éditeurs.' );
		}
		check_admin_referer( 'n360_film' );
		$recu = isset( $_POST['f'] ) && is_array( $_POST['f'] ) ? wp_unslash( $_POST['f'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nettoyé champ par champ ci-dessous.
		$id   = isset( $_POST['film'] ) ? absint( $_POST['film'] ) : 0;
		if ( $id && self::TYPE !== get_post_type( $id ) ) {
			wp_die( 'Ce film n’existe plus.' );
		}
		$d = array();
		foreach ( self::champs() as $nom => $type ) {
			if ( isset( $recu[ $nom ] ) ) {
				$d[ $nom ] = N360_Reglages::nettoyer( $type, $recu[ $nom ] );
			}
		}
		$voulu = isset( $_POST['etat'] ) ? sanitize_key( $_POST['etat'] ) : '';
		$etat  = 'masquer' === $voulu ? 'draft' : ( 'publier' === $voulu ? 'publish' : '' );
		$neuf  = ! $id;
		$id    = self::ecrire( $id, $d, $etat );
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ), '', array( 'back_link' => true ) );
		}
		wp_safe_redirect( self::url( array( 'ok' => 'publish' !== get_post_status( $id ) ? 'masque' : ( $neuf || 'publish' === $etat ? 'publie' : 'garde' ), 'n' => $id ) ) );
		exit;
	}

	/**
	 * Champs de la fiche et leur nettoyage.
	 *
	 * @return string[]
	 */
	private static function champs() {
		return array(
			'titre'           => 'texte',
			'phrase'          => 'zone',
			'histoire'        => 'riche',
			'video'           => 'nombre',
			'duree'           => 'nombre',
			'largeur'         => 'nombre',
			'hauteur'         => 'nombre',
			'apercu'          => 'nombre',
			'carton'          => 'nombre',
			'client'          => 'texte',
			'service'         => 'texte',
			'projet'          => 'texte',
			'transcription'   => 'zone',
			'video_url'       => 'url',
			'retirer_textes'  => 'oui',
			'seo_titre'       => 'texte',
			'seo_description' => 'zone',
		);
	}

	/**
	 * Écrit une fiche : textes, vidéo, image et sous-titres.
	 *
	 * @param int    $id   Film, ou 0 pour en créer un.
	 * @param array  $d    Valeurs nettoyées. Seules celles présentes sont modifiées.
	 * @param string $etat publish, draft, ou vide pour ne rien changer.
	 * @return int|WP_Error
	 */
	private static function ecrire( $id, $d, $etat ) {
		$neuf = ! $id;
		$p    = array( 'post_type' => self::TYPE );
		if ( isset( $d['titre'] ) || $neuf ) {
			$p['post_title'] = empty( $d['titre'] ) ? 'Nouveau film' : $d['titre'];
		}
		if ( isset( $d['phrase'] ) ) {
			$p['post_excerpt'] = $d['phrase'];
		}
		if ( isset( $d['histoire'] ) ) {
			$p['post_content'] = $d['histoire'];
		}
		if ( $etat ) {
			$p['post_status'] = $etat;
		}
		if ( $neuf ) {
			$p += array( 'post_status' => 'draft', 'comment_status' => 'closed' );
			$id = wp_insert_post( wp_slash( $p ), true );
		} else {
			$id = wp_update_post( wp_slash( array( 'ID' => $id ) + $p ), true );
		}
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		// Nouvelle vidéo : sa durée et son format sont lus dans le fichier.
		if ( ! empty( $d['video'] ) && wp_attachment_is( 'video', $d['video'] ) && (int) n360_champ( $id, 'video' ) !== (int) $d['video'] ) {
			$m = wp_get_attachment_metadata( $d['video'] );
			// Le navigateur d'abord : une vidéo filmée au téléphone est parfois stockée couchée, lui la montre dans le bon sens.
			$vue = ! empty( $d['largeur'] ) && ! empty( $d['hauteur'] );
			$l   = $vue ? (int) $d['largeur'] : ( isset( $m['width'] ) ? (int) $m['width'] : 0 );
			$h   = $vue ? (int) $d['hauteur'] : ( isset( $m['height'] ) ? (int) $m['height'] : 0 );
			update_post_meta( $id, '_n360_video', (int) $d['video'] );
			update_post_meta( $id, '_n360_format', ! $l || ! $h ? '9:16' : ( $l / $h > 1.1 ? '16:9' : ( $l / $h < 0.9 ? '9:16' : '1:1' ) ) );
			$secondes = ! empty( $d['duree'] ) ? (int) $d['duree'] : ( isset( $m['length'] ) ? (int) $m['length'] : 0 );
			update_post_meta( $id, '_n360_duree', $secondes );
			wp_update_post( array( 'ID' => $d['video'], 'post_parent' => $id ) );
			if ( ! $neuf ) {
				// Les autres versions de l'ancienne vidéo n'ont plus de sens, ni son carton de fin.
				delete_post_meta( $id, '_n360_video_legere' );
				delete_post_meta( $id, '_n360_boucle' );
				delete_post_meta( $id, '_n360_video_large' );
				if ( isset( $d['carton'] ) && (int) $d['carton'] === (int) n360_champ( $id, 'carton' ) ) {
					$d['carton'] = '';
				}
			}
		}
		foreach ( array( 'apercu', 'carton', 'client', 'service', 'projet', 'transcription', 'video_url', 'seo_titre', 'seo_description' ) as $nom ) {
			if ( ! isset( $d[ $nom ] ) ) {
				continue;
			}
			if ( '' === (string) $d[ $nom ] || 0 === $d[ $nom ] || '0' === $d[ $nom ] ) {
				delete_post_meta( $id, '_n360_' . $nom );
			} else {
				update_post_meta( $id, '_n360_' . $nom, wp_slash( $d[ $nom ] ) );
			}
		}

		$image = self::fichier( 'image', $id, array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) );
		if ( is_wp_error( $image ) ) {
			return $image;
		}
		if ( $image ) {
			set_post_thumbnail( $id, $image );
			update_post_meta( $image, '_wp_attachment_image_alt', wp_slash( 'Image du film ' . get_the_title( $id ) ) );
		}
		$textes = self::fichier( 'textes', $id, array( 'vtt' => 'text/vtt' ) );
		if ( is_wp_error( $textes ) ) {
			return $textes;
		}
		if ( $textes ) {
			update_post_meta( $id, '_n360_soustitres', $textes );
		} elseif ( ! empty( $d['retirer_textes'] ) ) {
			delete_post_meta( $id, '_n360_soustitres' );
		}
		if ( $neuf ) {
			// Le nouveau film passe juste après celui de l'agence.
			$ids = array_values( array_diff( self::ordre(), array( $id ) ) );
			array_splice( $ids, min( 1, count( $ids ) ), 0, array( $id ) );
			self::ranger( $ids );
		}
		return $id;
	}

	/**
	 * Reçoit un petit fichier du formulaire : image ou sous-titres.
	 *
	 * @param string $nom   Champ.
	 * @param int    $film  Film.
	 * @param array  $types Formats acceptés.
	 * @return int|WP_Error Média, ou 0 si rien n'a été envoyé.
	 */
	private static function fichier( $nom, $film, $types ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Jeton vérifié par l'appelant, fichier contrôlé par WordPress.
		if ( empty( $_FILES[ $nom ]['name'] ) || UPLOAD_ERR_NO_FILE === $_FILES[ $nom ]['error'] ) {
			return 0;
		}
		// phpcs:enable
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$media = media_handle_upload( $nom, $film, array(), array( 'test_form' => false, 'mimes' => $types ) );
		return is_wp_error( $media ) ? new WP_Error( 'n360_fichier', ( 'image' === $nom ? 'L’image du film' : 'Le fichier de sous-titres' ) . ' n’a pas été accepté : ' . $media->get_error_message() ) : (int) $media;
	}

	/* ---------------------------------------------------------------- Ordre et état */

	/**
	 * Films dans l'ordre du site, y compris les masqués.
	 *
	 * @return int[]
	 */
	private static function ordre() {
		return array_map( 'intval', wp_list_pluck( self::tous(), 'ID' ) );
	}

	/**
	 * Tous les films de la page.
	 *
	 * @return WP_Post[]
	 */
	private static function tous() {
		return N360_Types::liste( self::TYPE, array( 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => 300 ) );
	}

	/**
	 * Enregistre un ordre.
	 *
	 * @param int[] $ids Films.
	 */
	private static function ranger( $ids ) {
		global $wpdb;
		foreach ( array_values( $ids ) as $i => $id ) {
			if ( (int) get_post_field( 'menu_order', $id ) !== ( $i + 1 ) * 10 ) {
				$wpdb->update( $wpdb->posts, array( 'menu_order' => ( $i + 1 ) * 10 ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Une seule colonne, sans révision ni changement de date.
				clean_post_cache( $id );
			}
		}
	}

	/**
	 * Nouvel ordre envoyé par la liste.
	 */
	public static function ajax_ordre() {
		self::garde();
		$recu = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Vérifié dans garde().
		$ici  = self::ordre();
		self::ranger( array_merge( array_values( array_intersect( $recu, $ici ) ), array_values( array_diff( $ici, $recu ) ) ) );
		wp_send_json_success();
	}

	/**
	 * Met en ligne, masque, supprime ou rétablit un film.
	 */
	public static function etat() {
		$id   = isset( $_REQUEST['film'] ) ? absint( $_REQUEST['film'] ) : 0;
		$quoi = isset( $_REQUEST['quoi'] ) ? sanitize_key( $_REQUEST['quoi'] ) : '';
		if ( ! self::peut() || self::TYPE !== get_post_type( $id ) || ! current_user_can( 'delete_post', $id ) ) {
			wp_die( 'Action réservée aux administrateurs et aux éditeurs.' );
		}
		check_admin_referer( 'n360_film_etat_' . $id );
		$ok = '';
		if ( 'publier' === $quoi ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			$ok = 'publie';
		} elseif ( 'masquer' === $quoi ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
			$ok = 'masque';
		} elseif ( 'supprimer' === $quoi ) {
			update_post_meta( $id, '_n360_etat', get_post_status( $id ) );
			wp_trash_post( $id );
			$ok = 'supprime';
		} elseif ( 'retablir' === $quoi ) {
			$avant = get_post_meta( $id, '_n360_etat', true );
			wp_untrash_post( $id );
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' === $avant ? 'publish' : 'draft' ) );
			delete_post_meta( $id, '_n360_etat' );
			$ok = 'retabli';
		}
		wp_safe_redirect( self::url( array( 'ok' => $ok, 'n' => $id ) ) );
		exit;
	}

	/* ---------------------------------------------------------------- Écrans */

	/**
	 * Adresse d'une action sur un film.
	 *
	 * @param int    $id   Film.
	 * @param string $quoi Action.
	 * @return string
	 */
	private static function action( $id, $quoi ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=n360_film_etat&quoi=' . $quoi . '&film=' . $id ), 'n360_film_etat_' . $id );
	}

	/**
	 * Page : la liste, ou la fiche d'un film.
	 */
	public static function page() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Lecture seule.
		$id = isset( $_GET['film'] ) ? absint( $_GET['film'] ) : 0;
		// phpcs:enable
		if ( ! self::peut() ) {
			echo '<div class="wrap"><h1>Films</h1><p>Cette page est réservée aux administrateurs et aux éditeurs.</p></div>';
			return;
		}
		$p = $id && self::TYPE === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ? get_post( $id ) : null;
		echo '<div class="wrap n360-admin n360-films" data-films>';
		if ( $p ) {
			echo '<p><a href="' . esc_url( self::url() ) . '">Tous les films</a></p><h1>' . esc_html( $p->post_title ) . '</h1>';
			self::fiche( $p );
		} else {
			echo '<h1>Films</h1>';
			self::avis();
			self::depot();
			echo '<div data-nouveau hidden>';
			self::fiche( null );
			echo '</div>';
			self::liste();
		}
		echo '</div>';
	}

	/**
	 * Message après une action.
	 */
	private static function avis() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Lecture seule.
		$ok = isset( $_GET['ok'] ) ? sanitize_key( $_GET['ok'] ) : '';
		$id = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
		// phpcs:enable
		$textes = array(
			'publie'   => 'est en ligne.',
			'garde'    => 'est à jour.',
			'masque'   => 'est enregistré et masqué. Mettez-le en ligne quand il est prêt.',
			'supprime' => 'est à la corbeille. Sa vidéo reste dans la médiathèque.',
			'retabli'  => 'est rétabli.',
		);
		if ( ! isset( $textes[ $ok ] ) || self::TYPE !== get_post_type( $id ) ) {
			return;
		}
		$suite = 'supprime' === $ok
			? ' <a href="' . esc_url( self::action( $id, 'retablir' ) ) . '">Annuler</a>'
			: ( 'publish' === get_post_status( $id ) ? ' <a href="' . esc_url( get_permalink( $id ) ) . '">Voir sur le site</a>' : '' );
		echo '<div class="notice notice-success is-dismissible"><p>« ' . esc_html( get_the_title( $id ) ) . ' » ' . esc_html( $textes[ $ok ] ) . $suite . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Liens échappés ci-dessus.
	}

	/**
	 * Zone de dépôt.
	 */
	private static function depot() {
		?>
		<section class="n360-bloc n360-depot" id="ajouter" data-depot>
			<input type="file" id="n360-depot" accept="video/mp4,video/webm,.mp4,.webm" multiple>
			<label for="n360-depot">
				<strong>Ajouter des films</strong>
				<span>Déposez vos vidéos MP4 ici, une ou plusieurs à la fois.</span>
				<span class="button button-primary button-hero" aria-hidden="true">Choisir des vidéos</span>
			</label>
			<p class="description">MP4 en H.264, idéalement moins de 20 Mo. La vidéo part en petits morceaux : la limite d’envoi de votre hébergement ne bloque pas, et un envoi coupé reprend où il s’est arrêté.</p>
			<ul class="n360-envois" data-envois hidden></ul>
			<p data-envois-fin hidden><a class="button button-primary" href="<?php echo esc_url( self::url() ); ?>">Afficher la liste à jour</a></p>
		</section>
		<?php
	}

	/**
	 * Formulaire d'un film.
	 *
	 * @param WP_Post|null $p Film, ou null pour un nouveau.
	 */
	private static function fiche( $p ) {
		$id     = $p ? $p->ID : 0;
		$f      = $p ? N360_Medias::film( $id ) : array( 'url' => '', 'affiche' => 0, 'textes' => '', 'youtube' => '' );
		$v      = function ( $nom ) use ( $id ) {
			return $id ? (string) n360_champ( $id, $nom ) : '';
		};
		$local  = $id && (int) $v( 'video' ) ? (string) wp_get_attachment_url( (int) $v( 'video' ) ) : '';
		$image  = $f['affiche'] ? (string) wp_get_attachment_image_url( $f['affiche'], 'medium_large' ) : '';
		$enligne = $p && 'publish' === $p->post_status;
		$choix  = function ( $type ) {
			$l = array( '' => 'Aucun' );
			foreach ( N360_Types::liste( $type ) as $c ) {
				$l[ $c->post_name ] = $c->post_title;
			}
			return $l;
		};
		$champ  = function ( $nom, $libelle, $type, $valeur, $aide = '', $options = array() ) {
			N360_Reglages::champ( 'f[' . $nom . ']', array( $libelle, $type, '', $aide, $options ), $valeur );
		};
		?>
		<form class="n360-fiche" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-fiche="<?php echo esc_attr( $id ); ?>">
			<?php wp_nonce_field( 'n360_film' ); ?>
			<input type="hidden" name="action" value="n360_film">
			<input type="hidden" name="film" value="<?php echo esc_attr( $id ); ?>">
			<?php foreach ( array( 'video', 'duree', 'largeur', 'hauteur' ) as $n ) : ?>
				<input type="hidden" name="f[<?php echo esc_attr( $n ); ?>]" value="" data-valeur="<?php echo esc_attr( $n ); ?>" disabled>
			<?php endforeach; ?>
			<div class="n360-fiche__grille">
				<div class="n360-bloc n360-fiche__video">
					<h2>Vidéo et image</h2>
					<video data-lecteur muted playsinline controls preload="metadata"<?php echo $local ? ' src="' . esc_url( $local ) . '"' : ' hidden'; ?>></video>
					<?php if ( ! $local && $f['youtube'] ) : ?>
						<p>Ce film vient de YouTube. Envoyez un fichier pour le remplacer.</p>
					<?php elseif ( $p && ! $local ) : ?>
						<p data-vide>Ce film n’a pas encore de vidéo.</p>
					<?php endif; ?>
					<div class="n360-envoi" data-envoi hidden>
						<div class="n360-barre"><span></span></div>
						<p role="status" data-envoi-etat></p>
						<button type="button" class="button" data-reprendre hidden>Reprendre l’envoi</button>
					</div>
					<p class="n360-alerte" data-alerte hidden></p>
					<p class="n360-fiche__fichier"><input type="file" id="n360-remplacer-<?php echo esc_attr( $id ); ?>" accept="video/mp4,video/webm,.mp4,.webm" data-remplacer><label class="button" for="n360-remplacer-<?php echo esc_attr( $id ); ?>"><?php echo $local ? 'Remplacer la vidéo' : 'Choisir une vidéo'; ?></label></p>
					<div data-image-zone<?php echo $local ? '' : ' hidden'; ?>>
						<h3>Image du film</h3>
						<p class="description">Déplacez le curseur : l’image affichée sur le site est celle où il s’arrête.</p>
						<p><label class="screen-reader-text" for="n360-moment-<?php echo esc_attr( $id ); ?>">Moment de l’image</label><input type="range" id="n360-moment-<?php echo esc_attr( $id ); ?>" min="0" max="100" step="0.1" value="0" data-moment></p>
					</div>
					<div class="n360-fiche__image">
						<img src="<?php echo esc_url( $image ? $image : 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==' ); ?>" alt="" data-image<?php echo $image ? '' : ' hidden'; ?>>
						<p>
							<input type="file" id="n360-image-<?php echo esc_attr( $id ); ?>" name="image" accept="image/jpeg,image/png,image/webp" data-image-fichier><label class="button" for="n360-image-<?php echo esc_attr( $id ); ?>">Importer une image</label>
							<button type="button" class="button-link" data-image-annuler hidden>Garder l’ancienne image</button>
						</p>
					</div>
				</div>
				<div class="n360-bloc n360-fiche__textes">
					<h2>Présentation</h2>
					<?php
					$champ( 'titre', 'Titre', 'texte', $p ? $p->post_title : '' );
					$champ( 'phrase', 'Phrase de présentation', 'zone', $p ? $p->post_excerpt : '', 'Affichée sous le film. Une ou deux phrases : ce qu’on y voit, pour qui.' );
					$champ( 'client', 'Réalisé pour', 'texte', $v( 'client' ), 'Nom du client. Laissez vide pour un film de l’agence.' );
					$champ( 'service', 'Service illustré', 'choix', $v( 'service' ), '', $choix( 'nc_service' ) );
					$champ( 'projet', 'Réalisation liée', 'choix', $v( 'projet' ), '', $choix( 'nc_project' ) );
					?>
				</div>
			</div>
			<details class="n360-bloc n360-plus">
				<summary>Histoire du film, paroles et sous-titres</summary>
				<?php
				$champ( 'histoire', 'Histoire du film', 'riche', $p ? self::en_texte( $p->post_content ) : '', 'Lue sur la page du film et par Google. Laissez une ligne vide entre deux paragraphes.' );
				$champ( 'transcription', 'Paroles et textes à l’écran', 'zone', $v( 'transcription' ), 'Une ligne par phrase. Utile aux personnes sourdes et au référencement.' );
				?>
				<div class="n360-champ">
					<label for="n360-textes-<?php echo esc_attr( $id ); ?>">Sous-titres (.vtt ou .srt)</label>
					<?php if ( $f['textes'] ) : ?>
						<p><?php echo esc_html( basename( $f['textes'] ) ); ?> <label><input type="checkbox" name="f[retirer_textes]" value="1"> Retirer</label></p>
					<?php endif; ?>
					<input type="file" id="n360-textes-<?php echo esc_attr( $id ); ?>" name="textes" accept=".vtt,.srt,text/vtt">
					<p class="description">Affichés quand le film est lu sans le son. Un fichier .srt, celui de CapCut par exemple, est converti tout seul.</p>
				</div>
			</details>
			<details class="n360-bloc n360-plus">
				<summary>Référencement et autres réglages</summary>
				<?php
				$champ( 'seo_titre', 'Titre dans Google', 'texte', $v( 'seo_titre' ), '60 caractères environ. Vide : le titre du film est utilisé.' );
				$champ( 'seo_description', 'Description dans Google', 'zone', $v( 'seo_description' ), '150 caractères environ. Vide : la phrase de présentation est utilisée.' );
				$champ( 'video_url', 'Adresse YouTube', 'url', $v( 'video_url' ), 'Seulement si le film n’est pas envoyé ici.' );
				$champ( 'apercu', 'Aperçu au survol, à partir de la seconde', 'nombre', $v( 'apercu' ) );
				$champ( 'carton', 'Début du carton de fin, en secondes', 'nombre', $v( 'carton' ), 'Pour le film de l’accueil : dans le logo, il repart avant ce carton, dont le texte serait coupé.' );
				if ( $p ) {
					echo '<p><a href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=edit' ) ) . '">Ouvrir la fiche WordPress</a> pour les réglages rares : version horizontale, extrait en boucle, image de partage.</p>';
				}
				?>
			</details>
			<p class="n360-fiche__envoi">
				<?php if ( $enligne ) : ?>
					<button class="button button-primary button-hero" name="etat" value="">Enregistrer</button>
					<a class="button button-hero" href="<?php echo esc_url( get_permalink( $p ) ); ?>">Voir sur le site</a>
				<?php else : ?>
					<button class="button button-primary button-hero" name="etat" value="publier">Mettre en ligne</button>
					<button class="button button-hero" name="etat" value="masquer">Enregistrer sans publier</button>
				<?php endif; ?>
				<?php if ( ! $p ) : ?>
					<a class="button-link" href="<?php echo esc_url( self::url() ); ?>">Annuler</a>
				<?php endif; ?>
				<span role="status" data-attente></span>
			</p>
		</form>
		<?php
	}

	/**
	 * Paragraphes simples présentés sans balises, pour la saisie.
	 *
	 * @param string $html Contenu.
	 * @return string
	 */
	private static function en_texte( $html ) {
		$html = preg_replace( '/<!--.*?-->/s', '', (string) $html );
		$html = preg_replace( array( '~</p>\s*<p[^>]*>~i', '~<p[^>]*>|</p>~i', '~<br\s*/?>~i' ), array( "\n\n", '', "\n" ), $html );
		return trim( html_entity_decode( $html, ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Liste des films.
	 */
	private static function liste() {
		$films  = self::tous();
		$heros  = self::film_accueil();
		$jetes  = (int) wp_count_posts( self::TYPE )->trash;
		$formes = array( '9:16' => 'vertical', '16:9' => 'horizontal', '1:1' => 'carré' );
		?>
		<section class="n360-bloc">
			<h2><?php echo esc_html( count( $films ) > 1 ? count( $films ) . ' films' : ( $films ? '1 film' : 'Aucun film pour le moment' ) ); ?></h2>
			<?php if ( count( $films ) > 1 ) : ?>
				<p class="description">L’ordre de cette liste est celui du site. Faites glisser un film, ou utilisez les flèches.</p>
			<?php endif; ?>
			<p role="status" class="screen-reader-text" data-ordre-etat></p>
			<ol class="n360-films__liste" data-liste>
				<?php
				foreach ( $films as $p ) :
					$f     = N360_Medias::film( $p->ID );
					$ligne = 'publish' === $p->post_status;
					$infos = array_filter( array( $f['duree'] ? n360_duree( $f['duree'] ) : '', $f['url'] ? $formes[ $f['format'] ] : '', $f['client'] ? 'pour ' . $f['client'] : '' ) );
					$fiche = self::url( array( 'film' => $p->ID ) );
					?>
					<li data-id="<?php echo esc_attr( $p->ID ); ?>" data-nom="<?php echo esc_attr( $p->post_title ); ?>">
						<span class="n360-films__poignee" aria-hidden="true"></span>
						<a class="n360-films__vue" href="<?php echo esc_url( $fiche ); ?>" tabindex="-1" aria-hidden="true"><?php echo $f['affiche'] ? wp_get_attachment_image( $f['affiche'], 'medium', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : ''; ?></a>
						<div class="n360-films__infos">
							<strong><a href="<?php echo esc_url( $fiche ); ?>"><?php echo esc_html( $p->post_title ); ?></a></strong>
							<p><?php echo esc_html( ucfirst( implode( ', ', $infos ) ) ); ?></p>
							<p class="n360-films__etats">
								<span class="n360-etat <?php echo $ligne ? 'est-ligne' : 'est-masque'; ?>"><?php echo $ligne ? 'En ligne' : 'Masqué'; ?></span>
								<?php if ( $heros === $p->ID ) : ?>
									<span class="n360-etat est-accueil">Film de l’accueil</span>
								<?php endif; ?>
								<?php if ( ! $f['url'] && ! $f['youtube'] ) : ?>
									<span class="n360-etat est-vide">Sans vidéo</span>
								<?php endif; ?>
							</p>
							<?php if ( $heros === $p->ID && ! $f['legere'] && $f['poids'] > 1.5 * MB_IN_BYTES ) : ?>
								<p class="description">Il pèse <?php echo esc_html( size_format( $f['poids'], 1 ) ); ?>. Sur téléphone, il attend un appui pour ne pas ralentir l’accueil.</p>
							<?php endif; ?>
						</div>
						<div class="n360-films__actions">
							<a class="button" href="<?php echo esc_url( $fiche ); ?>">Modifier<span class="screen-reader-text"> <?php echo esc_html( $p->post_title ); ?></span></a>
							<?php if ( $ligne ) : ?>
								<a class="button-link" href="<?php echo esc_url( get_permalink( $p ) ); ?>">Voir</a>
							<?php endif; ?>
							<a class="button-link" href="<?php echo esc_url( self::action( $p->ID, $ligne ? 'masquer' : 'publier' ) ); ?>"><?php echo $ligne ? 'Masquer' : 'Mettre en ligne'; ?></a>
							<a class="button-link n360-films__jeter" href="<?php echo esc_url( self::action( $p->ID, 'supprimer' ) ); ?>" data-supprimer="<?php echo esc_attr( $p->post_title ); ?>">Supprimer</a>
						</div>
						<div class="n360-films__ordre">
							<button type="button" class="button" data-sens="-1" aria-label="<?php echo esc_attr( 'Monter ' . $p->post_title ); ?>">↑</button>
							<button type="button" class="button" data-sens="1" aria-label="<?php echo esc_attr( 'Descendre ' . $p->post_title ); ?>">↓</button>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $jetes ) : ?>
				<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_status=trash&post_type=' . self::TYPE ) ); ?>">Corbeille (<?php echo esc_html( $jetes ); ?>)</a></p>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Film joué dans le logo de l'accueil.
	 *
	 * @return int
	 */
	public static function film_accueil() {
		$d = json_decode( (string) get_post_meta( (int) get_option( 'page_on_front' ), '_elementor_data', true ), true );
		$f = 0;
		$l = function ( $elements ) use ( &$l, &$f ) {
			foreach ( (array) $elements as $e ) {
				if ( isset( $e['widgetType'] ) && 'n360-hero' === $e['widgetType'] && ! empty( $e['settings']['film_lie'] ) ) {
					$p = N360_Sections::contenu( $e['settings']['film_lie'] );
					$f = $p ? (int) $p->ID : 0;
				}
				if ( ! empty( $e['elements'] ) ) {
					$l( $e['elements'] );
				}
			}
		};
		$l( $d );
		return $f;
	}
}
