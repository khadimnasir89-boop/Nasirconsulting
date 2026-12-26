<?php
/**
 * Plugin Name:       Nasir 360 Core
 * Plugin URI:        https://nasirconsulting.com
 * Description:       Le contenu et les outils du site Nasir Consulting : services, solutions, réalisations, films, références, équipe, widgets Elementor, référencement, redirections et formulaire de devis.
 * Version:           1.4.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Nasir Consulting SASU
 * Author URI:        https://nasirconsulting.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nasir-360
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

define( 'N360_VERSION', '1.4.0' );
define( 'N360_FICHIER', __FILE__ );
define( 'N360_CHEMIN', plugin_dir_path( __FILE__ ) );
define( 'N360_URL', plugin_dir_url( __FILE__ ) );

// Une page déjà prête part tout de suite, sans charger la suite.
require_once N360_CHEMIN . 'includes/class-n360-vitesse.php';
N360_Vitesse::servir();

require_once N360_CHEMIN . 'includes/fonctions.php';
require_once N360_CHEMIN . 'includes/class-n360-enseigne.php';
require_once N360_CHEMIN . 'includes/class-n360-types.php';
require_once N360_CHEMIN . 'includes/class-n360-reglages.php';
require_once N360_CHEMIN . 'includes/class-n360-tarifs.php';
require_once N360_CHEMIN . 'includes/class-n360-sections.php';
require_once N360_CHEMIN . 'includes/class-n360-medias.php';
require_once N360_CHEMIN . 'includes/class-n360-qr.php';
require_once N360_CHEMIN . 'includes/class-n360-contact.php';
require_once N360_CHEMIN . 'includes/class-n360-domaine.php';
require_once N360_CHEMIN . 'includes/class-n360-seo.php';
require_once N360_CHEMIN . 'includes/class-n360-schema.php';
require_once N360_CHEMIN . 'includes/class-n360-plan.php';
require_once N360_CHEMIN . 'includes/class-n360-redirections.php';
require_once N360_CHEMIN . 'includes/class-n360-elementor.php';
require_once N360_CHEMIN . 'includes/class-n360-repli.php';
require_once N360_CHEMIN . 'includes/class-n360-mesure.php';
require_once N360_CHEMIN . 'includes/class-n360-legerete.php';
require_once N360_CHEMIN . 'includes/class-n360-styles.php';

N360_Types::init();
N360_Reglages::init();
N360_Tarifs::init();
N360_Sections::init();
N360_Medias::init();
N360_Contact::init();
N360_Seo::init();
N360_Schema::init();
N360_Plan::init();
N360_Redirections::init();
N360_Elementor::init();
N360_Repli::init();
N360_Domaine::init();
N360_Mesure::init();
N360_Legerete::init();
N360_Vitesse::init();

if ( is_admin() || wp_doing_cron() ) {
	require_once N360_CHEMIN . 'includes/class-n360-films.php';
	N360_Films::init();
}
if ( is_admin() ) {
	require_once N360_CHEMIN . 'includes/class-n360-champs.php';
	require_once N360_CHEMIN . 'includes/class-n360-secours.php';
	require_once N360_CHEMIN . 'includes/class-n360-installateur.php';
	require_once N360_CHEMIN . 'includes/class-n360-retouches.php';
	require_once N360_CHEMIN . 'includes/class-n360-paquets.php';
	require_once N360_CHEMIN . 'includes/class-n360-controle.php';
	require_once N360_CHEMIN . 'includes/class-n360-lancement.php';
	require_once N360_CHEMIN . 'includes/class-n360-tarifs-page.php';
	N360_Champs::init();
	N360_Installateur::init();
	N360_Retouches::init();
	N360_Controle::init();
	N360_Paquets::init();
	N360_Lancement::init();
	N360_Tarifs_Page::init();
}

/**
 * À l'activation : types de contenu, table des redirections, puis réécriture des adresses.
 */
function n360_activer() {
	N360_Types::declarer();
	N360_Redirections::creer_table();
	N360_Plan::regles();
	update_option( 'n360_regles', '' );
	set_transient( 'n360_bienvenue', 1, 5 * MINUTE_IN_SECONDS );
}
register_activation_hook( __FILE__, 'n360_activer' );

/**
 * À la désactivation : les pages prêtes et les règles du serveur sont retirées, le contenu reste en base.
 */
function n360_desactiver() {
	N360_Vitesse::retirer();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'n360_desactiver' );
