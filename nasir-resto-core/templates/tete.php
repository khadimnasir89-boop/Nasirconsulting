<?php
/**
 * Début de page commun. Variables : $title, $styles (fichiers CSS), $color (facultatif), $body_class.
 */

defined( 'ABSPATH' ) || exit;

$color = isset( $color ) ? nresto_color( $color ) : '#2D3A8C';
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="<?php echo esc_attr( $color ); ?>">
<meta name="robots" content="noindex">
<link rel="icon" href="<?php echo esc_url( NRESTO_URL . 'assets/img/icone.svg' ); ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?php echo esc_url( NRESTO_URL . 'assets/img/icone-180.png' ); ?>">
<title><?php echo esc_html( $title ); ?></title>
<link rel="preload" href="<?php echo esc_url( NRESTO_URL . 'assets/fonts/archivo.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<?php foreach ( $styles as $nresto_css ) : ?>
<link rel="stylesheet" href="<?php echo esc_url( NResto_Router::asset( 'css/' . $nresto_css . '.css' ) ); ?>">
<?php endforeach; ?>
<style>:root{--brand:<?php echo esc_attr( $color ); ?>;--on-brand:<?php echo esc_attr( nresto_text_on( $color ) ); ?>}</style>
</head>
<body class="<?php echo esc_attr( isset( $body_class ) ? $body_class : '' ); ?>">
<?php require NResto_View::path( 'icones' ); ?>
