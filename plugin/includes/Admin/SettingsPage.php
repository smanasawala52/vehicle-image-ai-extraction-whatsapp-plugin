<?php
namespace PAD\Admin;

class SettingsPage
{
    public function register(): void
    {
        add_action('admin_menu', function () {
            add_menu_page(
                'PAD Vehicle AI',
                'PAD Vehicle AI',
                'pad_manage_settings',
                'pad-settings',
                [$this, 'render_settings'],
                'dashicons-car',
                65
            );
        });

        add_action('admin_init', function () {
            register_setting('pad_settings', 'pad_openai_api_key');
            register_setting('pad_settings', 'pad_openai_model', ['default' => 'gpt-5']);
            register_setting('pad_settings', 'pad_vision_enabled', ['default' => 1]);
            register_setting('pad_settings', 'pad_daily_token_cap', ['default' => 500000]);

            register_setting('pad_settings', 'pad_whatsapp_webhook_secret');
            register_setting('pad_settings', 'pad_whatsapp_access_token');

            register_setting('pad_settings', 'pad_sgi_api_url');
            register_setting('pad_settings', 'pad_sgi_api_key');
        });
    }

    public function render_settings(): void
    {
        if (!current_user_can('pad_manage_settings')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'prairieautodeal-vehicle-ai'));
        }
        ?>
        <div class="wrap">
            <h1>PrairieAutoDeal Vehicle AI Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields('pad_settings'); ?>
                <h2>OpenAI</h2>
                <table class="form-table">
                    <tr><th>API Key</th><td><input type="password" name="pad_openai_api_key" value="<?php echo esc_attr(get_option('pad_openai_api_key')); ?>" size="50" /></td></tr>
                    <tr><th>Default Model</th><td><input type="text" name="pad_openai_model" value="<?php echo esc_attr(get_option('pad_openai_model', 'gpt-5')); ?>" /></td></tr>
                    <tr><th>Vision Enabled</th><td><input type="checkbox" name="pad_vision_enabled" value="1" <?php checked(1, (int) get_option('pad_vision_enabled', 1)); ?> /></td></tr>
                    <tr><th>Daily Token Cap</th><td><input type="number" name="pad_daily_token_cap" value="<?php echo esc_attr((int) get_option('pad_daily_token_cap', 500000)); ?>" /></td></tr>
                </table>
                <h2>WhatsApp</h2>
                <table class="form-table">
                    <tr><th>Webhook Secret</th><td><input type="password" name="pad_whatsapp_webhook_secret" value="<?php echo esc_attr(get_option('pad_whatsapp_webhook_secret')); ?>" /></td></tr>
                    <tr><th>Access Token</th><td><input type="password" name="pad_whatsapp_access_token" value="<?php echo esc_attr(get_option('pad_whatsapp_access_token')); ?>" size="60" /></td></tr>
                </table>
                <h2>SGI</h2>
                <table class="form-table">
                    <tr><th>API URL</th><td><input type="text" name="pad_sgi_api_url" value="<?php echo esc_attr(get_option('pad_sgi_api_url')); ?>" size="60" /></td></tr>
                    <tr><th>API Key</th><td><input type="password" name="pad_sgi_api_key" value="<?php echo esc_attr(get_option('pad_sgi_api_key')); ?>" size="60" /></td></tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
