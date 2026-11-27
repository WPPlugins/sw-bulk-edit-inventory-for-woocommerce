<?php
/**
 * Plugin Name: SW Bulk Edit Inventory for WooCommerce
 * Description: Lightweight, spreadsheet-like bulk editor for WooCommerce stock (Qty/Price/SKU). HPOS compatible. Multi-language ready.
 * Version: 1.0.9
 * Author: SpaceWorks - ariafirm Corp.
 * Author URI: https://space-works.net/
 * License: GPLv2 or later
 * Text Domain: sw-bulk-edit-inventory-for-woocommerce
 * Requires at least: 5.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 5.0
 * WC tested up to: 11.3
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'SW_BEI_VERSION', '1.0.9' );
define( 'SW_BEI_SLUG', 'sw-bulk-edit-inventory-for-woocommerce' );
define( 'SW_BEI_PATH', plugin_dir_path( __FILE__ ) );
define( 'SW_BEI_URL', plugin_dir_url( __FILE__ ) );

add_action( 'before_woocommerce_init', function() {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
});

require_once SW_BEI_PATH . 'includes/class-sw-bei-admin.php';

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=product&page=sw-bei' ) ) . '">' . esc_html__( 'Open editor', 'sw-bulk-edit-inventory-for-woocommerce' ) . '</a>' );
    return $links;
} );

/**
 * Build the "Report a bug" URL for space-works.net.
 * Data is passed in the URL fragment (#...) so it is not sent to the server log or analytics.
 * No license keys, e-mail addresses or full error messages are included.
 */
function sw_bei_report_url( $error_code = '' ) {
    $args = array(
        'plugin'  => SW_BEI_SLUG,
        'version' => SW_BEI_VERSION,
        'wp'      => get_bloginfo( 'version' ),
        'php'     => PHP_VERSION,
        'site'    => home_url( '/' ),
    );
    $error_code = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $error_code );
    if ( '' !== $error_code ) {
        $args['error_code'] = substr( $error_code, 0, 32 );
    }
    $args = apply_filters( 'sw_bei_report_args', $args );
    $args = array_intersect_key( (array) $args, array_flip( array( 'plugin', 'version', 'wp', 'php', 'site', 'error_code' ) ) );
    return 'https://space-works.net/report-issues/#' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
}

/**
 * Support / Feedback page on space-works.net.
 */
function sw_bei_support_url() {
    return add_query_arg( 'plugin', SW_BEI_SLUG, 'https://space-works.net/support/' );
}

/**
 * SpaceWorks common footer (same rule for every SpaceWorks plugin):
 * shown only on this plugin's own admin screens, replacing the default footer text.
 */
add_filter( 'admin_footer_text', function ( $text ) {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || ! ( 'product_page_sw-bei' === $screen->id ) ) {
        return $text;
    }
    return sprintf(
        '<span class="sw-plugin-footer">%1$s <a href="%2$s" target="_blank" rel="noopener">SpaceWorks - ariafirm Corp.</a> | <a href="%3$s" target="_blank" rel="noopener">%4$s</a> | <a href="%9$s" target="_blank" rel="noopener">%10$s</a> | <a href="%5$s" target="_blank" rel="noopener">%6$s</a> | <a href="%7$s" target="_blank" rel="noopener">%8$s</a></span>',
        esc_html__( 'Developer:', 'sw-bulk-edit-inventory-for-woocommerce' ),
        esc_url( 'https://space-works.net/' ),
        esc_url( sw_bei_report_url() ),
        esc_html__( 'Report a bug', 'sw-bulk-edit-inventory-for-woocommerce' ),
        esc_url( 'https://paypal.me/spaceworksnet' ),
        esc_html__( 'Donate via PayPal', 'sw-bulk-edit-inventory-for-woocommerce' ),
        esc_url( 'https://buymeacoffee.com/spaceworks' ),
        esc_html__( 'Buy Me a Coffee', 'sw-bulk-edit-inventory-for-woocommerce' ),
        esc_url( sw_bei_support_url() ),
        esc_html__( 'Support / Feedback', 'sw-bulk-edit-inventory-for-woocommerce' )
    );
}, 999 );

/**
 * Plugin row meta (Plugins screen): Report a bug / Support / Feedback / Donate via PayPal.
 */
add_filter( 'plugin_row_meta', function ( $links, $file ) {
    if ( plugin_basename( __FILE__ ) !== $file ) {
        return $links;
    }
    $links[] = '<a href="' . esc_url( sw_bei_report_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Report a bug', 'sw-bulk-edit-inventory-for-woocommerce' ) . '</a>';
    $links[] = '<a href="' . esc_url( sw_bei_support_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Support / Feedback', 'sw-bulk-edit-inventory-for-woocommerce' ) . '</a>';
    $links[] = '<a href="' . esc_url( 'https://paypal.me/spaceworksnet' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Donate via PayPal', 'sw-bulk-edit-inventory-for-woocommerce' ) . '</a>';
    return $links;
}, 10, 2 );
