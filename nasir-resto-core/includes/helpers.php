<?php
/**
 * Petites fonctions partagées.
 */

defined( 'ABSPATH' ) || exit;

/** Nom complet d'une table de l'extension. */
function nresto_db( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'nresto_' . $name;
}

/** Date et heure UTC au format MySQL. */
function nresto_now() {
	return gmdate( 'Y-m-d H:i:s' );
}

/** Convertit une date UTC de la base en horodatage (secondes), ou null. */
function nresto_ts( $mysql_utc ) {
	return $mysql_utc ? strtotime( $mysql_utc . ' UTC' ) : null;
}

/** Jeton aléatoire non devinable, uniquement des lettres minuscules et des chiffres. */
function nresto_token( $length = 24 ) {
	$alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
	$token    = '';
	for ( $i = 0; $i < $length; $i++ ) {
		$token .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
	}
	return $token;
}

/** Montant lisible : 12 500 FCFA. */
function nresto_money( $amount ) {
	return number_format( (int) $amount, 0, ',', "\u{00A0}" ) . "\u{00A0}FCFA";
}

/** Texte court nettoyé et limité en longueur. */
function nresto_text( $value, $max = 190 ) {
	return mb_substr( sanitize_text_field( is_scalar( $value ) ? (string) $value : '' ), 0, $max );
}

/** Couleur hexadécimale valide, sinon la valeur par défaut. */
function nresto_color( $value, $default = '#2D3A8C' ) {
	$value = is_string( $value ) ? sanitize_hex_color( $value ) : '';
	return $value && 7 === strlen( $value ) ? strtoupper( $value ) : $default;
}

/** Couleur de texte (blanc ou encre) la plus lisible sur un fond donné. */
function nresto_text_on( $hex ) {
	$lum = 0;
	foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
		$c    = hexdec( substr( $hex, 1 + 2 * $i, 2 ) ) / 255;
		$c    = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		$lum += $weight * $c;
	}
	// Contraste avec le blanc contre contraste avec l'encre (#161A33, luminance 0,011).
	return ( 1.05 / ( $lum + 0.05 ) ) >= ( ( $lum + 0.05 ) / 0.061 ) ? '#FFFFFF' : '#161A33';
}

/** Chiffre un secret (clé API) avant de l'écrire en base. */
function nresto_encrypt( $plain ) {
	if ( '' === (string) $plain ) {
		return '';
	}
	$iv     = random_bytes( 12 );
	$tag    = '';
	$cipher = openssl_encrypt( $plain, 'aes-256-gcm', hash( 'sha256', wp_salt( 'auth' ) . 'nresto', true ), OPENSSL_RAW_DATA, $iv, $tag );
	return base64_encode( $iv . $tag . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
}

/** Déchiffre un secret ; chaîne vide s'il est absent ou illisible. */
function nresto_decrypt( $stored ) {
	$raw = base64_decode( (string) $stored, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	if ( ! $raw || strlen( $raw ) < 29 ) {
		return '';
	}
	$plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', hash( 'sha256', wp_salt( 'auth' ) . 'nresto', true ), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
	return false === $plain ? '' : $plain;
}

/** Limite de fréquence simple. Renvoie false quand la limite est dépassée. */
function nresto_throttle( $key, $max, $seconds ) {
	$name  = 'nresto_rl_' . md5( $key );
	$state = get_transient( $name );
	if ( ! is_array( $state ) || $state['until'] < time() ) {
		$state = array( 'count' => 0, 'until' => time() + $seconds );
	}
	if ( $state['count'] >= $max ) {
		return false;
	}
	++$state['count'];
	set_transient( $name, $state, max( 1, $state['until'] - time() ) );
	return true;
}

/** Adresse IP du visiteur (sans faire confiance aux en-têtes modifiables). */
function nresto_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
}

/** Bornes UTC [début, fin[ d'une journée locale AAAA-MM-JJ. */
function nresto_day_bounds( $day ) {
	$start = new DateTimeImmutable( $day . ' 00:00:00', wp_timezone() );
	$utc   = new DateTimeZone( 'UTC' );
	return array(
		$start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
		$start->modify( '+1 day' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
	);
}

/** Lien vers une image de la médiathèque, ou chaîne vide. */
function nresto_image( $attachment_id, $size = 'medium' ) {
	$url = $attachment_id ? wp_get_attachment_image_url( (int) $attachment_id, $size ) : '';
	return $url ? $url : '';
}

/** Icône du jeu templates/icones.php. */
function nresto_icon( $name ) {
	return '<svg class="i" aria-hidden="true"><use href="#i-' . esc_attr( $name ) . '"/></svg>';
}
