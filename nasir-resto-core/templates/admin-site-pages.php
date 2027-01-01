<?php
/**
 * Administrateur : les pages du site.
 */

defined( 'ABSPATH' ) || exit;

$nresto_pages  = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
$nresto_menu   = self::pages_in_menu();
$nresto_can    = '' !== self::main_location();
$nresto_front  = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$nresto_blog   = (int) get_option( 'page_for_posts' );
$nresto_button = function ( $id, $do, $label, $class = 'button-link', $confirm = '' ) {
	self::form( 'page' );
	echo '<input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><button class="' . esc_attr( $class ) . '"' . ( $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>' . esc_html( $label ) . '</button></form>';
};
?>
<h1>Pages</h1>
<?php self::notice(); ?>

<?php self::form( 'page_new', 'nrs-card nrs-new' ); ?>
	<h2>Créer une page</h2>
	<div class="nrs-inline">
		<div class="nrs-field"><label class="nrs-label" for="nr-title">Titre</label><input type="text" id="nr-title" name="title" maxlength="150" required></div>
		<div class="nrs-field"><label class="nrs-label" for="nr-model">Départ</label><select id="nr-model" name="model"><?php foreach ( self::models() as $nresto_k => $nresto_m ) : ?><option value="<?php echo esc_attr( $nresto_k ); ?>"><?php echo esc_html( $nresto_m[0] ); ?></option><?php endforeach; ?></select></div>
		<button class="button button-primary">Créer et écrire</button>
	</div>
	<p class="nrs-help">La page s’ouvre en brouillon. Les visiteurs ne la voient qu’après sa publication.</p>
</form>

<?php if ( $nresto_pages ) : ?>
<ul class="nrs-list nrs-pages">
	<?php foreach ( $nresto_pages as $nresto_p ) : ?>
		<?php
		$nresto_public  = 'publish' === $nresto_p->post_status;
		$nresto_special = $nresto_p->ID === $nresto_front ? 'Page d’accueil' : ( $nresto_p->ID === $nresto_blog ? 'Liste des articles' : '' );
		$nresto_title   = '' !== $nresto_p->post_title ? $nresto_p->post_title : 'Sans titre';
		?>
	<li>
		<span class="nrs-list-text">
			<a href="<?php echo esc_url( get_edit_post_link( $nresto_p->ID ) ); ?>"><?php echo esc_html( $nresto_title ); ?></a>
			<small><span class="nrs-state <?php echo $nresto_public ? 'is-on' : 'is-off'; ?>"><?php echo $nresto_public ? 'Publiée' : 'Brouillon'; ?></span><?php echo $nresto_special ? ' · ' . esc_html( $nresto_special ) : ''; ?><?php echo in_array( $nresto_p->ID, $nresto_menu, true ) ? ' · Dans le menu' : ''; ?></small>
		</span>
		<span class="nrs-actions">
			<?php
			if ( ! $nresto_public ) {
				$nresto_button( $nresto_p->ID, 'publish', 'Publier' );
			} else {
				if ( $nresto_can && $nresto_p->ID !== $nresto_front ) {
					in_array( $nresto_p->ID, $nresto_menu, true ) ? $nresto_button( $nresto_p->ID, 'menu_remove', 'Retirer du menu' ) : $nresto_button( $nresto_p->ID, 'menu_add', 'Ajouter au menu' );
				}
				if ( ! $nresto_special ) {
					$nresto_button( $nresto_p->ID, 'draft', 'Dépublier' );
				}
			}
			if ( ! $nresto_special ) {
				$nresto_button( $nresto_p->ID, 'trash', 'Supprimer', 'button-link button-link-delete', 'Mettre « ' . $nresto_title . ' » à la corbeille ?' );
			}
			?>
			<a class="button" href="<?php echo esc_url( $nresto_public ? get_permalink( $nresto_p ) : get_preview_post_link( $nresto_p ) ); ?>">Voir<span class="screen-reader-text"> : <?php echo esc_html( $nresto_title ); ?></span></a>
			<?php if ( $nresto_p->ID !== $nresto_blog ) : ?><a class="button" href="<?php echo esc_url( get_edit_post_link( $nresto_p->ID ) ); ?>">Modifier<span class="screen-reader-text"> : <?php echo esc_html( $nresto_title ); ?></span></a><?php endif; ?>
		</span>
	</li>
	<?php endforeach; ?>
</ul>
<?php else : ?>
<p>Aucune page pour le moment.</p>
<?php endif; ?>

<div class="nrs-card">
	<h2>Articles</h2>
	<?php if ( $nresto_blog ) : ?>
	<p>Vos articles s’affichent dans la page « <a href="<?php echo esc_url( get_permalink( $nresto_blog ) ); ?>"><?php echo esc_html( get_the_title( $nresto_blog ) ); ?></a> ».</p>
	<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>">Écrire un article</a> <a class="button" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">Voir les articles</a></p>
	<?php else : ?>
	<p>Pour publier des nouvelles ou des conseils, créez d’abord la page qui les liste. L’accueil garde ses sections.</p>
	<?php self::form( 'blog' ); ?><button class="button">Créer la page Actualités</button></form>
	<?php endif; ?>
</div>
