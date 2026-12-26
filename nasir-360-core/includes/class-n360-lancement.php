<?php
/**
 * Mise en ligne : la liste de contrôle avant, pendant et après le transfert.
 * État du domaine, test d'envoi, inventaire des adresses, traces du site de test, retour arrière.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Lancement {

	const PAGE = 'nasir-360-lancement';

	/** Domaines où le site a déjà vécu. */
	const HOTES = 'n360_hotes';

	/** Noms donnés par défaut aux nouveaux sites. */
	const NOMS_DEFAUT = array( '', 'Mon site', 'Mon site WordPress', 'My WordPress Website', 'My Site', 'My Blog', 'WordPress', 'Site WordPress' );

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 15 );
		add_action( 'admin_init', array( __CLASS__, 'noter_domaine' ) );
		add_action( 'admin_post_n360_lancement', array( __CLASS__, 'agir' ) );
		add_action( 'wp_ajax_n360_retour', array( __CLASS__, 'retour' ) );
		add_action( 'wp_mail_failed', array( __CLASS__, 'echec' ) );
	}

	public static function menu() {
		add_submenu_page( 'nasir-360', 'Mise en ligne', 'Mise en ligne', 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/**
	 * Retient les domaines successifs : après un transfert, on sait quelles traces chercher.
	 */
	public static function noter_domaine() {
		$connus = (array) get_option( self::HOTES, array() );
		$ici    = N360_Domaine::ici();
		if ( $ici && ! in_array( $ici, $connus, true ) ) {
			$connus[] = $ici;
			update_option( self::HOTES, $connus, false );
			update_option( 'n360_regles', '' ); // Les adresses sont réécrites sur le nouveau domaine.
		}
	}

	/* ---------------------------------------------------------------- Traces du site de test */

	/**
	 * Anciens domaines à chercher dans les contenus.
	 *
	 * @return string[]
	 */
	public static function anciens() {
		return array_values( array_diff( (array) get_option( self::HOTES, array() ), array( N360_Domaine::ici() ) ) );
	}

	/**
	 * Lignes de la base qui contiennent un domaine.
	 *
	 * @param string $hote Domaine.
	 * @return array[] [ table, clé, id, colonne, valeur ].
	 */
	private static function lignes( $hote ) {
		global $wpdb;
		$comme = '%' . $wpdb->esc_like( $hote ) . '%';
		$l     = array();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		foreach ( array( 'post_content', 'post_excerpt' ) as $c ) {
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID AS id, {$c} AS v FROM {$wpdb->posts} WHERE {$c} LIKE %s AND post_type <> 'revision'", $comme ) ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Colonne fixe.
				$l[] = array( $wpdb->posts, 'ID', $r->id, $c, $r->v );
			}
		}
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_id AS id, m.meta_value AS v FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_value LIKE %s AND p.post_type <> 'revision' AND m.meta_key NOT IN ( '_n360_avant', '_n360_page', '_elementor_css', '_elementor_element_cache' )", $comme ) ) as $r ) {
			$l[] = array( $wpdb->postmeta, 'meta_id', $r->id, 'meta_value', $r->v );
		}
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT option_id AS id, option_value AS v FROM {$wpdb->options} WHERE option_value LIKE %s AND option_name NOT IN ( 'siteurl', 'home', 'n360_hotes', 'n360_avant', 'cron', 'rewrite_rules' ) AND option_name NOT LIKE %s AND option_name NOT LIKE %s", $comme, '\_transient%', '\_site\_transient%' ) ) as $r ) {
			$l[] = array( $wpdb->options, 'option_id', $r->id, 'option_value', $r->v );
		}
		// phpcs:enable
		return $l;
	}

	/**
	 * Nombre de traces de tous les anciens domaines.
	 *
	 * @return int[] Domaine => nombre.
	 */
	public static function traces() {
		$t = array();
		foreach ( self::anciens() as $h ) {
			$n = count( self::lignes( $h ) );
			if ( $n ) {
				$t[ $h ] = $n;
			}
		}
		return $t;
	}

	/**
	 * Remplace un domaine dans une valeur, même rangée dans un tableau ou écrite en JSON.
	 *
	 * @param mixed  $v  Valeur.
	 * @param string $de Ancien domaine.
	 * @param string $a  Nouveau domaine.
	 * @return mixed
	 */
	private static function changer( $v, $de, $a ) {
		if ( is_array( $v ) ) {
			foreach ( $v as $cle => $x ) {
				$v[ $cle ] = self::changer( $x, $de, $a );
			}
			return $v;
		}
		if ( ! is_string( $v ) || false === strpos( $v, $de ) ) {
			return $v;
		}
		if ( is_serialized( $v ) ) {
			// Un objet rangé en base appartient à une autre extension : on n'y touche pas.
			if ( preg_match( '/(^|;|{)[OC]:\d+:"/', $v ) ) {
				return $v;
			}
			$x = @unserialize( $v, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- Valeur de la base, sans objet.
			return is_array( $x ) || is_string( $x ) ? serialize( self::changer( $x, $de, $a ) ) : $v; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		}
		return preg_replace( '~(//|\\\\/\\\\/)(www\.)?' . preg_quote( $de, '~' ) . '(?![\w.-])~i', '${1}' . $a, $v );
	}

	/**
	 * Remplace un ancien domaine par le domaine actuel, partout où il reste.
	 *
	 * @param string $de Ancien domaine.
	 * @return int Lignes modifiées.
	 */
	public static function remplacer( $de ) {
		global $wpdb;
		$a = N360_Domaine::ici();
		$n = 0;
		if ( ! in_array( $de, self::anciens(), true ) || ! $a ) {
			return 0;
		}
		foreach ( self::lignes( $de ) as $l ) {
			$neuf = self::changer( $l[4], $de, $a );
			if ( $neuf !== $l[4] ) {
				$n += (int) $wpdb->update( $l[0], array( $l[3] => $neuf ), array( $l[1] => $l[2] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		wp_cache_flush();
		if ( N360_Elementor::actif() ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		return $n;
	}

	/* ---------------------------------------------------------------- Actions */

	/**
	 * Retient la raison d'un échec d'envoi.
	 *
	 * @param WP_Error $e Erreur.
	 */
	public static function echec( $e ) {
		set_transient( 'n360_mail_echec', mb_substr( $e->get_error_message(), 0, 300 ), HOUR_IN_SECONDS );
	}

	/**
	 * Boutons de la page.
	 */
	public static function agir() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Action réservée aux administrateurs.' );
		}
		check_admin_referer( 'n360_lancement' );
		$quoi = isset( $_POST['quoi'] ) ? sanitize_key( wp_unslash( $_POST['quoi'] ) ) : '';
		$args = array( 'page' => self::PAGE );
		if ( 'essai' === $quoi ) {
			delete_transient( 'n360_mail_echec' );
			$vers = N360_Contact::destinataires();
			$ok   = wp_mail( $vers, 'Essai du formulaire de devis', "Cet e-mail confirme que les demandes envoyées depuis le site arrivent bien ici.\n\nSite : " . home_url( '/' ) . "\nHeure : " . wp_date( 'j F Y à H:i' ) . "\n" );
			update_option( 'n360_essai', array( 'date' => time(), 'ok' => (bool) $ok, 'vers' => implode( ', ', $vers ) ), false );
			$args['fait'] = 'essai';
		} elseif ( 'recu' === $quoi ) {
			$e = get_option( 'n360_essai' );
			if ( is_array( $e ) ) {
				$e['recu'] = true;
				update_option( 'n360_essai', $e, false );
			}
		} elseif ( 'domaine' === $quoi && isset( $_POST['ancien'] ) ) {
			$args['fait'] = 'domaine';
			$args['n']    = self::remplacer( N360_Domaine::domaine( sanitize_text_field( wp_unslash( $_POST['ancien'] ) ) ) );
		} elseif ( 'oublier' === $quoi ) {
			N360_Secours::oublier();
			$args['fait'] = 'oublier';
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Retour arrière, par lots.
	 */
	public static function retour() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'n360_retour', 'jeton', false ) ) {
			wp_send_json_error( 'Session expirée. Rechargez la page.' );
		}
		$reste = N360_Secours::contenus();
		$total = isset( $_POST['total'] ) && absint( $_POST['total'] ) ? absint( $_POST['total'] ) : max( 1, count( $reste ) );
		foreach ( array_slice( $reste, 0, 6 ) as $id ) {
			N360_Secours::remettre( $id );
		}
		$reste = N360_Secours::contenus();
		if ( ! $reste ) {
			N360_Secours::terminer();
		}
		wp_send_json_success( array( 'total' => $total, 'reste' => count( $reste ), 'progres' => (int) round( 100 * ( $total - count( $reste ) ) / $total ) ) );
	}

	/* ---------------------------------------------------------------- Contrôles */

	/**
	 * Points vérifiés sans quitter le serveur : [ état, titre, détail ].
	 * État : ok, souci, attention.
	 *
	 * @return array[]
	 */
	public static function points() {
		$p     = array();
		$test  = N360_Domaine::est_test();
		$cible = N360_Domaine::domaine( n360_reglage( 'domaine' ) );
		if ( $test ) {
			$p[] = array( 'ok', 'Site de test caché à Google', 'Le site répond sur ' . N360_Domaine::ici() . '. Toutes ses pages portent la consigne « noindex ». Elle disparaîtra d’elle-même sur ' . $cible . '.' );
		} else {
			$p[] = get_option( 'blog_public' )
				? array( 'ok', 'Site ouvert à Google', 'Le site répond sur son domaine définitif.' )
				: array( 'souci', 'Site fermé à Google', 'Décochez « Demander aux moteurs de recherche de ne pas indexer ce site » dans Réglages > Lecture.' );
		}
		$p[]   = 0 === strpos( home_url(), 'https:' ) ? array( 'ok', 'Adresse en https', '' ) : array( 'souci', 'Adresse en http', 'Activez le certificat chez votre hébergeur, puis corrigez l’adresse dans Réglages > Général.' );
		$nom   = trim( (string) get_option( 'blogname' ) );
		$p[]   = in_array( $nom, self::NOMS_DEFAUT, true ) ? array( 'souci', 'Nom du site par défaut', 'Le site s’appelle encore « ' . $nom . ' ». Changez-le dans Réglages > Général.' ) : array( 'ok', 'Nom du site : ' . $nom, 'Il est repris dans le flux RSS et par Google.' );
		$exemple = N360_Installateur::exemples();
		$p[]   = $exemple ? array( 'souci', 'Contenu d’exemple encore en ligne', 'Relancez « Installer le contenu » ou supprimez : ' . implode( ', ', array_map( 'get_the_title', $exemple ) ) . '.' ) : array( 'ok', 'Aucun contenu d’exemple de WordPress', '' );
		$e     = get_option( 'n360_essai' );
		$echec = (string) get_transient( 'n360_mail_echec' );
		if ( ! is_array( $e ) ) {
			$p[] = array( 'attention', 'Réception des demandes à vérifier', 'Envoyez un e-mail d’essai ci-dessous, puis confirmez qu’il est arrivé.' );
		} elseif ( ! $e['ok'] ) {
			$p[] = array( 'souci', 'L’e-mail d’essai n’est pas parti', $echec ? $echec : 'Demandez à votre hébergeur si l’envoi d’e-mails depuis WordPress est autorisé.' );
		} elseif ( empty( $e['recu'] ) ) {
			$p[] = array( 'attention', 'E-mail d’essai envoyé à ' . $e['vers'], 'Cherchez-le aussi dans les indésirables, puis confirmez sa réception ci-dessous.' );
		} else {
			$p[] = array( 'ok', 'Les demandes arrivent à ' . $e['vers'], 'Vérifié le ' . wp_date( 'j F Y', (int) $e['date'] ) . '.' );
		}
		$sans = array();
		foreach ( N360_Types::liste( 'n360_film' ) as $f ) {
			$m = N360_Medias::film( $f->ID );
			if ( ! $m['url'] && ! $m['youtube'] ) {
				$sans[] = $f->post_title;
			}
		}
		$p[]     = $sans ? array( 'souci', count( $sans ) . ' films sans vidéo', 'Installez les paquets « Nasir 360 Films ». Il manque : ' . implode( ', ', $sans ) . '.' ) : array( 'ok', 'Tous les films ont leur vidéo', '' );
		$traces  = self::traces();
		$p[]     = $traces ? array( 'souci', 'Des liens mènent encore à ' . implode( ', ', array_keys( $traces ) ), 'Utilisez le remplacement proposé plus bas.' ) : array( 'ok', 'Aucun lien vers un ancien domaine', '' );
		$accords = array();
		foreach ( N360_Types::liste( 'nc_testimonial' ) as $t ) {
			if ( ! n360_champ( $t->ID, 'accord' ) ) {
				$accords[] = $t->post_title;
			}
		}
		$p[] = $accords ? array( 'attention', 'Témoignages : accord à noter', 'Indiquez dans chaque fiche la date de l’accord de publication : ' . implode( ', ', $accords ) . '.' ) : array( 'ok', 'Témoignages autorisés', '' );
		$racine = N360_Controle::fichiers_genants();
		if ( $racine ) {
			$p[] = array( 'souci', 'Fichiers posés à la racine de l’hébergement', implode( ', ', $racine ) . ' : ils passent avant ceux du site, supprimez-les.' );
		}
		if ( 0 !== (int) wp_timezone()->getOffset( new DateTime( 'now' ) ) ) {
			$p[] = array( 'attention', 'Fuseau horaire', 'Le site n’est pas à l’heure de Dakar. Choisissez « Africa/Dakar » dans Réglages > Général : les dates des articles et des demandes en dépendent.' );
		}
		$p[] = N360_Secours::date() ? array( 'ok', 'Retour arrière prêt', 'Copie des textes et des réglages prise le ' . wp_date( 'j F Y à H:i', N360_Secours::date() ) . '.' ) : array( 'attention', 'Pas de copie pour revenir en arrière', 'Elle se fait au début de l’installation du contenu.' );
		$ga  = N360_Mesure::deja();
		$p[] = $ga || N360_Mesure::identifiant()
			? array( 'ok', 'Mesure d’audience', $ga ? 'La balise de Google est posée par ' . $ga . '. Les événements du site l’utilisent.' : 'La balise ' . N360_Mesure::identifiant() . ' est posée par le site, sauf sur le domaine de test.' )
			: array( 'attention', 'Mesure d’audience absente', 'Installez Site Kit ou saisissez l’identifiant GA4 dans Nasir 360 > Réglages.' );
		return $p;
	}

	/**
	 * Affiche la page.
	 */
	public static function page() {
		wp_enqueue_script( 'n360-lancement', N360_URL . 'assets/js/lancement.js', array(), N360_Sections::version( 'assets/js/lancement.js' ), true );
		wp_localize_script(
			'n360-lancement',
			'n360Lancement',
			array(
				'adresses' => require N360_CHEMIN . 'contenu/adresses.php',
				'racine'   => untrailingslashit( home_url() ),
				'rediriger' => admin_url( 'admin.php?page=nasir-360-redirections&source=' ),
				'ajax'     => admin_url( 'admin-ajax.php' ),
			)
		);
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Messages de confirmation.
		$fait = isset( $_GET['fait'] ) ? sanitize_key( wp_unslash( $_GET['fait'] ) ) : '';
		$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
		// phpcs:enable
		$essai  = get_option( 'n360_essai' );
		$traces = self::traces();
		$jeton  = wp_nonce_field( 'n360_lancement', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="n360_lancement">';
		$forme  = esc_url( admin_url( 'admin-post.php' ) );
		$copies = count( N360_Secours::contenus() );
		$signes = array( 'ok' => '✓', 'attention' => '!', 'souci' => '✕' );
		$classe = array( 'ok' => 'est-ok', 'attention' => 'est-moyen', 'souci' => 'est-souci' );
		echo '<div class="wrap n360-admin"><h1>Mise en ligne</h1>';
		if ( 'domaine' === $fait ) {
			echo '<div class="notice notice-success"><p>' . esc_html( $n ) . ' éléments corrigés.</p></div>';
		} elseif ( 'oublier' === $fait ) {
			echo '<div class="notice notice-success"><p>La nouvelle version est validée. L’ancienne copie est effacée.</p></div>';
		} elseif ( 'vitesse' === $fait ) {
			echo '<div class="notice notice-success"><p>Les anciennes copies sont effacées. Préparez les nouvelles ci-dessous, ou laissez faire les visites.</p></div>';
		}
		echo '<div class="n360-controle">';
		foreach ( self::points() as $p ) {
			echo '<div class="n360-point ' . esc_attr( $classe[ $p[0] ] ) . '"><span class="n360-point__etat" aria-hidden="true">' . esc_html( $signes[ $p[0] ] ) . '</span><b>' . esc_html( $p[1] ) . '</b><div><p>' . esc_html( $p[2] ) . '</p></div></div>';
		}
		echo '</div>';
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Jeton WordPress et adresse déjà échappés.
		?>
		<div class="n360-bloc">
			<h2>1. Avant le transfert</h2>
			<ol>
				<li>Chez l’hébergeur, faites une sauvegarde complète du site actuel : fichiers et base de données. Téléchargez-la.</li>
				<li>Gardez l’ancien thème installé, sans l’activer : il sert au retour arrière.</li>
				<li>Envoyez un e-mail d’essai et vérifiez qu’il arrive.</li>
			</ol>
			<form method="post" action="<?php echo $forme; ?>">
				<?php echo $jeton; ?>
				<p><button class="button button-primary" name="quoi" value="essai">Envoyer un e-mail d’essai</button>
				<?php if ( is_array( $essai ) && $essai['ok'] && empty( $essai['recu'] ) ) : ?>
					<button class="button" name="quoi" value="recu">Je l’ai bien reçu</button>
				<?php endif; ?></p>
			</form>
		</div>
		<div class="n360-bloc">
			<h2>2. Adresses de l’ancien site</h2>
			<p>Chaque adresse connue de Google doit répondre ou mener à la bonne page. Ajoutez celles que vous trouvez dans la Search Console, une par ligne.</p>
			<p><textarea rows="3" class="large-text code" data-adresses-plus placeholder="/une-autre-page/"></textarea></p>
			<p><button type="button" class="button button-primary" data-verifier-adresses>Vérifier les adresses</button> <span role="status" data-adresses-etat></span></p>
			<table class="widefat striped" data-adresses-table hidden><thead><tr><th>Adresse</th><th>Résultat</th><th></th></tr></thead><tbody></tbody></table>
		</div>
		<div class="n360-bloc">
			<h2>3. Le jour du transfert</h2>
			<ol>
				<li>Vérifiez en haut de cette page que le site est ouvert à Google.</li>
				<li>Remplacez les liens qui mènent encore au domaine de test.</li>
				<li>Lancez le <a href="<?php echo esc_url( admin_url( 'admin.php?page=nasir-360-controle' ) ); ?>">contrôle SEO</a> : titres, images de partage, canonical, plan du site.</li>
				<li>Envoyez le plan <code><?php echo esc_html( N360_Plan::adresse() ); ?></code> à la Search Console.</li>
				<li>Sur un téléphone, essayez le menu, un film, l’appel, WhatsApp et une vraie demande de devis.</li>
			</ol>
			<?php if ( $traces ) : ?>
				<?php foreach ( $traces as $h => $nb ) : ?>
					<form method="post" action="<?php echo $forme; ?>">
						<?php echo $jeton; ?>
						<input type="hidden" name="ancien" value="<?php echo esc_attr( $h ); ?>">
						<p><button class="button button-primary" name="quoi" value="domaine">Remplacer <?php echo esc_html( $h ); ?> par <?php echo esc_html( N360_Domaine::ici() ); ?></button> <?php echo esc_html( $nb ); ?> éléments concernés.</p>
					</form>
				<?php endforeach; ?>
			<?php else : ?>
				<p>Aucune trace d’un autre domaine dans les contenus.</p>
			<?php endif; ?>
		</div>
		<?php $v = N360_Vitesse::bilan(); ?>
		<div class="n360-bloc" id="vitesse">
			<h2>4. Vitesse</h2>
			<?php if ( $v['autre'] ) : ?>
				<p><?php echo esc_html( $v['autre'] ); ?> garde déjà les pages en cache : le site le laisse faire.</p>
			<?php elseif ( ! $v['active'] ) : ?>
				<p>Les pages prêtes sont coupées dans <a href="<?php echo esc_url( admin_url( 'admin.php?page=nasir-360' ) ); ?>">Réglages</a>.</p>
			<?php else : ?>
				<p><strong data-pretes><?php echo esc_html( $v['pretes'] . ' pages prêtes sur ' . count( $v['adresses'] ) ); ?></strong>. Une page prête part sans attendre WordPress. Chaque modification du site refait les copies.</p>
				<ul class="ul-disc">
					<li><?php echo 'ok' === $v['regles'] ? 'Le serveur envoie lui-même les pages prêtes.' : 'WordPress envoie les pages prêtes : ce serveur ne permet pas de faire plus court.'; ?></li>
					<li><?php echo in_array( $v['regles'], array( 'ok', 'php' ), true ) || $v['garde'] ? 'Les images, les polices et les vidéos restent un an dans le navigateur des visiteurs.' : 'La durée de garde des images et des polices dépend des réglages de votre hébergeur.'; ?></li>
				</ul>
				<p><button type="button" class="button button-primary" data-preparer="<?php echo esc_attr( wp_create_nonce( 'n360_vitesse' ) ); ?>">Préparer toutes les pages</button> <span role="status" data-preparer-etat></span></p>
				<form method="post" action="<?php echo $forme; ?>"><?php wp_nonce_field( 'n360_vitesse' ); ?><input type="hidden" name="action" value="n360_vitesse"><p><button class="button-link">Tout effacer et vérifier le serveur</button></p></form>
			<?php endif; ?>
		</div>
		<div class="n360-bloc">
			<h2>5. Mesure des contacts</h2>
			<p>Quatre événements partent vers Google Analytics. Ils ne contiennent ni nom, ni numéro, ni message.</p>
			<table class="widefat striped"><tbody>
				<tr><td><code>demande_devis</code></td><td>Une seule fois par demande, après la confirmation d’envoi. Marquez-le comme événement clé.</td></tr>
				<tr><td><code>clic_telephone</code></td><td>Un numéro touché.</td></tr>
				<tr><td><code>clic_whatsapp</code></td><td>Une conversation WhatsApp ouverte.</td></tr>
				<tr><td><code>clic_email</code></td><td>Une adresse e-mail touchée.</td></tr>
			</tbody></table>
		</div>
		<div class="n360-bloc">
			<h2>6. Après la mise en ligne</h2>
			<ul class="ul-disc">
				<li>La première semaine, regardez les <a href="<?php echo esc_url( admin_url( 'admin.php?page=nasir-360-redirections' ) ); ?>">pages introuvables</a> et redirigez-les.</li>
				<li>Suivez l’indexation dans la Search Console et relancez PageSpeed sur téléphone et sur ordinateur.</li>
				<li>Complétez les études de cas avec des résultats datés et sourcés.</li>
				<li>Préparez la version anglaise des pages clés.</li>
			</ul>
		</div>
		<div class="n360-bloc">
			<h2>7. Revenir en arrière</h2>
			<?php if ( N360_Secours::date() ) : ?>
				<p>Une copie des textes, des pages Elementor et des réglages a été prise le <?php echo esc_html( wp_date( 'j F Y à H:i', N360_Secours::date() ) ); ?>, avant l’installation. Elle concerne <?php echo esc_html( $copies ); ?> contenus.</p>
				<p><button type="button" class="button" data-retour="<?php echo esc_attr( wp_create_nonce( 'n360_retour' ) ); ?>">Remettre le site comme avant</button></p>
				<div data-retour-zone hidden><div class="n360-barre"><span></span></div><p role="status" data-retour-etat></p></div>
				<p class="description">Les pages créées depuis passent en brouillon. Réactivez ensuite l’ancien thème dans Apparence > Thèmes.</p>
				<form method="post" action="<?php echo $forme; ?>"><?php echo $jeton; ?><p><button class="button-link" name="quoi" value="oublier" data-confirmer="La copie de l’ancienne version sera effacée. Continuer ?">Tout est validé, effacer cette copie</button></p></form>
			<?php else : ?>
				<p>Aucune copie pour le moment. Elle se fait au début de l’installation du contenu.</p>
			<?php endif; ?>
		</div>
		</div>
		<?php
		// phpcs:enable
	}
}
