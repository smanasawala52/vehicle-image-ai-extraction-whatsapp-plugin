<?php
namespace PAD\Utils;

class AI
{
    public static function enqueue_ai_job(int $post_id, array $attachment_ids, ?string $session_id = null): void
    {
        update_post_meta($post_id, '_ai_status', 'processing');
        $service_url = rtrim(get_option('pad_ai_service_url', ''), '/');
        if (!$service_url) {
            // No service configured; leave as pending
            update_post_meta($post_id, '_ai_status', 'pending');
            Logger::log('ai_enqueue_skipped', ['reason' => 'no_service_url'], null, $post_id, get_current_user_id());
            return;
        }

        $attachments = [];
        foreach ($attachment_ids as $aid) {
            $attachments[] = [
                'id' => (int) $aid,
                'url' => wp_get_attachment_url($aid),
                'role' => get_post_meta($aid, '_pad_role', true) ?: null,
            ];
        }

        $payload = [
            'post_id' => $post_id,
            'session_id' => $session_id,
            'attachments' => $attachments,
        ];

        $args = [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode($payload),
            'timeout' => 5,
        ];

        $response = wp_remote_post($service_url . '/process', $args);
        if (is_wp_error($response)) {
            Logger::log('ai_request_error', ['error' => $response->get_error_message()], null, $post_id, get_current_user_id());
            update_post_meta($post_id, '_ai_status', 'error');
            return;
        }
        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        Logger::log('ai_response', ['status' => $code, 'body' => $body], $code, $post_id, get_current_user_id());
        if ($code === 200 && is_array($body)) {
            update_post_meta($post_id, '_ai_raw_response', wp_json_encode($body));
            update_post_meta($post_id, '_ai_status', $body['status'] ?? 'completed');
            // Map common fields if provided
            $data = $body['data'] ?? [];
            if ($data) {
                self::map_fields($post_id, $data);
            }
        } else {
            update_post_meta($post_id, '_ai_status', 'error');
        }
    }

    private static function map_fields(int $post_id, array $data): void
    {
        $map = [
            '_make' => 'make',
            '_model' => 'model',
            '_year' => 'year',
            '_color' => 'color',
            '_mileage' => 'mileage',
            '_features' => 'features',
            '_damage_flags' => 'damage',
            '_price_suggestion' => 'price_suggestion',
        ];
        foreach ($map as $meta_key => $key) {
            if (array_key_exists($key, $data)) {
                $value = $data[$key];
                if (is_array($value)) {
                    $value = wp_json_encode($value);
                }
                update_post_meta($post_id, $meta_key, $value);
            }
        }
    }
}
