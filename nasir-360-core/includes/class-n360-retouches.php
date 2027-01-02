<?php
/**
 * Retouches livrées avec une version, appliquées seules après la mise à jour de l'extension.
 *
 * Une page n'est modifiée que là où elle porte encore le texte livré : ce qui a été changé
 * à la main dans Elementor reste tel quel.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Retouches {

	/** Versions du contenu que ces retouches savent mettre à jour. */
	const DEPUIS = array( '1.1.0', '1.2.0', '1.3.0', '1.4.0' );

	/** Chantier en cours : des images et un film à copier avant de changer les pages. */
	const CHANTIER = 'n360_chantier';
	const VERROU   = 'n360_chantier_verrou';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'appliquer' ), 8 );
		add_action( 'admin_notices', array( __CLASS__, 'avis' ), 5 );
		add_action( 'wp_ajax_n360_chantier', array( __CLASS__, 'ajax' ) );
	}

	/**
	 * Une seule fois, à la première page d'administration ouverte par un administrateur.
	 */
	public static function appliquer() {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$depuis = (string) get_option( 'n360_contenu' );
		if ( ! in_array( $depuis, self::DEPUIS, true ) ) {
			// Version du contenu perdue ou inconnue : l'ancienne fiche suffit à savoir qu'il reste à faire.
			if ( get_option( self::CHANTIER ) || ( ! get_option( 'n360_terangascan' ) && get_option( 'n360_installe' ) && get_page_by_path( 'nasir-resto', OBJECT, 'n360_solution' ) ) ) {
				update_option( self::CHANTIER, '1.5.0' );
				self::avancer( 5 );
			}
			return;
		}
		// Noté d'abord : si une page résiste, l'administration ne tourne pas en rond.
		update_option( 'n360_contenu', N360_VERSION );
		if ( '1.1.0' === $depuis ) {
			self::vers_1_2();
		}
		if ( version_compare( $depuis, '1.3.0', '<' ) ) {
			self::vers_1_3();
		}
		if ( version_compare( $depuis, '1.4.0', '<' ) ) {
			self::vers_1_4();
		}
		update_option( 'n360_regles', '' );
		update_option( self::CHANTIER, '1.5.0' );
		self::avancer( 5 );
	}

	/* ---------------------------------------------------------------- 1.5 : Nasir Resto devient TerangaScan */

	/**
	 * Avance le chantier : les médias d'abord, quelques-uns par passage, puis les pages en une fois.
	 * Tant que tout n'est pas copié, le site garde ses pages d'avant.
	 *
	 * @param int $secondes Temps accordé à la copie.
	 * @return array{fini:bool,faits:int,total:int,souci:string}
	 */
	private static function avancer( $secondes ) {
		$fichiers = self::fichiers_1_5();
		$total    = count( $fichiers );
		$etat     = array( 'fini' => false, 'faits' => 0, 'total' => $total, 'souci' => '' );
		if ( ! self::verrouiller() ) {
			return $etat; // Un autre onglet s'en occupe.
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- Interdit chez certains hébergeurs.
		}
		wp_raise_memory_limit( 'image' );
		$debut = microtime( true );
		try {
			foreach ( $fichiers as $i => $nom ) {
				if ( ! N360_Installateur::media_connu( $nom ) ) {
					if ( $i && microtime( true ) - $debut > $secondes ) {
						$etat['faits'] = $i;
						delete_option( self::VERROU );
						return $etat;
					}
					if ( ! N360_Installateur::media( $nom ) ) {
						throw new RuntimeException( 'le fichier ' . $nom . ' manque dans l’extension.' );
					}
				}
			}
			$etat['faits'] = $total;
			self::vers_1_5();
			delete_option( self::CHANTIER );
			update_option( 'n360_terangascan', 'fait' );
			delete_transient( 'n360_chantier_souci' );
			set_transient( 'n360_chantier_fini', 1, DAY_IN_SECONDS );
			$etat['fini'] = true;
		} catch ( \Throwable $e ) {
			$etat['souci'] = $e->getMessage();
			set_transient( 'n360_chantier_souci', $etat['souci'], HOUR_IN_SECONDS );
		}
		delete_option( self::VERROU );
		return $etat;
	}

	/**
	 * Un seul passage à la fois. Un verrou oublié par une page interrompue expire seul.
	 *
	 * @return bool
	 */
	private static function verrouiller() {
		if ( add_option( self::VERROU, time(), '', false ) ) {
			return true;
		}
		wp_cache_delete( self::VERROU, 'options' );
		if ( time() - (int) get_option( self::VERROU ) < 150 ) {
			return false;
		}
		update_option( self::VERROU, time(), false );
		return true;
	}

	/**
	 * Images, extraits et film de TerangaScan, dans l'ordre de leur liste.
	 *
	 * @return string[]
	 */
	private static function fichiers_1_5() {
		return array_values(
			array_filter(
				N360_Installateur::noms_medias(),
				static function ( $nom ) {
					return false !== strpos( $nom, 'terangascan' );
				}
			)
		);
	}

	/**
	 * Suite du chantier, demandée par le message de l'administration.
	 */
	public static function ajax() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( self::CHANTIER, 'jeton', false ) ) {
			wp_send_json_error( 'Session expirée. Rechargez la page.' );
		}
		if ( ! get_option( self::CHANTIER ) ) {
			wp_send_json_success( array( 'fini' => true ) );
		}
		wp_send_json_success( self::avancer( 8 ) );
	}

	/**
	 * Où en est le chantier : il continue seul tant que la page reste ouverte.
	 */
	public static function avis() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( get_option( self::CHANTIER ) ) {
			$souci = (string) get_transient( 'n360_chantier_souci' );
			printf(
				'<div class="notice notice-%1$s" data-n360-chantier="%2$s"><p><strong>Nasir 360 :</strong> <span role="status">%3$s</span></p></div>',
				$souci ? 'error' : 'info',
				esc_attr( wp_create_nonce( self::CHANTIER ) ),
				$souci ? 'la mise à jour TerangaScan s’est arrêtée : ' . esc_html( $souci ) . ' Le site garde ses pages d’avant. Rechargez cette page pour réessayer.' : 'TerangaScan arrive. Copie des images et du film, gardez cette page ouverte quelques secondes.'
			);
			if ( ! $souci ) {
				wp_print_inline_script_tag( '(function(){var b=document.querySelector("[data-n360-chantier]"),t=b.querySelector("[role=status]"),n=0;function suite(){var d=new FormData();d.append("action","n360_chantier");d.append("jeton",b.dataset.n360Chantier);fetch(ajaxurl,{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){var e=r.data||{};if(!r.success||e.souci){t.textContent=e.souci?"la mise à jour s’est arrêtée : "+e.souci+" Rechargez cette page pour réessayer.":e;return}if(e.fini){t.textContent="TerangaScan est en place. La page se recharge.";location.reload();return}t.textContent="TerangaScan arrive : "+e.faits+" fichiers sur "+e.total+". Gardez cette page ouverte.";setTimeout(suite,e.faits?50:2500)}).catch(function(){if(++n<5){setTimeout(suite,3000)}else{t.textContent="la mise à jour attend le réseau. Rechargez cette page pour la finir."}})}suite()})();' );
			}
			return;
		}
		if ( get_transient( 'n360_chantier_fini' ) ) {
			delete_transient( 'n360_chantier_fini' );
			$page = get_page_by_path( 'terangascan', OBJECT, 'n360_solution' );
			$film = get_page_by_path( 'terangascan', OBJECT, 'n360_film' );
			echo '<div class="notice notice-success is-dismissible"><p><strong>Nasir 360 :</strong> TerangaScan a pris la place de Nasir Resto : page, écrans, film, menus et liens. Les anciennes adresses mènent aux nouvelles. '
				. ( $page ? '<a class="button" href="' . esc_url( get_permalink( $page ) ) . '">Voir la page</a> ' : '' )
				. ( $film ? '<a class="button" href="' . esc_url( get_permalink( $film ) ) . '">Voir le film</a>' : '' ) . '</p></div>';
		}
	}

	/**
	 * 1.5 : la fiche, le film, l'accueil, la page Solutions, puis tout ce qui cite encore l'ancien nom.
	 */
	private static function vers_1_5() {
		if ( get_page_by_path( 'nasir-resto', OBJECT, 'n360_film' ) ) {
			N360_Installateur::une_fiche( 'n360_film', 'terangascan' );
		}
		if ( get_page_by_path( 'nasir-resto', OBJECT, 'n360_solution' ) ) {
			N360_Installateur::une_fiche( 'n360_solution', 'terangascan' );
		}
		$fiche = get_page_by_path( 'terangascan', OBJECT, 'n360_solution' );

		// Accueil : la carte prend les nouvelles images. Son texte change s'il est resté tel que livré.
		$carte = N360_Installateur::reglages_widget( 'duo-solutions' );
		$carte = $carte['solutions'][0];
		$livre = array(
			'texte' => 'Le client scanne le code de sa table, choisit, commande et paie depuis son téléphone. La cuisine reçoit la commande en direct.',
			'demo'  => '/contact/?poles=nasir-resto&motif=demonstration&de=Nasir%20Resto#devis',
		);
		self::modifier(
			(int) get_option( 'page_on_front' ),
			static function ( $type, $r ) use ( $carte, $livre, $fiche ) {
				if ( 'n360-duo-solutions' !== $type || empty( $r['solutions'] ) || ! $fiche ) {
					return null;
				}
				foreach ( $r['solutions'] as $i => $s ) {
					if ( (int) $s['solution'] !== (int) $fiche->ID ) {
						continue;
					}
					foreach ( array( 'film', 'image' ) as $c ) {
						$r['solutions'][ $i ][ $c ] = $carte[ $c ];
					}
					if ( isset( $s['texte'] ) && self::pareil( $s['texte'], $livre['texte'] ) ) {
						$r['solutions'][ $i ]['texte'] = $carte['texte'];
					}
					if ( isset( $s['demo']['url'] ) && $livre['demo'] === $s['demo']['url'] ) {
						$r['solutions'][ $i ]['demo'] = $carte['demo'];
					}
				}
				return $r;
			}
		);

		// Page Solutions : le bloc entier, s'il porte encore son titre d'origine.
		$page = get_page_by_path( 'solutions' );
		$bloc = N360_Installateur::reglages_page( 'solutions', 'solution' );
		self::modifier(
			$page ? $page->ID : 0,
			static function ( $type, $r ) use ( $bloc ) {
				return 'n360-solution' === $type && isset( $r['titre'] ) && self::pareil( $r['titre'], "Nasir\nResto" ) ? array_merge( $r, $bloc ) : null;
			}
		);

		if ( $page && 'partage-nasir-resto.jpg' === get_post_meta( (int) n360_champ( $page->ID, 'seo_image' ), '_n360_source', true ) ) {
			update_post_meta( $page->ID, '_n360_seo_image', N360_Installateur::media( 'partage-terangascan.jpg' ) );
		}

		self::renommer();
		N360_Redirections::ajouter( '/solutions/nasir-resto/', '/solutions/terangascan/' );
		N360_Redirections::ajouter( '/films/nasir-resto/', '/films/terangascan/' );
		update_option( 'n360_regles', '' );
		if ( N360_Elementor::actif() ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		N360_Vitesse::vider();
	}

	/**
	 * Remplace l'ancien nom et les anciennes adresses partout où ils restent : textes, pages Elementor,
	 * référencement, menus et réglages. Les noms de fichiers de la médiathèque ne changent pas.
	 */
	private static function renommer() {
		global $wpdb;
		$mots  = array(
			'Nasir Resto'               => 'TerangaScan',
			"Nasir\xC2\xA0Resto"        => 'TerangaScan',
			'Nasir%20Resto'             => 'TerangaScan',
			'Nasir+Resto'               => 'TerangaScan',
			'/solutions/nasir-resto'    => '/solutions/terangascan',
			'/films/nasir-resto'        => '/films/terangascan',
			'poles=nasir-resto'         => 'poles=terangascan',
			'\/solutions\/nasir-resto'  => '\/solutions\/terangascan',
			'\/films\/nasir-resto'      => '\/films\/terangascan',
			'NASIR RESTO'               => 'TERANGASCAN',
		);
		$neuf  = static function ( $v ) use ( &$neuf, $mots ) {
			if ( is_string( $v ) ) {
				return strtr( $v, $mots );
			}
			return is_array( $v ) ? array_map( $neuf, $v ) : $v;
		};
		$types = "'" . implode( "','", array_map( 'esc_sql', array_merge( N360_Types::PUBLICS, array( 'page', 'post', 'nc_partner', 'nc_testimonial', 'nc_team', 'nav_menu_item', 'elementor_library' ) ) ) ) . "'";
		$ids   = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( $types ) AND post_status NOT IN ( 'trash', 'auto-draft' ) AND LOWER( CONCAT_WS( ' ', post_title, post_content, post_excerpt ) ) REGEXP 'nasir.{1,3}resto'" ); // phpcs:ignore WordPress.DB -- Types fixes, échappés.
		foreach ( array_map( 'intval', $ids ) as $id ) {
			$p = get_post( $id );
			$n = array( 'post_title' => $neuf( $p->post_title ), 'post_content' => $neuf( $p->post_content ), 'post_excerpt' => $neuf( $p->post_excerpt ) );
			if ( $n['post_title'] !== $p->post_title || $n['post_content'] !== $p->post_content || $n['post_excerpt'] !== $p->post_excerpt ) {
				N360_Secours::noter( $id );
				wp_update_post( wp_slash( array( 'ID' => $id ) + $n ) );
			}
		}
		$metas = $wpdb->get_results( "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type IN ( $types ) AND p.post_status NOT IN ( 'trash', 'auto-draft' ) AND m.meta_key NOT IN ( '_n360_avant', '_elementor_css', '_elementor_element_cache', '_wp_old_slug' ) AND LOWER( m.meta_value ) REGEXP 'nasir.{1,3}resto'" ); // phpcs:ignore WordPress.DB -- Types fixes, échappés.
		$touches = array();
		foreach ( $metas as $m ) {
			$id = (int) $m->post_id;
			$v  = get_post_meta( $id, $m->meta_key, true );
			$n  = $neuf( $v );
			if ( $n !== $v ) {
				N360_Secours::noter( $id );
				update_post_meta( $id, $m->meta_key, wp_slash( $n ) );
				$touches[ $id ] = true;
			}
		}
		foreach ( array_keys( $touches ) as $id ) {
			delete_post_meta( $id, '_elementor_element_cache' );
			delete_post_meta( $id, '_elementor_css' );
			clean_post_cache( $id );
		}
		foreach ( array( 'n360_reglages', 'n360_tarifs' ) as $o ) {
			$v = get_option( $o );
			$n = $v ? $neuf( $v ) : $v;
			if ( $n !== $v ) {
				update_option( $o, $n );
			}
		}
	}

	/**
	 * 1.4 : la version légère du film de l'agence, tant que sa vidéo d'origine est en place.
	 */
	private static function vers_1_4() {
		$film  = get_page_by_path( 'nasir-consulting', OBJECT, 'n360_film' );
		$video = $film ? (int) n360_champ( $film->ID, 'video' ) : 0;
		if ( ! $video || n360_champ( $film->ID, 'video_legere' ) || 'film-nasir-consulting.mp4' !== get_post_meta( $video, '_n360_source', true ) ) {
			return;
		}
		try {
			$leger = N360_Installateur::media( 'film-nasir-consulting-telephone.mp4' );
		} catch ( \Throwable $e ) {
			return; // Le film complet reste, il attendra un appui sur téléphone.
		}
		if ( $leger ) {
			update_post_meta( $film->ID, '_n360_video_legere', $leger );
		}
	}

	/**
	 * 1.3 : la page Tarifs, son entrée dans les menus, et les prix dans les textes qui en parlent.
	 */
	private static function vers_1_3() {
		try {
			$page = N360_Installateur::une_page( 'tarifs' );
		} catch ( \Throwable $e ) {
			return; // La page se crée aussi avec « Installer le contenu ».
		}
		$places = array_filter( array_map( 'absint', (array) get_theme_mod( 'nav_menu_locations', array() ) ) );
		foreach ( array( 'n360_principal' => 'solutions', 'n360_pied' => 'equipe' ) as $place => $apres ) {
			$avant = get_page_by_path( $apres );
			if ( ! empty( $places[ $place ] ) ) {
				N360_Installateur::glisser_dans_menu( $places[ $place ], $page, 'Tarifs', $avant ? $avant->ID : 0 );
			}
		}
		foreach ( self::passages() as $p ) {
			self::passage( $p[0], $p[1], $p[2], $p[3] );
		}
	}

	/**
	 * Textes complétés avec la grille : type, adresse, passage livré, passage complété.
	 *
	 * @return array[]
	 */
	public static function passages() {
		$combien = '<h2>Combien coûte la création d’un site internet à Dakar ?</h2>';
		$mensuel = '<h2>Que comprend un devis mensuel de community management ?</h2>';
		return array(
			array( 'nc_service', 'creation-sites-internet', $combien, $combien . "\n" . '<p><strong>Nos tarifs de départ : [n360_prix cle="site-vitrine"] pour un site vitrine, [n360_prix cle="boutique"] pour une boutique en ligne et [n360_prix cle="refonte"] pour une refonte.</strong> La page <a href="/tarifs/#sites-web">Tarifs</a> précise ce que chaque prix comprend.</p>' ),
			array( 'nc_service', 'reseaux-sociaux', $mensuel, $mensuel . "\n" . '<p><strong>Nos formules mensuelles vont de [n360_prix cle="reseaux-essentiel"] à [n360_prix cle="reseaux-premium"].</strong> Comparez <a href="/tarifs/#forfaits">les publications, les Reels et les séances photo</a> prévus dans chacune.</p>' ),
			array( 'post', 'comparer-devis-site-internet-dakar', 'en vous inspirant de ce modèle.</p>', 'en vous inspirant de ce modèle. Pour un premier repère, consultez <a href="/tarifs/#sites-web">nos tarifs de départ</a>.</p>' ),
			array( 'post', 'forfait-community-management-dakar', 'les contenus à produire et le rôle de chacun.</p>', 'les contenus à produire et le rôle de chacun. Nos <a href="/tarifs/#forfaits">formules mensuelles</a> affichent leur prix et leur contenu.</p>' ),
		);
	}

	/**
	 * Complète un passage, là où il est resté tel que livré.
	 *
	 * @param string $type   Type de contenu.
	 * @param string $slug   Adresse.
	 * @param string $ancien Passage livré.
	 * @param string $neuf   Passage complété.
	 */
	private static function passage( $type, $slug, $ancien, $neuf ) {
		$p = get_page_by_path( $slug, OBJECT, $type );
		if ( ! $p ) {
			return;
		}
		$base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
		$neuf = $base ? str_replace( 'href="/', 'href="' . $base . '/', $neuf ) : $neuf;
		if ( get_post_meta( $p->ID, '_elementor_data', true ) ) {
			self::page( $p->ID, array( 'text-editor' => array( 'editor' => array( $ancien, $neuf, 'passage' ) ) ) );
		} elseif ( false !== strpos( $p->post_content, $ancien ) ) {
			if ( N360_Secours::date() ) {
				N360_Secours::noter( $p->ID );
			}
			wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => str_replace( $ancien, $neuf, $p->post_content ) ) ) );
		}
	}

	/**
	 * 1.2 : titre et films de l'accueil, liste complète des partenaires, carton de fin du film de l'agence.
	 */
	private static function vers_1_2() {
		$hero  = N360_Sections::defauts( 'hero' );
		$films = array();
		foreach ( array( 'agrohouse', 'nasir-resto', 'une-table-pour-deux', 'vous-voyez-une-veste', 'reconnue-de-loin', 'la-boutique-reste-ouverte', 'afia-cafe-foire-de-dakar', 'groupe-teranga-oumrah', 'image-institutionnelle' ) as $slug ) {
			$p       = get_page_by_path( $slug, OBJECT, 'n360_film' );
			$films[] = $p ? (string) $p->ID : '';
		}
		self::page(
			(int) get_option( 'page_on_front' ),
			array(
				'n360-hero'  => array(
					'titre' => array( "Agence de | communication\n{nc} 360°\nà Dakar", $hero['titre'] ),
					'intro' => array( 'Nasir Consulting conçoit des stratégies, des marques et des expériences digitales qui font grandir les entreprises et les institutions.', $hero['intro'] ),
				),
				// Les films ajoutés dans Nasir 360 > Films arrivent seuls sur l'accueil, dans l'ordre de cette liste.
				'n360-films' => array(
					'choix' => array( $films, array() ),
				),
			)
		);
		$agence = get_page_by_path( 'agence' );
		self::page( $agence ? $agence->ID : 0, array( 'n360-logos' => array( 'nombre' => array( '13', 60 ) ) ) );
		$realisations = get_page_by_path( 'nos-realisations' );
		self::page( $realisations ? $realisations->ID : 0, array( 'n360-logos' => array( 'nombre' => array( '13', 60 ) ) ) );

		// Le carton de fin du film de l'agence, tant que sa vidéo d'origine est en place.
		$film  = get_page_by_path( 'nasir-consulting', OBJECT, 'n360_film' );
		$video = $film ? (int) n360_champ( $film->ID, 'video' ) : 0;
		if ( $video && ! n360_champ( $film->ID, 'carton' ) && 'film-nasir-consulting.mp4' === get_post_meta( $video, '_n360_source', true ) ) {
			update_post_meta( $film->ID, '_n360_carton', '39' );
		}
	}

	/**
	 * Remplace des réglages dans une page Elementor.
	 *
	 * @param int   $id    Page.
	 * @param array $quoi  Composant => champ => [ valeur livrée, nouvelle valeur ]. Avec « passage » en troisième, seul ce morceau du texte change.
	 * @return int Nombre de composants modifiés.
	 */
	private static function page( $id, $quoi ) {
		return self::modifier(
			$id,
			static function ( $type, $r ) use ( $quoi ) {
				$n = 0;
				foreach ( isset( $quoi[ $type ] ) ? $quoi[ $type ] : array() as $champ => $v ) {
					$la = isset( $r[ $champ ] ) ? $r[ $champ ] : null;
					if ( isset( $v[2] ) ? is_string( $la ) && false !== strpos( $la, $v[0] ) : null !== $la && self::pareil( $la, $v[0] ) ) {
						$r[ $champ ] = isset( $v[2] ) ? str_replace( $v[0], $v[1], $la ) : $v[1];
						++$n;
					}
				}
				return $n ? $r : null;
			}
		);
	}

	/**
	 * Passe chaque composant d'une page Elementor à une fonction, puis enregistre la page si l'un d'eux a changé.
	 *
	 * @param int      $id       Page.
	 * @param callable $fonction Reçoit le type et les réglages ; rend les nouveaux réglages, ou null pour ne rien changer.
	 * @return int Nombre de composants modifiés.
	 */
	private static function modifier( $id, $fonction ) {
		$elements = $id ? json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true ) : null;
		if ( ! is_array( $elements ) ) {
			return 0;
		}
		$n    = 0;
		$aller = function ( $liste ) use ( &$aller, &$n, $fonction ) {
			foreach ( $liste as $i => $e ) {
				$r = isset( $e['widgetType'], $e['settings'] ) && is_array( $e['settings'] ) ? $fonction( $e['widgetType'], $e['settings'] ) : null;
				if ( is_array( $r ) && $r !== $e['settings'] ) {
					$liste[ $i ]['settings'] = $r;
					++$n;
				}
				if ( ! empty( $e['elements'] ) ) {
					$liste[ $i ]['elements'] = $aller( $e['elements'] );
				}
			}
			return $liste;
		};
		$elements = $aller( $elements );
		if ( ! $n ) {
			return 0;
		}
		if ( N360_Secours::date() ) {
			N360_Secours::noter( $id );
		}
		if ( post_type_supports( get_post_type( $id ), 'revisions' ) ) {
			wp_save_post_revision( $id ); // La version d'avant reste dans les révisions.
		}
		$doc = N360_Elementor::actif() ? \Elementor\Plugin::$instance->documents->get( $id, false ) : null;
		if ( ! $doc || ! $doc->save( array( 'elements' => $elements, 'settings' => array( 'post_status' => get_post_status( $id ) ) ) ) ) {
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
			delete_post_meta( $id, '_elementor_css' );
			delete_post_meta( $id, '_elementor_element_cache' );
		}
		clean_post_cache( $id );
		return $n;
	}

	/**
	 * Compare deux valeurs sans s'arrêter aux espaces.
	 *
	 * @param mixed $a Valeur en place.
	 * @param mixed $b Valeur livrée.
	 * @return bool
	 */
	private static function pareil( $a, $b ) {
		if ( is_array( $b ) ) {
			return is_array( $a ) && array_map( 'strval', array_values( $a ) ) === array_map( 'strval', $b );
		}
		$net = function ( $t ) {
			return is_scalar( $t ) ? trim( preg_replace( '/[\s\x{00A0}\x{202F}]+/u', ' ', (string) $t ) ) : '';
		};
		return $net( $a ) === $net( $b );
	}
}
