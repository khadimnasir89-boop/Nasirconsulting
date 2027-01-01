<?php
/**
 * Menu d'un restaurant dans un fichier : sauvegarde, ou copie vers un autre restaurant.
 * Les photos ne sont pas incluses.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Transfer {

	const FORMAT    = 'nasir-resto-menu';
	const MAX_BYTES = 1048576;
	const MAX_ITEMS = 1000;

	/** Contenu du fichier d'export. */
	public static function export( $restaurant ) {
		$categories = array();
		foreach ( NResto_Menu::full( $restaurant->id ) as $category ) {
			$items = array();
			foreach ( $category['items'] as $item ) {
				$items[] = array( 'name' => $item['name'], 'description' => $item['description'], 'price' => $item['price'], 'available' => $item['available'], 'featured' => $item['featured'] );
			}
			$categories[] = array( 'name' => $category['name'], 'items' => $items );
		}
		return array( 'format' => self::FORMAT, 'version' => 1, 'restaurant' => $restaurant->name, 'categories' => $categories );
	}

	/** Envoie le fichier au navigateur et termine la requête. */
	public static function download( $restaurant ) {
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="menu-' . sanitize_file_name( sanitize_title( $restaurant->name ) ) . '.json"' );
		echo wp_json_encode( self::export( $restaurant ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput -- fichier JSON.
		exit;
	}

	/**
	 * Lit et vérifie tout le fichier avant d'écrire : un fichier abîmé ne change rien.
	 *
	 * @return int|WP_Error Nombre de plats ajoutés.
	 */
	public static function import( $restaurant_id, $json, $replace ) {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || ! isset( $data['format'], $data['categories'] ) || self::FORMAT !== $data['format'] || ! is_array( $data['categories'] ) ) {
			return new WP_Error( 'nresto_file', 'Ce fichier n’est pas un menu exporté depuis TerangaScan.' );
		}
		$count = 0;
		foreach ( $data['categories'] as $category ) {
			if ( ! is_array( $category ) || '' === nresto_text( isset( $category['name'] ) ? $category['name'] : '', 80 ) || ! isset( $category['items'] ) || ! is_array( $category['items'] ) ) {
				return new WP_Error( 'nresto_file', 'Une catégorie du fichier est incomplète. Rien n’a été importé.' );
			}
			foreach ( $category['items'] as $item ) {
				++$count;
				$price = is_array( $item ) && isset( $item['price'] ) ? $item['price'] : null;
				if ( ! is_int( $price ) || $price < 0 || $price > NResto_Menu::MAX_PRICE || '' === nresto_text( isset( $item['name'] ) ? $item['name'] : '', 120 ) ) {
					return new WP_Error( 'nresto_file', 'Un plat de « ' . nresto_text( $category['name'], 80 ) . ' » n’a pas de nom ou de prix valable. Rien n’a été importé.' );
				}
			}
		}
		if ( ! $count || $count > self::MAX_ITEMS ) {
			return new WP_Error( 'nresto_file', $count ? 'Ce menu dépasse ' . self::MAX_ITEMS . ' plats.' : 'Ce fichier ne contient aucun plat.' );
		}
		if ( $replace ) {
			foreach ( NResto_Menu::full( $restaurant_id ) as $category ) {
				foreach ( $category['items'] as $item ) {
					NResto_Menu::delete_item( $restaurant_id, $item['id'] );
				}
				NResto_Menu::delete_category( $restaurant_id, $category['id'] );
			}
		}
		foreach ( $data['categories'] as $category ) {
			$category_id = NResto_Menu::save_category( $restaurant_id, 0, $category['name'] );
			foreach ( $category['items'] as $item ) {
				NResto_Menu::save_item(
					$restaurant_id,
					0,
					array(
						'category_id' => $category_id,
						'name'        => $item['name'],
						'description' => isset( $item['description'] ) ? $item['description'] : '',
						'price'       => $item['price'],
						'available'   => ! isset( $item['available'] ) || $item['available'],
						'featured'    => ! empty( $item['featured'] ),
					)
				);
			}
		}
		return $count;
	}
}
