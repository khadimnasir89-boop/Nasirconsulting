<?php
/**
 * Fonctions utilisées par les modèles.
 */

defined( 'ABSPATH' ) || exit;

/** Date du fichier dans son adresse : une mise à jour n'est jamais masquée par un ancien cache. */
function nrt_file_version( $path ) {
	$file = get_template_directory() . '/' . $path;
	return NRT_VERSION . '.' . ( is_file( $file ) ? filemtime( $file ) : 0 );
}

/** L'extension TerangaScan Core est-elle active ? */
function nrt_core() {
	return class_exists( 'NResto_Site' ) && class_exists( 'NResto_Router' );
}

/** Adresse de l'espace restaurant, ou chaîne vide sans le Core. */
function nrt_login_url() {
	return nrt_core() ? NResto_Router::url( 'espace' ) : '';
}

/** Une coordonnée du site : whatsapp, phone, email, address. */
function nrt_contact( $field ) {
	return nrt_core() ? NResto_Site::get( 'coordonnees', $field ) : '';
}

/** L'accueil montre-t-il les sections du thème, ou une page que vous avez composée ? */
function nrt_home_is_default() {
	if ( ! nrt_core() ) {
		return false;
	}
	$page = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	return ! $page || ( '' === trim( (string) get_post_field( 'post_content', $page ) ) && ! nrt_is_builder( $page ) );
}

/** Logo et nom du site. */
function nrt_brand() {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	printf(
		'<a class="brand" href="%s" rel="home"><img src="%s" alt="TerangaScan" width="229" height="32"></a>',
		esc_url( home_url( '/' ) ),
		esc_url( get_template_directory_uri() . '/assets/img/logo.svg' )
	);
}

/** Liens montrés tant qu'aucun menu n'est enregistré : adresse => nom. */
function nrt_default_links() {
	$links = array();
	if ( nrt_home_is_default() ) {
		$shown = method_exists( 'NResto_Site', 'home' ) ? NResto_Site::home() : array_keys( NResto_Site::sections() );
		foreach ( array( 'client' => 'Côté client', 'gerant' => 'Côté restaurant', 'paiement' => 'Paiement', 'questions' => 'Questions' ) as $section => $label ) {
			if ( in_array( $section, $shown, true ) && '' !== trim( NResto_Site::get( $section, 'title' ) ) ) {
				$links[ home_url( '/#' . $section ) ] = $label;
			}
		}
	}
	$blog = (int) get_option( 'page_for_posts' );
	if ( $blog ) {
		$links[ get_permalink( $blog ) ] = get_the_title( $blog );
	}
	return $links;
}

/** Menu affiché tant qu'aucun menu n'est choisi dans Apparence > Menus. */
function nrt_default_menu() {
	$links = nrt_default_links();
	if ( ! $links ) {
		return;
	}
	echo '<ul class="menu">';
	foreach ( $links as $url => $label ) {
		echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
	}
	echo '</ul>';
}

/** Capture d'écran de l'application, avec une version pour téléphone si elle existe. $first : visible dès l'ouverture de la page. */
function nrt_shot( $name, $alt, $width, $height, $phone = array(), $first = false ) {
	$base = get_template_directory_uri() . '/assets/img/';
	echo '<picture>';
	if ( $phone ) {
		printf( '<source media="(max-width: 47.99rem)" srcset="%s" width="%d" height="%d">', esc_url( $base . $phone[0] ), (int) $phone[1], (int) $phone[2] );
	}
	printf( '<img src="%s" alt="%s" width="%d" height="%d"%s decoding="async">', esc_url( $base . $name ), esc_attr( $alt ), (int) $width, (int) $height, $first ? '' : ' loading="lazy"' );
	echo '</picture>';
}

/** Photo de fond, sans information : ignorée par les lecteurs d'écran. */
function nrt_photo( $name, $width, $height ) {
	printf( '<img src="%s" alt="" width="%d" height="%d" decoding="async">', esc_url( get_template_directory_uri() . '/assets/img/' . $name ), (int) $width, (int) $height );
}

/** Image choisie par l'administrateur pour une section. Renvoie false si aucune. */
function nrt_section_image( $id ) {
	$html = $id ? wp_get_attachment_image( (int) $id, 'full' ) : '';
	if ( ! $html ) {
		return false;
	}
	echo '<picture>' . $html . '</picture>'; // phpcs:ignore WordPress.Security.EscapeOutput -- généré par WordPress.
	return true;
}

/** La section a-t-elle une vidéo lisible ? */
function nrt_has_video( $s ) {
	return ! empty( $s['video'] ) && class_exists( 'NResto_Video' ) && NResto_Video::parse( $s['video'] );
}

/** Vidéo ou image choisie par l'administrateur. Renvoie false si la capture du thème doit s'afficher. */
function nrt_section_media( $s ) {
	if ( nrt_has_video( $s ) ) {
		return NResto_Video::render( $s['video'], (int) $s['image'], $s['title'] );
	}
	return nrt_section_image( $s['image'] );
}
