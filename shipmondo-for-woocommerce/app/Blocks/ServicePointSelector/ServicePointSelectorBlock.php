<?php

namespace Shipmondo\Blocks\ServicePointSelector;

use ShipmondoShipping\Plugin\Controllers\SettingsController;
use ShipmondoShipping\Plugin\Plugin;

class ServicePointSelectorBlock implements \Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface
{
    public function get_name(): string
    {
        return 'shipmondo-service-point-selector';
    }

    public function initialize(): void
    {
        $this->registerFrontendScripts();
        $this->registerEditorScripts();

        $this->registerStyles();
    }

    public function registerFrontendScripts(): void
    {
        $scriptAssetsPath = SHIPMONDO_PLUGIN_DIR . 'public/build/blocks/service-point-selector/view.asset.php';

        $scriptAssets = file_exists($scriptAssetsPath)
            ? require $scriptAssetsPath
            : ['dependencies' => [], 'version' => Plugin::getVersion()];

        $handle = 'shipmondo-service-point-selector-block-view';

        wp_register_script(
            $handle,
            plugins_url('public/build/blocks/service-point-selector/view.js', SHIPMONDO_PLUGIN_FILE),
            $scriptAssets['dependencies'],
            $scriptAssets['version'],
            true
        );

        wp_set_script_translations($handle, 'shipmondo-for-woocommerce');
    }

    public function registerEditorScripts(): void
    {
        $scriptAssetsPath = SHIPMONDO_PLUGIN_DIR . 'public/build/blocks/service-point-selector/edit.asset.php';

        $scriptAssets = file_exists($scriptAssetsPath)
            ? require $scriptAssetsPath
            : ['dependencies' => [], 'version' => Plugin::getVersion()];

        $handle = 'shipmondo-service-point-selector-block-edit';

        wp_register_script(
            $handle,
            plugins_url('public/build/blocks/service-point-selector/edit.js', SHIPMONDO_PLUGIN_FILE),
            $scriptAssets['dependencies'],
            $scriptAssets['version'],
            true
        );

        wp_set_script_translations($handle, 'shipmondo-for-woocommerce');
    }

    public function registerStyles(): void
    {
        $styleAssetsPath = SHIPMONDO_PLUGIN_DIR . 'public/build/blocks/service-point-selector/view.asset.php';

        $styleAssets = file_exists($styleAssetsPath) ? require $styleAssetsPath : ['version' => Plugin::getVersion()];

        wp_enqueue_style(
            'shipmondo-service-point-selector-block-style',
            plugins_url('public/build/blocks/service-point-selector/style-view.css', SHIPMONDO_PLUGIN_FILE),
            [],
            $styleAssets['version']
        );
    }

    public function get_script_handles(): array
    {
        return ['shipmondo-service-point-selector-block-view'];
    }

    public function get_editor_script_handles(): array
    {
        return ['shipmondo-service-point-selector-block-edit'];
    }

    public function get_script_data(): array
    {
        return [
            'selector_type' => SettingsController::getSelectionType(),
            'maps_settings' => [
                'maps_icon' => plugins_url('images/picker_default.png', SHIPMONDO_PLUGIN_FILE),
                'maps_icon_selected' => plugins_url('images/picker_green.png', SHIPMONDO_PLUGIN_FILE),
                'google_maps_api_key' => SettingsController::getGoogleMapsAPIKey(),
                'store_country' => wc_get_base_location()['country']
            ]
        ];
    }
}
