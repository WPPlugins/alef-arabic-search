<?php
/**
 * Plugin Name:       Alef Arabic Search
 * Description:       Makes WordPress and WooCommerce search find Arabic words however they are typed: with or without hamza, taa marbuta or harakat.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Hossam Omran
 * Author URI:        https://hossamomran.dev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       alef-arabic-search
 * Domain Path:       /languages
 *
 * @package AlefArabicSearch
 */

defined( 'ABSPATH' ) || exit;

define( 'ALEFAS_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-alefas-pattern.php';
require_once __DIR__ . '/includes/class-alefas-search.php';

ALEFAS_Search::init();

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-alefas-settings.php';
	ALEFAS_Settings::init();
}
