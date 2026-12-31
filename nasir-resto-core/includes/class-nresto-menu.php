<?php
/**
 * Menu : catégories et plats. Chaque requête est limitée au restaurant demandé.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Menu {

	const MAX_PRICE = 10000000;

	public static function full( $restaurant_id ) {
		global $wpdb;
		$cats  = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name FROM ' . nresto_db( 'categories' ) . ' WHERE restaurant_id = %d ORDER BY position, id', $restaurant_id ) ); // phpcs:ignore
		$items = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'items' ) . ' WHERE restaurant_id = %d ORDER BY position, id', $restaurant_id ) ); // phpcs:ignore
		$out   = array();
		foreach ( $cats as $cat ) {
			$out[ (int) $cat->id ] = array( 'id' => (int) $cat->id, 'name' => $cat->name, 'items' => array() );
		}
		foreach ( $items as $item ) {
			if ( isset( $out[ (int) $item->category_id ] ) ) {
				$out[ (int) $item->category_id ]['items'][] = self::item_view( $item );
			}
		}
		return array_values( $out );
	}

	private static function item_view( $item ) {
		return array(
			'id'          => (int) $item->id,
			'category_id' => (int) $item->category_id,
			'name'        => $item->name,
			'description' => $item->description,
			'price'       => (int) $item->price,
			'image_id'    => (int) $item->image_id,
			'image'       => nresto_image( $item->image_id ),
			'photo'       => nresto_image( $item->image_id, 'large' ),
			'available'   => (bool) $item->available,
			'featured'    => ! empty( $item->featured ),
		);
	}

	private static function owned( $table, $restaurant_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( $table ) . ' WHERE id = %d AND restaurant_id = %d', $id, $restaurant_id ) ); // phpcs:ignore
	}

	private static function next_position( $table, $restaurant_id ) {
		global $wpdb;
		return 1 + (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(position) FROM ' . nresto_db( $table ) . ' WHERE restaurant_id = %d', $restaurant_id ) ); // phpcs:ignore
	}

	public static function save_category( $restaurant_id, $id, $name ) {
		global $wpdb;
		$name = nresto_text( $name, 80 );
		if ( '' === $name ) {
			return new WP_Error( 'nresto_name', 'Donnez un nom à la catégorie.', array( 'status' => 400 ) );
		}
		if ( $id ) {
			if ( ! self::owned( 'categories', $restaurant_id, $id ) ) {
				return self::not_found();
			}
			$wpdb->update( nresto_db( 'categories' ), array( 'name' => $name ), array( 'id' => $id ) );
			return $id;
		}
		$wpdb->insert( nresto_db( 'categories' ), array( 'restaurant_id' => $restaurant_id, 'name' => $name, 'position' => self::next_position( 'categories', $restaurant_id ) ) );
		return (int) $wpdb->insert_id;
	}

	public static function delete_category( $restaurant_id, $id ) {
		global $wpdb;
		if ( ! self::owned( 'categories', $restaurant_id, $id ) ) {
			return self::not_found();
		}
		if ( $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . nresto_db( 'items' ) . ' WHERE category_id = %d', $id ) ) ) { // phpcs:ignore
			return new WP_Error( 'nresto_not_empty', 'Déplacez ou supprimez d’abord les plats de cette catégorie.', array( 'status' => 409 ) );
		}
		$wpdb->delete( nresto_db( 'categories' ), array( 'id' => $id ) );
		return true;
	}

	/** Crée un plat ($id = 0) ou modifie les seuls champs fournis. */
	public static function save_item( $restaurant_id, $id, $data ) {
		global $wpdb;
		$columns = array();
		if ( $id && ! self::owned( 'items', $restaurant_id, $id ) ) {
			return self::not_found();
		}
		if ( ! $id || isset( $data['name'] ) ) {
			$columns['name'] = nresto_text( isset( $data['name'] ) ? $data['name'] : '', 120 );
			if ( '' === $columns['name'] ) {
				return new WP_Error( 'nresto_name', 'Donnez un nom au plat.', array( 'status' => 400 ) );
			}
		}
		if ( ! $id || isset( $data['price'] ) ) {
			$price = isset( $data['price'] ) ? $data['price'] : '';
			if ( ! is_numeric( $price ) || $price < 0 || $price > self::MAX_PRICE || (int) $price != $price ) { // phpcs:ignore Universal.Operators.StrictComparisons
				return new WP_Error( 'nresto_price', 'Indiquez un prix en FCFA, sans virgule.', array( 'status' => 400 ) );
			}
			$columns['price'] = (int) $price;
		}
		if ( ! $id || isset( $data['category_id'] ) ) {
			$cat = isset( $data['category_id'] ) ? (int) $data['category_id'] : 0;
			if ( ! self::owned( 'categories', $restaurant_id, $cat ) ) {
				return new WP_Error( 'nresto_category', 'Choisissez une catégorie.', array( 'status' => 400 ) );
			}
			$columns['category_id'] = $cat;
		}
		if ( isset( $data['description'] ) ) {
			$columns['description'] = nresto_text( $data['description'], 400 );
		}
		if ( isset( $data['available'] ) ) {
			$columns['available'] = $data['available'] ? 1 : 0;
		}
		if ( isset( $data['featured'] ) ) {
			$columns['featured'] = $data['featured'] ? 1 : 0;
		}
		if ( isset( $data['image_id'] ) ) {
			$image = (int) $data['image_id'];
			if ( $image && ! self::owns_image( $restaurant_id, $image ) ) {
				return new WP_Error( 'nresto_image', 'Cette image n’est pas disponible.', array( 'status' => 400 ) );
			}
			$columns['image_id'] = $image;
		}
		if ( $id ) {
			if ( $columns ) {
				$wpdb->update( nresto_db( 'items' ), $columns, array( 'id' => $id ) );
			}
			return $id;
		}
		$columns['restaurant_id'] = $restaurant_id;
		$columns['position']      = self::next_position( 'items', $restaurant_id );
		$wpdb->insert( nresto_db( 'items' ), $columns );
		return (int) $wpdb->insert_id;
	}

	public static function delete_item( $restaurant_id, $id ) {
		global $wpdb;
		return $wpdb->delete( nresto_db( 'items' ), array( 'id' => $id, 'restaurant_id' => $restaurant_id ) ) ? true : self::not_found();
	}

	/** Enregistre l'ordre d'affichage d'une liste d'identifiants (categories, items ou tables). */
	public static function reorder( $table, $restaurant_id, $ids ) {
		global $wpdb;
		foreach ( array_values( array_map( 'intval', (array) $ids ) ) as $position => $id ) {
			$wpdb->update( nresto_db( $table ), array( 'position' => $position + 1 ), array( 'id' => $id, 'restaurant_id' => $restaurant_id ) );
		}
	}

	public static function owns_image( $restaurant_id, $attachment_id ) {
		return (int) get_post_meta( $attachment_id, '_nresto_restaurant', true ) === (int) $restaurant_id;
	}

	private static function not_found() {
		return new WP_Error( 'nresto_not_found', 'Cet élément n’existe plus.', array( 'status' => 404 ) );
	}

	/** Menu d'exemple pour démarrer ou faire une démonstration. */
	public static function seed( $restaurant_id ) {
		$menu = array(
			'Plats'    => array(
				array( 'Thiéboudienne', 'Riz rouge, mérou, manioc, carotte, chou et bissap vert', 3500 ),
				array( 'Yassa poulet', 'Poulet braisé, oignons confits au citron, riz blanc', 3000 ),
				array( 'Mafé bœuf', 'Sauce arachide, bœuf mijoté, patate douce, riz blanc', 3000 ),
				array( 'Dibi agneau', 'Agneau grillé au feu de bois, oignons, moutarde, pain', 4500 ),
			),
			'Entrées'  => array(
				array( 'Fataya', 'Six chaussons au poisson, sauce tomate pimentée', 1500 ),
				array( 'Salade niébé', 'Haricots niébé, tomate, concombre, citron vert', 1500 ),
			),
			'Desserts' => array(
				array( 'Thiakry', 'Mil, lait caillé sucré, raisins secs, muscade', 1000 ),
				array( 'Salade de fruits', 'Mangue, papaye, ananas selon le marché', 1500 ),
			),
			'Boissons' => array(
				array( 'Bissap', 'Fleur d’hibiscus et menthe, 33 cl', 700 ),
				array( 'Bouye', 'Pain de singe, 33 cl', 700 ),
				array( 'Gingembre', 'Pressé maison, 33 cl', 700 ),
				array( 'Eau minérale', 'Bouteille 50 cl', 500 ),
			),
		);
		foreach ( $menu as $category => $items ) {
			$cat = self::save_category( $restaurant_id, 0, $category );
			foreach ( $items as $item ) {
				self::save_item( $restaurant_id, 0, array( 'category_id' => $cat, 'name' => $item[0], 'description' => $item[1], 'price' => $item[2] ) );
			}
		}
	}
}
