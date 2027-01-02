<?php
/**
 * Installation du contenu : médias, services, réalisations, films, pages Elementor, menus et réglages.
 *
 * Chaque étape est courte, pour passer sur un hébergement mutualisé, et peut être relancée sans doublon.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Installateur {

	/** Médias traités à chaque étape. */
	const LOT = 4;

	/** Dossier de l'ancienne extension du site, remplacée par celle-ci. */
	const ANCIENNE = 'nasir-consulting-core';

	/** @var bool Remplacer les textes et les pages déjà présents. */
	private static $remplacer = false;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 14 );
		add_action( 'admin_init', array( __CLASS__, 'bienvenue' ) );
		add_action( 'admin_notices', array( __CLASS__, 'avis' ) );
		add_action( 'wp_ajax_n360_installer', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_post_n360_ancienne', array( __CLASS__, 'retirer_ancienne' ) );
	}

	public static function menu() {
		add_submenu_page( 'nasir-360', 'Installer le contenu', 'Installer le contenu', 'manage_options', 'nasir-360-installer', array( __CLASS__, 'page' ) );
	}

	/**
	 * Après l'activation, ouvre directement l'écran d'installation.
	 */
	public static function bienvenue() {
		if ( ! get_transient( 'n360_bienvenue' ) || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_transient( 'n360_bienvenue' );
		if ( isset( $_GET['activate-multi'] ) || get_option( 'n360_installe' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Lecture seule.
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=nasir-360-installer' ) );
		exit;
	}

	/**
	 * L'ancienne extension, si elle est encore active.
	 *
	 * @return string Son fichier, ou une chaîne vide.
	 */
	private static function ancienne() {
		foreach ( (array) get_option( 'active_plugins', array() ) as $fichier ) {
			if ( 0 === strpos( (string) $fichier, self::ANCIENNE ) ) {
				return (string) $fichier;
			}
		}
		return '';
	}

	/**
	 * Rappel tant que l'ancienne extension est encore active.
	 */
	public static function avis() {
		if ( current_user_can( 'manage_options' ) && self::a_jour() === false ) {
			$ecran = get_current_screen();
			if ( ! $ecran || false === strpos( $ecran->id, 'nasir-360-installer' ) ) {
				echo '<div class="notice notice-info"><p><strong>Nasir 360 ' . esc_html( N360_VERSION ) . ' :</strong> nouveaux films, accueil réorganisé, études de cas et formulaire complété. Mettez le contenu à jour pour en profiter. <a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=nasir-360-installer' ) ) . '">Mettre le contenu à jour</a></p></div>';
			}
		}
		if ( ! current_user_can( 'activate_plugins' ) || ! self::ancienne() ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>Nasir 360</strong> remplace l’extension « Nasir Consulting Core », encore active. Vos services, réalisations et références restent en place. '
			. '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=n360_ancienne' ), 'n360_ancienne' ) ) . '">Désactiver l’ancienne extension</a></p></div>';
	}

	public static function retirer_ancienne() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( 'Action réservée aux administrateurs.' );
		}
		check_admin_referer( 'n360_ancienne' );
		$fichier = self::ancienne();
		if ( $fichier ) {
			deactivate_plugins( $fichier );
		}
		update_option( 'n360_regles', '' );
		wp_safe_redirect( admin_url( 'admin.php?page=nasir-360-installer' ) );
		exit;
	}

	/**
	 * Le contenu installé suit-il la version de l'extension ?
	 *
	 * @return bool|null Null si rien n'est encore installé.
	 */
	public static function a_jour() {
		if ( ! get_option( 'n360_installe' ) ) {
			return null;
		}
		return version_compare( (string) get_option( 'n360_contenu', '1.0.0' ), N360_VERSION, '>=' );
	}

	/**
	 * Contenus d'exemple créés par WordPress, reconnus à leur adresse et à leur texte.
	 *
	 * @return int[]
	 */
	public static function exemples() {
		$ids = array();
		foreach ( array( 'post' => array( 'bonjour-tout-le-monde', 'hello-world' ), 'page' => array( 'page-d-exemple', 'sample-page' ) ) as $type => $slugs ) {
			foreach ( $slugs as $slug ) {
				$p = get_page_by_path( $slug, OBJECT, $type );
				if ( $p && 'trash' !== $p->post_status && preg_match( '/Bienvenue sur WordPress|Welcome to WordPress|Ceci est une page d.exemple|This is an example page/iu', $p->post_content ) ) {
					$ids[] = (int) $p->ID;
				}
			}
		}
		return $ids;
	}

	/**
	 * Écran d'installation.
	 */
	public static function page() {
		$fait      = get_option( 'n360_installe' );
		$retard    = false === self::a_jour();
		$films     = count( N360_Paquets::films() );
		$elementor = N360_Elementor::actif();
		?>
		<div class="wrap n360-admin">
			<h1>Installer le contenu</h1>
			<div class="n360-bloc">
				<p>Cet écran prépare tout le site en une fois : pages, services, solutions, réalisations, films, références, équipe, menus, redirections et réglages de référencement.</p>
				<ul class="ul-disc">
					<li>Les contenus déjà présents sont reconnus à leur adresse : aucun doublon, aucune adresse perdue.</li>
					<li>Une copie des textes, des pages et des réglages est gardée avant tout changement. Le retour arrière se trouve dans Nasir 360 > Mise en ligne.</li>
					<li>L’article et la page d’exemple de WordPress sont mis à la corbeille, et le nom « Mon site » devient « Nasir Consulting ».</li>
					<li><?php echo $films ? 'Paquets de films actifs : ' . esc_html( $films ) . ' films complets seront ajoutés.' : 'Activez aussi les quatre paquets « Nasir 360 Films » pour ajouter les films complets. Ils peuvent aussi être installés après.'; ?></li>
					<li><?php echo $elementor ? 'Elementor est actif : chaque page sera modifiable avec lui.' : '<strong>Elementor n’est pas actif.</strong> Les pages s’afficheront, mais activez-le d’abord pour pouvoir les modifier.'; ?></li>
				</ul>
				<p><label><input type="checkbox" name="n360_remplacer" value="1" <?php checked( ! $fait || $retard ); ?>> Remplacer le contenu des pages et des fiches déjà présentes par la nouvelle version</label></p>
				<?php if ( $retard ) : ?>
					<p class="description">Le contenu installé date de la version <?php echo esc_html( get_option( 'n360_contenu', '1.0.0' ) ); ?>. Laissez la case cochée pour recevoir la nouvelle version. Si vous avez déjà modifié des pages, décochez-la : seuls les éléments manquants seront ajoutés.</p>
				<?php elseif ( $fait ) : ?>
					<p class="description">Le contenu a déjà été installé le <?php echo esc_html( wp_date( 'j F Y à H:i', (int) $fait ) ); ?>. Ne cochez cette case que pour repartir des textes d’origine.</p>
				<?php endif; ?>
				<p><button type="button" class="button button-primary button-hero" data-installer="<?php echo esc_attr( wp_create_nonce( 'n360_installer' ) ); ?>" data-vitesse="<?php echo esc_attr( wp_create_nonce( 'n360_vitesse' ) ); ?>"><?php echo $retard ? 'Mettre le contenu à jour' : ( $fait ? 'Relancer l’installation' : 'Installer le site' ); ?></button></p>
				<div data-progres hidden>
					<div class="n360-barre"><span></span></div>
					<p role="status" data-etat>Préparation…</p>
				</div>
				<div data-fin hidden>
					<p><strong>Le site est prêt.</strong></p>
					<p><a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Voir le site</a>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=nasir-360' ) ); ?>">Vérifier les coordonnées</a>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=nasir-360-lancement' ) ); ?>">Préparer la mise en ligne</a></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Une étape, demandée par l'écran d'installation.
	 */
	public static function ajax() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'n360_installer', 'jeton', false ) ) {
			wp_send_json_error( 'Session expirée. Rechargez la page.' );
		}
		$n   = isset( $_POST['etape'] ) ? absint( $_POST['etape'] ) : 0;
		$res = self::etape( $n, ! empty( $_POST['remplacer'] ) );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}
		wp_send_json_success( $res );
	}

	/**
	 * Exécute une étape.
	 *
	 * @param int  $n         Numéro.
	 * @param bool $remplacer Remplacer l'existant.
	 * @return array|WP_Error
	 */
	public static function etape( $n, $remplacer ) {
		$etapes = self::etapes();
		if ( ! isset( $etapes[ $n ] ) ) {
			return new WP_Error( 'n360', 'Étape inconnue.' );
		}
		self::$remplacer = (bool) $remplacer;
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- Interdit chez certains hébergeurs.
		}
		wp_raise_memory_limit( 'image' );
		try {
			call_user_func( array( __CLASS__, $etapes[ $n ][1] ), $etapes[ $n ][2] );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'n360', $etapes[ $n ][0] . ' : ' . $e->getMessage() );
		}
		$total = count( $etapes );
		$suite = $n + 1 < $total ? $n + 1 : null;
		return array(
			'progres' => (int) round( 100 * ( $n + 1 ) / $total ),
			'texte'   => null === $suite ? 'Terminé.' : $etapes[ $suite ][0] . '…',
			'suite'   => $suite,
		);
	}

	/**
	 * Liste des étapes : [ libellé, méthode, argument ].
	 *
	 * @return array[]
	 */
	public static function etapes() {
		$e    = array( array( 'Préparation', 'preparer', null ), array( 'Nettoyage', 'nettoyer', null ) );
		$lots = array_chunk( array_keys( self::fichiers() ), self::LOT );
		foreach ( $lots as $i => $lot ) {
			$e[] = array( 'Images et films, ' . ( $i + 1 ) . ' sur ' . count( $lots ), 'medias', $lot );
		}
		$noms = array(
			'nc_service'     => 'Services',
			'n360_film'      => 'Films',
			'n360_solution'  => 'Solutions',
			'nc_project'     => 'Réalisations',
			'nc_partner'     => 'Références',
			'nc_testimonial' => 'Témoignages',
			'nc_team'        => 'Équipe',
			'post'           => 'Articles',
		);
		foreach ( $noms as $type => $nom ) {
			$e[] = array( $nom, 'contenus', $type );
		}
		foreach ( N360_Paquets::films() as $fichier => $f ) {
			$e[] = array( $f[3], 'film_complet', $fichier );
		}
		foreach ( array_keys( self::pages()['page'] ) as $slug ) {
			$e[] = array( 'Page « ' . self::pages()['page'][ $slug ]['titre'] . ' »', 'page_du_site', $slug );
		}
		$e[] = array( 'Pages des solutions', 'pages_solutions', null );
		foreach ( array_keys( self::pages()['nc_service'] ) as $slug ) {
			$e[] = array( 'Pages des services', 'page_service', $slug );
		}
		$e[] = array( 'Menus', 'menus', null );
		$e[] = array( 'Réglages et redirections', 'reglages', null );
		return $e;
	}

	/* ---------------------------------------------------------------- Données */

	private static function fichiers() {
		static $f = null;
		if ( null === $f ) {
			$f = require N360_CHEMIN . 'contenu/medias.php';
		}
		return $f;
	}

	private static function donnees() {
		static $d = null;
		if ( null === $d ) {
			$d = require N360_CHEMIN . 'contenu/contenu.php';
		}
		return $d;
	}

	private static function pages() {
		static $p = null;
		if ( null === $p ) {
			$p = require N360_CHEMIN . 'contenu/pages.php';
		}
		return $p;
	}

	/**
	 * Texte fourni dans contenu/textes, avec ses liens adaptés à l'adresse du site.
	 *
	 * @param string $fichier Nom du fichier.
	 * @return string
	 */
	private static function texte( $fichier ) {
		$chemin = N360_CHEMIN . 'contenu/textes/' . basename( $fichier );
		return self::liens( is_readable( $chemin ) ? (string) file_get_contents( $chemin ) : '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Fichier local de l'extension.
	}

	/**
	 * Adapte les liens internes d'un texte fourni à un site installé dans un sous-dossier.
	 *
	 * @param string $t Texte.
	 * @return string
	 */
	private static function liens( $t ) {
		$base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
		return $base ? str_replace( 'href="/', 'href="' . $base . '/', $t ) : $t;
	}

	/* ---------------------------------------------------------------- Médias */

	/**
	 * Ajoute un lot de fichiers à la médiathèque.
	 *
	 * @param string[] $noms Fichiers.
	 */
	private static function medias( $noms ) {
		foreach ( $noms as $nom ) {
			self::media( $nom );
		}
	}

	/**
	 * Ajoute un film complet fourni par un paquet.
	 *
	 * @param string $nom Fichier.
	 */
	private static function film_complet( $nom ) {
		N360_Paquets::ajouter( $nom );
	}

	/**
	 * Contenu d'exemple de WordPress à la corbeille ; nom du site et heure de Dakar, s'ils sont restés par défaut.
	 */
	private static function nettoyer() {
		foreach ( self::exemples() as $id ) {
			wp_trash_post( $id );
		}
		if ( in_array( trim( (string) get_option( 'blogname' ) ), N360_Lancement::NOMS_DEFAUT, true ) ) {
			update_option( 'blogname', n360_reglage( 'marque', 'Nasir Consulting' ) );
		}
		$d = trim( (string) get_option( 'blogdescription' ) );
		if ( in_array( $d, array_merge( N360_Lancement::NOMS_DEFAUT, array( 'Just another WordPress site', 'Un site utilisant WordPress' ) ), true ) ) {
			update_option( 'blogdescription', 'Agence de communication 360° à Dakar' );
		}
		// WordPress en français démarre à l'heure de Paris. Un autre choix, fait à la main, est respecté.
		if ( 'Europe/Paris' === get_option( 'timezone_string' ) ) {
			update_option( 'timezone_string', 'Africa/Dakar' );
			update_option( 'gmt_offset', '' );
		}
	}

	/**
	 * Média déjà ajouté, ou 0.
	 *
	 * @param string $nom Fichier.
	 * @return int
	 */
	public static function media_connu( $nom ) {
		$t = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => '_n360_source', // phpcs:ignore WordPress.DB.SlowDBQuery -- Installation seulement.
				'meta_value'  => $nom, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $t && file_exists( (string) get_attached_file( $t[0] ) ) ? (int) $t[0] : 0;
	}

	/**
	 * Ajoute un fichier à la médiathèque, une seule fois.
	 *
	 * @param string $nom    Fichier.
	 * @param string $chemin Emplacement, si différent du dossier de l'extension.
	 * @param array  $infos  Titre et texte alternatif.
	 * @return int
	 */
	public static function media( $nom, $chemin = '', $infos = array() ) {
		$id = self::media_connu( $nom );
		if ( $id ) {
			return $id;
		}
		$chemin = $chemin ? $chemin : N360_CHEMIN . 'contenu/medias/' . $nom;
		if ( ! is_readable( $chemin ) ) {
			return 0;
		}
		$fichiers = self::fichiers();
		$infos    = $infos ? $infos : ( isset( $fichiers[ $nom ] ) ? $fichiers[ $nom ] : array( '', '' ) );
		$envoi    = wp_upload_dir();
		if ( ! empty( $envoi['error'] ) ) {
			throw new RuntimeException( esc_html( $envoi['error'] ) );
		}
		wp_mkdir_p( $envoi['path'] );
		$libre = wp_unique_filename( $envoi['path'], $nom );
		$cible = trailingslashit( $envoi['path'] ) . $libre;
		if ( ! copy( $chemin, $cible ) ) {
			throw new RuntimeException( 'le dossier des médias n’accepte pas de nouveau fichier.' );
		}
		$type = wp_check_filetype( $libre );
		$id   = wp_insert_attachment(
			array(
				'post_mime_type' => $type['type'] ? $type['type'] : 'image/webp',
				'post_title'     => $infos[0] ? $infos[0] : preg_replace( '/\.\w+$/', '', $nom ),
				'post_status'    => 'inherit',
				'guid'           => trailingslashit( $envoi['url'] ) . $libre,
			),
			$cible,
			0,
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( esc_html( $id->get_error_message() ) );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		update_post_meta( $id, '_n360_source', $nom );
		if ( ! empty( $infos[1] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $infos[1] );
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $cible ) );
		return (int) $id;
	}

	/* ---------------------------------------------------------------- Contenus */

	/**
	 * Contenu existant, retrouvé par son adresse.
	 *
	 * @param string $type Type.
	 * @param string $slug Identifiant.
	 * @return int
	 */
	private static function trouver( $type, $slug ) {
		$t = get_posts(
			array(
				'post_type'        => $type,
				'name'             => $slug,
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts'      => 1,
				'fields'           => 'ids',
				'suppress_filters' => false,
			)
		);
		return $t ? (int) $t[0] : 0;
	}

	/**
	 * Retrouve un contenu dont l'adresse a pu être créée autrement : même titre, même type.
	 *
	 * @param string $type  Type.
	 * @param string $titre Titre.
	 * @return int
	 */
	private static function trouver_titre( $type, $titre ) {
		$t = get_posts( array( 'post_type' => $type, 'title' => $titre, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
		return $t ? (int) $t[0] : 0;
	}

	/**
	 * Installe tous les contenus d'un type.
	 *
	 * @param string $type Type.
	 */
	private static function contenus( $type ) {
		$d     = self::donnees();
		$ordre = 0;
		foreach ( $d[ $type ] as $slug => $c ) {
			$ordre += 10;
			self::fiche( $type, $slug, $c, $ordre );
		}
	}

	/**
	 * Installe ou met à jour une fiche.
	 *
	 * @param string   $type  Type.
	 * @param string   $slug  Identifiant.
	 * @param array    $c     Contenu fourni.
	 * @param int|null $ordre Place dans la liste, ou null pour garder la sienne.
	 * @return int
	 */
	private static function fiche( $type, $slug, $c, $ordre ) {
		$texte  = isset( $c['texte'] ) ? self::liens( $c['texte'] ) : '';
		if ( 'nc_service' === $type ) {
			$texte = self::texte( 'service-' . $slug . '.html' );
		} elseif ( 'post' === $type ) {
			$texte = self::texte( 'article-' . $slug . '.html' );
		}
		$id    = self::trouver( $type, $slug );
		if ( ! $id && in_array( $type, array( 'nc_partner', 'nc_team', 'nc_testimonial' ), true ) ) {
			foreach ( array_merge( array( $c['titre'] ), isset( $c['alias'] ) ? $c['alias'] : array() ) as $nom ) {
				$id = $id ? $id : self::trouver_titre( $type, $nom );
			}
		}
		// Un contenu qui a changé de nom : la fiche d'avant est reprise, avec sa place et ses liens.
		$repris = ! $id && ! empty( $c['ancien'] ) ? self::trouver( $type, $c['ancien'] ) : 0;
		$id     = $id ? $id : $repris;
		$neuf   = ! $id;
		N360_Secours::reprendre( $id );
		N360_Secours::noter( $id );
		$p = array(
			'post_type'    => $type,
			'post_status'  => 'publish',
			'post_title'   => $c['titre'],
			'post_name'    => $slug,
			'post_content' => $texte,
			'post_excerpt' => isset( $c['extrait'] ) ? $c['extrait'] : '',
			'menu_order'   => (int) $ordre,
			'comment_status' => 'closed',
		);
		if ( ! empty( $c['date'] ) ) {
			$p['post_date'] = $c['date'];
			if ( strtotime( $c['date'] ) > current_time( 'timestamp' ) ) { // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Comparaison à l'heure du site.
				unset( $p['post_date'] );
			}
		}
		if ( $neuf ) {
			$id = wp_insert_post( wp_slash( $p ), true );
			if ( ! is_wp_error( $id ) ) {
				N360_Secours::noter( $id, true );
			}
		} elseif ( 'post' === $type ) {
			$id = (int) $id; // Les articles déjà publiés ne sont jamais réécrits.
		} elseif ( self::$remplacer ) {
			$maj = array( 'ID' => $id, 'post_title' => $p['post_title'] );
			if ( null !== $ordre ) {
				$maj['menu_order'] = $ordre;
			}
			if ( $repris ) {
				self::oublier( $id );
				$maj['post_name'] = $slug; // L'ancienne adresse est redirigée toute seule.
				if ( 'n360_film' === $type ) {
					// Une nouvelle vidéo : Google attend sa date, pas celle de la précédente.
					$maj += array( 'post_date' => current_time( 'mysql' ), 'post_date_gmt' => current_time( 'mysql', true ), 'edit_date' => true );
				}
			}
			if ( $p['post_excerpt'] ) {
				$maj['post_excerpt'] = $p['post_excerpt'];
			}
			if ( $p['post_content'] ) {
				$maj['post_content'] = $p['post_content'];
			}
			$id = wp_update_post( wp_slash( $maj ), true );
		}
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( esc_html( $c['titre'] . ' : ' . $id->get_error_message() ) );
		}
		if ( ! empty( $c['image'] ) && ( $neuf || self::$remplacer || ! has_post_thumbnail( $id ) ) ) {
			$image = self::media( $c['image'] );
			if ( $image ) {
				set_post_thumbnail( $id, $image );
			}
		}
		self::champs( $id, isset( $c['champs'] ) ? $c['champs'] : array(), $neuf );
		if ( ! $neuf && self::$remplacer && isset( $c['champs']['defi'] ) ) {
			delete_post_meta( $id, '_n360_objectifs' ); // Repris dans « Le défi » depuis la version 1.1.
		}
		if ( ! empty( $c['secteur'] ) && ( $neuf || self::$remplacer || ! get_the_terms( $id, 'nc_sector' ) ) ) {
			self::secteur( $id, $c['secteur'][0], $c['secteur'][1] );
		}
		if ( 'post' === $type && $neuf ) {
			self::rubrique( $id );
		}
		return (int) $id;
	}

	/**
	 * Une fiche change de nom : ce qui décrivait l'ancien contenu s'efface, vidéos et textes pour Google compris.
	 *
	 * @param int $id Fiche.
	 */
	private static function oublier( $id ) {
		foreach ( array( 'video', 'video_large', 'video_legere', 'video_url', 'boucle', 'apercu', 'carton', 'soustitres', 'centre' ) as $cle ) {
			delete_post_meta( $id, '_n360_' . $cle );
		}
		foreach ( array( 'title', 'metadesc', 'opengraph-title', 'opengraph-description', 'opengraph-image', 'opengraph-image-id', 'twitter-title', 'twitter-description', 'twitter-image', 'twitter-image-id' ) as $cle ) {
			delete_post_meta( $id, '_yoast_wpseo_' . $cle );
		}
	}

	/**
	 * Met à jour une seule fiche avec le contenu fourni, page Elementor comprise. Les autres ne bougent pas.
	 *
	 * @param string $type Type.
	 * @param string $slug Identifiant.
	 * @return int
	 */
	public static function une_fiche( $type, $slug ) {
		$d = self::donnees();
		if ( ! isset( $d[ $type ][ $slug ] ) ) {
			return 0;
		}
		$avant            = self::$remplacer;
		self::$remplacer = true;
		try {
			$id    = self::fiche( $type, $slug, $d[ $type ][ $slug ], null );
			$pages = self::pages();
			if ( $id && 'n360_solution' === $type && isset( $pages[ $type ][ $slug ] ) ) {
				self::construire( $id, $pages[ $type ][ $slug ]['sections'] );
			}
			// Yoast enverrait l'image à la une, en WebP : WhatsApp et Facebook lisent mieux l'image de partage.
			$image = $id && defined( 'WPSEO_VERSION' ) && ! get_post_meta( $id, '_yoast_wpseo_opengraph-image', true ) ? (int) n360_champ( $id, 'seo_image' ) : 0;
			if ( $image && wp_get_attachment_url( $image ) ) {
				update_post_meta( $id, '_yoast_wpseo_opengraph-image', wp_get_attachment_url( $image ) );
				update_post_meta( $id, '_yoast_wpseo_opengraph-image-id', $image );
			}
		} finally {
			self::$remplacer = $avant;
		}
		return $id;
	}

	/**
	 * Fichiers fournis avec l'extension.
	 *
	 * @return string[]
	 */
	public static function noms_medias() {
		return array_keys( self::fichiers() );
	}

	/**
	 * Réglages d'un bloc au format d'Elementor, avec ses valeurs d'origine.
	 *
	 * @param string $nom      Section.
	 * @param array  $reglages Valeurs qui les remplacent.
	 * @return array
	 */
	public static function reglages_widget( $nom, $reglages = array() ) {
		$w = self::widget( $nom, $reglages );
		return $w['settings'];
	}

	/**
	 * Réglages du premier bloc d'un type dans une page fournie.
	 *
	 * @param string $slug Page.
	 * @param string $nom  Section.
	 * @return array
	 */
	public static function reglages_page( $slug, $nom ) {
		$pages = self::pages();
		foreach ( $pages['page'][ $slug ]['sections'] as $s ) {
			if ( $nom === $s[0] ) {
				return self::reglages_widget( $nom, isset( $s[1] ) ? $s[1] : array() );
			}
		}
		return array();
	}

	/**
	 * Enregistre les champs d'un contenu.
	 *
	 * @param int   $id     Contenu.
	 * @param array $champs Champs.
	 * @param bool  $neuf   Contenu créé à l'instant.
	 */
	private static function champs( $id, $champs, $neuf ) {
		foreach ( $champs as $cle => $v ) {
			if ( 'livrables' === $cle ) {
				$v = self::livrables( $v );
			}
			$v = is_string( $v ) && '' !== $v && '@' === $v[0] ? self::media( substr( $v, 1 ) ) : $v;
			if ( ! $v ) {
				continue;
			}
			if ( $neuf || self::$remplacer || '' === (string) n360_champ( $id, $cle ) ) {
				update_post_meta( $id, '_n360_' . $cle, wp_slash( $v ) );
			}
		}
		// Yoast garde ses propres titres : ils sont seulement complétés quand ils manquent.
		foreach ( array( 'seo_titre' => '_yoast_wpseo_title', 'seo_description' => '_yoast_wpseo_metadesc' ) as $cle => $yoast ) {
			if ( ! empty( $champs[ $cle ] ) && defined( 'WPSEO_VERSION' ) && ! get_post_meta( $id, $yoast, true ) ) {
				update_post_meta( $id, $yoast, wp_slash( $champs[ $cle ] ) );
			}
		}
	}

	/**
	 * Traduit « @fichier | légende » en « identifiant | légende », une image par ligne.
	 *
	 * @param string $texte Liste fournie.
	 * @return string
	 */
	private static function livrables( $texte ) {
		$l = array();
		foreach ( n360_lignes( $texte ) as $ligne ) {
			$m  = array_map( 'trim', explode( '|', $ligne, 2 ) );
			$id = self::media( ltrim( $m[0], '@' ) );
			if ( $id ) {
				$l[] = $id . ( isset( $m[1] ) ? ' | ' . $m[1] : '' );
			}
		}
		return implode( "\n", $l );
	}

	/**
	 * Range une réalisation dans son secteur.
	 *
	 * @param int    $id   Réalisation.
	 * @param string $slug Identifiant du secteur.
	 * @param string $nom  Nom du secteur.
	 */
	private static function secteur( $id, $slug, $nom ) {
		$t = term_exists( $slug, 'nc_sector' );
		$t = $t ? $t : wp_insert_term( $nom, 'nc_sector', array( 'slug' => $slug ) );
		if ( ! is_wp_error( $t ) ) {
			wp_set_object_terms( $id, array( (int) $t['term_id'] ), 'nc_sector' );
		}
	}

	/**
	 * Range un article dans la rubrique « Blog », comme sur le site d'origine.
	 *
	 * @param int $id Article.
	 */
	private static function rubrique( $id ) {
		$t = term_exists( 'blog', 'category' );
		$t = $t ? $t : wp_insert_term( 'Blog', 'category', array( 'slug' => 'blog' ) );
		if ( ! is_wp_error( $t ) ) {
			wp_set_object_terms( $id, array( (int) $t['term_id'] ), 'category' );
		}
	}

	/* ---------------------------------------------------------------- Pages */

	/**
	 * Première étape : dossiers, adresses et réglages d'Elementor.
	 */
	private static function preparer() {
		N360_Secours::commencer();
		N360_Redirections::creer_table();
		if ( ! get_option( 'permalink_structure' ) ) {
			global $wp_rewrite;
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
		}
		N360_Secours::noter( (int) get_option( 'elementor_active_kit' ) );
		N360_Elementor::preparer_kit();
	}

	/**
	 * Crée ou reprend une page du site.
	 *
	 * @param string $slug Page.
	 */
	private static function page_du_site( $slug ) {
		$pages = self::pages();
		$c     = $pages['page'][ $slug ];
		$id    = 0;
		if ( 'accueil' === $slug && 'page' === get_option( 'show_on_front' ) ) {
			$id = (int) get_option( 'page_on_front' );
		}
		if ( 'blog' === $slug && ! $id ) {
			$id = (int) get_option( 'page_for_posts' );
		}
		foreach ( array_merge( array( $slug ), isset( $c['reprend'] ) ? $c['reprend'] : array() ) as $s ) {
			$id = $id && get_post( $id ) ? $id : self::trouver( 'page', $s );
		}
		$neuf = ! $id;
		N360_Secours::reprendre( $id );
		N360_Secours::noter( $id );
		if ( $neuf ) {
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $c['titre'], 'post_name' => $slug, 'comment_status' => 'closed' ) ), true );
			if ( is_wp_error( $id ) ) {
				throw new RuntimeException( esc_html( $id->get_error_message() ) );
			}
			N360_Secours::noter( $id, true );
		}
		if ( $neuf || self::$remplacer ) {
			// L'ancien modèle de page appartenait à l'ancien thème.
			delete_post_meta( $id, '_wp_page_template' );
			if ( ! $neuf && $c['titre'] !== get_the_title( $id ) ) {
				wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $c['titre'] ) ) );
			}
			if ( $c['sections'] ) {
				self::construire( $id, $c['sections'] );
			}
		}
		self::champs( $id, isset( $c['champs'] ) ? $c['champs'] : array(), $neuf );

		if ( 'accueil' === $slug ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		} elseif ( 'blog' === $slug ) {
			update_option( 'page_for_posts', $id );
		}
	}

	private static function pages_solutions() {
		$pages = self::pages();
		foreach ( $pages['n360_solution'] as $slug => $c ) {
			$id = self::trouver( 'n360_solution', $slug );
			if ( $id && ( self::$remplacer || ! get_post_meta( $id, '_elementor_data', true ) ) ) {
				self::construire( $id, $c['sections'] );
			}
		}
	}

	/**
	 * Page d'un service : en-tête, texte et prestations, exemples, autres services, appel.
	 *
	 * @param string $slug Service.
	 */
	private static function page_service( $slug ) {
		$id = self::trouver( 'nc_service', $slug );
		if ( ! $id || ( ! self::$remplacer && get_post_meta( $id, '_elementor_data', true ) ) ) {
			return;
		}
		$pages    = self::pages();
		$d        = self::donnees();
		$s        = $d['nc_service'][ $slug ];
		$sections = array_merge(
			array(
				array( 'entete', array( 'titre' => $s['enseigne'], 'hauteur' => '0.75', 'intro' => $s['extrait'] ) ),
				array( 'duo', array( 'fichier' => 'service-' . $slug . '.html' ) ),
			),
			$pages['nc_service'][ $slug ],
			array( array( 'voisins' ), array( 'appel' ) )
		);
		self::construire( $id, $sections );
	}

	/**
	 * Écrit une page au format d'Elementor. Sans Elementor, l'extension l'affiche elle-même.
	 *
	 * @param int   $id       Contenu.
	 * @param array $sections Sections.
	 */
	private static function construire( $id, $sections ) {
		$conteneurs = self::conteneurs();
		$toutes     = N360_Sections::toutes();
		$elements   = array();
		foreach ( $sections as $s ) {
			$nom = $s[0];
			$r   = isset( $s[1] ) ? $s[1] : array();
			if ( 'texte' === $nom ) {
				$bloc = self::bloc( array( self::texte_elementor( self::texte( $r['fichier'] ) ) ), $conteneurs, true );
			} elseif ( 'duo' === $nom ) {
				$bloc = self::duo( self::texte( $r['fichier'] ), $conteneurs );
			} else {
				$bloc = self::bloc( array( self::widget( $nom, $r ) ), $conteneurs );
			}
			// Nom lisible dans la structure de la page, à la place de « Conteneur ».
			$bloc['settings']['_title'] = isset( $toutes[ $nom ] ) ? $toutes[ $nom ]['nom'] : ( 'duo' === $nom ? 'Texte et prestations' : 'Texte' );
			$elements[]                 = $bloc;
		}

		// Une révision garde la version d'avant.
		if ( post_type_supports( get_post_type( $id ), 'revisions' ) ) {
			wp_save_post_revision( $id );
		}
		$actif = N360_Elementor::actif();
		$doc   = $actif ? \Elementor\Plugin::$instance->documents->get( $id, false ) : null;
		if ( $doc ) {
			$doc->set_is_built_with_elementor( true );
			$doc->save( array( 'elements' => $elements, 'settings' => array( 'post_status' => get_post_status( $id ) ) ) );
		}
		if ( ! $doc || ! get_post_meta( $id, '_elementor_data', true ) ) {
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', 'page' === get_post_type( $id ) ? 'wp-page' : 'wp-post' );
			update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.20.0' );
		}
	}

	/**
	 * Vrai si Elementor utilise les conteneurs, faux s'il en est resté aux sections et colonnes.
	 *
	 * @return bool
	 */
	private static function conteneurs() {
		if ( ! N360_Elementor::actif() || ! isset( \Elementor\Plugin::$instance->experiments ) ) {
			return true;
		}
		$x = \Elementor\Plugin::$instance->experiments;
		return ! $x->get_features( 'container' ) || $x->is_feature_active( 'container' );
	}

	private static function cle() {
		return substr( md5( wp_generate_uuid4() ), 0, 7 );
	}

	private static function zero() {
		return array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true );
	}

	/**
	 * Une bande pleine largeur, sans marge : chaque section gère ses propres espacements.
	 *
	 * @param array[] $widgets    Widgets.
	 * @param bool    $conteneurs Conteneurs ou sections.
	 * @param bool    $etroit     Texte seul, avec les marges de la page.
	 * @return array
	 */
	private static function bloc( $widgets, $conteneurs, $etroit = false ) {
		$classe = $etroit ? 'n360-texte-seul' : '';
		if ( $conteneurs ) {
			$r = array(
				'content_width'  => 'full',
				'flex_direction' => 'column',
				'flex_gap'       => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ),
				'padding'        => self::zero(),
			);
			if ( $classe ) {
				$r['css_classes'] = $classe;
			}
			return array( 'id' => self::cle(), 'elType' => 'container', 'isInner' => false, 'settings' => $r, 'elements' => $widgets );
		}
		$r = array( 'layout' => 'full_width', 'gap' => 'no', 'padding' => self::zero() );
		if ( $classe ) {
			$r['css_classes'] = $classe;
		}
		return array(
			'id'       => self::cle(),
			'elType'   => 'section',
			'isInner'  => false,
			'settings' => $r,
			'elements' => array(
				array( 'id' => self::cle(), 'elType' => 'column', 'isInner' => false, 'settings' => array( '_column_size' => 100, '_inline_size' => null, 'padding' => self::zero() ), 'elements' => $widgets ),
			),
		);
	}

	/**
	 * Texte à gauche, prestations à droite.
	 *
	 * @param string $texte      Texte.
	 * @param bool   $conteneurs Conteneurs ou sections.
	 * @return array
	 */
	private static function duo( $texte, $conteneurs ) {
		$gauche = array( self::texte_elementor( $texte ) );
		$droite = array( self::widget( 'prestations', array() ) );
		if ( $conteneurs ) {
			$colonne = function ( $largeur, $dedans, $classe ) {
				return array(
					'id'       => self::cle(),
					'elType'   => 'container',
					'isInner'  => true,
					'settings' => array(
						'content_width' => 'full',
						'width'         => array( 'unit' => '%', 'size' => $largeur, 'sizes' => array() ),
						'width_tablet'  => array( 'unit' => '%', 'size' => 100, 'sizes' => array() ),
						'width_mobile'  => array( 'unit' => '%', 'size' => 100, 'sizes' => array() ),
						'flex_direction' => 'column',
						'flex_gap'      => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ),
						'padding'       => self::zero(),
						'css_classes'   => $classe,
					),
					'elements' => $dedans,
				);
			};
			return array(
				'id'       => self::cle(),
				'elType'   => 'container',
				'isInner'  => false,
				'settings' => array(
					'content_width'         => 'full',
					'flex_direction'        => 'row',
					'flex_direction_tablet' => 'column',
					'flex_direction_mobile' => 'column',
					'flex_wrap'             => 'nowrap',
					'flex_gap'              => array( 'unit' => 'px', 'size' => 96, 'column' => '96', 'row' => '48', 'isLinked' => false ),
					'padding'               => self::zero(),
					'css_classes'           => 'n360-duo',
				),
				'elements' => array( $colonne( 62, $gauche, 'n360-duo__texte' ), $colonne( 38, $droite, 'n360-duo__aside' ) ),
			);
		}
		return array(
			'id'       => self::cle(),
			'elType'   => 'section',
			'isInner'  => false,
			'settings' => array( 'layout' => 'full_width', 'gap' => 'no', 'structure' => '20', 'css_classes' => 'n360-duo' ),
			'elements' => array(
				array( 'id' => self::cle(), 'elType' => 'column', 'isInner' => false, 'settings' => array( '_column_size' => 50, '_inline_size' => 62, 'css_classes' => 'n360-duo__texte' ), 'elements' => $gauche ),
				array( 'id' => self::cle(), 'elType' => 'column', 'isInner' => false, 'settings' => array( '_column_size' => 50, '_inline_size' => 38, 'css_classes' => 'n360-duo__aside' ), 'elements' => $droite ),
			),
		);
	}

	private static function texte_elementor( $html ) {
		return array( 'id' => self::cle(), 'elType' => 'widget', 'widgetType' => 'text-editor', 'isInner' => false, 'settings' => array( 'editor' => $html, '_css_classes' => 'n360-corps' ), 'elements' => array() );
	}

	/**
	 * Un de nos widgets, avec ses valeurs au format d'Elementor.
	 *
	 * @param string $nom      Section.
	 * @param array  $reglages Valeurs.
	 * @return array
	 */
	private static function widget( $nom, $reglages ) {
		$toutes = N360_Sections::toutes();
		$valeurs = array();
		foreach ( $toutes[ $nom ]['champs'] as $cle => $c ) {
			$v = array_key_exists( $cle, $reglages ) ? $reglages[ $cle ] : $c['defaut'];
			// Les valeurs sont écrites en entier : la page ne changera pas si un texte par défaut évolue.
			$valeurs[ $cle ] = self::valeur( $c, $v );
		}
		return array( 'id' => self::cle(), 'elType' => 'widget', 'widgetType' => 'n360-' . $nom, 'isInner' => false, 'settings' => $valeurs, 'elements' => array() );
	}

	/**
	 * Traduit une valeur : « @fichier » devient un média, « #type/identifiant » un contenu.
	 *
	 * @param array $c Champ.
	 * @param mixed $v Valeur.
	 * @return mixed
	 */
	private static function valeur( $c, $v ) {
		switch ( $c['type'] ) {
			case 'image':
			case 'video':
				if ( is_string( $v ) && '' !== $v && '@' === $v[0] ) {
					$id = self::media( substr( $v, 1 ) );
					return array( 'url' => $id ? (string) wp_get_attachment_url( $id ) : '', 'id' => $id ? $id : '' );
				}
				return is_array( $v ) ? $v : array( 'url' => (string) $v, 'id' => '' );
			case 'lien':
				return is_array( $v ) ? $v : array( 'url' => (string) $v, 'is_external' => '', 'nofollow' => '', 'custom_attributes' => '' );
			case 'contenu':
				return self::reference( $v );
			case 'contenus':
				return array_values( array_filter( array_map( array( __CLASS__, 'reference' ), (array) $v ) ) );
			case 'liste':
				$lignes = array();
				foreach ( (array) $v as $ligne ) {
					$ligne = is_array( $ligne ) ? $ligne : array( key( $c['champs'] ) => $ligne );
					$l     = array( '_id' => self::cle() );
					foreach ( $c['champs'] as $cle => $s ) {
						$l[ $cle ] = self::valeur( $s, array_key_exists( $cle, $ligne ) ? $ligne[ $cle ] : $s['defaut'] );
					}
					$lignes[] = $l;
				}
				return $lignes;
		}
		return $v;
	}

	private static function reference( $v ) {
		if ( is_string( $v ) && '' !== $v && '#' === $v[0] ) {
			list( $type, $slug ) = explode( '/', substr( $v, 1 ), 2 );
			$id = self::trouver( $type, $slug );
			return $id ? (string) $id : '';
		}
		return is_scalar( $v ) ? (string) $v : '';
	}

	/* ---------------------------------------------------------------- Menus et réglages */

	/**
	 * Menus principal et de pied de page.
	 */
	private static function menus() {
		$page = function ( $slug ) {
			return array( 'page', self::trouver( 'page', $slug ) );
		};
		$tous = function ( $type ) {
			$l = array();
			foreach ( N360_Types::liste( $type ) as $p ) {
				$l[] = array( array( $type, $p->ID ), $p->post_title );
			}
			return $l;
		};
		$menus = array(
			'n360_principal' => array(
				'Menu principal',
				array(
					array( $page( 'agence' ), 'L’agence', array( array( $page( 'agence' ), 'Qui sommes-nous' ), array( $page( 'equipe' ), 'L’équipe' ) ) ),
					array( $page( 'nos-services' ), 'Services', $tous( 'nc_service' ) ),
					array( $page( 'solutions' ), 'Solutions', $tous( 'n360_solution' ) ),
					array( $page( 'tarifs' ), 'Tarifs' ),
					array( $page( 'nos-realisations' ), 'Réalisations' ),
					array( $page( 'films' ), 'Films' ),
					array( $page( 'blog' ), 'Blog' ),
					array( $page( 'contact' ), 'Contact' ),
				),
			),
			'n360_pied'      => array(
				'Pied de page',
				array(
					array( $page( 'agence' ), 'L’agence' ),
					array( $page( 'equipe' ), 'Équipe' ),
					array( $page( 'tarifs' ), 'Tarifs' ),
					array( $page( 'nos-realisations' ), 'Réalisations' ),
					array( $page( 'films' ), 'Films' ),
					array( $page( 'blog' ), 'Blog' ),
					array( $page( 'contact' ), 'Contact' ),
				),
			),
		);
		$places = get_theme_mod( 'nav_menu_locations', array() );
		foreach ( $menus as $place => $m ) {
			$nom  = 'Nasir 360 : ' . $m[0];
			$menu = wp_get_nav_menu_object( $nom );
			if ( $menu && ! self::$remplacer ) {
				$places[ $place ] = (int) $menu->term_id;
				self::glisser_dans_menu( (int) $menu->term_id, $page( 'tarifs' )[1], 'Tarifs', $page( 'n360_pied' === $place ? 'equipe' : 'solutions' )[1] );
				continue;
			}
			if ( $menu ) {
				foreach ( (array) wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) ) as $i ) {
					wp_delete_post( $i->ID, true );
				}
				$menu_id = (int) $menu->term_id;
			} else {
				$menu_id = wp_create_nav_menu( $nom );
				if ( is_wp_error( $menu_id ) ) {
					throw new RuntimeException( esc_html( $menu_id->get_error_message() ) );
				}
			}
			foreach ( $m[1] as $entree ) {
				$parent = self::entree( $menu_id, $entree, 0 );
				foreach ( isset( $entree[2] ) ? $entree[2] : array() as $sous ) {
					self::entree( $menu_id, $sous, $parent );
				}
			}
			$places[ $place ] = $menu_id;
		}
		set_theme_mod( 'nav_menu_locations', $places );
		update_option( 'n360_menus', $places ); // Repris par le thème s'il est activé après.
	}

	/**
	 * Installe une seule page, sans toucher aux autres. Une page déjà construite à cette adresse est laissée telle quelle.
	 *
	 * @param string $slug Page.
	 * @return int
	 */
	public static function une_page( $slug ) {
		self::$remplacer = false;
		self::page_du_site( $slug );
		return self::trouver( 'page', $slug );
	}

	/**
	 * Glisse une page dans un menu existant, après une autre, si elle n'y est pas déjà.
	 *
	 * @param int    $menu   Menu.
	 * @param int    $page   Page à ajouter.
	 * @param string $titre  Libellé.
	 * @param int    $apres  Page qui la précède. Ses sous-entrées restent avec elle.
	 */
	public static function glisser_dans_menu( $menu, $page, $titre, $apres ) {
		global $wpdb;
		$entrees = $menu && $page ? wp_get_nav_menu_items( $menu, array( 'post_status' => 'any' ) ) : false;
		if ( ! $entrees ) {
			return;
		}
		$rang   = count( $entrees );
		$parent = 0;
		foreach ( $entrees as $i => $e ) {
			if ( (int) $e->object_id === $page && 'post_type' === $e->type ) {
				return;
			}
			if ( (int) $e->object_id === $apres && 'post_type' === $e->type && ! (int) $e->menu_item_parent ) {
				$parent = (int) $e->ID;
				$rang   = $i + 1;
			} elseif ( $parent && (int) $e->menu_item_parent === $parent ) {
				$rang = $i + 1;
			}
		}
		$neuf = self::entree( $menu, array( array( 'page', $page ), $titre ), 0 );
		if ( ! $neuf ) {
			return;
		}
		$ordre = wp_list_pluck( $entrees, 'ID' );
		array_splice( $ordre, $rang, 0, array( $neuf ) );
		foreach ( $ordre as $i => $id ) {
			$wpdb->update( $wpdb->posts, array( 'menu_order' => $i + 1 ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Seulement la position des entrées.
			clean_post_cache( $id );
		}
		wp_cache_delete( 'last_changed', 'posts' );
	}

	/**
	 * Ajoute une entrée de menu.
	 *
	 * @param int   $menu   Menu.
	 * @param array $entree [ [ type, id ], libellé ].
	 * @param int   $parent Entrée parente.
	 * @return int
	 */
	private static function entree( $menu, $entree, $parent ) {
		list( $objet, $libelle ) = $entree;
		if ( ! $objet[1] ) {
			return 0;
		}
		$id = wp_update_nav_menu_item(
			$menu,
			0,
			array(
				'menu-item-title'     => $libelle,
				'menu-item-object'    => $objet[0],
				'menu-item-object-id' => $objet[1],
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $parent,
			)
		);
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/**
	 * Dernière étape : icône, image de partage, redirections, adresses.
	 */
	private static function reglages() {
		$partage = self::media( 'partage-nasir-consulting.jpg' );
		if ( $partage && ! n360_reglage( 'image_partage' ) ) {
			N360_Reglages::ecrire( 'image_partage', (string) $partage );
		}
		$icone = self::media( 'icone-nasir-consulting.png' );
		if ( $icone && ! get_option( 'site_icon' ) ) {
			update_option( 'site_icon', $icone );
		}

		$redirections = array(
			'/services/'      => '/nos-services/',
			'/realisations/'  => '/nos-realisations/',
			'/secteur/*'      => '/nos-realisations/',
			'/category/blog/' => '/blog/',
			// Nasir Resto s'appelle TerangaScan depuis la version 1.5.
			'/solutions/nasir-resto/' => '/solutions/terangascan/',
			'/films/nasir-resto/'     => '/films/terangascan/',
			'/sitemap_index.xml' => '/sitemap.xml', // Sans effet tant que Yoast publie le sien.
		);
		foreach ( $redirections as $source => $cible ) {
			if ( ! self::trouver( 'page', sanitize_title( trim( $source, '/*' ) ) ) ) {
				N360_Redirections::ajouter( $source, $cible );
			}
		}

		// Un fichier robots.txt ou sitemap laissé sur le serveur masquerait les nôtres : signalé dans le contrôle.
		update_option( 'n360_installe', time() );
		if ( self::$remplacer || ! get_option( 'n360_contenu' ) ) {
			update_option( 'n360_contenu', N360_VERSION );
		}
		update_option( 'n360_regles', '' );
		flush_rewrite_rules( false );
		if ( N360_Elementor::actif() ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		do_action( 'n360_installe' );
	}
}
