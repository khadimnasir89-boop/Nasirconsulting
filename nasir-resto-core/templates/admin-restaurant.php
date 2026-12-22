<?php
/**
 * Administrateur : accès et état d'un restaurant.
 */

defined( 'ABSPATH' ) || exit;

$nresto_users = NResto_Access::users_of( $restaurant->id );
require __DIR__ . '/admin-style.php';
?>
<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=nresto' ) ); ?>">&larr; Tous les restaurants</a></p>
<h1 class="wp-heading-inline"><?php echo esc_html( $restaurant->name ); ?></h1>
<a class="page-title-action" href="<?php echo esc_url( add_query_arg( 'restaurant', $restaurant->id, NResto_Router::url( 'espace' ) ) ); ?>">Ouvrir son espace</a>
<hr class="wp-header-end">
<?php self::notices(); ?>

<div class="nresto-card">
	<h2>Accès du restaurant</h2>
	<?php if ( $nresto_users ) : ?>
	<table class="widefat striped nresto-inline">
		<tbody>
		<?php foreach ( $nresto_users as $nresto_u ) : ?>
			<tr>
				<td><strong><?php echo esc_html( $nresto_u->display_name ); ?></strong><br><?php echo esc_html( $nresto_u->user_email ); ?></td>
				<td>
					<?php self::form( 'reset', $restaurant->id ); ?><input type="hidden" name="user_id" value="<?php echo (int) $nresto_u->ID; ?>"><button class="button">Nouveau mot de passe</button></form>
					<?php self::form( 'remove_user', $restaurant->id, 'onsubmit="return confirm(\'Supprimer cet accès ?\')"' ); ?><input type="hidden" name="user_id" value="<?php echo (int) $nresto_u->ID; ?>"><button class="button button-link-delete">Supprimer l’accès</button></form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php else : ?>
	<p>Aucun accès. Créez-en un pour que le gérant puisse se connecter.</p>
	<?php endif; ?>
	<h3>Ajouter un accès</h3>
	<?php self::form( 'add_user', $restaurant->id ); ?>
		<p>
			<label>Nom <input name="manager" maxlength="60"></label>
			<label>E-mail <input name="email" type="email" required class="regular-text"></label>
			<button class="button button-primary">Créer l’accès</button>
		</p>
	</form>
</div>

<div class="nresto-card">
	<h2>Copier ou sauvegarder le menu</h2>
	<p>Le fichier contient les catégories, les plats, les descriptions et les prix, sans les photos. Importez-le dans un autre restaurant pour repartir du même menu.</p>
	<?php self::form( 'export_menu', $restaurant->id ); ?><button class="button">Télécharger le menu</button></form>
	<?php self::form( 'import_menu', $restaurant->id, 'enctype="multipart/form-data"' ); ?>
		<p><label>Fichier de menu <input type="file" name="menu_file" accept=".json,application/json" required></label></p>
		<p><label><input type="checkbox" name="replace" value="1"> Supprimer d’abord les plats actuels de <?php echo esc_html( $restaurant->name ); ?></label></p>
		<p><button class="button">Importer ce menu</button></p>
	</form>
</div>

<div class="nresto-card">
	<h2>État</h2>
	<p><?php echo 'active' === $restaurant->status ? 'Actif. Les clients peuvent commander et le gérant peut se connecter.' : 'Suspendu. Les QR codes affichent un message d’indisponibilité et le gérant ne peut plus se connecter. Rien n’est effacé.'; ?></p>
	<?php self::form( 'status', $restaurant->id ); ?><button class="button"><?php echo 'active' === $restaurant->status ? 'Suspendre' : 'Réactiver'; ?></button></form>
</div>

<div class="nresto-card">
	<h2>Supprimer définitivement</h2>
	<p>Le menu, les tables, les commandes, les paiements et les accès seront effacés. Les QR codes imprimés ne fonctionneront plus.</p>
	<?php self::form( 'delete', $restaurant->id ); ?>
		<p><label>Pour confirmer, saisissez « <?php echo esc_html( $restaurant->name ); ?> »<br><input name="confirm_name" class="regular-text" autocomplete="off" required></label></p>
		<p><button class="button button-link-delete">Supprimer <?php echo esc_html( $restaurant->name ); ?></button></p>
	</form>
</div>
