<?php
namespace PAD\CPT;

class VehicleListing
{
    public function register(): void
    {
        add_action('init', [$this, 'register_post_type']);
        add_action('init', [$this, 'register_meta']);
    }

    public function register_post_type(): void
    {
        $labels = [
            'name' => 'Vehicle Listings',
            'singular_name' => 'Vehicle Listing',
        ];
        $args = [
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'has_archive' => false,
            'supports' => ['title', 'author'],
            'capability_type' => 'vehicle_listing',
            'map_meta_cap' => true,
            'menu_icon' => 'dashicons-car',
        ];
        register_post_type('vehicle_listing', $args);
    }

    public function register_meta(): void
    {
        $meta_keys = [
            '_make' => 'string',
            '_model' => 'string',
            '_year' => 'integer',
            '_generation' => 'string',
            '_body_type' => 'string',
            '_color' => 'string',
            '_mileage' => 'integer',
            '_odometer_confidence' => 'number',
            '_vin' => 'string',
            '_vin_status' => 'string',
            '_vin_sgi_data' => 'string',
            '_transmission' => 'string',
            '_fuel_type' => 'string',
            '_price' => 'integer',
            '_price_suggestion' => 'integer',
            '_price_confidence' => 'number',
            '_features' => 'string',
            '_damage_flags' => 'string',
            '_ai_status' => 'string',
            '_ai_raw_response' => 'string',
            '_images' => 'string',
            '_image_hashes' => 'string',
            '_image_exifs' => 'string',
            '_whatsapp_session' => 'string',
            '_created_by' => 'integer',
            '_last_updated_by' => 'integer',
            '_public_preview_url' => 'string',
        ];

        foreach ($meta_keys as $key => $type) {
            register_post_meta('vehicle_listing', $key, [
                'type' => $type,
                'single' => true,
                'show_in_rest' => true,
                'auth_callback' => function() { return current_user_can('pad_view_own') || current_user_can('pad_view_all'); }
            ]);
        }
    }
}
