<?php

namespace ShipmondoShipping\Plugin\Controllers;

if (!defined('ABSPATH')) {
    exit();
}

use ShipmondoShipping\Plugin\Plugin;

class MigrationsController
{
    private $backup_id;

    public function __construct()
    {
        \add_action('init', [$this, 'maybeMigrate']);
    }

    /**
     * Migrate if migration version is less than the one in WordPress options.
     */
    public function maybeMigrate(): void
    {
        if (
            is_Admin()
            && version_compare(Plugin::getVersion(), get_option('shipmondo_migration_version', '0.0.0'), '>')
        ) {
            $this->migrate(get_option('shipmondo_migration_version', '0.0.0'));
        }
    }

    private function migrate($since_version): void
    {
        // if nothing to migrate set version to current version to avoid call to this function
        update_option('shipmondo_migration_version', Plugin::getVersion(), true);
    }
}
