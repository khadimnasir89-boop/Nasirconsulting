<?php
/**
 * Vidéos du site : un fichier de la médiathèque, ou un lien YouTube ou Vimeo.
 *
 * Un lien n'appelle YouTube ou Vimeo qu'au moment où le visiteur lance la vidéo.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Video {

	public static function register() {
		wp_register_style( 'nresto-video', NRESTO_URL . 'assets/css/video.css', array(), NRESTO_VERSION );
		wp_register_script( 'nresto-video', NRESTO_URL . 'assets/js/video.js', array(), NRESTO_VERSION, true );
	}

	/** Valeur à enregistrer : numéro du fichier s'il vient de la médiathèque, sinon lien reconnu, sinon chaîne vide. */
	public static function clean( $value ) {
		$value = trim( (string) $value );
		if ( ctype_digit( $value ) ) {
			return wp_attachment_is( 'video', (int) $value ) ? $value : '';
		}
		$value = esc_url_raw( $value, array( 'http', 'https' ) );
		if ( '' === $value ) {
			return '';
		}
		$id = attachment_url_to_postid( $value );
		if ( $id && wp_attachment_is( 'video', $id ) ) {
			return (string) $id;
		}
		return self::parse( $value ) ? $value : '';
	}

	/** Adresse à montrer dans un champ de saisie. */
	public static function url( $value ) {
		return ctype_digit( (string) $value ) ? (string) wp_get_attachment_url( (int) $value ) : (string) $value;
	}

	/** Décrit une vidéo enregistrée, ou null si elle n'est pas lisible. */
	public static function parse( $value ) {
		$value = (string) $value;
		if ( ctype_digit( $value ) ) {
			$url = wp_attachment_is( 'video', (int) $value ) ? wp_get_attachment_url( (int) $value ) : '';
			if ( ! $url ) {
				return null;
			}
			$meta = wp_get_attachment_metadata( (int) $value );
			return array(
				'kind'   => 'file',
				'url'    => $url,
				'width'  => empty( $meta['width'] ) ? 0 : (int) $meta['width'],
				'height' => empty( $meta['height'] ) ? 0 : (int) $meta['height'],
				'poster' => (int) get_post_thumbnail_id( (int) $value ),
			);
		}
		if ( preg_match( '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|live/|(shorts)/)|youtu\.be/)([\w-]{11})(?![\w-])~i', $value, $m ) ) {
			return array(
				'kind'   => 'embed',
				'url'    => $value,
				'embed'  => 'https://www.youtube-nocookie.com/embed/' . $m[2] . '?autoplay=1&rel=0',
				'width'  => $m[1] ? 9 : 16,
				'height' => $m[1] ? 16 : 9,
				'poster' => 0,
			);
		}
		if ( preg_match( '~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)(?:/(\w+)|\?h=(\w+))?~i', $value, $m ) ) {
			$hash = ! empty( $m[3] ) ? $m[3] : ( ! empty( $m[2] ) ? $m[2] : '' );
			return array( 'kind' => 'embed', 'url' => $value, 'embed' => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1' . ( $hash ? '&h=' . $hash : '' ), 'width' => 16, 'height' => 9, 'poster' => 0 );
		}
		if ( preg_match( '~^https?://[^?#]+\.(?:mp4|webm|m4v|mov)(?:[?#]|$)~i', $value ) ) {
			return array( 'kind' => 'file', 'url' => $value, 'width' => 0, 'height' => 0, 'poster' => 0 );
		}
		return null;
	}

	/** Affiche le lecteur. $poster : image montrée avant la lecture. Renvoie false s'il n'y a rien à afficher. */
	public static function render( $value, $poster = 0, $title = '' ) {
		$video = self::parse( $value );
		if ( ! $video ) {
			return false;
		}
		wp_enqueue_style( 'nresto-video' );
		$width  = $video['width'] ? $video['width'] : 16;
		$height = $video['height'] ? $video['height'] : 9;
		$poster = $poster ? $poster : $video['poster'];
		$image  = $poster ? wp_get_attachment_image_url( $poster, '1536x1536' ) : '';
		$class  = 'nresto-video' . ( $height > $width ? ' is-tall' : '' ) . ( $video['width'] ? '' : ' is-unknown' );
		$style  = '--ratio:' . (int) $width . '/' . (int) $height;
		if ( 'file' === $video['kind'] ) {
			printf(
				'<div class="%s" style="%s"><video src="%s" controls playsinline preload="%s"%s%s></video></div>',
				esc_attr( $class ),
				esc_attr( $style ),
				esc_url( $video['url'] ),
				$image ? 'none' : 'metadata',
				$image ? ' poster="' . esc_url( $image ) . '"' : '',
				$title ? ' aria-label="' . esc_attr( $title ) . '"' : ''
			);
			return true;
		}
		wp_enqueue_script( 'nresto-video' );
		printf(
			'<div class="%s" style="%s"><a href="%s" target="_blank" rel="noopener" data-embed="%s" data-title="%s">%s<span class="nresto-video-play"><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="M7 4.5v15l12-7.5z" fill="currentColor"/></svg><span>Regarder la vidéo</span></span></a></div>',
			esc_attr( $class ),
			esc_attr( $style ),
			esc_url( $video['url'] ),
			esc_url( $video['embed'] ),
			esc_attr( $title ? $title : 'Vidéo' ),
			$image ? '<img src="' . esc_url( $image ) . '" alt="" loading="lazy" decoding="async">' : ''
		);
		return true;
	}
}
