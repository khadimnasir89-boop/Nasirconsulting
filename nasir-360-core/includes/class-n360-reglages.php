<?php
/**
 * Réglages de l'agence : un seul endroit pour les coordonnées, les réseaux et le formulaire.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Reglages {

	const OPTION = 'n360_reglages';

	/** @var array|null */
	private static $valeurs = null;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_init', array( __CLASS__, 'enregistrer' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Tous les réglages : groupe, puis champ => [ libellé, type, valeur par défaut, aide ].
	 *
	 * @return array
	 */
	public static function schema() {
		return array(
			'L’agence'          => array(
				'nom'         => array( 'Nom officiel', 'texte', 'Nasir Consulting SASU', '' ),
				'marque'      => array( 'Nom d’usage', 'texte', 'Nasir Consulting', 'Ajouté à la fin des titres dans Google.' ),
				'signature'   => array( 'Signature', 'texte', 'La stratégie donne le cap. La créativité fait la différence.', 'Affichée sur le film de l’accueil et en bas de page.' ),
				'description' => array( 'Présentation courte', 'zone', 'Agence de communication 360° basée à Dakar. Nous accompagnons entreprises et institutions dans leur stratégie, leur image de marque et leur présence digitale.', 'Transmise à Google.' ),
			),
			'Coordonnées'       => array(
				'telephone'  => array( 'Téléphone', 'texte', '+221 77 592 43 33', '' ),
				'whatsapp'   => array( 'WhatsApp', 'texte', '+221 77 592 43 33', 'Numéro ouvert par les boutons WhatsApp. Videz le champ pour les masquer.' ),
				'email'      => array( 'E-mail', 'email', 'partners@nasirconsulting.com', '' ),
				'adresse'    => array( 'Adresse', 'texte', 'Cité Gadaye, Golf Nord', '' ),
				'ville'      => array( 'Ville', 'texte', 'Guédiawaye, Dakar', '' ),
				'pays'       => array( 'Pays', 'texte', 'Sénégal', '' ),
				'horaires'   => array( 'Horaires', 'zone', '', 'Une ligne par plage, par exemple « Lundi au jeudi : 9 h à 16 h ». Laissez vide pour ne rien afficher.' ),
				'itineraire' => array( 'Lien Google Maps', 'url', 'https://www.google.com/maps/search/?api=1&query=Nasir+Consulting+SASU+Dakar', 'Collez de préférence le lien de partage de votre fiche Google.' ),
			),
			'Réseaux sociaux'   => array(
				'linkedin'  => array( 'LinkedIn', 'url', 'https://www.linkedin.com/company/nasir-consulting', '' ),
				'facebook'  => array( 'Facebook', 'url', 'https://www.facebook.com/nasirconsultingsasu', '' ),
				'instagram' => array( 'Instagram', 'url', 'https://www.instagram.com/nasirconsultingsn/', '' ),
				'x'         => array( 'X', 'url', 'https://x.com/nconsultingsasu', '' ),
				'tiktok'    => array( 'TikTok', 'url', '', '' ),
				'youtube'   => array( 'YouTube', 'url', '', '' ),
			),
			'Appel de fin de page' => array(
				'appel_titre'  => array( 'Titre', 'zone', "Donnons | de l’élan\nà votre | communication", 'Une ligne par rangée. Utilisé sur les articles, les réalisations et les films.' ),
				'appel_texte'  => array( 'Texte', 'zone', 'Parlez-nous de vos objectifs : nous revenons vers vous rapidement avec une proposition adaptée.', '' ),
				'appel_bouton' => array( 'Bouton', 'texte', 'Demander un devis', '' ),
			),
			'Formulaire de devis' => array(
				'destinataire' => array( 'Demandes envoyées à', 'texte', 'partners@nasirconsulting.com', 'Plusieurs adresses possibles, séparées par une virgule.' ),
				'confirmation' => array( 'Message après envoi', 'zone', 'Merci, votre demande est bien arrivée. Nous revenons vers vous rapidement avec une première lecture de votre projet.', '' ),
				'budgets'      => array( 'Tranches de budget', 'zone', "Moins de 250 000 FCFA\n250 000 à 750 000 FCFA\n750 000 à 2 000 000 FCFA\nPlus de 2 000 000 FCFA", 'Une par ligne, en FCFA. « À définir » est toujours proposé en premier. Videz le champ pour ne garder que ce choix.' ),
				'conservation' => array( 'Durée de conservation (mois)', 'nombre', '12', 'Les demandes enregistrées dans l’administration sont effacées après ce délai. 0 pour ne jamais effacer.' ),
			),
			'Référencement'     => array(
				'image_partage' => array( 'Image de partage par défaut', 'image', '', '1200 × 630 px. C’est l’image affichée quand un lien du site est envoyé sur WhatsApp.' ),
				'google_verif'  => array( 'Code Search Console', 'texte', '', 'Seulement la valeur « content » de la balise fournie par Google.' ),
				'bing_verif'    => array( 'Code Bing Webmaster', 'texte', '', '' ),
			),
			'Mise en ligne'     => array(
				'domaine'   => array( 'Domaine définitif', 'texte', 'nasirconsulting.com', 'Tant que le site répond sur une autre adresse, il reste caché à Google. La consigne disparaît le jour du transfert.' ),
				'ga4'       => array( 'Identifiant Google Analytics 4', 'texte', '', 'Par exemple G-XXXXXXXXXX. Laissez vide si Site Kit pose déjà la balise.' ),
				'vitesse'   => array( 'Pages prêtes : garder une copie de chaque page pour l’envoyer aussitôt aux visiteurs', 'oui', '1', 'Les copies se refont seules à chaque modification. L’état se lit dans Nasir 360 > Mise en ligne.' ),
				'legerete'  => array( 'Alléger les pages : ne pas charger les scripts d’Elementor et d’Essential Addons là où ils ne servent pas', 'oui', '1', 'Décochez si un composant ajouté avec Elementor ne réagit plus.' ),
			),
		);
	}

	/**
	 * Lit un réglage.
	 *
	 * @param string $cle    Champ.
	 * @param string $defaut Valeur de repli.
	 * @return string
	 */
	public static function lire( $cle, $defaut = '' ) {
		if ( null === self::$valeurs ) {
			$enregistre = get_option( self::OPTION, array() );
			$enregistre = is_array( $enregistre ) ? $enregistre : array();
			$base       = array();
			foreach ( self::schema() as $champs ) {
				foreach ( $champs as $nom => $c ) {
					$base[ $nom ] = $c[2];
				}
			}
			self::$valeurs = array_merge( $base, $enregistre );
		}
		$v = isset( self::$valeurs[ $cle ] ) ? self::$valeurs[ $cle ] : '';
		return '' === $v || null === $v ? $defaut : $v;
	}

	/**
	 * Modifie un réglage depuis le code (installation).
	 *
	 * @param string $cle    Champ.
	 * @param string $valeur Valeur.
	 */
	public static function ecrire( $cle, $valeur ) {
		$tout          = get_option( self::OPTION, array() );
		$tout          = is_array( $tout ) ? $tout : array();
		$tout[ $cle ]  = $valeur;
		self::$valeurs = null;
		update_option( self::OPTION, $tout );
	}

	/**
	 * Menu « Nasir 360 ».
	 */
	public static function menu() {
		add_menu_page( 'Nasir 360', 'Nasir 360', 'edit_posts', 'nasir-360', array( __CLASS__, 'page' ), self::icone(), 3 );
		add_submenu_page( 'nasir-360', 'Réglages', 'Réglages', 'manage_options', 'nasir-360', array( __CLASS__, 'page' ), 0 );
	}

	/**
	 * Icône du menu : le monogramme.
	 *
	 * @return string
	 */
	private static function icone() {
		$t = n360_trace_nc();
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Format attendu par WordPress pour une icône SVG.
		return 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-100 -260 1200 1200"><path fill="#a7aaad" d="' . $t['ruban'] . $t['pointe'] . '"/></svg>' );
	}

	/**
	 * Styles et choix d'image dans nos écrans.
	 *
	 * @param string $ecran Écran courant.
	 */
	public static function assets( $ecran ) {
		$type = get_current_screen() ? get_current_screen()->post_type : '';
		if ( false === strpos( $ecran, 'nasir-360' ) && 0 !== strpos( $type, 'nc_' ) && 0 !== strpos( $type, 'n360_' ) && ! in_array( $type, array( 'page', 'post' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'n360-admin', N360_URL . 'assets/css/admin.css', array(), N360_Sections::version( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'n360-admin', N360_URL . 'assets/js/admin.js', array(), N360_Sections::version( 'assets/js/admin.js' ), true );
	}

	/**
	 * Enregistre la page de réglages.
	 */
	public static function enregistrer() {
		if ( empty( $_POST['n360_reglages_envoi'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'n360_reglages' );
		$recu = isset( $_POST['n360'] ) && is_array( $_POST['n360'] ) ? wp_unslash( $_POST['n360'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nettoyé champ par champ ci-dessous.
		$tout = array();
		foreach ( self::schema() as $champs ) {
			foreach ( $champs as $nom => $c ) {
				$tout[ $nom ] = self::nettoyer( $c[1], isset( $recu[ $nom ] ) ? $recu[ $nom ] : '' );
			}
		}
		update_option( self::OPTION, $tout );
		self::$valeurs = null;
		wp_safe_redirect( add_query_arg( array( 'page' => 'nasir-360', 'ok' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Nettoie une valeur selon son type.
	 *
	 * @param string $type   Type de champ.
	 * @param mixed  $valeur Valeur reçue.
	 * @return string
	 */
	public static function nettoyer( $type, $valeur ) {
		$valeur = is_scalar( $valeur ) ? (string) $valeur : '';
		switch ( $type ) {
			case 'zone':
				return sanitize_textarea_field( $valeur );
			case 'riche':
				return wp_kses_post( $valeur );
			case 'email':
				return sanitize_email( $valeur );
			case 'url':
				return esc_url_raw( trim( $valeur ) );
			case 'nombre':
			case 'image':
			case 'video':
			case 'soustitres':
				return '' === trim( $valeur ) ? '' : (string) absint( $valeur );
			case 'galerie':
				// Une image par ligne : « identifiant | légende ».
				$l = array();
				foreach ( n360_lignes( sanitize_textarea_field( $valeur ) ) as $ligne ) {
					$m = array_map( 'trim', explode( '|', $ligne, 2 ) );
					if ( absint( $m[0] ) ) {
						$l[] = absint( $m[0] ) . ( isset( $m[1] ) && '' !== $m[1] ? ' | ' . $m[1] : '' );
					}
				}
				return implode( "\n", $l );
			case 'couleur':
				return (string) sanitize_hex_color( $valeur );
			case 'oui':
				return $valeur ? '1' : '';
			default:
				return sanitize_text_field( $valeur );
		}
	}

	/**
	 * Affiche un champ de formulaire de l'administration.
	 *
	 * @param string $nom     Attribut name.
	 * @param array  $c       Libellé, type, défaut, aide, choix.
	 * @param string $valeur  Valeur.
	 */
	public static function champ( $nom, $c, $valeur ) {
		$id   = 'n360-' . sanitize_key( str_replace( array( '[', ']' ), '-', $nom ) );
		$type = $c[1];
		echo '<div class="n360-champ n360-champ--' . esc_attr( $type ) . '">';
		if ( 'oui' !== $type ) {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $c[0] ) . '</label>';
		}
		switch ( $type ) {
			case 'zone':
			case 'riche':
				printf( '<textarea id="%s" name="%s" rows="%d">%s</textarea>', esc_attr( $id ), esc_attr( $nom ), 'riche' === $type ? 8 : 4, esc_textarea( $valeur ) );
				break;
			case 'image':
			case 'video':
				$url = $valeur ? ( 'image' === $type ? wp_get_attachment_image_url( $valeur, 'medium' ) : wp_get_attachment_url( $valeur ) ) : '';
				printf( '<span class="n360-media" data-type="%s"><input type="hidden" id="%s" name="%s" value="%s">', esc_attr( $type ), esc_attr( $id ), esc_attr( $nom ), esc_attr( $valeur ) );
				echo '<span class="n360-media__apercu">';
				if ( $url ) {
					echo 'image' === $type ? '<img src="' . esc_url( $url ) . '" alt="">' : '<video src="' . esc_url( $url ) . '#t=1" muted preload="metadata"></video>';
				}
				echo '</span><button type="button" class="button n360-media__choisir">Choisir</button> <button type="button" class="button-link n360-media__retirer"' . ( $valeur ? '' : ' hidden' ) . '>Retirer</button></span>';
				break;
			case 'soustitres':
				printf( '<span class="n360-media" data-type="text"><input type="hidden" id="%s" name="%s" value="%s"><span class="n360-media__apercu">%s</span>', esc_attr( $id ), esc_attr( $nom ), esc_attr( $valeur ), $valeur ? esc_html( basename( (string) get_attached_file( $valeur ) ) ) : '' );
				echo '<button type="button" class="button n360-media__choisir">Choisir</button> <button type="button" class="button-link n360-media__retirer"' . ( $valeur ? '' : ' hidden' ) . '>Retirer</button></span>';
				break;
			case 'galerie':
				$vues = array();
				foreach ( n360_lignes( $valeur ) as $ligne ) {
					$m      = array_map( 'trim', explode( '|', $ligne, 2 ) );
					$vues[] = array( 'id' => absint( $m[0] ), 'url' => (string) wp_get_attachment_image_url( absint( $m[0] ), 'medium' ), 'legende' => isset( $m[1] ) ? $m[1] : '' );
				}
				printf( '<div class="n360-galerie" data-vues="%s"><textarea id="%s" name="%s" hidden>%s</textarea><ul></ul><button type="button" class="button n360-galerie__ajouter">Ajouter des images</button></div>', esc_attr( wp_json_encode( $vues ) ), esc_attr( $id ), esc_attr( $nom ), esc_textarea( $valeur ) );
				break;
			case 'oui':
				printf( '<label class="n360-case"><input type="checkbox" id="%s" name="%s" value="1" %s> %s</label>', esc_attr( $id ), esc_attr( $nom ), checked( (bool) $valeur, true, false ), esc_html( $c[0] ) );
				break;
			case 'choix':
				printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $nom ) );
				foreach ( $c[4] as $v => $l ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $v ), selected( (string) $v, (string) $valeur, false ), esc_html( $l ) );
				}
				echo '</select>';
				break;
			case 'couleur':
				printf( '<input type="color" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $nom ), esc_attr( $valeur ? $valeur : '#2D3A8C' ) );
				break;
			default:
				$html = array( 'nombre' => 'number', 'email' => 'email', 'url' => 'url', 'date' => 'date' );
				printf( '<input type="%s" id="%s" name="%s" value="%s">', esc_attr( isset( $html[ $type ] ) ? $html[ $type ] : 'text' ), esc_attr( $id ), esc_attr( $nom ), esc_attr( $valeur ) );
		}
		if ( ! empty( $c[3] ) ) {
			echo '<p class="description">' . esc_html( $c[3] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Page de réglages.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			echo '<div class="wrap"><h1>Nasir 360</h1><p>Choisissez une rubrique dans le menu.</p></div>';
			return;
		}
		echo '<div class="wrap n360-admin"><h1>Réglages de l’agence</h1>';
		if ( isset( $_GET['ok'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Simple message de confirmation.
			echo '<div class="notice notice-success is-dismissible"><p>Réglages enregistrés.</p></div>';
		}
		echo '<form method="post">';
		wp_nonce_field( 'n360_reglages' );
		foreach ( self::schema() as $groupe => $champs ) {
			echo '<section class="n360-bloc"><h2>' . esc_html( $groupe ) . '</h2>';
			foreach ( $champs as $nom => $c ) {
				self::champ( 'n360[' . $nom . ']', $c, self::lire( $nom ) );
			}
			echo '</section>';
		}
		echo '<p><button class="button button-primary button-hero" name="n360_reglages_envoi" value="1">Enregistrer les réglages</button></p></form></div>';
	}
}
