<?php

namespace ShipmondoShipping;

if (!defined('ABSPATH')) {
    exit();
}

class PluginInit
{
    /**
     * @var bool
     */
    protected static $initialized = false;

    protected static $plugin_file = null;

    public static function registerPlugin($plugin_file): void
    {
        static::$plugin_file = $plugin_file;

        add_action('after_setup_theme', [static::class, 'init']);
    }

    public static function init()
    {
        if (static::$initialized) {
            return;
        }

        require_once __DIR__ . '/tools/class.autoloader.php';

        new Lib\Tools\Autoloader(__NAMESPACE__, plugin_dir_path(static::$plugin_file), 'plugin');

        $plugin_class = __NAMESPACE__ . '\Plugin\Plugin';

        new $plugin_class(__NAMESPACE__, static::$plugin_file);

        add_filter('plugin_row_meta', [static::class, 'plugin_row_meta'], 10, 2);
    }

    public static function plugin_row_meta($links, $file)
    {
        if (SHIPMONDO_PLUGIN_BASENAME !== $file) {
            return $links;
        }

        if (!is_array($links)) {
            return $links;
        }

        return array_merge($links, ['support' => self::support_url()]);
    }

    private static function support_url()
    {
        return (
            '<a href="'
            . esc_url(__('https://shipmondo.com/contact', 'shipmondo-for-woocommerce'))
            . '" aria-label="'
            . esc_attr__('Support', 'shipmondo-for-woocommerce')
            . '">'
            . esc_html__('Support', 'shipmondo-for-woocommerce')
            . '</a>'
        );
    }
}
