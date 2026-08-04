<?php

namespace ShipmondoShipping\Plugin\Controllers;

if (!defined('ABSPATH')) {
    exit();
}

use ShipmondoShipping\Plugin\Plugin;

class SettingsController
{
    public function __construct()
    {
        \add_action('admin_notices', [static::class, 'check_if_legacy_shipmondo_plugin_is_active']);

        \add_action('admin_notices', [static::class, 'invalid_frontend_key_notice']);
        \add_action('admin_notices', [static::class, 'invalid_google_maps_api_key_notice']);

        \add_action('admin_menu', [static::class, 'add_admin_menu_page']);
        \add_action('admin_init', [static::class, 'init_settings']);
    }

    public static function getFrontendKey(): ?string
    {
        $options = get_option('shipmondo_settings');

        if (is_array($options) && isset($options['shipmondo_text_field_0'])) {
            $key = $options['shipmondo_text_field_0'];

            if (is_string($key)) {
                return $key;
            }
        }

        return null;
    }

    public static function getGoogleMapsAPIKey(): ?string
    {
        $options = get_option('shipmondo_settings');

        if (is_array($options) && isset($options['shipmondo_google_api_key'])) {
            $key = $options['shipmondo_google_api_key'];

            if (is_string($key)) {
                return $key;
            }
        }

        return null;
    }

    public static function getSelectionType(): string
    {
        $options = get_option('shipmondo_settings');

        if (is_array($options) && isset($options['shipmondo_service_point_selection_type'])) {
            switch ($options['shipmondo_service_point_selection_type']) {
                case 'dropdown':
                    return 'dropdown';
                case 'modal':
                    return 'modal';
                default:
                    break;
            }
        }

        return 'modal';
    }

    public static function isFrontendKeyValid(?bool $with_api_call_check = true): bool
    {
        $key = static::getFrontendKey();

        if (!is_string($key) || strlen($key) < 2) {
            return false;
        }

        if ($with_api_call_check) {
            $shipping_agents = \Shipmondo\Services\ShipmondoApiService::fetch_carriers(null);

            if (is_wp_error($shipping_agents)) {
                return false;
            }

            if (wp_remote_retrieve_response_code($shipping_agents) >= 400) {
                return false;
            }
        }

        return true;
    }

    public static function isGoogleMapsAPIKeyValid(): bool
    {
        $key = static::getGoogleMapsAPIKey();

        return is_string($key) && strlen($key) > 5;
    }

    public static function invalid_frontend_key_notice(): void
    {
        if (!static::isFrontendKeyValid()) {
            Plugin::getTemplate('admin/invalid-shipping-module-key-notice');
        }
    }

    public static function invalid_google_maps_api_key_notice(): void
    {
        if (static::getSelectionType() === 'modal' && !static::isGoogleMapsAPIKeyValid()) {
            Plugin::getTemplate('admin/invalid-google-maps-key-notice');
        }
    }

    public static function add_admin_menu_page(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Shipmondo', 'shipmondo-for-woocommerce'),
            __('Shipmondo', 'shipmondo-for-woocommerce'),
            'manage_options',
            'shipmondo',
            [static::class, 'display_admin_menu_page']
        );
    }

    public static function display_admin_menu_page(): void
    {
        Plugin::getTemplate('settings.options-page', [
            'settings_section' => 'ShipmondoPluginPage'
        ]);
    }

    public static function sanitize_shipmondo_settings($value): array
    {
        $shipmondo_google_api_key = '';
        $shipmondo_service_point_selection_type = 'modal';
        $shipmondo_text_field_0 = '';

        if (is_array($value)) {
            if (isset($value['shipmondo_google_api_key'])) {
                $shipmondo_google_api_key = (string) $value['shipmondo_google_api_key'];
            }

            if (isset($value['shipmondo_service_point_selection_type'])) {
                $shipmondo_service_point_selection_type = (string) $value['shipmondo_service_point_selection_type'];
            }

            if (isset($value['shipmondo_text_field_0'])) {
                $shipmondo_text_field_0 = (string) $value['shipmondo_text_field_0'];
            }
        }

        return [
            'shipmondo_google_api_key' => $shipmondo_google_api_key,
            'shipmondo_service_point_selection_type' => $shipmondo_service_point_selection_type,
            'shipmondo_text_field_0' => $shipmondo_text_field_0
        ];
    }

    public static function init_settings(): void
    {
        register_setting('ShipmondoPluginPage', 'shipmondo_settings', [
            'sanitize_callback' => [
                static::class,
                'sanitize_shipmondo_settings'
            ]
        ]);

        add_settings_section(
            'shipmondo_pluginPage_section',
            __('Shipmondo Delivery Checkout settings', 'shipmondo-for-woocommerce'),
            [static::class, 'settings_section_callback'],
            'ShipmondoPluginPage'
        );

        add_settings_field(
            'shipmondo_text_field_0',
            __('Delivery Checkout key:', 'shipmondo-for-woocommerce'),
            [static::class, 'displayFrontendKeyField'],
            'ShipmondoPluginPage',
            'shipmondo_pluginPage_section'
        );

        add_settings_field(
            'shipmondo_google_api_key',
            __('Google Maps API key:', 'shipmondo-for-woocommerce'),
            [static::class, 'displayGoogleMapsAPIKeyField'],
            'ShipmondoPluginPage',
            'shipmondo_pluginPage_section'
        );

        add_settings_field(
            'shipmondo_service_point_selection_type',
            __('Show Service Points in:', 'shipmondo-for-woocommerce'),
            [static::class, 'displaySelectionTypeSelector'],
            'ShipmondoPluginPage',
            'shipmondo_pluginPage_section'
        );

        add_filter('admin_footer_text', [static::class, 'admin_footer_text'], 1);
    }

    public static function settings_section_callback(): void
    {
        Plugin::getTemplate('admin/settings-information');
    }

    public static function displayFrontendKeyField(): void
    {
        Plugin::getTemplate('settings.fields.text', [
            'name' => 'shipmondo_settings[shipmondo_text_field_0]',
            'value' => (string) static::getFrontendKey(),
            'error_message' => static::isFrontendKeyValid()
                ? ''
                : __('Could not connect to Shipmondo. Please check your key!', 'shipmondo-for-woocommerce')
        ]);
    }

    public static function displayGoogleMapsAPIKeyField(): void
    {
        Plugin::getTemplate('settings.fields.text', [
            'name' => 'shipmondo_settings[shipmondo_google_api_key]',
            'value' => (string) static::getGoogleMapsAPIKey(),
            'error_message' => ''
        ]);
    }

    public static function displaySelectionTypeSelector(): void
    {
        Plugin::getTemplate('settings.fields.select', [
            'name' => 'shipmondo_settings[shipmondo_service_point_selection_type]',
            'value' => static::getSelectionType(),
            'options' => [
                [
                    'title' => __('Modal', 'shipmondo-for-woocommerce'),
                    'value' => 'modal'
                ],
                [
                    'title' => __('Drop Down', 'shipmondo-for-woocommerce'),
                    'value' => 'dropdown'
                ]
            ]
        ]);
    }

    public static function own_agreement_only(): bool
    {
        return false;
    }

    public static function service_point_quantity(): int
    {
        return 10;
    }

    public static function check_if_legacy_shipmondo_plugin_is_active(): void
    {
        if (is_plugin_active('pakkelabels-for-woocommerce/pakkelabels.php')) {
            wp_admin_notice(
                '<strong>'
                . esc_html__('Shipmondo: ', 'shipmondo-for-woocommerce')
                . ' </strong>'
                . esc_html__(
                    'Two difference Shipmondo plugins are active. Please disable one of them before allowing orders.',
                    'shipmondo-for-woocommerce'
                ),
                ['type' => 'error', 'dismissible' => false]
            );
        }
    }

    public static function admin_footer_text($footer_text)
    {
        $current_screen = get_current_screen();

        if ($current_screen instanceof \WP_Screen === false) {
            return $footer_text;
        }

        if ($current_screen->id !== 'woocommerce_page_shipmondo') {
            return $footer_text;
        }

        return sprintf('<span id="footer-thankyou">%s</span>', sprintf(
            /* translators: 1: Shipmondo 2:: five star */
            __(
                '✨ Are you happy with %1$s and our support? Please leave us a %2$s review. Thanks in advance!',
                'shipmondo-for-woocommerce'
            ),
            sprintf('<strong>%s</strong>', esc_html__('Shipmondo', 'shipmondo-for-woocommerce')),
            sprintf(
                '<a href="%s" target="_blank">%s</a>',
                __(
                    'https://wordpress.org/support/plugin/shipmondo-for-woocommerce/reviews?rate=5#new-post',
                    'shipmondo-for-woocommerce'
                ),
                esc_html__('five star', 'shipmondo-for-woocommerce')
            )
        ));
    }
}
