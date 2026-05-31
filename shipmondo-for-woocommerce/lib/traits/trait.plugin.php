<?php

namespace ShipmondoShipping\Lib\Traits;

trait plugin
{
    public function __construct($namespace, $plugin_file)
    {
        $this->setInfo('plugin', $this);
        $this->setInfo('plugin_file', $plugin_file);

        parent::__construct($namespace, \plugin_dir_path($plugin_file));
    }

    protected function getAdminClassName()
    {
        return $this->getInfo('namespace', '') . '\Plugin\PluginAdmin';
    }

    /**
     * Reads plugin data from the plugin file
     */
    protected function readProjectData()
    {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';

        return \get_plugin_data($this->getInfo('plugin_file'), false, false);
    }

    protected function register_classes(): void
    {
        $this->initClassLoader('lib');
        $this->initClassLoader('plugin');
    }
}
