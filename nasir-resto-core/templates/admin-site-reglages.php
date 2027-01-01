<?php
/**
 * Administrateur : identité, coordonnées, réseaux, pied de page et partage.
 */

defined( 'ABSPATH' ) || exit;

$nresto_put = function ( $section, $fields ) {
	foreach ( $fields as $field ) {
		self::field( $section . '[' . $field . ']', $field, NResto_Site::get( $section, $field ), 'partage' === $section && 'image' === $field ? array( 'help' => 'L’image montrée quand on partage le lien du site. Format large, 1 200 x 630 pixels.' ) : array() );
	}
};
?>
<h1>Réglages du site</h1>
<?php self::notice(); ?>
<?php self::form( 'settings', 'nrs-settings' ); ?>
	<div class="nrs-card">
		<h2>Nom et logo</h2>
		<?php
		self::field( 'blogname', 'blogname', get_option( 'blogname' ), array( 'label' => 'Nom du site' ) );
		self::field( 'blogdescription', 'blogdescription', get_option( 'blogdescription' ), array( 'label' => 'Slogan', 'help' => 'Il suit le nom du site dans l’onglet du navigateur et dans Google.' ) );
		if ( current_theme_supports( 'custom-logo' ) ) {
			self::field( 'custom_logo', 'custom_logo', get_theme_mod( 'custom_logo' ), array( 'label' => 'Logo de l’en-tête', 'kind' => 'image', 'help' => 'Sans choix, le logo TerangaScan s’affiche.' ) );
		}
		self::field( 'site_icon', 'site_icon', get_option( 'site_icon' ), array( 'label' => 'Icône de l’onglet', 'kind' => 'image', 'help' => 'Une image carrée d’au moins 512 pixels. Sans choix, l’icône TerangaScan s’affiche.' ) );
		?>
	</div>
	<div class="nrs-card">
		<h2>Coordonnées</h2>
		<?php $nresto_put( 'coordonnees', array( 'whatsapp', 'message', 'phone', 'email', 'address' ) ); ?>
	</div>
	<div class="nrs-card">
		<h2>Réseaux sociaux</h2>
		<p class="nrs-help">Collez l’adresse complète de chaque page. Seuls les réseaux remplis s’affichent en bas du site.</p>
		<?php $nresto_put( 'coordonnees', array( 'facebook', 'instagram', 'tiktok', 'youtube', 'linkedin' ) ); ?>
	</div>
	<div class="nrs-card">
		<h2>Pied de page</h2>
		<?php $nresto_put( 'coordonnees', array( 'signature', 'signature_image' ) ); ?>
	</div>
	<div class="nrs-card">
		<h2>Google et partages</h2>
		<?php $nresto_put( 'partage', array( 'description', 'image' ) ); ?>
	</div>
	<p class="nrs-save"><button class="button button-primary button-large">Enregistrer les réglages</button></p>
</form>
