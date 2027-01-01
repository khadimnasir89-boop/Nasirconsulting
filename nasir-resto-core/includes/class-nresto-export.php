<?php
/**
 * Fichiers Excel (.xlsx) du catalogue et des ventes, à reprendre dans un logiciel de gestion comme Gestoflow.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Export {

	const MAX_DAYS = 92;

	/** Catalogue : un plat par ligne. */
	public static function catalogue( $restaurant ) {
		$rows = array( array( 'Référence', 'Article', 'Catégorie', 'Description', 'Prix de vente (FCFA)', 'Disponible' ) );
		foreach ( NResto_Menu::full( $restaurant->id ) as $category ) {
			foreach ( $category['items'] as $item ) {
				$rows[] = array( self::ref( $item['id'] ), $item['name'], $category['name'], $item['description'], (int) $item['price'], $item['available'] ? 'Oui' : 'Non' );
			}
		}
		if ( 1 === count( $rows ) ) {
			return new WP_Error( 'nresto_empty', 'Le menu ne contient aucun plat.', array( 'status' => 409 ) );
		}
		return self::file( 'catalogue-' . self::slug( $restaurant ), array( 'Catalogue' => $rows ) );
	}

	/**
	 * Ventes encaissées entre deux jours inclus, à la date du paiement comme dans la Caisse.
	 *
	 * Les commandes annulées et les doubles paiements ne sont pas des ventes : ils
	 * restent visibles, signalés, dans la feuille Encaissements.
	 */
	public static function sales( $restaurant, $from, $to ) {
		global $wpdb;
		foreach ( array( $from, $to ) as $day ) {
			$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $day );
			if ( ! $date || $date->format( 'Y-m-d' ) !== $day ) {
				return new WP_Error( 'nresto_date', 'Choisissez deux dates valables.', array( 'status' => 400 ) );
			}
		}
		if ( $from > $to ) {
			return new WP_Error( 'nresto_date', 'La date de début est après la date de fin.', array( 'status' => 400 ) );
		}
		if ( ( strtotime( $to ) - strtotime( $from ) ) / DAY_IN_SECONDS >= self::MAX_DAYS ) {
			return new WP_Error( 'nresto_date', 'Choisissez au plus ' . self::MAX_DAYS . ' jours à la fois.', array( 'status' => 400 ) );
		}
		$start = nresto_day_bounds( $from )[0];
		$end   = nresto_day_bounds( $to )[1];

		$payments = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'payments' ) . " WHERE restaurant_id = %d AND status = 'paid' AND paid_at >= %s AND paid_at < %s ORDER BY paid_at, id", $restaurant->id, $start, $end ) ); // phpcs:ignore
		if ( ! $payments ) {
			return new WP_Error( 'nresto_empty', 'Aucune vente encaissée sur cette période.', array( 'status' => 409 ) );
		}
		$orders = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT o.id, o.status FROM ' . nresto_db( 'orders' ) . ' o JOIN ' . nresto_db( 'payments' ) . " p ON p.id = o.payment_id WHERE o.restaurant_id = %d AND p.status = 'paid' AND p.paid_at >= %s AND p.paid_at < %s", $restaurant->id, $start, $end ) ) as $o ) { // phpcs:ignore
			$orders[ (int) $o->id ] = $o;
		}
		$lines = $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare(
				'SELECT o.id AS order_id, o.number, o.table_name, p.paid_at, p.operator, l.item_id, l.name, l.price, l.qty
				FROM ' . nresto_db( 'orders' ) . ' o JOIN ' . nresto_db( 'payments' ) . ' p ON p.id = o.payment_id JOIN ' . nresto_db( 'order_items' ) . " l ON l.order_id = o.id
				WHERE o.restaurant_id = %d AND o.status <> 'cancelled' AND p.status = 'paid' AND p.paid_at >= %s AND p.paid_at < %s ORDER BY p.paid_at, o.id, l.id", // phpcs:ignore
				$restaurant->id,
				$start,
				$end
			)
		);

		$sales = array( array( 'Date', 'Heure', 'Commande', 'N° du jour', 'Table', 'Référence', 'Article', 'Quantité', 'Prix unitaire (FCFA)', 'Montant (FCFA)', 'Paiement' ) );
		$items = array();
		foreach ( $lines as $l ) {
			$amount  = (int) $l->price * (int) $l->qty;
			$ref     = self::ref( $l->item_id );
			$sales[] = array( self::local( $l->paid_at, 'd/m/Y' ), self::local( $l->paid_at, 'H:i' ), self::order_ref( $l->order_id ), (int) $l->number, $l->table_name, $ref, $l->name, (int) $l->qty, (int) $l->price, $amount, NResto_Payments::label( $l->operator ) );
			// Un prix modifié dans la période donne deux lignes : quantité × prix reste juste.
			$key = $ref . '|' . $l->name . '|' . $l->price;
			if ( ! isset( $items[ $key ] ) ) {
				$items[ $key ] = array( $ref, $l->name, 0, (int) $l->price, 0 );
			}
			$items[ $key ][2] += (int) $l->qty;
			$items[ $key ][4] += $amount;
		}
		usort( $items, function ( $a, $b ) { return $b[4] - $a[4]; } );
		array_unshift( $items, array( 'Référence', 'Article', 'Quantité vendue', 'Prix unitaire (FCFA)', 'Montant (FCFA)' ) );

		$cash = array( array( 'Date', 'Heure', 'Paiement', 'Montant (FCFA)', 'Commandes', 'Table', 'Référence du paiement', 'Remarque' ) );
		foreach ( $payments as $p ) {
			$ids       = array_map( 'intval', explode( ',', $p->order_ids ) );
			$cancelled = array_filter( $ids, function ( $id ) use ( $orders ) { return isset( $orders[ $id ] ) && 'cancelled' === $orders[ $id ]->status; } );
			$remark    = $p->duplicate ? 'Payé deux fois, à rembourser' : ( $cancelled ? 'Commande annulée, à rembourser : ' . implode( ', ', array_map( array( __CLASS__, 'order_ref' ), $cancelled ) ) : '' );
			$cash[]    = array( self::local( $p->paid_at, 'd/m/Y' ), self::local( $p->paid_at, 'H:i' ), NResto_Payments::label( $p->operator ), (int) $p->amount, implode( ', ', array_map( array( __CLASS__, 'order_ref' ), $ids ) ), $p->table_name, $p->customer_ref ? $p->customer_ref : $p->provider_ref, $remark );
		}
		return self::file( 'ventes-' . self::slug( $restaurant ) . '-' . $from . ( $from === $to ? '' : '-au-' . $to ), array( 'Ventes' => $sales, 'Par article' => $items, 'Encaissements' => $cash ) );
	}

	/** Références stables : elles permettent de repérer un article ou une vente déjà repris ailleurs. */
	private static function ref( $item_id ) {
		return 'TS-' . (int) $item_id;
	}
	private static function order_ref( $order_id ) {
		return 'CMD-' . (int) $order_id;
	}

	private static function slug( $restaurant ) {
		$slug = sanitize_file_name( sanitize_title( $restaurant->name ) );
		return $slug ? $slug : 'restaurant-' . $restaurant->id;
	}

	private static function local( $utc, $format ) {
		return wp_date( $format, nresto_ts( $utc ) );
	}

	/** @return array|WP_Error array( name, data ) : contenu encodé en base64 pour passer par l'API. */
	private static function file( $name, $sheets ) {
		$binary = self::xlsx( $sheets );
		return is_wp_error( $binary ) ? $binary : array( 'name' => $name . '.xlsx', 'data' => base64_encode( $binary ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	/**
	 * Classeur minimal. Les textes sont écrits comme textes : un plat nommé « =1+1 » ne devient pas une formule.
	 *
	 * @param array $sheets Nom de feuille => lignes ; la première ligne est l'en-tête.
	 */
	private static function xlsx( $sheets ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'nresto_zip', 'L’hébergement ne permet pas de créer un fichier Excel. Activez l’extension PHP « zip ».', array( 'status' => 500 ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
		$main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
		$rel  = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
		$pkg  = 'http://schemas.openxmlformats.org/package/2006/';
		$app  = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
		$tmp  = wp_tempnam( 'nresto-export' );
		$zip  = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
			wp_delete_file( $tmp );
			return new WP_Error( 'nresto_zip', 'Le fichier n’a pas pu être créé. Réessayez.', array( 'status' => 500 ) );
		}
		$types = '';
		$list  = '';
		$links = '';
		$n     = 0;
		foreach ( $sheets as $title => $rows ) {
			++$n;
			$zip->addFromString( "xl/worksheets/sheet$n.xml", $head . self::sheet( $rows, $main ) );
			$types .= "<Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"{$app}worksheet+xml\"/>";
			$list  .= '<sheet name="' . self::xml( $title ) . "\" sheetId=\"$n\" r:id=\"rId$n\"/>";
			$links .= "<Relationship Id=\"rId$n\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
		}
		$zip->addFromString( '[Content_Types].xml', $head . "<Types xmlns=\"{$pkg}content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"{$app}sheet.main+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"{$app}styles+xml\"/>$types</Types>" );
		$zip->addFromString( '_rels/.rels', $head . "<Relationships xmlns=\"{$pkg}relationships\"><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>" );
		$zip->addFromString( 'xl/workbook.xml', $head . "<workbook xmlns=\"$main\" xmlns:r=\"$rel\"><sheets>$list</sheets></workbook>" );
		$zip->addFromString( 'xl/_rels/workbook.xml.rels', $head . "<Relationships xmlns=\"{$pkg}relationships\">$links<Relationship Id=\"rId" . ( $n + 1 ) . "\" Type=\"$rel/styles\" Target=\"styles.xml\"/></Relationships>" );
		$zip->addFromString( 'xl/styles.xml', $head . "<styleSheet xmlns=\"$main\"><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><name val=\"Calibri\"/></font></fonts><fills count=\"2\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs><cellXfs count=\"3\"><xf xfId=\"0\"/><xf fontId=\"1\" applyFont=\"1\" xfId=\"0\"/><xf numFmtId=\"3\" applyNumberFormat=\"1\" xfId=\"0\"/></cellXfs><cellStyles count=\"1\"><cellStyle name=\"Normal\" xfId=\"0\" builtinId=\"0\"/></cellStyles></styleSheet>" );
		$ok     = $zip->close();
		$binary = $ok ? file_get_contents( $tmp ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_delete_file( $tmp );
		return $binary ? $binary : new WP_Error( 'nresto_zip', 'Le fichier n’a pas pu être créé. Réessayez.', array( 'status' => 500 ) );
	}

	private static function sheet( $rows, $main ) {
		$cols = '';
		foreach ( $rows[0] as $i => $title ) {
			$width = mb_strlen( $title );
			foreach ( array_slice( $rows, 1, 200 ) as $row ) {
				$width = max( $width, mb_strlen( (string) $row[ $i ] ) );
			}
			$c     = $i + 1;
			$cols .= "<col min=\"$c\" max=\"$c\" width=\"" . ( min( $width, 50 ) + 3 ) . '" customWidth="1"/>';
		}
		$xml = '';
		foreach ( $rows as $r => $row ) {
			$xml .= '<row r="' . ( $r + 1 ) . '">';
			foreach ( $row as $i => $value ) {
				$at   = chr( 65 + $i ) . ( $r + 1 );
				$xml .= is_int( $value ) ? "<c r=\"$at\" s=\"2\"><v>$value</v></c>" : "<c r=\"$at\" t=\"inlineStr\"" . ( $r ? '' : ' s="1"' ) . '><is><t xml:space="preserve">' . self::xml( $value ) . '</t></is></c>';
			}
			$xml .= '</row>';
		}
		return "<worksheet xmlns=\"$main\"><sheetViews><sheetView workbookViewId=\"0\"><pane ySplit=\"1\" topLeftCell=\"A2\" activePane=\"bottomLeft\" state=\"frozen\"/></sheetView></sheetViews><cols>$cols</cols><sheetData>$xml</sheetData></worksheet>";
	}

	private static function xml( $text ) {
		return htmlspecialchars( preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $text ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}
}
