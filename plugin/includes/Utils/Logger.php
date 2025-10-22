<?php
namespace PAD\Utils;

class Logger
{
    const TABLE = 'wp_pad_ai_logs';

    public static function table_name(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'pad_ai_logs';
    }

    public static function maybe_install_table(): void
    {
        global $wpdb;
        $table = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE IF NOT EXISTS `$table` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `post_id` BIGINT UNSIGNED NULL,
            `event_type` VARCHAR(64) NOT NULL,
            `payload` LONGTEXT NULL,
            `status_code` INT NULL,
            `created_at` DATETIME NOT NULL,
            `user_id` BIGINT UNSIGNED NULL,
            `external_request_id` TEXT NULL,
            PRIMARY KEY (`id`),
            KEY `post_id` (`post_id`),
            KEY `event_type` (`event_type`),
            KEY `created_at` (`created_at`)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public static function log(string $event_type, array $payload = [], ?int $status_code = null, ?int $post_id = null, ?int $user_id = null, ?string $external_request_id = null): void
    {
        global $wpdb;
        $wpdb->insert(self::table_name(), [
            'post_id' => $post_id,
            'event_type' => sanitize_text_field($event_type),
            'payload' => wp_json_encode($payload),
            'status_code' => $status_code,
            'created_at' => current_time('mysql'),
            'user_id' => $user_id,
            'external_request_id' => $external_request_id,
        ]);
    }
}
