<?php
namespace PAD;

use PAD\Admin\SettingsPage;
use PAD\CPT\VehicleListing;
use PAD\Utils\Logger;
use PAD\Utils\Roles;
use PAD\REST\Routes;
use PAD\REST\DealerShortcode;

class Plugin
{
    private static ?Plugin $instance = null;

    public static function instance(): Plugin
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init(): void
    {
        // Register components
        (new VehicleListing())->register();
        (new Routes())->register();
        (new SettingsPage())->register();
        (new DealerShortcode())->register();
        Roles::register_caps();

        add_action('init', function () {
            // placeholder for future hooks
        });
    }

    public static function activate(): void
    {
        // Create DB tables, roles
        Roles::create_roles();
        Logger::maybe_install_table();
        // Flush rewrite for REST routes if needed
        if (function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules();
        }
    }

    public static function deactivate(): void
    {
        if (function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules();
        }
    }
}
