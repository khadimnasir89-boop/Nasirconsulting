<?php
/**
 * Formulaire de recherche.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

$n360t_id = wp_unique_id( 'n360t-recherche-' );
?>
<form role="search" method="get" class="n360t-recherche" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $n360t_id ); ?>">Chercher sur le site</label>
	<span class="n360t-recherche__rang">
		<input type="search" id="<?php echo esc_attr( $n360t_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" required>
		<button type="submit" class="n360t-bouton">Chercher</button>
	</span>
</form>
