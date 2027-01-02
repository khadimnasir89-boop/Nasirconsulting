<?php
/**
 * Images, films et dessins calculés.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Medias {

	/** @var int Film déjà joué en haut de la page : la liste de films ne le répète pas. */
	public static $en_scene = 0;

	public static function init() {
		add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'texte_alternatif' ), 10, 2 );
		add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'ecran_fin' ), 20 );
		add_filter( 'wp_editor_set_quality', array( __CLASS__, 'qualite' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'alt_du_contenu' ), 30 );
		add_filter( 'elementor/frontend/the_content', array( __CLASS__, 'alt_du_contenu' ), 30 );
		add_action( 'after_setup_theme', array( __CLASS__, 'tailles' ) );
		foreach ( array( 'the_content', 'the_title', 'get_the_excerpt' ) as $f ) {
			add_filter( $f, array( __CLASS__, 'typographie' ), 40 );
		}
	}

	/**
	 * Espaces insécables dans les textes affichés sur le site.
	 *
	 * @param string $texte Texte.
	 * @return string
	 */
	public static function typographie( $texte ) {
		return is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? $texte : n360_typo( $texte );
	}

	/**
	 * Taille des vignettes de partage.
	 */
	public static function tailles() {
		add_theme_support( 'post-thumbnails' );
		add_image_size( 'n360-partage', 1200, 630, true );
		add_image_size( 'n360-480', 480, 0 ); // Entre 300 et 768 px : la largeur d'une carte sur un téléphone.
	}

	/**
	 * Écrans de téléphone à trois points par pixel : deux suffisent à l'œil, pour deux fois moins de données.
	 *
	 * @param array $attr Attributs de l'image.
	 * @return array
	 */
	public static function ecran_fin( $attr ) {
		if ( ! empty( $attr['sizes'] ) && preg_match( '/^(?:auto,\s*)?\(max-width: (\d+)px\) (\d+)vw,/', $attr['sizes'], $m ) && $m[1] >= 480 ) {
			$attr['sizes'] = sprintf( '(max-width: %dpx) and (min-resolution: 2.5dppx) %dvw, ', $m[1], (int) round( $m[2] * 2 / 3 ) ) . preg_replace( '/^auto,\s*/', '', $attr['sizes'] );
		}
		return $attr;
	}

	/**
	 * Qualité des tailles créées par WordPress : 86 par défaut, plus lourd que l'image d'origine.
	 *
	 * @param int    $q    Qualité.
	 * @param string $type Format.
	 * @return int
	 */
	public static function qualite( $q, $type ) {
		return 'image/webp' === $type ? min( $q, 76 ) : ( 'image/jpeg' === $type ? min( $q, 80 ) : $q );
	}

	/**
	 * Texte alternatif de repli : aucune image du site ne reste muette pour Google.
	 * L'ordre : texte saisi, légende, titre du contenu lié, titre du média s'il est lisible.
	 *
	 * @param array   $attr Attributs de l'image.
	 * @param WP_Post $image Média.
	 * @return array
	 */
	public static function texte_alternatif( $attr, $image ) {
		if ( ! isset( $attr['alt'] ) || '' === trim( $attr['alt'] ) ) {
			$attr['alt'] = self::alt( $image->ID );
		}
		return $attr;
	}

	/**
	 * Trouve un texte alternatif pour un média.
	 *
	 * @param int $id Média.
	 * @return string
	 */
	public static function alt( $id ) {
		$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		if ( $alt ) {
			return $alt;
		}
		$image = get_post( $id );
		if ( ! $image ) {
			return '';
		}
		if ( $image->post_excerpt ) {
			return wp_strip_all_tags( $image->post_excerpt );
		}
		if ( $image->post_parent && get_post( $image->post_parent ) ) {
			return get_the_title( $image->post_parent );
		}
		// « IMG_2045 » ou « capture-ecran-3 » ne décrit rien : mieux vaut un texte vide.
		$titre = trim( str_replace( array( '-', '_' ), ' ', $image->post_title ) );
		return preg_match( '/^(img|dsc|image|photo|capture|screenshot|whatsapp|untitled|sans titre|\d)/i', $titre ) ? '' : $titre;
	}

	/**
	 * Complète les images sans texte alternatif placées dans les textes.
	 *
	 * @param string $html Contenu.
	 * @return string
	 */
	public static function alt_du_contenu( $html ) {
		if ( false === strpos( $html, '<img' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		while ( $p->next_tag( 'IMG' ) ) {
			$alt = $p->get_attribute( 'alt' );
			if ( null !== $alt && true !== $alt ) {
				continue; // Un alt vide volontaire signale une image décorative.
			}
			$id = preg_match( '/wp-image-(\d+)/', (string) $p->get_attribute( 'class' ), $m ) ? (int) $m[1] : 0;
			$p->set_attribute( 'alt', $id ? self::alt( $id ) : '' );
		}
		return $p->get_updated_html();
	}

	/**
	 * Poids d'un fichier, lu une fois et gardé avec ses informations.
	 *
	 * @param int $id Média.
	 * @return int Octets.
	 */
	public static function poids( $id ) {
		$m = wp_get_attachment_metadata( $id );
		if ( is_array( $m ) && ! empty( $m['filesize'] ) ) {
			return (int) $m['filesize'];
		}
		$f = get_attached_file( $id );
		return $f && is_file( $f ) ? (int) filesize( $f ) : 0;
	}

	/**
	 * L'anneau des services.
	 *
	 * @param WP_Post[] $poles Services.
	 * @param int       $ici   Service de la page en cours, mis en avant.
	 * @param bool      $actif Chaque part se choisit, à la souris, au doigt ou au clavier.
	 * @return string
	 */
	public static function anneau( $poles, $ici = 0, $actif = false ) {
		$n    = max( 1, count( $poles ) );
		$part = 360 / $n;
		$c    = 320;  // Centre.
		$g    = 312;  // Rayon extérieur.
		$p    = 162;  // Rayon intérieur.
		$jeu  = 11;   // Espace entre deux parts, en unités du dessin.
		$pt   = function ( $rayon, $angle ) use ( $c ) {
			$a = deg2rad( $angle - 90 );
			return sprintf( '%.1F %.1F', $c + $rayon * cos( $a ), $c + $rayon * sin( $a ) );
		};
		$html = $actif
			? '<svg viewBox="0 0 640 640" role="group" aria-label="Services à ajouter à votre devis">'
			: '<svg viewBox="0 0 640 640" aria-hidden="true" focusable="false">';
		foreach ( array_values( $poles ) as $i => $pole ) {
			// L'écart garde la même épaisseur du dehors au dedans, comme dans le logo.
			$eg    = rad2deg( $jeu / $g / 2 );
			$ep    = rad2deg( $jeu / $p / 2 );
			$a1    = $i * $part;
			$a2    = $a1 + $part;
			$grand = $part > 180 ? 1 : 0;
			$d     = 'M' . $pt( $g, $a1 + $eg ) . "A$g $g 0 $grand 1 " . $pt( $g, $a2 - $eg ) . 'L' . $pt( $p, $a2 - $ep ) . "A$p $p 0 $grand 0 " . $pt( $p, $a1 + $ep ) . 'Z';
			$nom   = n360_champ( $pole->ID, 'court' );
			$nom   = $nom ? $nom : wp_trim_words( $pole->post_title, 1, '' );
			$m     = explode( ' ', $pt( ( $g + $p ) / 2, $a1 + $part / 2 ) );
			$html .= sprintf(
				'<g class="n360-part%s" data-part-de="%s"%s><path d="%s"/>%s<text x="%s" y="%s" dy=".35em" text-anchor="middle">%s</text></g>',
				(int) $pole->ID === (int) $ici ? ' est-ici' : '',
				esc_attr( $pole->post_name ),
				$actif ? ' role="checkbox" aria-checked="false" tabindex="0" aria-label="' . esc_attr( $pole->post_title ) . '"' : '',
				esc_attr( $d ),
				$actif ? '<path class="n360-part__coche" d="M' . round( $m[0] - 13, 1 ) . ' ' . round( $m[1] - 33, 1 ) . 'l9 9 17-18"/>' : '',
				esc_attr( $m[0] ),
				esc_attr( $m[1] ),
				esc_html( $nom )
			);
		}
		return $html . '</svg>';
	}

	/**
	 * Une réalisation, dans la couleur de son client.
	 *
	 * @param WP_Post $p      Réalisation.
	 * @param string  $balise Niveau du titre.
	 * @return string
	 */
	public static function tuile_projet( $p, $balise = 'h3' ) {
		$fond     = sanitize_hex_color( (string) n360_champ( $p->ID, 'couleur' ) );
		$fond     = $fond ? $fond : '#2D3A8C';
		$cadrage  = n360_champ( $p->ID, 'cadrage' );
		$cadrage  = in_array( $cadrage, array( 'site', 'tel', 'logo', 'plein', 'film' ), true ) ? $cadrage : 'logo';
		$vue      = (int) n360_champ( $p->ID, 'vue' );
		$vue      = $vue ? $vue : (int) get_post_thumbnail_id( $p );
		$boucle   = (int) n360_champ( $p->ID, 'boucle' );
		$secteurs = wp_list_pluck( array_filter( (array) get_the_terms( $p, 'nc_sector' ), 'is_object' ), 'slug' );
		$mission  = n360_champ( $p->ID, 'mission' );

		$visuel = '';
		if ( 'film' === $cadrage && $boucle ) {
			$visuel = N360_Sections::boucle( $boucle, $vue );
		} elseif ( $vue ) {
			$visuel = wp_get_attachment_image( $vue, 'large', false, array( 'sizes' => '(max-width: 760px) 92vw, 50vw', 'alt' => 'plein' === $cadrage || 'logo' === $cadrage ? 'Visuel ' . $p->post_title : 'Site internet ' . $p->post_title ) );
		}

		return sprintf(
			'<li class="n360-tuile n360-tuile--%1$s%2$s" style="--c:%3$s" data-secteurs="%4$s"><a href="%5$s"><div class="n360-tuile__vue">%6$s</div><div class="n360-tuile__texte"><%9$s>%7$s</%9$s>%8$s</div></a></li>',
			esc_attr( $cadrage ),
			self::est_clair( $fond ) ? ' est-claire' : '',
			esc_attr( $fond ),
			esc_attr( implode( ' ', $secteurs ) ),
			esc_url( get_permalink( $p ) ),
			$visuel,
			esc_html( $p->post_title ),
			$mission ? '<p>' . esc_html( $mission ) . '</p>' : '',
			'h2' === $balise ? 'h2' : 'h3'
		);
	}

	/**
	 * Vrai si une couleur est claire : le texte posé dessus doit alors être sombre.
	 *
	 * @param string $hex Couleur.
	 * @return bool
	 */
	public static function est_clair( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$l = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $poids ) {
			$v  = hexdec( substr( $hex, 2 * $i, 2 ) ) / 255;
			$l += $poids * ( $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ) );
		}
		return $l > 0.33;
	}

	/**
	 * Fichiers d'un film : adresse, format, durée.
	 *
	 * @param int $id Film.
	 * @return array
	 */
	public static function film( $id ) {
		$video = (int) n360_champ( $id, 'video' );
		$large = (int) n360_champ( $id, 'video_large' );
		$url   = $video ? wp_get_attachment_url( $video ) : n360_champ( $id, 'video_url' );
		$u2    = $large ? wp_get_attachment_url( $large ) : '';
		if ( ! $url && $u2 ) {
			$url = $u2;
			$u2  = '';
		}
		if ( ! $url && n360_champ( $id, 'video_legere' ) ) {
			$url = wp_get_attachment_url( (int) n360_champ( $id, 'video_legere' ) ); // Le film complet arrive avec son paquet.
		}
		$format = n360_champ( $id, 'format' );
		return array(
			'url'      => (string) $url,
			'large'    => (string) $u2,
			'legere'   => (string) ( n360_champ( $id, 'video_legere' ) ? wp_get_attachment_url( (int) n360_champ( $id, 'video_legere' ) ) : '' ),
			'poids'    => $video ? self::poids( $video ) : 0,
			'youtube'  => self::youtube( n360_champ( $id, 'video_url' ) ),
			'format'   => in_array( $format, array( '9:16', '16:9', '1:1' ), true ) ? $format : '9:16',
			'duree'    => (int) n360_champ( $id, 'duree' ),
			'boucle'   => (int) n360_champ( $id, 'boucle' ),
			'affiche'  => (int) get_post_thumbnail_id( $id ),
			'textes'   => (string) ( n360_champ( $id, 'soustitres' ) ? wp_get_attachment_url( (int) n360_champ( $id, 'soustitres' ) ) : '' ),
			'apercu'   => (int) n360_champ( $id, 'apercu' ),
			'carton'   => (int) n360_champ( $id, 'carton' ),
			'client'   => (string) n360_champ( $id, 'client' ),
		);
	}

	/**
	 * Identifiant d'une vidéo YouTube, si l'adresse en est une.
	 *
	 * @param string $url Adresse.
	 * @return string
	 */
	public static function youtube( $url ) {
		return preg_match( '~(?:youtu\.be/|youtube\.com/(?:watch\?v=|shorts/|embed/))([\w-]{11})~', (string) $url, $m ) ? $m[1] : '';
	}

	/**
	 * Attributs lus par la visionneuse.
	 *
	 * @param int $id Film.
	 * @return string
	 */
	public static function donnees_film( $id ) {
		$f = self::film( $id );
		if ( ! $f['url'] && ! $f['youtube'] ) {
			return '';
		}
		return sprintf(
			'data-film data-video="%s" data-large="%s" data-youtube="%s" data-format="%s" data-titre="%s" data-affiche="%s" data-textes="%s"',
			esc_url( $f['youtube'] ? '' : $f['url'] ),
			esc_url( $f['large'] ),
			esc_attr( $f['youtube'] ),
			esc_attr( $f['format'] ),
			esc_attr( get_the_title( $id ) ),
			esc_url( $f['affiche'] ? (string) wp_get_attachment_image_url( $f['affiche'], 'large' ) : '' ),
			esc_url( $f['textes'] )
		);
	}

	/**
	 * Attributs qui préparent une demande de devis : service déjà coché, motif et page d'origine.
	 *
	 * @param string $choix   Identifiants séparés par des virgules.
	 * @param string $motif   Motif.
	 * @param string $origine Nom de la page ou du film.
	 * @return string Adresse de la page de contact.
	 */
	public static function lien_devis( $choix, $motif = 'devis', $origine = '' ) {
		$args = array_filter( array( 'poles' => $choix, 'motif' => 'devis' === $motif ? '' : $motif, 'de' => rawurlencode( $origine ) ) );
		return add_query_arg( $args, n360_url( '/contact/' ) ) . '#devis';
	}

	/**
	 * Un film dans une liste.
	 *
	 * @param WP_Post $p      Film.
	 * @param bool    $detail Afficher la présentation.
	 * @param string  $balise Niveau du titre.
	 * @return string
	 */
	public static function carte_film( $p, $detail = false, $balise = 'h3' ) {
		$f      = self::film( $p->ID );
		$classe = array( '9:16' => 'haut', '16:9' => 'large', '1:1' => 'carre' );
		$centre = (int) n360_champ( $p->ID, 'centre' );
		$image  = $f['affiche'] ? wp_get_attachment_image( $f['affiche'], 'large', false, ( $centre ? array( 'style' => 'object-position:' . min( 100, $centre ) . '% 50%' ) : array() ) + array( 'sizes' => '16:9' === $f['format'] ? '(max-width: 760px) 86vw, 640px' : '(max-width: 760px) 62vw, 320px', 'alt' => 'Image du film ' . $p->post_title ) ) : '';
		$boucle = $f['boucle'] ? N360_Sections::boucle( $f['boucle'], '', 'n360-film__boucle' ) : '';
		if ( ! $boucle && $f['url'] && $f['apercu'] ) {
			$boucle = N360_Sections::boucle( $f['url'] . '#t=' . $f['apercu'], '', 'n360-film__boucle' );
		}
		$duree = $f['duree'] ? n360_duree( $f['duree'] ) : '';
		$infos = $detail && $f['client'] ? 'Pour ' . $f['client'] : '';
		return sprintf(
			'<li class="n360-film n360-film--%1$s"><a class="n360-film__vue" href="%2$s" %3$s>%4$s%5$s<span class="n360-film__lire"><span class="n360-film__fleche" aria-hidden="true"></span><span class="screen-reader-text">Regarder le film %6$s, </span><span class="n360-film__duree">%8$s</span></span></a><div class="n360-film__texte"><%9$s><a href="%2$s">%6$s</a></%9$s>%10$s%7$s</div></li>',
			esc_attr( $classe[ $f['format'] ] ),
			esc_url( get_permalink( $p ) ),
			self::donnees_film( $p->ID ),
			$image,
			$boucle,
			esc_html( $p->post_title ),
			$detail && $p->post_excerpt ? '<p>' . esc_html( $p->post_excerpt ) . '</p>' : '',
			esc_html( $duree ? $duree : 'Voir' ),
			'h2' === $balise ? 'h2' : 'h3',
			$infos ? '<p class="n360-film__client">' . esc_html( $infos ) . '</p>' : ''
		);
	}
}
