<?php
/**
 * Formulaire de recherche.
 */

defined( 'ABSPATH' ) || exit;
?>
<form role="search" method="get" class="find" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="field"><span>Rechercher sur le site</span><input class="input" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" required></label>
	<button class="btn">Rechercher</button>
</form>
