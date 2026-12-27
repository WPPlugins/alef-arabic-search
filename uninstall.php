<?php
/**
 * Remove the plugin's only option.
 *
 * @package AlefArabicSearch
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'alefas_match_taa_marbuta' );
