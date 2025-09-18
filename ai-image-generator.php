<?php
/*
Plugin Name: AI Image Generator
Description: تولید تصویر اتوماتیک برای پست‌ها و محصولات ووکامرس با AI (گوتنبرگ و کلاسیک)
Version: 1.3
Author: ghazalllagoush@gmail.com
*/

if (!defined('ABSPATH')) exit;

$default_api_key = "DEFAULT_OPENAI_KEY"; 
$api_key = get_option('ai_image_api_key', $default_api_key);

/*======================
تنظیمات پلاگین
======================*/
add_action('admin_menu', function() {
    add_options_page(
        'AI Image Generator Settings',
        'AI Image Generator',
        'manage_options',
        'ai-image-generator',
        'ai_image_settings_page'
    );
});

function ai_image_settings_page() {
    if(isset($_POST['ai_image_api_key'])){
        update_option('ai_image_api_key', sanitize_text_field($_POST['ai_image_api_key']));
        echo '<div class="updated"><p>API Key ذخیره شد!</p></div>';
    }
    $key = get_option('ai_image_api_key', '');
    ?>
    <div class="wrap">
        <h1>تنظیمات AI Image Generator</h1>
        <form method="post">
            <label>OpenAI API Key:</label><br>
            <input type="text" name="ai_image_api_key" value="<?php echo esc_attr($key); ?>" style="width:400px;" />
            <br><br>
            <input type="submit" class="button button-primary" value="ذخیره">
        </form>
    </div>
    <?php
}

/*======================
تولید تصویر با OpenAI
======================*/
function ai_generate_image($prompt, $style = "Realistic", $count = 1) {
    $api_key = get_option('ai_image_api_key', "YOUR_DEFAULT_OPENAI_KEY");
    $images = [];

    for ($i = 0; $i < $count; $i++) {
        $full_prompt = $prompt . " in " . $style . " style";
        $response = wp_remote_post("https://api.openai.com/v1/images/generations", [
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ],
            'body' => json_encode([
                "model" => "image-alpha-001",
                "prompt" => $full_prompt,
                "size" => "512x512"
            ]),
        ]);

        if (is_wp_error($response)) continue;
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!isset($body['data'][0]['url'])) continue;

        $image_url = $body['data'][0]['url'];
        $image_data = file_get_contents($image_url);
        $filename = sanitize_file_name($prompt . '-' . $style . '-' . time() . "-$i") . '.png';
        $upload = wp_upload_bits($filename, null, $image_data);
        if ($upload['error']) continue;

        $wp_filetype = wp_check_filetype($filename, null);
        $attachment = [
            'post_mime_type' => $wp_filetype['type'],
            'post_title'     => sanitize_file_name($filename),
            'post_content'   => '',
            'post_status'    => 'inherit'
        ];
        $attach_id = wp_insert_attachment($attachment, $upload['file']);
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
        wp_update_attachment_metadata($attach_id, $attach_data);

        $images[] = $upload['url'];
    }
    return $images;
}

/*======================
شورتکد
======================*/
add_shortcode('ai_image_generator', function($atts){
    $atts = shortcode_atts([
        'prompt' => 'Beautiful landscape',
        'style'  => 'Realistic',
        'count'  => 1,
    ], $atts, 'ai_image_generator');

    $images = ai_generate_image($atts['prompt'], $atts['style'], intval($atts['count']));
    if(empty($images)) return 'خطا در تولید تصویر.';

    $html = '';
    foreach($images as $img){
        $html .= '<img src="'.esc_url($img).'" style="max-width:100%; margin-bottom:10px;" />';
    }
    return $html;
});

/*======================
Gutenberg Block
======================*/
add_action('init', function() {
    if(function_exists('register_block_type')){
        wp_register_script(
            'ai-image-block',
            plugins_url('block.js', __FILE__),
            ['wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n', 'wp-data'],
            filemtime(plugin_dir_path(__FILE__) . 'block.js')
        );

        register_block_type('ai/image-generator', [
            'editor_script' => 'ai-image-block'
        ]);
    }
});

/*======================
AJAX
======================*/
add_action('wp_ajax_ai_generate_block_images', function() {
    check_ajax_referer('ai_image_nonce');
    $prompt = sanitize_text_field($_POST['prompt']);
    $style  = sanitize_text_field($_POST['style']);
    $count  = intval($_POST['count']);
    $images = ai_generate_image($prompt, $style, $count);
    wp_send_json($images);
});

// Featured Image و Gallery
add_action('wp_ajax_ai_set_product_thumbnail', function() {
    check_ajax_referer('ai_image_nonce');
    $post_id = intval($_POST['post_id']);
    $image_url = esc_url_raw($_POST['image_url']);
    if(!$post_id || !$image_url) wp_send_json_error();
    $image_data = file_get_contents($image_url);
    $filename = basename($image_url);
    $upload = wp_upload_bits($filename, null, $image_data);
    if($upload['error']) wp_send_json_error();
    $wp_filetype = wp_check_filetype($filename, null);
    $attach_id = wp_insert_attachment([
        'post_mime_type'=>$wp_filetype['type'],
        'post_title'=>sanitize_file_name($filename),
        'post_content'=>'',
        'post_status'=>'inherit'
    ], $upload['file']);
    require_once(ABSPATH.'wp-admin/includes/image.php');
    wp_update_attachment_metadata($attach_id, wp_generate_attachment_metadata($attach_id,$upload['file']));
    set_post_thumbnail($post_id,$attach_id);
    wp_send_json_success();
});

add_action('wp_ajax_ai_add_product_gallery', function() {
    check_ajax_referer('ai_image_nonce');
    $post_id = intval($_POST['post_id']);
    $image_url = esc_url_raw($_POST['image_url']);
    if(!$post_id || !$image_url) wp_send_json_error();
    $image_data = file_get_contents($image_url);
    $filename = basename($image_url);
    $upload = wp_upload_bits($filename, null, $image_data);
    if($upload['error']) wp_send_json_error();
    $wp_filetype = wp_check_filetype($filename, null);
    $attach_id = wp_insert_attachment([
        'post_mime_type'=>$wp_filetype['type'],
        'post_title'=>sanitize_file_name($filename),
        'post_content'=>'',
        'post_status'=>'inherit'
    ], $upload['file']);
    require_once(ABSPATH.'wp-admin/includes/image.php');
    wp_update_attachment_metadata($attach_id, wp_generate_attachment_metadata($attach_id,$upload['file']));
    $product = wc_get_product($post_id);
    $gallery_ids = $product->get_gallery_image_ids();
    $gallery_ids[] = $attach_id;
    $product->set_gallery_image_ids($gallery_ids);
    $product->save();
    wp_send_json_success();
});

/*======================
JS متغیرهای امن برای AJAX
======================*/
add_action('admin_enqueue_scripts', function() {
    wp_localize_script('ai-image-block', 'aiImage', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('ai_image_nonce'),
        'postId'  => get_the_ID()
    ]);
});
