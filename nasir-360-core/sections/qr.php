<?php
/**
 * QR code sur un chevalet de table.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_adresse = n360_url( is_array( $a['lien'] ) ? $a['lien']['url'] : $a['lien'] );
if ( $n360_adresse ) {
	echo N360_Qr::chevalet( $n360_adresse, $a['titre'], $a['texte'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la classe.
}
