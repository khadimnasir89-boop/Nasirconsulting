<?php
/**
 * Administrateur : les liens du menu.
 */

defined( 'ABSPATH' ) || exit;

$nresto_places = get_registered_nav_menus();
$nresto_where  = isset( $_GET['ou'] ) ? sanitize_key( $_GET['ou'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$nresto_where  = isset( $nresto_places[ $nresto_where ] ) ? $nresto_where : self::main_location();
$nresto_menu   = self::menu_of( $nresto_where );
$nresto_rows   = array();
$nresto_subs   = false;
foreach ( $nresto_menu ? (array) wp_get_nav_menu_items( $nresto_menu, array( 'post_status' => 'any' ) ) : array() as $nresto_item ) {
	$nresto_rows[] = array( 'id' => $nresto_item->ID, 'label' => $nresto_item->title, 'url' => $nresto_item->url, 'page' => 0, 'fixed' => 'custom' !== $nresto_item->type, 'sub' => (bool) $nresto_item->menu_item_parent );
	$nresto_subs   = $nresto_subs || $nresto_item->menu_item_parent;
}
if ( ! $nresto_menu ) {
	foreach ( self::default_links() as $nresto_link ) {
		$nresto_rows[] = array( 'id' => 0, 'label' => $nresto_link['label'], 'url' => $nresto_link['url'], 'page' => 0, 'fixed' => false, 'sub' => false );
	}
}
$nresto_row = function ( $i, $row ) {
	$base = 'rows[' . $i . ']';
	echo '<li data-row' . ( $row['sub'] ? ' class="is-sub"' : '' ) . '><input type="hidden" name="' . esc_attr( $base ) . '[id]" value="' . (int) $row['id'] . '"><input type="hidden" name="' . esc_attr( $base ) . '[page]" value="' . (int) $row['page'] . '" data-page>';
	echo '<label><span class="screen-reader-text">Nom du lien</span><input type="text" name="' . esc_attr( $base ) . '[label]" value="' . esc_attr( $row['label'] ) . '" placeholder="Nom du lien" data-label></label>';
	echo '<label><span class="screen-reader-text">Adresse du lien</span><input type="text" name="' . esc_attr( $base ) . '[url]" value="' . esc_attr( $row['url'] ) . '" placeholder="https://"' . ( $row['fixed'] ? ' readonly' : '' ) . ' data-url></label>';
	self::row_tools();
	echo '</li>';
};
?>
<h1>Menu du site</h1>
<?php self::notice(); ?>
<?php if ( ! $nresto_places ) : ?>
<div class="notice notice-info inline"><p>Votre thème gère son menu dans <a href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>">Apparence &gt; Éditeur</a>.</p></div>
<?php else : ?>
	<?php if ( count( $nresto_places ) > 1 ) : ?>
<nav class="nav-tab-wrapper" aria-label="Emplacements du menu">
		<?php foreach ( $nresto_places as $nresto_k => $nresto_label ) : ?>
	<a class="nav-tab<?php echo $nresto_k === $nresto_where ? ' nav-tab-active' : ''; ?>"<?php echo $nresto_k === $nresto_where ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url( self::url( 'nresto-menu', array( 'ou' => $nresto_k ) ) ); ?>"><?php echo esc_html( $nresto_label ); ?></a>
		<?php endforeach; ?>
</nav>
	<?php endif; ?>
	<?php self::form( 'menu', 'nrs-card' ); ?>
	<input type="hidden" name="location" value="<?php echo esc_attr( $nresto_where ); ?>">
	<div data-rows>
		<ul class="nrs-links" data-list>
			<?php foreach ( $nresto_rows as $nresto_i => $nresto_r ) { $nresto_row( $nresto_i, $nresto_r ); } ?>
		</ul>
		<template><?php $nresto_row( '__i__', array( 'id' => 0, 'label' => '', 'url' => '', 'page' => 0, 'fixed' => false, 'sub' => false ) ); ?></template>
		<div class="nrs-inline nrs-add">
			<div class="nrs-field"><label class="nrs-label" for="nr-add">Ajouter un lien</label>
			<select id="nr-add" data-choice>
				<optgroup label="Pages publiées">
				<?php foreach ( get_pages( array( 'sort_column' => 'post_title' ) ) as $nresto_p ) : ?>
					<option value="<?php echo (int) $nresto_p->ID; ?>" data-url="<?php echo esc_url( get_permalink( $nresto_p ) ); ?>"><?php echo esc_html( $nresto_p->post_title ); ?></option>
				<?php endforeach; ?>
				</optgroup>
				<?php if ( self::home_uses_sections() ) : ?>
				<optgroup label="Sections de l’accueil">
					<?php $nresto_all = NResto_Site::sections(); ?>
					<?php foreach ( NResto_Site::home() as $nresto_n ) : ?>
					<option value="0" data-url="<?php echo esc_url( home_url( '/#' . $nresto_n ) ); ?>"><?php echo esc_html( $nresto_all[ $nresto_n ]['label'] ); ?></option>
					<?php endforeach; ?>
				</optgroup>
				<?php endif; ?>
				<optgroup label="Autre"><option value="0" data-url="" data-empty>Une autre adresse</option></optgroup>
			</select></div>
			<button type="button" class="button" data-add>Ajouter</button>
		</div>
	</div>
	<p class="nrs-save"><button class="button button-primary button-large">Enregistrer le menu</button></p>
	</form>
	<?php if ( $nresto_subs ) : ?><p class="nrs-help">Ce menu a des sous-menus. Pour les réorganiser, ouvrez <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">Apparence &gt; Menus</a>.</p><?php endif; ?>
<?php endif; ?>
