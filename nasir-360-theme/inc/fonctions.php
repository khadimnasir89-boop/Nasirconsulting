<?php
/**
 * Fonctions d'affichage du thème.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lit un réglage de l'agence, avec une valeur de repli si l'extension est absente.
 *
 * @param string $cle    Réglage.
 * @param string $defaut Repli.
 * @return string
 */
function n360t_reglage( $cle, $defaut = '' ) {
	return function_exists( 'n360_reglage' ) ? n360_reglage( $cle, $defaut ) : $defaut;
}

/**
 * Vrai si le contenu affiché est construit par blocs (Elementor) : il occupe alors toute la largeur.
 *
 * @param int $id Contenu.
 * @return bool
 */
function n360t_construit( $id = 0 ) {
	$id = $id ? $id : get_the_ID();
	if ( class_exists( 'N360_Repli' ) && N360_Repli::concerne( $id ) ) {
		return true;
	}
	if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}
	if ( \Elementor\Plugin::$instance->preview->is_preview_mode( $id ) ) {
		return true;
	}
	$doc = \Elementor\Plugin::$instance->documents->get( $id );
	return $doc && $doc->is_built_with_elementor();
}

/**
 * Titre de page, composé en enseigne si l'extension est là.
 *
 * @param string $texte Titre, une ligne par rangée.
 * @param array  $args  Réglages du titre.
 */
function n360t_enseigne( $texte, $args = array() ) {
	$args = wp_parse_args( $args, array( 'balise' => 'h1', 'hauteur' => 0.75, 'classe' => '' ) );
	if ( function_exists( 'n360_enseigne' ) ) {
		echo n360_enseigne( $texte, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé par le moteur.
		return;
	}
	$balise = in_array( $args['balise'], array( 'h1', 'h2', 'p' ), true ) ? $args['balise'] : 'h1';
	printf( '<%1$s class="n360t-titre-simple %2$s">%3$s</%1$s>', $balise, esc_attr( $args['classe'] ), esc_html( trim( str_replace( array( "\n", '|', '{nc}' ), array( ' ', '', '' ), $texte ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Balise choisie dans une liste.
}

/**
 * Titre d'un contenu, coupé en lignes équilibrées.
 *
 * @param string $titre  Titre.
 * @param int    $lignes Lignes.
 * @return string
 */
function n360t_couper( $titre, $lignes = 2 ) {
	return function_exists( 'n360_couper_titre' ) ? n360_couper_titre( $titre, $lignes ) : $titre;
}

/**
 * Fil d'Ariane.
 */
function n360t_fil() {
	if ( class_exists( 'N360_Seo' ) ) {
		echo N360_Seo::fil_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé par l'extension.
	}
}

/**
 * Affiche une section de l'extension, si elle est disponible.
 *
 * @param string $nom      Section.
 * @param array  $reglages Valeurs.
 */
function n360t_section( $nom, $reglages = array() ) {
	if ( function_exists( 'n360_section' ) ) {
		n360_section( $nom, $reglages );
	}
}

/**
 * Le logo : celui choisi dans l'identité du site, sinon le logo officiel fourni.
 */
function n360t_logo() {
	$id    = (int) get_theme_mod( 'custom_logo' );
	$nom   = n360t_reglage( 'marque', get_bloginfo( 'name' ) );
	$image = $id ? wp_get_attachment_image( $id, 'full', false, array( 'alt' => $nom, 'loading' => 'eager' ) ) : '';
	if ( ! $image ) {
		$image = '<img src="' . esc_url( get_template_directory_uri() . '/assets/img/logo.svg' ) . '" width="236" height="42" alt="' . esc_attr( $nom ) . '">';
	}
	echo '<a class="n360t-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $image . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construit ci-dessus.
}

/**
 * Adresse de la page de contact.
 *
 * @return string
 */
function n360t_contact() {
	$p = get_page_by_path( 'contact' );
	return $p ? (string) get_permalink( $p ) : home_url( '/contact/' );
}

/**
 * Temps de lecture d'un article.
 *
 * @param int $id Article.
 * @return string
 */
function n360t_lecture( $id ) {
	$mots = count( preg_split( '/\s+/u', wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	return max( 1, (int) round( $mots / 220 ) ) . ' min de lecture';
}

/**
 * Un article dans une liste.
 *
 * @param string $balise Niveau du titre.
 */
function n360t_extrait( $balise = 'h2' ) {
	$balise = 'h3' === $balise ? 'h3' : 'h2';
	// Une page faite de blocs n'a pas d'extrait : sa phrase pour Google la présente mieux que ses textes mis bout à bout.
	$phrase = ! has_excerpt() && function_exists( 'n360_champ' ) ? trim( (string) n360_champ( get_the_ID(), 'seo_description' ) ) : '';
	$phrase = $phrase ? $phrase : wp_strip_all_tags( get_the_excerpt() );
	?>
	<li class="n360t-entree">
		<<?php echo $balise; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Valeur fixe. ?>><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo $balise; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Valeur fixe. ?>>
		<p><?php echo esc_html( $phrase ); ?></p>
		<?php if ( 'post' === get_post_type() ) : ?>
			<p class="n360t-entree__date"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>, <?php echo esc_html( n360t_lecture( get_the_ID() ) ); ?></p>
		<?php endif; ?>
	</li>
	<?php
}

/**
 * Range les livrables d'une étude de cas pour que chaque ligne soit pleine.
 *
 * Une image haute vaut une place, une large en vaut deux ; une ligne en tient trois ou quatre.
 * Une image haute restée seule reçoit un panneau à la couleur du client.
 *
 * @param array $livrables Livrables, avec leur forme.
 * @return array Les mêmes, avec leur part de la largeur sur douze.
 */
function n360t_ranger( $livrables ) {
	$mieux = array();
	$moins = PHP_INT_MAX;
	foreach ( array( 3, 4 ) as $tient ) {
		$rangs = array( array() );
		$pris  = 0;
		foreach ( $livrables as $l ) {
			$l['places'] = 'large' === $l['forme'] ? 2 : 1;
			if ( $pris + $l['places'] > $tient ) {
				$rangs[] = array();
				$pris    = 0;
			}
			$rangs[ count( $rangs ) - 1 ][] = $l;
			$pris                          += $l['places'];
		}
		$vide = 0;
		foreach ( $rangs as $r ) {
			$vide += max( 0, 3 - array_sum( array_column( $r, 'places' ) ) );
		}
		if ( $vide < $moins ) {
			$moins = $vide;
			$mieux = $rangs;
		}
	}
	$liste = array();
	foreach ( $mieux as $r ) {
		$total = array_sum( array_column( $r, 'places' ) );
		foreach ( $r as $l ) {
			$l['part']    = (int) round( 12 * $l['places'] / $total );
			$l['panneau'] = 1 === $l['places'] && $total < 3;
			$liste[]      = $l;
		}
	}
	return $liste;
}

/**
 * Pages suivantes d'une liste.
 */
function n360t_pagination() {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => 'Précédent',
			'next_text'          => 'Suivant',
			'screen_reader_text' => 'Pages',
			'class'              => 'n360t-pagination',
		)
	);
}

/**
 * Icônes des réseaux sociaux, dessinées dans la page pour éviter tout chargement extérieur.
 *
 * @param string $nom Réseau.
 * @return string
 */
function n360t_reseau( $nom ) {
	$t = array(
		'linkedin'  => 'M4.98 3.5a2.5 2.5 0 1 1-.02 5 2.5 2.5 0 0 1 .02-5ZM3 9.75h4V21H3V9.75Zm6.25 0h3.8v1.6h.06c.53-1 1.83-1.9 3.76-1.9C20.6 9.45 21 11.9 21 15v6h-4v-5.4c0-1.3-.02-2.95-1.8-2.95-1.8 0-2.07 1.4-2.07 2.85V21h-3.88V9.75Z',
		'facebook'  => 'M13.6 21v-8h2.7l.4-3.2h-3.1V7.8c0-.93.26-1.56 1.6-1.56h1.68V3.38A22.6 22.6 0 0 0 14.43 3.25c-2.42 0-4.08 1.48-4.08 4.2V9.8H7.6V13h2.75v8h3.25Z',
		'instagram' => 'M7.5 3h9A4.5 4.5 0 0 1 21 7.5v9a4.5 4.5 0 0 1-4.5 4.5h-9A4.5 4.5 0 0 1 3 16.500v-9A4.500 4.500 0 0 1 7.500 3Zm0 2A2.500 2.500 0 0 0 5 7.500v9A2.500 2.500 0 0 0 7.500 19h9a2.500 2.500 0 0 0 2.500-2.500v-9A2.500 2.500 0 0 0 16.500 5h-9ZM12 7.500a4.500 4.500 0 1 1 0 9 4.500 4.500 0 0 1 0-9Zm0 2a2.500 2.500 0 1 0 0 5 2.500 2.500 0 0 0 0-5ZM16.900 6a1.100 1.100 0 1 1 0 2.200 1.100 1.100 0 0 1 0-2.200Z',
		'x'         => 'M4 3.500h4.700l3.700 5.200 4.400-5.200h2.300l-5.700 6.700L20.500 20.500h-4.700l-4.100-5.800-4.900 5.800H4.500l6.200-7.300L4 3.500Zm3.400 1.700 9.200 13.600h.700L8.100 5.200h-.700Z',
		'tiktok'    => 'M16.500 3c.300 2.200 1.600 3.700 3.800 3.900v2.900c-1.400.100-2.700-.300-3.800-1.100v6.100c0 4.300-3.300 6.200-6.300 6.200-3.500 0-6-2.800-6-6 0-3.600 3-6.300 6.900-5.900v3c-2-.400-3.800.800-3.800 2.800 0 1.700 1.300 2.900 2.900 2.900 1.800 0 3-1.200 3-3.200V3h3.300Z',
		'youtube'   => 'M21.600 7.200a2.500 2.500 0 0 0-1.700-1.800C18.300 5 12 5 12 5s-6.300 0-7.900.400A2.500 2.500 0 0 0 2.400 7.200 26 26 0 0 0 2 12a26 26 0 0 0 .400 4.800 2.500 2.500 0 0 0 1.700 1.800C5.700 19 12 19 12 19s6.300 0 7.900-.400a2.500 2.500 0 0 0 1.700-1.800A26 26 0 0 0 22 12a26 26 0 0 0-.400-4.800ZM10 15V9l5.200 3-5.200 3Z',
	);
	return isset( $t[ $nom ] ) ? '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" fill-rule="evenodd" d="' . $t[ $nom ] . '"/></svg>' : '';
}
