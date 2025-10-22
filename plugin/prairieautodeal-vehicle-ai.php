<?php
/**
 * Plugin Name: PrairieAutoDeal Vehicle AI
 * Description: Accepts multi-image vehicle submissions, runs AI pipeline, validates VIN, integrates WhatsApp, and stores vehicle listings.
 * Version: 0.1.0
 * Author: PrairieAutoDeal
 * Requires at least: 6.2
 * Requires PHP: 8.1
 * Text Domain: prairieautodeal-vehicle-ai
 */

if (!defined('ABSPATH')) {
    exit;
}

// PSR-4 like autoloader scoped to this plugin namespace
spl_autoload_register(function ($class) {
    $prefix = 'PAD\\';
    $base_dir = __DIR__ . '/includes/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return; // not our class
    }
    $relative_class = substr($class, $len);
    // Convert namespace separators to directory separators
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    $file = str_replace('//', '/', $file);
    if (file_exists($file)) {
        require $file;
    }
});

// Define constants
define('PAD_PLUGIN_FILE', __FILE__);
define('PAD_PLUGIN_DIR', plugin_dir_path(__FILE__));

if (function_exists('action_scheduler_init')) {
    action_scheduler_init(); // If Action Scheduler available (optional)
}

// Bootstrap
add_action('plugins_loaded', function() {
    // Initialize core components
    PAD\Plugin::instance()->init();
});

register_activation_hook(__FILE__, ['PAD\\Plugin', 'activate']);
register_deactivation_hook(__FILE__, ['PAD\\Plugin', 'deactivate']);
