<?php
/**
 * Administrateur : liste des restaurants et création.
 */

defined( 'ABSPATH' ) || exit;

$nresto_rows = NResto_Restaurants::all_with_stats();
$nresto_old  = function ( $name, $default = '' ) {
	$value = self::post( $name );
	return '' !== $value ? $value : $default;
};
require __DIR__ . '/admin-style.php';
?>
<h1>Restaurants</h1>
<?php self::notices(); ?>

<?php if ( $nresto_rows ) : ?>
<table class="wp-list-table widefat striped">
	<thead><tr><th>Restaurant</th><th>Tables</th><th>Commandes, 30 jours</th><th>Encaissé, 30 jours</th><th>État</th><th><span class="screen-reader-text">Actions</span></th></tr></thead>
	<tbody>
	<?php foreach ( $nresto_rows as $nresto_r ) : ?>
		<tr>
			<td><a class="row-title" href="<?php echo esc_url( admin_url( 'admin.php?page=nresto&restaurant=' . $nresto_r->id ) ); ?>"><?php echo esc_html( $nresto_r->name ); ?></a><br><?php echo esc_html( $nresto_r->phone ); ?></td>
			<td><?php echo (int) $nresto_r->tables_count; ?></td>
			<td><?php echo (int) $nresto_r->orders_30; ?></td>
			<td><?php echo esc_html( nresto_money( $nresto_r->revenue_30 ) ); ?></td>
			<td><span class="nresto-state is-<?php echo esc_attr( $nresto_r->status ); ?>"><?php echo 'active' === $nresto_r->status ? 'Actif' : 'Suspendu'; ?></span></td>
			<td><a class="button" href="<?php echo esc_url( add_query_arg( 'restaurant', $nresto_r->id, NResto_Router::url( 'espace' ) ) ); ?>">Ouvrir son espace</a> <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=nresto&restaurant=' . $nresto_r->id ) ); ?>">Gérer les accès</a></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php endif; ?>

<div class="nresto-card">
	<h2><?php echo $nresto_rows ? 'Ajouter un restaurant' : 'Créez votre premier restaurant'; ?></h2>
	<?php self::form( 'create' ); ?>
	<table class="form-table" role="presentation">
		<tr><th><label for="nr-name">Nom du restaurant</label></th><td><input id="nr-name" name="name" class="regular-text" maxlength="120" required value="<?php echo esc_attr( $nresto_old( 'name' ) ); ?>"></td></tr>
		<tr><th><label for="nr-manager">Nom du gérant</label></th><td><input id="nr-manager" name="manager" class="regular-text" maxlength="60" value="<?php echo esc_attr( $nresto_old( 'manager' ) ); ?>"></td></tr>
		<tr><th><label for="nr-email">E-mail du gérant</label></th><td><input id="nr-email" name="email" type="email" class="regular-text" required value="<?php echo esc_attr( $nresto_old( 'email' ) ); ?>"><p class="description">C’est son identifiant de connexion.</p></td></tr>
		<tr><th><label for="nr-phone">Téléphone</label></th><td><input id="nr-phone" name="phone" class="regular-text" maxlength="40" value="<?php echo esc_attr( $nresto_old( 'phone' ) ); ?>"></td></tr>
		<tr><th><label for="nr-address">Adresse</label></th><td><input id="nr-address" name="address" class="regular-text" maxlength="190" value="<?php echo esc_attr( $nresto_old( 'address' ) ); ?>"></td></tr>
		<tr><th><label for="nr-tables">Nombre de tables</label></th><td><input id="nr-tables" name="tables" type="number" min="0" max="100" class="small-text" value="<?php echo esc_attr( $nresto_old( 'tables', '10' ) ); ?>"></td></tr>
		<tr><th>Menu d’exemple</th><td><label><input type="checkbox" name="sample" value="1"> Ajouter 12 plats et boissons d’exemple, à modifier ensuite</label></td></tr>
	</table>
	<p><button class="button button-primary button-hero">Créer le restaurant et l’accès</button></p>
	</form>
</div>
