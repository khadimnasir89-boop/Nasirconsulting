<?php
/**
 * Administrateur : toutes les images et vidéos de l'accueil sur un écran, et l'accès à la médiathèque.
 */

defined( 'ABSPATH' ) || exit;

$nresto_all   = NResto_Site::sections();
$nresto_count = wp_count_attachments();
$nresto_total = array( 'image' => 0, 'video' => 0 );
foreach ( (array) $nresto_count as $nresto_mime => $nresto_n ) {
	$nresto_type = strtok( $nresto_mime, '/' );
	if ( isset( $nresto_total[ $nresto_type ] ) ) {
		$nresto_total[ $nresto_type ] += (int) $nresto_n;
	}
}
?>
<h1>Images et vidéos</h1>
<?php self::notice(); ?>

<div class="nrs-card">
	<h2>Médiathèque</h2>
	<p><?php echo esc_html( sprintf( '%s, %s.', $nresto_total['image'] . ( 1 < $nresto_total['image'] ? ' images' : ' image' ), $nresto_total['video'] . ( 1 < $nresto_total['video'] ? ' vidéos' : ' vidéo' ) ) ); ?> Taille maximale d’un fichier sur votre hébergement : <?php echo esc_html( size_format( wp_max_upload_size() ) ); ?>. Une vidéo plus lourde va sur YouTube : collez ensuite son lien dans la section.</p>
	<p>
		<a class="button button-primary" href="<?php echo esc_url( admin_url( 'media-new.php' ) ); ?>">Ajouter des fichiers</a>
		<a class="button" href="<?php echo esc_url( admin_url( 'upload.php?mode=grid&post_mime_type=image' ) ); ?>">Voir les images</a>
		<a class="button" href="<?php echo esc_url( admin_url( 'upload.php?mode=grid&post_mime_type=video' ) ); ?>">Voir les vidéos</a>
	</p>
</div>

<h2>Sur la page d’accueil</h2>
<ul class="nrs-media">
<?php foreach ( array_merge( NResto_Site::ordered(), array( 'coordonnees', 'partage' ) ) as $nresto_n ) : ?>
	<?php foreach ( self::media_fields( $nresto_n ) as $nresto_f ) : ?>
		<?php
		$nresto_value = NResto_Site::get( $nresto_n, $nresto_f );
		$nresto_movie = 'video' === $nresto_f;
		$nresto_info  = $nresto_movie ? NResto_Video::parse( $nresto_value ) : null;
		$nresto_src   = ! $nresto_movie && $nresto_value ? wp_get_attachment_image_url( (int) $nresto_value, 'medium' ) : '';
		if ( ! $nresto_src && ! $nresto_movie ) {
			$nresto_src = (string) apply_filters( 'nresto_default_image', '', $nresto_n, $nresto_f );
			$nresto_own = false;
		} else {
			$nresto_own = (bool) $nresto_value;
		}
		$nresto_label = $nresto_movie ? 'Vidéo' : ( 'accueil' === $nresto_n && 'image' === $nresto_f ? 'Photo de fond' : NResto_Customizer::LABELS[ $nresto_f ] );
		?>
	<li>
		<div class="nrs-thumb<?php echo 'signature_image' === $nresto_f ? ' is-logo' : ''; ?>">
			<?php if ( $nresto_info && 'file' === $nresto_info['kind'] ) : ?><video src="<?php echo esc_url( $nresto_info['url'] ); ?>#t=1" preload="metadata" muted playsinline></video>
			<?php elseif ( $nresto_src ) : ?><img src="<?php echo esc_url( $nresto_src ); ?>" alt="" loading="lazy">
			<?php else : ?><span class="dashicons dashicons-<?php echo $nresto_movie ? 'video-alt3' : 'format-image'; ?>" aria-hidden="true"></span><?php endif; ?>
		</div>
		<strong><?php echo esc_html( $nresto_all[ $nresto_n ]['label'] ); ?></strong>
		<small><?php echo esc_html( $nresto_label . ( $nresto_own ? '' : ( $nresto_src ? ' de départ' : ' : aucune' ) ) ); ?></small>
		<?php self::form( 'media', 'nrs-replace' ); ?>
			<input type="hidden" name="section" value="<?php echo esc_attr( $nresto_n ); ?>"><input type="hidden" name="field" value="<?php echo esc_attr( $nresto_f ); ?>"><input type="hidden" name="value" value="">
			<button type="button" class="button" data-pick="<?php echo $nresto_movie ? 'video' : 'image'; ?>" data-submit><?php echo $nresto_own || $nresto_src ? 'Remplacer' : 'Choisir'; ?></button>
			<?php if ( $nresto_own ) : ?><button class="button-link"><?php echo $nresto_movie ? 'Retirer' : 'Rétablir'; ?></button><?php endif; ?>
		</form>
	</li>
	<?php endforeach; ?>
<?php endforeach; ?>
</ul>
<p class="nrs-help">Pour un lien YouTube ou Vimeo, ouvrez la section dans <a href="<?php echo esc_url( self::url( 'nresto-accueil' ) ); ?>">Page d’accueil</a>.</p>
