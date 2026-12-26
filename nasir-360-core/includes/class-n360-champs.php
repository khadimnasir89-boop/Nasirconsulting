<?php
/**
 * Champs de saisie des contenus, et réglages de référencement de chaque page.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Champs {

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'boites' ) );
		add_action( 'save_post', array( __CLASS__, 'enregistrer' ), 10, 2 );
	}

	/**
	 * Champs de chaque type : [ libellé, type, défaut, aide, choix ].
	 *
	 * @return array
	 */
	public static function schema() {
		return array(
			'nc_service'     => array(
				'court'       => array( 'Nom court', 'texte', '', 'Affiché dans l’anneau et le formulaire, par exemple « Branding ».' ),
				'question'    => array( 'Question du client', 'texte', '', 'Une situation concrète, affichée en grand sur l’accueil.' ),
				'prestations' => array( 'Prestations', 'zone', '', 'Une par ligne.' ),
				'avantages'   => array( 'Avantages', 'zone', '', 'Un par ligne.' ),
			),
			'n360_solution'  => array(
				'court'   => array( 'Nom court', 'texte', '', 'Affiché dans le formulaire de devis.' ),
				'couleur' => array( 'Couleur', 'couleur', '#10183F', '' ),
				'site'    => array( 'Site de la solution', 'url', '', '' ),
			),
			'nc_project'     => array(
				'client'      => array( 'Client', 'texte', '', '' ),
				'mission'     => array( 'Mission en une ligne', 'texte', '', 'Par exemple « Identité visuelle et boutique en ligne ».' ),
				'site'        => array( 'Site internet', 'url', '', '' ),
				'annee'       => array( 'Date', 'texte', '', 'Par exemple « Janvier 2024 ».' ),
				'services'    => array( 'Services mobilisés', 'zone', '', 'Identifiant de chaque service, un par ligne : la fin de son adresse.' ),
				'missions'    => array( 'Missions réalisées', 'zone', '', 'Une par ligne.' ),
				'defi'        => array( 'Le défi', 'zone', '', 'La situation de départ et ce qu’il fallait résoudre.' ),
				'reflexion'   => array( 'La réflexion stratégique', 'zone', '', 'Le raisonnement qui a mené à la réponse.' ),
				'reponse'     => array( 'La réponse créative', 'zone', '', 'Ce qui a été conçu, et pourquoi.' ),
				'livrables'   => array( 'Livrables illustrés', 'galerie', '', 'Captures, déclinaisons du logo, imprimés… avec une légende pour chacun.' ),
				'resultats'   => array( 'Résultats vérifiables', 'zone', '', 'Un par ligne : chiffre | ce qu’il mesure | période | source. Un résultat sans période ni source n’est pas affiché.' ),
				'temoignage'  => array( 'Témoignage lié', 'texte', '', 'Identifiant du témoignage : la fin de son adresse. Seulement avec l’accord du client.' ),
				'objectifs'   => array( 'Objectifs', 'zone', '', 'Un par ligne.' ),
				'couleur'     => array( 'Couleur du client', 'couleur', '#2D3A8C', 'Fond de la tuile et de l’en-tête.' ),
				'cadrage'     => array( 'Présentation du visuel', 'choix', 'logo', '', array( 'logo' => 'Logo au centre', 'site' => 'Capture d’un site', 'tel' => 'Capture de téléphone', 'plein' => 'Image plein cadre', 'film' => 'Film en boucle' ) ),
				'vue'         => array( 'Visuel de la tuile', 'image', '', 'Sans visuel, l’image à la une est utilisée.' ),
				'boucle'      => array( 'Film en boucle', 'video', '', 'Court, muet, pour la présentation « Film en boucle ».' ),
				'grande'      => array( 'Grand visuel de la page', 'image', '', '' ),
				'film'        => array( 'Film complet associé', 'texte', '', 'Identifiant du film : la fin de son adresse.' ),
			),
			'n360_film'      => array(
				'video'         => array( 'Film (MP4)', 'video', '', '' ),
				'video_large'   => array( 'Version horizontale (MP4)', 'video', '', 'Facultative : montrée sur les écrans larges.' ),
				'video_legere'  => array( 'Version légère pour téléphone (MP4)', 'video', '', 'Facultative, pour le film de l’accueil : muette, 640 px de large, moins de 1 Mo.' ),
				'video_url'     => array( 'Ou adresse YouTube', 'url', '', '' ),
				'boucle'        => array( 'Extrait muet en boucle', 'video', '', 'Quelques secondes, montrées au survol.' ),
				'format'        => array( 'Format', 'choix', '9:16', '', array( '9:16' => 'Vertical (9:16)', '16:9' => 'Horizontal (16:9)', '1:1' => 'Carré' ) ),
				'duree'         => array( 'Durée en secondes', 'nombre', '', '' ),
				'soustitres'    => array( 'Sous-titres (fichier .vtt)', 'soustitres', '', 'Affichés quand le film est lu sans le son.' ),
				'apercu'        => array( 'Aperçu au survol, à partir de la seconde', 'nombre', '', 'Sans extrait muet, le film lui-même est lu depuis cet instant.' ),
				'carton'        => array( 'Début du carton de fin, en secondes', 'nombre', '', 'Dans le logo de l’accueil, le film repart avant ce carton : son texte y serait coupé.' ),
				'centre'        => array( 'Point important de l’image, en % depuis la gauche', 'nombre', '', 'Sert quand l’affiche est recadrée. 50 pour le milieu.' ),
				'client'        => array( 'Réalisé pour', 'texte', '', 'Nom du client. Laissez vide pour un film de l’agence.' ),
				'service'       => array( 'Service illustré', 'texte', '', 'Identifiant du service : la fin de son adresse.' ),
				'transcription' => array( 'Textes et paroles du film', 'zone', '', 'Aide Google et les personnes sourdes. Une ligne par phrase.' ),
				'projet'        => array( 'Réalisation liée', 'texte', '', 'Identifiant : la fin de son adresse.' ),
			),
			'nc_partner'     => array(
				'url'      => array( 'Lien', 'texte', '', 'Site du client ou réalisation, par exemple /realisations/agrohouse/.' ),
				'taille'   => array( 'Taille du logo (%)', 'nombre', '100', 'Pour que tous les logos paraissent de la même taille. 100 est la taille normale.' ),
				'role'     => array( 'Notre rôle', 'zone', '', 'Ce que l’agence a fait exactement. Affiché dans « Missions pour des institutions ».' ),
				'supports' => array( 'Supports réalisés', 'texte', '', 'Par exemple : vidéos, publications, rapports.' ),
				'periode'  => array( 'Période', 'texte', '', 'Par exemple : janvier 2021 à juin 2023.' ),
			),
			'nc_testimonial' => array(
				'role'   => array( 'Fonction et entreprise', 'texte', '', '' ),
				'projet' => array( 'Réalisation liée', 'texte', '', 'Identifiant : la fin de son adresse.' ),
				'accord' => array( 'Accord de publication', 'texte', '', 'Date et moyen, par exemple « 12 décembre 2026, par e-mail ». Jamais affiché sur le site.' ),
			),
			'nc_team'        => array(
				'role'     => array( 'Fonction', 'texte', '', '' ),
				'linkedin' => array( 'LinkedIn', 'url', '', '' ),
			),
		);
	}

	/**
	 * Champs de référencement, communs à toutes les pages publiques.
	 *
	 * @return array
	 */
	private static function seo() {
		return array(
			'seo_titre'       => array( 'Titre dans Google', 'texte', '', '60 caractères environ. Le nom de l’agence s’ajoute s’il reste de la place.' ),
			'seo_description' => array( 'Description dans Google', 'zone', '', '150 caractères environ. C’est la phrase qui donne envie de cliquer.' ),
			'seo_image'       => array( 'Image de partage', 'image', '', '1200 × 630 px, affichée quand le lien est envoyé sur WhatsApp ou Facebook.' ),
			'seo_cacher'      => array( 'Cacher cette page à Google', 'oui', '', '' ),
		);
	}

	/**
	 * Déclare les boîtes de saisie.
	 *
	 * @param string $type Type de contenu.
	 */
	public static function boites( $type ) {
		$schema = self::schema();
		if ( isset( $schema[ $type ] ) ) {
			add_meta_box( 'n360-champs', 'Informations', array( __CLASS__, 'boite' ), $type, 'normal', 'high' );
		}
		if ( in_array( $type, array_merge( array( 'page', 'post' ), N360_Types::PUBLICS ), true ) ) {
			add_meta_box( 'n360-seo', 'Référencement', array( __CLASS__, 'boite_seo' ), $type, 'normal', 'default' );
		}
	}

	/**
	 * Boîte d'informations.
	 *
	 * @param WP_Post $p Contenu.
	 */
	public static function boite( $p ) {
		wp_nonce_field( 'n360_champs', 'n360_jeton' );
		$schema = self::schema();
		echo '<div class="n360-boite">';
		foreach ( $schema[ $p->post_type ] as $nom => $c ) {
			$v = n360_champ( $p->ID, $nom );
			N360_Reglages::champ( 'n360_c[' . $nom . ']', $c, '' === $v ? $c[2] : $v );
		}
		echo '</div>';
	}

	/**
	 * Boîte de référencement, avec un aperçu du résultat Google.
	 *
	 * @param WP_Post $p Contenu.
	 */
	public static function boite_seo( $p ) {
		wp_nonce_field( 'n360_champs', 'n360_jeton_seo' );
		$autre = N360_Seo::externe();
		echo '<div class="n360-boite" data-apercu data-marque="' . esc_attr( n360_reglage( 'marque' ) ) . '">';
		if ( $autre ) {
			echo '<p class="description">' . esc_html( $autre ) . ' est active : ses champs passent avant ceux-ci, qui servent seulement de secours.</p>';
		}
		echo '<div class="n360-google" aria-hidden="true"><span class="n360-google__url">' . esc_html( preg_replace( '~^https?://~', '', (string) get_permalink( $p ) ) ) . '</span><strong data-apercu-titre>' . esc_html( $p->post_title ) . '</strong><span data-apercu-description>' . esc_html( $p->post_excerpt ) . '</span></div>';
		foreach ( self::seo() as $nom => $c ) {
			N360_Reglages::champ( 'n360_c[' . $nom . ']', $c, n360_champ( $p->ID, $nom ) );
		}
		echo '</div>';
	}

	/**
	 * Enregistre les champs.
	 *
	 * @param int     $id Contenu.
	 * @param WP_Post $p  Contenu.
	 */
	public static function enregistrer( $id, $p ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$schema = self::schema();
		$recu   = isset( $_POST['n360_c'] ) && is_array( $_POST['n360_c'] ) ? wp_unslash( $_POST['n360_c'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Jetons vérifiés et champs nettoyés ci-dessous.
		$lots   = array();
		if ( isset( $_POST['n360_jeton'] ) && wp_verify_nonce( sanitize_key( $_POST['n360_jeton'] ), 'n360_champs' ) && isset( $schema[ $p->post_type ] ) ) {
			$lots[] = $schema[ $p->post_type ];
		}
		if ( isset( $_POST['n360_jeton_seo'] ) && wp_verify_nonce( sanitize_key( $_POST['n360_jeton_seo'] ), 'n360_champs' ) ) {
			$lots[] = self::seo();
		}
		foreach ( $lots as $champs ) {
			foreach ( $champs as $nom => $c ) {
				$v = N360_Reglages::nettoyer( $c[1], isset( $recu[ $nom ] ) ? $recu[ $nom ] : '' );
				if ( '' === $v ) {
					delete_post_meta( $id, '_n360_' . $nom );
				} else {
					update_post_meta( $id, '_n360_' . $nom, wp_slash( $v ) );
				}
			}
		}
	}
}
