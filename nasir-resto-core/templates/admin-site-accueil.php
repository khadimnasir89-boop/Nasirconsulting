<?php
/**
 * Administrateur : les sections de la page d'accueil, puis une section à modifier avec son aperçu.
 */

defined( 'ABSPATH' ) || exit;

$nresto_all  = NResto_Site::sections();
$nresto_name = isset( $_GET['section'] ) ? sanitize_key( $_GET['section'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$nresto_name = in_array( $nresto_name, NResto_Site::ordered(), true ) ? $nresto_name : '';
$nresto_plan = NResto_Site::plan();
$nresto_live = self::home_uses_sections();

if ( $nresto_name ) :
	$nresto_fields = $nresto_all[ $nresto_name ];
	$nresto_custom = isset( $nresto_plan['custom'][ $nresto_name ] );
	$nresto_why    = NResto_Site::why_hidden( $nresto_name );
	unset( $nresto_fields['label'] );
	?>
<p class="nrs-back"><a href="<?php echo esc_url( self::url( 'nresto-accueil' ) ); ?>">&larr; Toutes les sections</a></p>
<h1><?php echo esc_html( $nresto_all[ $nresto_name ]['label'] ); ?></h1>
	<?php self::notice(); ?>
	<?php if ( $nresto_why ) : ?><p class="nrs-state is-off"><?php echo esc_html( $nresto_why ); ?></p><?php endif; ?>
<div class="nrs-edit<?php echo $nresto_live ? '' : ' no-preview'; ?>">
	<div>
		<?php self::form( 'section', 'nrs-card' ); ?>
			<input type="hidden" name="section" value="<?php echo esc_attr( $nresto_name ); ?>">
			<?php
			foreach ( array_keys( $nresto_fields ) as $nresto_f ) {
				$nresto_args = array();
				if ( 'image' === $nresto_f && ( 'video' === $nresto_name || $nresto_custom ) ) {
					$nresto_args['help'] = 'video' === $nresto_name ? 'Elle s’affiche avant la lecture de la vidéo.' : 'Avec une vidéo, l’image s’affiche avant la lecture.';
				} elseif ( 'image' === $nresto_f && 'accueil' === $nresto_name ) {
					$nresto_args = array( 'label' => 'Photo de fond', 'help' => 'Une photo large, sans texte. Sans choix, la photo de table d’origine s’affiche.' );
				} elseif ( 'video' === $nresto_f && ( 'video' === $nresto_name || $nresto_custom ) ) {
					$nresto_args['help'] = 'Collez un lien YouTube ou Vimeo, ou choisissez un fichier MP4 dans la médiathèque.';
				}
				self::field( 'f[' . $nresto_f . ']', $nresto_f, NResto_Site::get( $nresto_name, $nresto_f ), $nresto_args );
			}
			?>
			<p class="nrs-save"><button class="button button-primary button-large">Enregistrer la section</button></p>
		</form>
		<?php if ( $nresto_custom ) : ?>
			<?php self::form( 'remove', 'nrs-after' ); ?><input type="hidden" name="section" value="<?php echo esc_attr( $nresto_name ); ?>"><button class="button-link button-link-delete" data-confirm="Supprimer cette section et son contenu ?">Supprimer la section</button></form>
		<?php else : ?>
			<?php self::form( 'reset', 'nrs-after' ); ?><input type="hidden" name="section" value="<?php echo esc_attr( $nresto_name ); ?>"><button class="button-link" data-confirm="Remplacer vos textes et vos images par ceux de départ ?">Rétablir les textes de départ</button></form>
		<?php endif; ?>
	</div>
	<?php if ( $nresto_live ) : ?>
	<div class="nrs-preview" data-preview="<?php echo esc_attr( $nresto_name ); ?>" data-url="<?php echo esc_url( add_query_arg( array( 'nresto_apercu' => $nresto_name, '_wpnonce' => wp_create_nonce( 'nresto_site' ) ), home_url( '/' ) ) ); ?>">
		<div class="nrs-preview-bar">
			<strong>Aperçu</strong>
			<span role="group" aria-label="Taille de l’aperçu"><button type="button" class="button" data-width="1280" aria-pressed="true">Ordinateur</button> <button type="button" class="button" data-width="390" aria-pressed="false">Téléphone</button></span>
		</div>
		<div class="nrs-screen"><iframe title="Aperçu de la section"></iframe></div>
		<p class="nrs-help" aria-live="polite" data-note>L’aperçu suit vos changements. Le site ne change qu’après l’enregistrement.</p>
	</div>
	<?php endif; ?>
</div>
<?php else : ?>
<div class="nrs-head">
	<h1>Page d’accueil</h1>
	<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>">Voir le site</a>
</div>
<hr class="wp-header-end">
	<?php self::notice(); ?>
	<?php if ( ! $nresto_live ) : ?>
		<?php $nresto_front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0; ?>
<div class="notice notice-warning inline"><p>
		<?php if ( $nresto_front ) : ?>
	Votre accueil affiche la page « <?php echo esc_html( get_the_title( $nresto_front ) ); ?> ». <a href="<?php echo esc_url( get_edit_post_link( $nresto_front ) ); ?>">Modifier cette page</a>. Les sections ci-dessous ne s’affichent que si vous les placez dans une page.
		<?php else : ?>
	Votre thème n’affiche pas ces sections sur l’accueil. Placez-les dans une page avec le code [nresto_section nom="contact"].
		<?php endif; ?>
</p></div>
	<?php endif; ?>
	<?php self::form( 'plan' ); ?>
	<div data-rows>
		<ul class="nrs-list" data-list>
		<?php foreach ( NResto_Site::ordered() as $nresto_n ) : ?>
			<?php $nresto_why = NResto_Site::why_hidden( $nresto_n ); ?>
			<li data-row>
				<input type="hidden" name="order[]" value="<?php echo esc_attr( $nresto_n ); ?>">
				<label class="nrs-switch"><input type="checkbox" name="shown[]" value="<?php echo esc_attr( $nresto_n ); ?>"<?php checked( ! in_array( $nresto_n, $nresto_plan['hidden'], true ) ); ?>><span aria-hidden="true"></span><span class="screen-reader-text">Afficher la section <?php echo esc_html( $nresto_all[ $nresto_n ]['label'] ); ?></span></label>
				<span class="nrs-list-text">
					<a href="<?php echo esc_url( self::url( 'nresto-accueil', array( 'section' => $nresto_n ) ) ); ?>"><?php echo esc_html( $nresto_all[ $nresto_n ]['label'] ); ?></a>
					<small><?php echo esc_html( $nresto_why && ! in_array( $nresto_n, $nresto_plan['hidden'], true ) ? $nresto_why : NResto_Site::get( $nresto_n, 'title' ) ); ?></small>
				</span>
				<a class="button nrs-modify" href="<?php echo esc_url( self::url( 'nresto-accueil', array( 'section' => $nresto_n ) ) ); ?>">Modifier<span class="screen-reader-text"> : <?php echo esc_html( $nresto_all[ $nresto_n ]['label'] ); ?></span></a>
				<?php self::row_tools( false ); ?>
			</li>
		<?php endforeach; ?>
		</ul>
	</div>
	<p class="nrs-save"><button class="button button-primary button-large">Enregistrer la page</button></p>
	</form>
	<?php self::form( 'add', 'nrs-after' ); ?><button class="button">Ajouter une section</button></form>
<?php endif; ?>
