<?php
/**
 * Écran « Tarifs » : changer un prix, un texte, ajouter ou retirer une prestation.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Tarifs_Page {

	const PAGE = 'nasir-360-tarifs';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 12 );
		add_action( 'admin_post_n360_tarifs', array( __CLASS__, 'enregistrer' ) );
	}

	/**
	 * Range la page juste après les solutions.
	 */
	public static function menu() {
		global $submenu;
		$place = null;
		foreach ( array_values( isset( $submenu['nasir-360'] ) ? $submenu['nasir-360'] : array() ) as $i => $s ) {
			if ( 'edit.php?post_type=n360_solution' === $s[2] ) {
				$place = $i + 1;
			}
		}
		add_submenu_page( 'nasir-360', 'Tarifs', 'Tarifs', 'edit_others_posts', self::PAGE, array( __CLASS__, 'page' ), $place );
	}

	/**
	 * Enregistre la grille, ou revient à celle d'origine.
	 */
	public static function enregistrer() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( 'Action réservée aux administrateurs et aux éditeurs.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'n360_tarifs' );
		$ok = 'garde';
		if ( isset( $_POST['origine'] ) ) {
			delete_option( N360_Tarifs::OPTION );
			$ok = 'origine';
		} else {
			update_option( N360_Tarifs::OPTION . '_mention', isset( $_POST['mention'] ) && is_string( $_POST['mention'] ) ? sanitize_text_field( wp_unslash( $_POST['mention'] ) ) : '' );
			$recu = isset( $_POST['g'] ) && is_array( $_POST['g'] ) ? wp_unslash( $_POST['g'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nettoyé champ par champ ci-dessous.
			update_option( N360_Tarifs::OPTION, self::nettoyer( $recu ), false );
		}
		N360_Tarifs::relire();
		$page = get_page_by_path( 'tarifs' );
		if ( $page ) {
			clean_post_cache( $page->ID );
		}
		do_action( 'n360_tarifs_enregistres' );
		do_action( 'litespeed_purge_all' ); // Sans effet si ce cache n'est pas installé.
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'ok' => $ok ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Reconstruit la grille à partir du formulaire. Les rubriques et les groupes viennent de la grille en place.
	 *
	 * @param array $recu Valeurs reçues.
	 * @return array[]
	 */
	private static function nettoyer( $recu ) {
		$texte  = function ( $t, $cle, $zone = false ) {
			$v = isset( $t[ $cle ] ) && is_string( $t[ $cle ] ) ? $t[ $cle ] : '';
			return $zone ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		};
		$nombre = function ( $t, $cle ) {
			return isset( $t[ $cle ] ) && is_string( $t[ $cle ] ) ? (int) substr( preg_replace( '/\D/', '', $t[ $cle ] ), 0, 9 ) : 0;
		};
		$grille = N360_Tarifs::grille();
		$cles   = array();
		foreach ( $grille as $r => $rubrique ) {
			$R = isset( $recu[ $r ] ) && is_array( $recu[ $r ] ) ? $recu[ $r ] : array();
			foreach ( array( 'court' => false, 'titre' => true, 'note_titre' => false, 'note' => true ) as $c => $zone ) {
				$grille[ $r ][ $c ] = $texte( $R, $c, $zone );
			}
			$grille[ $r ]['court'] = $grille[ $r ]['court'] ? $grille[ $r ]['court'] : $rubrique['court'];
			foreach ( $rubrique['groupes'] as $g => $groupe ) {
				$G = isset( $R['groupes'][ $g ] ) && is_array( $R['groupes'][ $g ] ) ? $R['groupes'][ $g ] : array();
				foreach ( array( 'titre' => false, 'phrase' => false, 'inclus' => true, 'plus' => true ) as $c => $zone ) {
					if ( isset( $G[ $c ] ) ) {
						$groupe[ $c ] = $texte( $G, $c, $zone );
					}
				}
				$unite = $texte( $G, 'unite' );
				if ( isset( N360_Tarifs::UNITES[ $unite ] ) ) {
					$groupe['unite'] = $unite;
				}
				$avant            = $groupe['lignes'];
				$groupe['lignes'] = array();
				foreach ( isset( $G['lignes'] ) && is_array( $G['lignes'] ) ? $G['lignes'] : array() as $cle => $L ) {
					$nom = is_array( $L ) ? $texte( $L, 'nom' ) : '';
					if ( '' === $nom ) {
						continue;
					}
					$cle = sanitize_key( $cle );
					if ( ! isset( $avant[ $cle ] ) ) {
						// Nouvelle prestation : son repère vient de son nom, sans doublon dans toute la grille.
						$base = sanitize_title( $nom );
						$base = substr( $base ? $base : 'prestation', 0, 40 );
						$cle  = $base;
						for ( $i = 2; isset( $cles[ $cle ] ) || isset( N360_Tarifs::lignes()[ $cle ] ); $i++ ) {
							$cle = $base . '-' . $i;
						}
					}
					$cles[ $cle ] = 1;
					$l            = array( 'nom' => $nom, 'prix' => $nombre( $L, 'prix' ) );
					if ( 'formules' === $groupe['forme'] ) {
						foreach ( array( 'publications', 'reels', 'stories', 'seances' ) as $c ) {
							$l[ $c ] = min( 99, $nombre( $L, $c ) );
						}
						$l['reels'] = min( $l['reels'], $l['publications'] );
						$l['plus']  = empty( $L['plus'] ) ? 0 : 1;
					} else {
						$l['texte'] = $texte( $L, 'texte', true );
					}
					if ( ! empty( $avant[ $cle ]['services'] ) ) {
						$l['services'] = $avant[ $cle ]['services'];
					}
					$groupe['lignes'][ $cle ] = $l;
				}
				$grille[ $r ]['groupes'][ $g ] = $groupe;
			}
		}
		return $grille;
	}

	/**
	 * Colonnes d'une ligne, selon la forme du groupe : champ => [ libellé, type ].
	 *
	 * @param string $forme Forme.
	 * @return array[]
	 */
	private static function colonnes( $forme ) {
		if ( 'formules' === $forme ) {
			return array(
				'nom'          => array( 'Formule', 'texte' ),
				'publications' => array( 'Publications', 'nombre' ),
				'reels'        => array( 'Dont Reels', 'nombre' ),
				'stories'      => array( 'Stories', 'nombre' ),
				'seances'      => array( 'Séances', 'nombre' ),
				'plus'         => array( 'Avantages en plus', 'case' ),
				'prix'         => array( 'Prix (FCFA)', 'prix' ),
			);
		}
		return array(
			'nom'   => array( 'niveaux' === $forme ? 'Niveau' : 'Prestation', 'texte' ),
			'texte' => array( 'niveaux' === $forme ? 'Ce qu’il ajoute, un par ligne' : 'Ce que le prix comprend', 'zone' ),
			'prix'  => array( 'Prix (FCFA)', 'prix' ),
		);
	}

	/**
	 * Une ligne de saisie.
	 *
	 * @param string $base  Début du nom des champs.
	 * @param string $forme Forme du groupe.
	 * @param array  $l     Valeurs.
	 * @param string $cle   Clé de la prestation, vide pour une nouvelle ligne.
	 */
	private static function ligne( $base, $forme, $l, $cle = '' ) {
		echo '<tr>';
		foreach ( self::colonnes( $forme ) as $c => $def ) {
			$nom = $base . '[' . $c . ']';
			$v   = isset( $l[ $c ] ) ? $l[ $c ] : '';
			echo '<td data-colonne="' . esc_attr( $def[0] ) . '" class="est-' . esc_attr( $def[1] ) . '">';
			switch ( $def[1] ) {
				case 'zone':
					printf( '<textarea name="%s" rows="%d" aria-label="%s">%s</textarea>', esc_attr( $nom ), 'niveaux' === $forme ? 5 : 2, esc_attr( $def[0] ), esc_textarea( $v ) );
					break;
				case 'nombre':
					printf( '<input type="number" min="0" max="99" name="%s" value="%s" aria-label="%s">', esc_attr( $nom ), esc_attr( $v ), esc_attr( $def[0] ) );
					break;
				case 'case':
					printf( '<input type="checkbox" name="%s" value="1" aria-label="%s" %s>', esc_attr( $nom ), esc_attr( $def[0] ), checked( ! empty( $v ), true, false ) );
					break;
				case 'prix':
					printf( '<input type="text" inputmode="numeric" name="%s" value="%s" placeholder="Sur devis" aria-label="%s">', esc_attr( $nom ), esc_attr( $v ? N360_Tarifs::prix( $v ) : '' ), esc_attr( $def[0] ) );
					break;
				default:
					printf( '<input type="text" name="%s" value="%s" aria-label="%s">', esc_attr( $nom ), esc_attr( $v ), esc_attr( $def[0] ) );
			}
			echo ( 'nom' === $c && $cle ? '<small>' . esc_html( $cle ) . '</small>' : '' ) . '</td>';
		}
		echo '<td class="est-outils"><button type="button" class="button" data-monter aria-label="Monter">↑</button> <button type="button" class="button" data-descendre aria-label="Descendre">↓</button> <button type="button" class="button-link n360-films__jeter" data-retirer>Retirer</button></td></tr>';
	}

	/**
	 * L'écran.
	 */
	public static function page() {
		$ok      = isset( $_GET['ok'] ) ? sanitize_key( $_GET['ok'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Lecture seule.
		$adresse = N360_Tarifs::page();
		$change  = (bool) get_option( N360_Tarifs::OPTION );
		echo '<div class="wrap n360-admin n360-grille" data-grille><h1>Tarifs</h1>';
		if ( 'garde' === $ok || 'origine' === $ok ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . ( 'origine' === $ok ? 'La grille d’origine est rétablie.' : 'Tarifs enregistrés.' ) . ( $adresse ? ' <a href="' . esc_url( $adresse ) . '">Voir la page</a>' : '' ) . '</p></div>';
		}
		if ( ! $adresse ) {
			echo '<div class="notice notice-warning"><p>La page Tarifs n’est pas en ligne. Créez-la avec <a href="' . esc_url( admin_url( 'admin.php?page=nasir-360-installer' ) ) . '">Installer le contenu</a>, ou publiez une page à l’adresse « tarifs » avec les blocs « Tarifs » d’Elementor.</p></div>';
		}
		echo '<p>Un prix changé ici l’est partout : page Tarifs, pages de service, estimation du devis et données lues par Google. Laissez un prix vide pour afficher « Sur devis ». La clé écrite sous un nom sert à citer son prix dans un texte : <code>[n360_prix cle="site-vitrine"]</code>.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="n360_tarifs">';
		wp_nonce_field( 'n360_tarifs' );
		N360_Reglages::champ( 'mention', array( 'Mention sous les tarifs', 'texte', '', 'Facultative, par exemple « Prix hors taxes ». Affichée en haut de la page, dans l’estimation et dans le formulaire.' ), N360_Tarifs::mention() );
		foreach ( N360_Tarifs::grille() as $r => $rubrique ) {
			$n = 'g[' . $r . ']';
			echo '<section class="n360-bloc" id="' . esc_attr( $r ) . '"><h2>' . esc_html( $rubrique['court'] ) . '</h2>';
			foreach ( $rubrique['groupes'] as $g => $groupe ) {
				$b = $n . '[groupes][' . $g . ']';
				echo '<div class="n360-grille__groupe"><div class="n360-grille__tete">';
				echo '<label>Titre <input type="text" name="' . esc_attr( $b ) . '[titre]" value="' . esc_attr( $groupe['titre'] ) . '"></label>';
				echo '<label>Prix <select name="' . esc_attr( $b ) . '[unite]">';
				foreach ( N360_Tarifs::UNITES as $u => $l ) {
					echo '<option value="' . esc_attr( $u ) . '" ' . selected( $u, $groupe['unite'], false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select></label></div>';
				echo '<table class="n360-grille__table"><thead><tr>';
				foreach ( self::colonnes( $groupe['forme'] ) as $def ) {
					echo '<th scope="col" class="est-' . esc_attr( $def[1] ) . '">' . esc_html( $def[0] ) . '</th>';
				}
				echo '<th scope="col"><span class="screen-reader-text">Outils</span></th></tr></thead><tbody>';
				foreach ( $groupe['lignes'] as $cle => $l ) {
					self::ligne( $b . '[lignes][' . $cle . ']', $groupe['forme'], $l, $cle );
				}
				echo '</tbody></table><template>';
				self::ligne( $b . '[lignes][__cle__]', $groupe['forme'], array() );
				echo '</template><p><button type="button" class="button" data-ajouter>Ajouter une ligne</button></p>';
				if ( isset( $groupe['inclus'] ) || isset( $groupe['plus'] ) ) {
					N360_Reglages::champ( $b . '[inclus]', array( 'Dans chaque formule, un par ligne', 'zone', '', '' ), isset( $groupe['inclus'] ) ? $groupe['inclus'] : '' );
					N360_Reglages::champ( $b . '[plus]', array( 'Avantages en plus, un par ligne', 'zone', '', 'Affichés pour les formules cochées ci-dessus.' ), isset( $groupe['plus'] ) ? $groupe['plus'] : '' );
				} else {
					N360_Reglages::champ( $b . '[phrase]', array( 'Phrase du groupe', 'texte', '', 'Facultative.' ), isset( $groupe['phrase'] ) ? $groupe['phrase'] : '' );
				}
				echo '</div>';
			}
			echo '<details class="n360-plus"><summary>Titre et note de la rubrique</summary>';
			N360_Reglages::champ( $n . '[court]', array( 'Nom dans la barre de la page', 'texte', '', '' ), $rubrique['court'] );
			N360_Reglages::champ( $n . '[titre]', array( 'Grand titre', 'zone', '', 'Une ligne par rangée.' ), $rubrique['titre'] );
			N360_Reglages::champ( $n . '[note_titre]', array( 'Titre de la note', 'texte', '', '' ), $rubrique['note_titre'] );
			N360_Reglages::champ( $n . '[note]', array( 'Note', 'zone', '', '' ), $rubrique['note'] );
			echo '</details></section>';
		}
		echo '<p class="n360-grille__envoi"><button class="button button-primary button-hero">Enregistrer les tarifs</button>';
		if ( $change ) {
			echo ' <button class="button-link n360-films__jeter" name="origine" value="1" data-confirmer="Vos modifications seront remplacées par la grille d’origine. Continuer ?">Revenir à la grille d’origine</button>';
		}
		echo '</p></form></div>';
	}
}
