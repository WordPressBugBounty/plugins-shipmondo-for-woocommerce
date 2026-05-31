<?php

namespace ShipmondoShipping\Plugin\Controllers;

if (!defined('ABSPATH')) {
    exit();
}

class LegacyController
{
    public function __construct() {}

    public static function getWooCommerceVersion()
    {
        // If get_plugins() isn't available, require it
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        // Create the plugins folder and file variables
        $plugin_folder = get_plugins('/' . 'woocommerce');
        $plugin_file = 'woocommerce.php';

        // If the plugin version number is set, return it
        if (isset($plugin_folder[$plugin_file]['Version'])) {
            return $plugin_folder[$plugin_file]['Version'];
        }

        return null;
    }

    /**
     * Compare WooCommerce version
     *
     * @param $version
     * @param string $operator
     */
    public static function checkWooCommerceVersion($version, $operator = '>=')
    {
        return version_compare(static::getWooCommerceVersion(), $version, $operator);
    }

    public static function get_php_version(): ?string
    {
        if (function_exists('phpversion')) {
            $v = phpversion();

            if (is_string($v)) {
                return $v;
            }
        }

        return null;
    }
}
