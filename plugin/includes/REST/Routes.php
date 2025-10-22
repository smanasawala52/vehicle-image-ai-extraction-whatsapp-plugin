<?php
namespace PAD\REST;

use WP_REST_Request;
use WP_REST_Response;
use PAD\Utils\Logger;

class Routes
{
    public function register(): void
    {
        add_action('rest_api_init', function () {
            register_rest_route('pad/v1', '/upload', [
                'methods' => 'POST',
                'callback' => [$this, 'upload'],
                'permission_callback' => function () { return current_user_can('pad_upload_images'); }
            ]);

            register_rest_route('pad/v1', '/reprocess/(?P<id>\\d+)', [
                'methods' => 'POST',
                'callback' => [$this, 'reprocess'],
                'permission_callback' => function() { return current_user_can('pad_edit_own') || current_user_can('pad_edit_all'); }
            ]);

            register_rest_route('pad/v1', '/listings', [
                'methods' => 'GET',
                'callback' => [$this, 'listings'],
                'permission_callback' => function() { return current_user_can('pad_view_own') || current_user_can('pad_view_all'); }
            ]);

            register_rest_route('pad/v1', '/listings/(?P<id>\\d+)', [
                'methods' => 'GET',
                'callback' => [$this, 'listing_detail'],
                'permission_callback' => function() { return current_user_can('pad_view_own') || current_user_can('pad_view_all'); }
            ]);

            register_rest_route('pad/v1', '/validate-vin', [
                'methods' => 'POST',
                'callback' => [$this, 'validate_vin'],
                'permission_callback' => function() { return current_user_can('pad_manage_settings') || current_user_can('pad_edit_all'); }
            ]);

            register_rest_route('whatsapp-webhook/v1', '/receive', [
                'methods' => 'POST',
                'callback' => [$this, 'whatsapp_receive'],
                'permission_callback' => '__return_true'
            ]);
        });
    }

    public function upload(WP_REST_Request $request): WP_REST_Response
    {
        $user_id = get_current_user_id();
        $title = 'Vehicle Upload ' . current_time('mysql');
        $post_id = wp_insert_post([
            'post_type' => 'vehicle_listing',
            'post_status' => 'draft',
            'post_title' => $title,
            'post_author' => $user_id,
        ], true);
        if (is_wp_error($post_id)) {
            return new WP_REST_Response(['error' => $post_id->get_error_message()], 500);
        }
        update_post_meta($post_id, '_ai_status', 'pending');
        update_post_meta($post_id, '_created_by', $user_id);

        $attachment_ids = [];
        if (!empty($_FILES['images'])) {
            $files = $_FILES['images'];
            if (!is_array($files['name'])) {
                $files = [
                    'name' => [$files['name']],
                    'type' => [$files['type']],
                    'tmp_name' => [$files['tmp_name']],
                    'error' => [$files['error']],
                    'size' => [$files['size']],
                ];
            }
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            foreach ($files['name'] as $i => $name) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                    continue;
                }
                $file_array = [
                    'name' => sanitize_file_name($files['name'][$i]),
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => 0,
                    'size' => (int) $files['size'][$i],
                ];
                $attach_id = media_handle_sideload($file_array, $post_id);
                if (!is_wp_error($attach_id)) {
                    add_post_meta($post_id, '_images', $attach_id); // final storage as JSON later
                    $attachment_ids[] = $attach_id;
                }
            }
        }

        Logger::log('upload_request', ['post_id' => $post_id, 'attachments' => $attachment_ids], 200, $post_id, $user_id);
        \PAD\Utils\AI::enqueue_ai_job($post_id, $attachment_ids, null);
        return new WP_REST_Response(['success' => true, 'post_id' => $post_id, 'session_id' => null], 200);
    }

    public function reprocess(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int) $request['id'];
        Logger::log('reprocess_request', ['post_id' => $id]);
        return new WP_REST_Response(['enqueued' => true], 200);
    }

    public function listings(WP_REST_Request $request): WP_REST_Response
    {
        $query = new \WP_Query([
            'post_type' => 'vehicle_listing',
            'post_status' => ['draft', 'pending', 'private', 'publish'],
            'posts_per_page' => 20
        ]);
        $items = [];
        foreach ($query->posts as $post) {
            $items[] = [
                'id' => $post->ID,
                'title' => get_the_title($post),
                'ai_status' => get_post_meta($post->ID, '_ai_status', true),
                'vin_status' => get_post_meta($post->ID, '_vin_status', true),
            ];
        }
        return new WP_REST_Response(['items' => $items], 200);
    }

    public function listing_detail(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int) $request['id'];
        $post = get_post($id);
        if (!$post || $post->post_type !== 'vehicle_listing') {
            return new WP_REST_Response(['error' => 'not_found'], 404);
        }
        $meta = get_post_meta($id);
        return new WP_REST_Response(['id' => $id, 'title' => get_the_title($post), 'meta' => $meta], 200);
    }

    public function validate_vin(WP_REST_Request $request): WP_REST_Response
    {
        $vin = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $request->get_param('vin')));
        $valid = \PAD\Utils\VIN::isValidVin($vin);
        return new WP_REST_Response(['vin' => $vin, 'valid' => $valid], 200);
    }

    public function whatsapp_receive(WP_REST_Request $request): WP_REST_Response
    {
        $sig = $request->get_header('x-hub-signature-256');
        $body = $request->get_body();
        $secret = get_option('pad_whatsapp_webhook_secret');
        if ($sig && $secret) {
            $expected = 'sha256=' . hash_hmac('sha256', $body, $secret);
            if (!hash_equals($expected, $sig)) {
                return new WP_REST_Response(['error' => 'invalid_signature'], 401);
            }
        }
        $payload = json_decode($body, true);
        Logger::log('whatsapp_inbound', ['payload' => $payload]);
        $session_id = \PAD\REST\WhatsAppSession::group_incoming($payload ?? []);
        // TODO: enqueue whatsapp processing job
        return new WP_REST_Response(['received' => true], 200);
    }
}
