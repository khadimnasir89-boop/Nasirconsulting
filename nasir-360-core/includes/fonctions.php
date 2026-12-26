<?php
/**
 * Petites fonctions partagées par l'extension et le thème.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lit un réglage de l'agence (Nasir 360 > Réglages).
 *
 * @param string $cle    Nom du réglage.
 * @param string $defaut Valeur si le réglage est vide.
 * @return string
 */
function n360_reglage( $cle, $defaut = '' ) {
	return N360_Reglages::lire( $cle, $defaut );
}

/**
 * Lit un champ d'un contenu.
 *
 * @param int    $id  Contenu.
 * @param string $cle Nom du champ, sans le préfixe _n360_.
 * @return mixed
 */
function n360_champ( $id, $cle ) {
	return get_post_meta( $id, '_n360_' . $cle, true );
}

/**
 * Découpe un champ « une ligne par élément ».
 *
 * @param string $texte Texte saisi.
 * @return string[]
 */
function n360_lignes( $texte ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) $texte ) ), 'strlen' ) );
}

/**
 * Rend une adresse utilisable : « /contact/ » devient l'adresse complète du site.
 *
 * @param string $url Adresse saisie.
 * @return string
 */
function n360_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( 0 === strpos( $url, 'whatsapp:' ) ) {
		return n360_whatsapp( rawurldecode( substr( $url, 9 ) ) );
	}
	if ( '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		return home_url( $url );
	}
	return $url;
}

/**
 * Attributs d'un lien, à partir d'un champ Elementor ou d'une simple adresse.
 *
 * @param array|string $lien Champ « URL » d'Elementor ou adresse.
 * @return string Attributs échappés, ou une chaîne vide sans adresse.
 */
function n360_attributs_lien( $lien ) {
	$url = n360_url( is_array( $lien ) ? ( isset( $lien['url'] ) ? $lien['url'] : '' ) : $lien );
	if ( '' === $url ) {
		return '';
	}
	$html    = ' href="' . esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ) . '"';
	$rel     = array();
	$externe = is_array( $lien ) && ! empty( $lien['is_external'] );
	$dehors  = 0 === strpos( $url, 'http' ) && wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST );
	if ( $externe || $dehors ) {
		$html .= ' target="_blank"';
		$rel[] = 'noopener';
	}
	if ( is_array( $lien ) && ! empty( $lien['nofollow'] ) ) {
		$rel[] = 'nofollow';
	}
	return $html . ( $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '' );
}

/**
 * Lien WhatsApp de l'agence, avec un message déjà écrit.
 *
 * @param string $message Message proposé au visiteur.
 * @return string
 */
function n360_whatsapp( $message = '' ) {
	$numero = preg_replace( '/\D/', '', n360_reglage( 'whatsapp' ) );
	if ( '' === $numero ) {
		return '';
	}
	return 'https://wa.me/' . $numero . ( $message ? '?text=' . rawurlencode( $message ) : '' );
}

/**
 * Adresse e-mail à afficher : si la place manque, la ligne se coupe après l'arobase, jamais au milieu d'un mot.
 *
 * @param string $email Adresse.
 * @return string Adresse échappée.
 */
function n360_email_html( $email ) {
	return str_replace( '@', '@<wbr>', esc_html( $email ) );
}

/**
 * Lien d'appel téléphonique.
 *
 * @return string
 */
function n360_tel() {
	$numero = preg_replace( '/[^\d+]/', '', n360_reglage( 'telephone' ) );
	return $numero ? 'tel:' . $numero : '';
}

/**
 * Tracés du monogramme « nc » : le ruban et sa pointe.
 *
 * @return array{ruban:string,pointe:string}
 */
function n360_trace_nc() {
	return array(
		'ruban'  => 'M0 258.1A258.1 258.1 0 0 1 516.2 258.1V358.9A178 178 0 0 0 836 466.1A90 90 0 0 1 936.2 434.9L1000 457.7C985 494 966 531 945.2 560A324.8 324.8 0 0 1 369.2 356.5L371 333V258.5A112.9 112.9 0 0 0 145.2 258.5V597.1A72.6 72.6 0 0 1 0 597.1Z',
		'pointe' => 'M503.7 63.5A324.8 324.8 0 0 1 997.5 216.7L932 238.3A90 90 0 0 1 832.1 210.2A178 178 0 0 0 565.6 195.3A313.5 313.5 0 0 0 503.7 63.5Z',
	);
}

/**
 * Le monogramme en SVG.
 *
 * @param string $classe Classe CSS ajoutée.
 * @param bool   $officiel Couleurs officielles du logo, ou couleurs du texte et du corail.
 * @return string
 */
function n360_svg_nc( $classe = '', $officiel = false ) {
	$t = n360_trace_nc();
	return '<svg class="n360-nc ' . esc_attr( $classe ) . '" viewBox="0 0 1000 681.3" aria-hidden="true" focusable="false">'
		. '<path fill="' . ( $officiel ? '#252F60' : 'currentColor' ) . '" d="' . $t['ruban'] . '"/>'
		. '<path fill="' . ( $officiel ? '#E94442' : 'var(--n360-corail)' ) . '" d="' . $t['pointe'] . '"/></svg>';
}

/**
 * Échappe un texte court en gardant les retours à la ligne et l'emphase légère.
 *
 * @param string $texte Texte saisi.
 * @return string
 */
function n360_texte( $texte ) {
	return nl2br( wp_kses( (string) $texte, array( 'strong' => array(), 'em' => array(), 'br' => array(), 'a' => array( 'href' => true, 'rel' => true, 'target' => true ) ) ) );
}

/**
 * Espaces insécables du français : pas de « ? » ni de « : » seul en début de ligne.
 * Seuls les textes sont touchés, jamais les balises, les styles ni les scripts.
 *
 * @param string $html Texte ou code HTML.
 * @return string
 */
function n360_typo( $html ) {
	if ( '' === (string) $html || ! preg_match( '/[:;!?»«]|\d \d/u', $html ) ) {
		return $html;
	}
	$i      = "\xC2\xA0";
	$sortie = '';
	$fige   = '';
	foreach ( preg_split( '/(<[^>]*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE ) as $morceau ) {
		if ( '' !== $morceau && '<' === $morceau[0] ) {
			if ( $fige ) {
				$fige = 0 === stripos( $morceau, '</' . $fige ) ? '' : $fige;
			} elseif ( preg_match( '/^<(script|style|textarea|pre|code)\b/i', $morceau, $m ) ) {
				$fige = strtolower( $m[1] );
			}
		} elseif ( ! $fige ) {
			$morceau = preg_replace( array( '/ (?=[:;!?»])/u', '/« /u', '/(?<=\d) (?=\d{3}(?!\d)|FCFA|%|s\b|min\b)/u' ), array( $i, '«' . $i, $i ), $morceau );
		}
		$sortie .= $morceau;
	}
	return $sortie;
}

/**
 * Garde « attendez-vous » ou « hésite-t-il » sur une seule ligne.
 *
 * @param string $texte Texte déjà échappé.
 * @return string
 */
function n360_lier( $texte ) {
	return preg_replace( '/[\\p{L}’]+-(?:t-)?(?:il|elle|on|ils|elles|vous|nous|tu|je|ce)\\b/u', '<span class="n360-lie">$0</span>', $texte );
}

/**
 * Affiche une section de l'extension depuis un modèle de page.
 *
 * @param string $nom       Nom de la section.
 * @param array  $reglages  Valeurs qui remplacent celles par défaut.
 */
function n360_section( $nom, $reglages = array() ) {
	echo N360_Sections::rendre( $nom, $reglages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Chaque section échappe ses valeurs.
}

/**
 * Titre « enseigne » : chaque ligne remplit la largeur disponible.
 *
 * @param string $lignes Une ligne par rangée ; « | » marque une coupure sur téléphone, « {nc} » insère le monogramme.
 * @param array  $args   Balise, classe, hauteur, largeur.
 * @return string
 */
function n360_enseigne( $lignes, $args = array() ) {
	return N360_Enseigne::html( $lignes, $args );
}

/**
 * Coupe un titre libre en deux ou trois lignes équilibrées pour une enseigne.
 *
 * @param string $titre  Titre.
 * @param int    $lignes Nombre de lignes souhaité.
 * @return string
 */
function n360_couper_titre( $titre, $lignes = 2 ) {
	$titre = trim( wp_strip_all_tags( html_entity_decode( $titre, ENT_QUOTES, 'UTF-8' ) ) );
	$mots  = preg_split( '/\s+/u', $titre );
	$n     = count( $mots );
	$lignes = max( 1, min( $lignes, $n ) );
	if ( 1 === $lignes ) {
		return $titre;
	}
	$cible  = mb_strlen( $titre ) / $lignes;
	$sortie = array();
	$cours  = '';
	foreach ( $mots as $i => $mot ) {
		$essai   = '' === $cours ? $mot : $cours . ' ' . $mot;
		$restant = $n - $i;
		if ( '' !== $cours && count( $sortie ) < $lignes - 1 && ( mb_strlen( $essai ) - $cible ) > ( $cible - mb_strlen( $cours ) ) && $restant >= 1 ) {
			$sortie[] = $cours;
			$cours    = $mot;
		} else {
			$cours = $essai;
		}
	}
	$sortie[] = $cours;
	return implode( "\n", $sortie );
}

/**
 * Largeur d'un texte court en Manrope 700, en cadratins. Les lettres sont regroupées par largeur voisine.
 *
 * @param string $texte Texte.
 * @return float
 */
function n360_largeur_manrope( $texte ) {
	$groupes = array( '/[ijlIîï’.,\']/u' => 0.3, '/[frt1-]/u' => 0.42, '/[mMwW]/u' => 0.89, '/[CDGHNOQU]/u' => 0.73, '/ /' => 0.2 );
	$total   = 0;
	foreach ( preg_split( '//u', (string) $texte, -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
		$l = 0.6;
		foreach ( $groupes as $motif => $largeur ) {
			if ( preg_match( $motif, $c ) ) {
				$l = $largeur;
				break;
			}
		}
		$total += $l;
	}
	return $total;
}

/**
 * Durée lisible, par exemple « 46 s » ou « 1 min 12 s ».
 *
 * @param int $secondes Durée.
 * @return string
 */
function n360_duree( $secondes ) {
	$secondes = (int) $secondes;
	if ( $secondes < 60 ) {
		return $secondes . ' s';
	}
	return floor( $secondes / 60 ) . ' min' . ( $secondes % 60 ? ' ' . ( $secondes % 60 ) . ' s' : '' );
}

/**
 * Livrables illustrés d'une réalisation, avec leur légende et leur forme.
 *
 * @param int $id Réalisation.
 * @return array[] id, legende, forme (large ou haut).
 */
function n360_livrables( $id ) {
	$l = array();
	foreach ( n360_lignes( n360_champ( $id, 'livrables' ) ) as $ligne ) {
		$m     = array_map( 'trim', explode( '|', $ligne, 2 ) );
		$image = absint( $m[0] );
		$infos = $image ? wp_get_attachment_metadata( $image ) : null;
		if ( ! $image || ! wp_attachment_is_image( $image ) ) {
			continue;
		}
		$l[] = array(
			'id'      => $image,
			'legende' => isset( $m[1] ) ? $m[1] : '',
			'forme'   => ! empty( $infos['width'] ) && ! empty( $infos['height'] ) && $infos['width'] >= 1.1 * $infos['height'] ? 'large' : 'haut',
		);
	}
	return $l;
}

/**
 * Résultats d'une réalisation. Sans période ni source, un résultat reste dans l'administration.
 *
 * @param int $id Réalisation.
 * @return array[] chiffre, mesure, période, source.
 */
function n360_resultats( $id ) {
	$l = array();
	foreach ( n360_lignes( n360_champ( $id, 'resultats' ) ) as $ligne ) {
		$m = array_map( 'trim', explode( '|', $ligne ) );
		if ( count( $m ) >= 4 && '' !== $m[0] && '' !== $m[1] && '' !== $m[2] && '' !== $m[3] ) {
			$l[] = array_slice( $m, 0, 4 );
		}
	}
	return $l;
}

/**
 * Vrai quand la page est affichée dans l'éditeur Elementor.
 *
 * @return bool
 */
function n360_dans_editeur() {
	return class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
}
