<?php
/**
 * Demandes de devis : formulaire, envoi par e-mail et copie dans l'administration.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Contact {

	const TYPE = 'n360_demande';

	public static function init() {
		add_action( 'admin_post_n360_devis', array( __CLASS__, 'recevoir' ) );
		add_action( 'admin_post_nopriv_n360_devis', array( __CLASS__, 'recevoir' ) );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'colonnes' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'colonne' ), 10, 2 );
		add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'boite' ) );
		add_action( 'n360_menage', array( __CLASS__, 'menage' ) );
		add_action( 'init', array( __CLASS__, 'planifier' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporteur' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'effaceur' ) );
	}

	/**
	 * Jeton signé, valable même si la page sort d'un cache.
	 *
	 * @return string
	 */
	public static function jeton() {
		$t = time();
		return $t . '.' . substr( hash_hmac( 'sha256', 'n360-devis-' . $t, wp_salt( 'nonce' ) ), 0, 24 );
	}

	/**
	 * Vérifie le jeton : ni inventé, ni rempli en moins de trois secondes, ni trop vieux.
	 *
	 * @param string $jeton Jeton reçu.
	 * @return bool
	 */
	private static function jeton_valide( $jeton ) {
		$p = explode( '.', (string) $jeton );
		if ( 2 !== count( $p ) || ! ctype_digit( $p[0] ) ) {
			return false;
		}
		$attendu = substr( hash_hmac( 'sha256', 'n360-devis-' . $p[0], wp_salt( 'nonce' ) ), 0, 24 );
		$age     = time() - (int) $p[0];
		return hash_equals( $attendu, $p[1] ) && $age >= 3 && $age < 14 * DAY_IN_SECONDS;
	}

	/**
	 * Traite une demande.
	 */
	public static function recevoir() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Formulaire public : jeton signé, champ piège et limite d'envois.
		$json   = isset( $_SERVER['HTTP_ACCEPT'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ), 'application/json' );
		$lire   = function ( $cle ) {
			return isset( $_POST[ $cle ] ) && is_string( $_POST[ $cle ] ) ? trim( wp_unslash( $_POST[ $cle ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nettoyé juste après.
		};
		$d      = array(
			'nom'          => mb_substr( sanitize_text_field( $lire( 'nom' ) ), 0, 120 ),
			'organisation' => mb_substr( sanitize_text_field( $lire( 'organisation' ) ), 0, 160 ),
			'email'        => sanitize_email( $lire( 'email' ) ),
			'telephone'    => mb_substr( preg_replace( '/[^\d+ ().-]/', '', $lire( 'telephone' ) ), 0, 40 ),
			'message'      => mb_substr( sanitize_textarea_field( $lire( 'message' ) ), 0, 5000 ),
			'page'         => esc_url_raw( $lire( 'page' ) ),
		);
		$poles  = array();
		$choisi = isset( $_POST['poles'] ) && is_array( $_POST['poles'] ) ? array_map( 'sanitize_title', wp_unslash( $_POST['poles'] ) ) : array();
		foreach ( N360_Types::liste( 'nc_service' ) as $s ) {
			if ( in_array( $s->post_name, $choisi, true ) ) {
				$poles[] = $s->post_title;
			}
		}
		foreach ( N360_Types::liste( 'n360_solution' ) as $s ) {
			if ( in_array( $s->post_name, $choisi, true ) ) {
				$poles[] = $s->post_title;
			}
		}

		$erreurs = array();
		if ( '' === $d['nom'] ) {
			$erreurs['nom'] = 'Indiquez votre nom.';
		}
		if ( ! is_email( $d['email'] ) ) {
			$erreurs['email'] = 'Indiquez une adresse e-mail valide, par exemple nom@entreprise.sn.';
		}
		if ( mb_strlen( $d['message'] ) < 10 ) {
			$erreurs['message'] = 'Décrivez votre projet en une phrase au moins.';
		}
		if ( empty( $_POST['accord'] ) ) {
			$erreurs['accord'] = 'Cochez cette case pour que nous puissions traiter votre demande.';
		}
		if ( $erreurs ) {
			self::repondre( $json, false, 'Il manque une information. Vérifiez les champs signalés.', $erreurs );
		}

		// Un robot remplit le champ caché : on lui répond comme si tout allait bien, sans rien garder.
		if ( '' !== $lire( 'site_web' ) ) {
			self::repondre( $json, true, n360_reglage( 'confirmation' ) );
		}
		if ( ! self::jeton_valide( $lire( 'jeton' ) ) ) {
			self::repondre( $json, false, 'La page est restée ouverte trop longtemps. Rechargez-la, puis renvoyez votre demande.' );
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$cle = 'n360_envois_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 20 );
		$nb  = (int) get_transient( $cle );
		if ( $nb >= 6 ) {
			self::repondre( $json, false, 'Vous avez envoyé plusieurs demandes en peu de temps. Réessayez dans une heure ou appelez-nous au ' . n360_reglage( 'telephone' ) . '.' );
		}
		set_transient( $cle, $nb + 1, HOUR_IN_SECONDS );
		// phpcs:enable

		$id = wp_insert_post(
			array(
				'post_type'   => self::TYPE,
				'post_status' => 'private',
				'post_title'  => $d['nom'] . ( $d['organisation'] ? ', ' . $d['organisation'] : '' ),
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			foreach ( $d as $c => $v ) {
				update_post_meta( $id, '_n360_' . $c, wp_slash( $v ) );
			}
			update_post_meta( $id, '_n360_poles', wp_slash( implode( "\n", $poles ) ) );
		}

		$corps = "Nouvelle demande reçue sur le site.\n\n"
			. 'Nom : ' . $d['nom'] . "\n"
			. ( $d['organisation'] ? 'Organisation : ' . $d['organisation'] . "\n" : '' )
			. 'E-mail : ' . $d['email'] . "\n"
			. ( $d['telephone'] ? 'Téléphone : ' . $d['telephone'] . "\n" : '' )
			. ( $poles ? 'Besoins : ' . implode( ', ', $poles ) . "\n" : '' )
			. "\n" . $d['message'] . "\n\n"
			. ( is_wp_error( $id ) ? '' : 'Dans l’administration : ' . admin_url( 'post.php?action=edit&post=' . $id ) . "\n" );
		$vers  = array_filter( array_map( 'sanitize_email', explode( ',', n360_reglage( 'destinataire', get_option( 'admin_email' ) ) ) ) );
		$envoi = wp_mail(
			$vers ? $vers : get_option( 'admin_email' ),
			'Demande de devis : ' . $d['nom'] . ( $poles ? ' (' . implode( ', ', $poles ) . ')' : '' ),
			$corps,
			array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', ',' ), ' ', $d['nom'] ) . ' <' . $d['email'] . '>' )
		);
		if ( ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_n360_envoi', $envoi ? '1' : '0' );
		}
		if ( ! $envoi && is_wp_error( $id ) ) {
			self::repondre( $json, false, 'Votre demande n’est pas partie. Écrivez-nous à ' . n360_reglage( 'email' ) . ' ou appelez le ' . n360_reglage( 'telephone' ) . '.' );
		}
		do_action( 'n360_demande_recue', $id, $d, $poles );
		self::repondre( $json, true, n360_reglage( 'confirmation' ) );
	}

	/**
	 * Répond au visiteur, en JSON ou par une redirection.
	 *
	 * @param bool   $json    Envoi par JavaScript.
	 * @param bool   $ok      Résultat.
	 * @param string $message Message.
	 * @param array  $erreurs Erreurs par champ.
	 */
	private static function repondre( $json, $ok, $message, $erreurs = array() ) {
		if ( $json ) {
			wp_send_json( array( 'ok' => $ok, 'message' => $message, 'erreurs' => $erreurs ), $ok ? 200 : 422 );
		}
		$retour = wp_get_referer();
		$retour = $retour ? remove_query_arg( array( 'envoye', 'souci' ), $retour ) : home_url( '/contact/' );
		if ( ! $ok ) {
			$cle = 'n360_souci_' . wp_generate_password( 12, false );
			set_transient( $cle, array( 'message' => $message, 'erreurs' => $erreurs ), 10 * MINUTE_IN_SECONDS );
			$retour = add_query_arg( 'souci', substr( $cle, 11 ), $retour );
		} else {
			$retour = add_query_arg( 'envoye', '1', $retour );
		}
		wp_safe_redirect( $retour . '#devis', 303 );
		exit;
	}

	/**
	 * Résultat à afficher après un envoi sans JavaScript.
	 *
	 * @return array{ok:bool,message:string,erreurs:array}|null
	 */
	public static function retour() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Simple affichage.
		if ( isset( $_GET['envoye'] ) ) {
			return array( 'ok' => true, 'message' => n360_reglage( 'confirmation' ), 'erreurs' => array() );
		}
		if ( isset( $_GET['souci'] ) ) {
			$s = get_transient( 'n360_souci_' . preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['souci'] ) ) ) );
			if ( is_array( $s ) ) {
				return array( 'ok' => false ) + $s;
			}
		}
		// phpcs:enable
		return null;
	}

	/**
	 * Colonnes de la liste des demandes.
	 *
	 * @return array
	 */
	public static function colonnes() {
		return array( 'cb' => '<input type="checkbox">', 'title' => 'De', 'n360_poles' => 'Besoins', 'n360_contact' => 'Contact', 'date' => 'Reçue le' );
	}

	/**
	 * Contenu des colonnes.
	 *
	 * @param string $colonne Colonne.
	 * @param int    $id      Demande.
	 */
	public static function colonne( $colonne, $id ) {
		if ( 'n360_poles' === $colonne ) {
			echo esc_html( implode( ', ', n360_lignes( n360_champ( $id, 'poles' ) ) ) );
		}
		if ( 'n360_contact' === $colonne ) {
			$m = n360_champ( $id, 'email' );
			echo '<a href="mailto:' . esc_attr( $m ) . '">' . esc_html( $m ) . '</a><br>' . esc_html( n360_champ( $id, 'telephone' ) );
		}
	}

	/**
	 * Lecture d'une demande.
	 */
	public static function boite() {
		remove_meta_box( 'submitdiv', self::TYPE, 'side' );
		remove_meta_box( 'slugdiv', self::TYPE, 'normal' );
		add_meta_box( 'n360-demande', 'La demande', array( __CLASS__, 'lecture' ), self::TYPE, 'normal', 'high' );
	}

	/**
	 * Contenu de la demande.
	 *
	 * @param WP_Post $p Demande.
	 */
	public static function lecture( $p ) {
		$email = n360_champ( $p->ID, 'email' );
		$tel   = n360_champ( $p->ID, 'telephone' );
		echo '<table class="form-table"><tbody>';
		foreach ( array( 'nom' => 'Nom', 'organisation' => 'Organisation', 'email' => 'E-mail', 'telephone' => 'Téléphone', 'poles' => 'Besoins', 'message' => 'Message', 'page' => 'Envoyée depuis' ) as $c => $l ) {
			$v = n360_champ( $p->ID, $c );
			if ( $v ) {
				echo '<tr><th>' . esc_html( $l ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
			}
		}
		echo '</tbody></table><p><a class="button button-primary" href="mailto:' . esc_attr( $email ) . '?subject=' . rawurlencode( 'Votre demande à ' . n360_reglage( 'marque' ) ) . '">Répondre par e-mail</a> ';
		if ( $tel ) {
			$n = preg_replace( '/\D/', '', $tel );
			$n = 9 === strlen( $n ) ? '221' . $n : $n;
			echo '<a class="button" href="https://wa.me/' . esc_attr( $n ) . '" target="_blank" rel="noopener">Écrire sur WhatsApp</a>';
		}
		echo '</p>';
		if ( '0' === n360_champ( $p->ID, 'envoi' ) ) {
			echo '<p class="notice notice-warning inline">L’e-mail d’alerte n’est pas parti. Vérifiez l’envoi des e-mails chez votre hébergeur.</p>';
		}
	}

	/**
	 * Ménage quotidien.
	 */
	public static function planifier() {
		if ( ! wp_next_scheduled( 'n360_menage' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'n360_menage' );
		}
	}

	/**
	 * Efface les demandes plus vieilles que la durée choisie.
	 */
	public static function menage() {
		$mois = (int) n360_reglage( 'conservation', '0' );
		if ( $mois < 1 ) {
			return;
		}
		$vieilles = get_posts(
			array(
				'post_type'   => self::TYPE,
				'post_status' => 'any',
				'numberposts' => 50,
				'fields'      => 'ids',
				'date_query'  => array( array( 'before' => $mois . ' months ago' ) ),
			)
		);
		foreach ( $vieilles as $id ) {
			wp_delete_post( $id, true );
		}
	}

	/**
	 * Demandes d'une personne, pour les outils de confidentialité de WordPress.
	 *
	 * @param string $email Adresse.
	 * @return int[]
	 */
	private static function demandes_de( $email ) {
		return get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'any', 'numberposts' => 100, 'fields' => 'ids', 'meta_key' => '_n360_email', 'meta_value' => $email ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Export des données personnelles.
	 *
	 * @param array $liste Outils.
	 * @return array
	 */
	public static function exporteur( $liste ) {
		$liste['n360'] = array(
			'exporter_friendly_name' => 'Demandes de devis',
			'callback'               => function ( $email ) {
				$donnees = array();
				foreach ( self::demandes_de( $email ) as $id ) {
					$champs = array();
					foreach ( array( 'nom', 'organisation', 'email', 'telephone', 'poles', 'message' ) as $c ) {
						$champs[] = array( 'name' => $c, 'value' => n360_champ( $id, $c ) );
					}
					$donnees[] = array( 'group_id' => 'n360', 'group_label' => 'Demandes de devis', 'item_id' => 'n360-' . $id, 'data' => $champs );
				}
				return array( 'data' => $donnees, 'done' => true );
			},
		);
		return $liste;
	}

	/**
	 * Effacement des données personnelles.
	 *
	 * @param array $liste Outils.
	 * @return array
	 */
	public static function effaceur( $liste ) {
		$liste['n360'] = array(
			'eraser_friendly_name' => 'Demandes de devis',
			'callback'             => function ( $email ) {
				$n = 0;
				foreach ( self::demandes_de( $email ) as $id ) {
					$n += wp_delete_post( $id, true ) ? 1 : 0;
				}
				return array( 'items_removed' => $n, 'items_retained' => 0, 'messages' => array(), 'done' => true );
			},
		);
		return $liste;
	}
}
