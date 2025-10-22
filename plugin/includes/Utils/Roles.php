<?php
namespace PAD\Utils;

class Roles
{
    public static function create_roles(): void
    {
        // pad_admin
        add_role('pad_admin', 'PAD Admin', [
            'read' => true,
            'manage_options' => true,
            'pad_manage_settings' => true,
            'pad_view_all' => true,
            'pad_edit_all' => true,
        ]);

        // pad_dealer
        add_role('pad_dealer', 'PAD Dealer', [
            'read' => true,
            'pad_upload_images' => true,
            'pad_edit_own' => true,
            'pad_view_own' => true,
        ]);

        // pad_data_entry
        add_role('pad_data_entry', 'PAD Data Entry', [
            'read' => true,
            'pad_upload_images' => true,
            'pad_edit_assigned' => true,
        ]);

        // pad_viewer
        add_role('pad_viewer', 'PAD Viewer', [
            'read' => true,
            'pad_view_own' => true,
        ]);

        self::register_caps();
    }

    public static function register_caps(): void
    {
        $roles = ['administrator', 'pad_admin'];
        foreach ($roles as $role_key) {
            $role = get_role($role_key);
            if (!$role) {
                continue;
            }
            $caps = [
                'pad_manage_settings', 'pad_view_all', 'pad_edit_all',
                'pad_upload_images', 'pad_edit_own', 'pad_view_own', 'pad_edit_assigned',
            ];
            foreach ($caps as $cap) {
                if (!$role->has_cap($cap)) {
                    $role->add_cap($cap);
                }
            }
        }
    }
}
