<?php

/*
 * Plugin Name: Shipmondo for WooCommerce
 * Plugin URI: https://help.shipmondo.com/en/articles/2032087-woocommerce-shipping-module-setup
 * Description: Shipping for WooCommerce. Choose from over 50 carriers, such as Bring, DHL, GLS, and PostNord.
 * Version: 1.0.8
 * Text Domain: shipmondo-for-woocommerce
 * Domain Path: /languages
 * Author: Shipmondo
 * Author URI: https://shipmondo.com
 * Requires at least: 6.4
 * Tested up to: 7.1
 * Requires PHP: 7.3
 * WC requires at least: 8.0
 * WC tested up to: 11.0
 * License: GPLv2
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) {
    exit();
}

define('SHIPMONDO_PLUGIN_FILE', __FILE__);
define('SHIPMONDO_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('SHIPMONDO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SHIPMONDO_PLUGIN_URL', plugin_dir_url(__FILE__));

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

new Shipmondo\Tools\Boot(__DIR__ . '/app', 'Shipmondo');

// Declare compatibility with WooCommerce Custom Order Tables (HPOS)
add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

if (shipmondo_is_woocommerce_plugin_active()) {
    require_once __DIR__ . '/lib/class.plugin-init.php';

    ShipmondoShipping\PluginInit::registerPlugin(__FILE__);
}

function shipmondo_is_woocommerce_plugin_active(): bool
{
    if (!function_exists('is_plugin_active_for_network')) {
        require_once ABSPATH . '/wp-admin/includes/plugin.php';
    }

    return (
        class_exists('WooCommerce')
        // NOTE: ignored since it is a false positive
        // phpcs:ignore: WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        || in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))
        || is_plugin_active('woocommerce/woocommerce.php')
        || is_plugin_active_for_network('woocommerce/woocommerce.php')
        || is_plugin_active('__woocommerce/woocommerce.php')
        || is_plugin_active_for_network('__woocommerce/woocommerce.php')
    );
}
