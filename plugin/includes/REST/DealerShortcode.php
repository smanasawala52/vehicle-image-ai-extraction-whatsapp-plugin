<?php
namespace PAD\REST;

class DealerShortcode
{
    public function register(): void
    {
        add_shortcode('pad_dealer_upload', [$this, 'render']);
        add_action('wp_enqueue_scripts', function(){
            // Enqueue minimal styles/scripts as needed
        });
    }

    public function render(array $atts = [], string $content = ''): string
    {
        if (!is_user_logged_in() || !current_user_can('pad_upload_images')) {
            return '<p>You must be logged in as a dealer to upload.</p>';
        }
        $nonce = wp_create_nonce('pad_upload');
        $html = '<form id="pad-upload-form" method="post" enctype="multipart/form-data">';
        $html .= '<input type="hidden" name="_wpnonce" value="' . esc_attr($nonce) . '" />';
        $html .= '<input type="file" name="images[]" multiple accept="image/*" />';
        $html .= '<button type="submit">Upload</button>';
        $html .= '</form>';
        $html .= '<script>document.getElementById("pad-upload-form").addEventListener("submit", async function(e){e.preventDefault();const fd=new FormData(this);const r=await fetch("' . esc_url(rest_url('pad/v1/upload')) . '",{method:"POST",credentials:"include",body:fd});const j=await r.json();alert(JSON.stringify(j));});</script>';
        return $html;
    }
}
