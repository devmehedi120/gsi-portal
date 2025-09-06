<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://fiverr.com/wpdevmehedi
 * @since             1.0.0
 * @package           Gsi_Portal
 *
 * @wordpress-plugin
 * Plugin Name:       GSI Portal
 * Plugin URI:        https://fiverr.com/wpdevmehedi
 * Description:       This is a description of the plugin.
 * Version:           1.0.0
 * Author:            Mehedi Hridoy
 * Author URI:        https://fiverr.com/wpdevmehedi/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       gsi-portal
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'GSI_PORTAL_VERSION', '1.0.0' );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-gsi-portal-activator.php
 */
function activate_gsi_portal() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-gsi-portal-activator.php';
	Gsi_Portal_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-gsi-portal-deactivator.php
 */
function deactivate_gsi_portal() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-gsi-portal-deactivator.php';
	Gsi_Portal_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_gsi_portal' );
register_deactivation_hook( __FILE__, 'deactivate_gsi_portal' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-gsi-portal.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_gsi_portal() {

	$plugin = new Gsi_Portal();
	$plugin->run();

}
run_gsi_portal();

// Register Custom Post Type: GSI Portal
function gsi_register_cpt() {
    register_post_type('gsi_portal', array(
        'labels' => array(
            'name' => 'GSI Portal',
            'singular_name' => 'GSI Portal Post',
        ),
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-media-document',
        'supports' => array('title'),
    ));

    // Register Taxonomy (Categories as Tabs)
    register_taxonomy('gsi_category', 'gsi_portal', array(
        'labels' => array(
            'name' => 'Categories',
            'singular_name' => 'Category',
        ),
        'hierarchical' => true,
        'show_ui' => true,
        'show_admin_column' => true,
    ));
}
add_action('init', 'gsi_register_cpt');
// Add Meta Box
function gsi_add_meta_box() {
    add_meta_box(
        'gsi_pdf_meta',
        'Upload PDF',
        'gsi_pdf_meta_callback',
        'gsi_portal',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'gsi_add_meta_box');

function gsi_pdf_meta_callback($post) {
    $pdf = get_post_meta($post->ID, '_gsi_pdf', true);
    ?>
    <input type="text" name="gsi_pdf" id="gsi_pdf" value="<?php echo esc_attr($pdf); ?>" style="width:70%;" />
    <button type="button" class="button" id="gsi_pdf_upload">Upload PDF</button>
    <script>
        jQuery(document).ready(function($){
            var frame;
            $('#gsi_pdf_upload').on('click', function(e){
                e.preventDefault();
                if(frame){ frame.open(); return; }
                frame = wp.media({
                    title: 'Select PDF',
                    button: { text: 'Use this file' },
                    multiple: false
                });
                frame.on('select', function(){
                    var attachment = frame.state().get('selection').first().toJSON();
                    $('#gsi_pdf').val(attachment.url);
                });
                frame.open();
            });
        });
    </script>
    <?php
}

function gsi_save_pdf_meta($post_id) {
    if (isset($_POST['gsi_pdf'])) {
        update_post_meta($post_id, '_gsi_pdf', sanitize_text_field($_POST['gsi_pdf']));
    }
}
add_action('save_post', 'gsi_save_pdf_meta');
// Add Custom Admin Menu
function gsi_admin_menu() {
    add_menu_page(
        'GSI Portal',
        'GSI Portal',
        'manage_options',
        'gsi-portal-admin',
        'gsi_portal_admin_page',
        'dashicons-portfolio',
        6
    );
}
add_action('admin_menu', 'gsi_admin_menu');
function gsi_portal_admin_page() {
    // 🔹 Handle new category submission
    if (isset($_POST['gsi_new_category']) && !empty($_POST['gsi_new_category'])) {
        $new_cat = sanitize_text_field($_POST['gsi_new_category']);
        $result = wp_insert_term($new_cat, 'gsi_category');
        if (!is_wp_error($result)) {
            echo '<div class="updated notice"><p>New category added successfully!</p></div>';
        } else {
            echo '<div class="error notice"><p>' . $result->get_error_message() . '</p></div>';
        }
    }

    // 🔹 Handle new post submission
    if (isset($_POST['gsi_new_post_title']) && !empty($_POST['gsi_new_post_title'])) {
        $title = sanitize_text_field($_POST['gsi_new_post_title']);
        $pdf   = isset($_POST['gsi_new_post_pdf']) ? esc_url_raw($_POST['gsi_new_post_pdf']) : '';
        $catID = intval($_POST['gsi_category_id']);

        $post_id = wp_insert_post(array(
            'post_type'   => 'gsi_portal',
            'post_title'  => $title,
            'post_status' => 'publish',
            'tax_input'   => array(
                'gsi_category' => array($catID),
            ),
        ));

        if ($post_id && $pdf) {
            update_post_meta($post_id, '_gsi_pdf', $pdf);
        }

        echo '<div class="updated notice"><p>New post added successfully!</p></div>';
    }

    // 🔹 Get all categories (tabs)
    $terms = get_terms(array(
        'taxonomy' => 'gsi_category',
        'hide_empty' => false,
    ));
    ?>
    <div class="wrap">
        <h1>GSI Portal</h1>

        <!-- Add Category Form -->
        <form method="post" style="margin-bottom:20px; display:flex; gap:10px; align-items:center;">
            <input type="text" name="gsi_new_category" placeholder="New Category Name" required style="padding:5px; min-width:250px;">
            <button type="submit" class="button button-primary">Add Category</button>
        </form>

        <!-- Tabs -->
        <h2 class="nav-tab-wrapper">
            <?php foreach ($terms as $i => $term): ?>
                <a href="#tab-<?php echo $term->term_id; ?>" 
                   class="nav-tab <?php echo $i == 0 ? 'nav-tab-active' : ''; ?>">
                   <?php echo esc_html($term->name); ?>
                </a>
            <?php endforeach; ?>
        </h2>

        <!-- Tab Content -->
        <?php foreach ($terms as $i => $term): ?>
            <div id="tab-<?php echo $term->term_id; ?>" class="gsi-tab-content" style="display:<?php echo $i == 0 ? 'block' : 'none'; ?>">
                <h3><?php echo esc_html($term->name); ?></h3>

                <!-- Add Post Form -->
                <form method="post" style="margin-bottom:15px; background:#f9f9f9; padding:10px; border:1px solid #ddd;">
                    <input type="hidden" name="gsi_category_id" value="<?php echo $term->term_id; ?>">
                    <input type="text" name="gsi_new_post_title" placeholder="Post Title" required style="width:250px; margin-right:10px;">
                    <input type="text" name="gsi_new_post_pdf" class="gsi-pdf-input" placeholder="PDF URL" style="width:250px; margin-right:10px;">
                    <button type="button" class="button gsi-upload-btn">Upload PDF</button>
                    <button type="submit" class="button button-primary">Add Post</button>
                </form>

                <!-- Existing Posts -->
               <ul class="gsi-post-list">
<?php
$posts = get_posts(array(
    'post_type' => 'gsi_portal',
    'tax_query' => array(array(
        'taxonomy' => 'gsi_category',
        'field' => 'term_id',
        'terms' => $term->term_id,
    )),
    'posts_per_page' => -1
));
foreach ($posts as $post):
    $pdf = get_post_meta($post->ID, '_gsi_pdf', true);
?>
    <li class="gsi-post-item" data-id="<?php echo $post->ID; ?>" style="border:1px solid #ddd; padding:10px; margin-bottom:5px; display:flex; justify-content:space-between; align-items:center;">
        <span><strong><?php echo esc_html($post->post_title); ?></strong></span>
        <span>
            <?php if ($pdf): ?>
                <a href="<?php echo esc_url($pdf); ?>" target="_blank" class="button">Preview PDF</a>
            <?php else: ?>
                <span style="color:#999;">No file</span>
            <?php endif; ?>
            <button class="button button-danger gsi-delete-post" style="margin-left:5px;">Delete</button>
        </span>
    </li>
<?php endforeach; ?>
</ul>


            </div>
        <?php endforeach; ?>
    </div>

    <script>
        jQuery(document).ready(function($){
            // Tab switch
            $('.nav-tab').on('click', function(e){
                e.preventDefault();
                $('.nav-tab').removeClass('nav-tab-active');
                $(this).addClass('nav-tab-active');
                $('.gsi-tab-content').hide();
                $($(this).attr('href')).show();
            });

            // PDF Upload
            var frame;
            $(document).on('click', '.gsi-upload-btn', function(e){
                e.preventDefault();
                var input = $(this).siblings('.gsi-pdf-input');
                if(frame){ frame.open(); return; }
                frame = wp.media({
                    title: 'Select PDF',
                    button: { text: 'Use this file' },
                    multiple: false
                });
                frame.on('select', function(){
                    var attachment = frame.state().get('selection').first().toJSON();
                    input.val(attachment.url);
                });
                frame.open();
            });

			 $('.gsi-delete-post').on('click', function(e){
				e.preventDefault();
				if(!confirm('Are you sure you want to delete this post?')) return;

				var li = $(this).closest('.gsi-post-item');
				var post_id = li.data('id');

				$.ajax({
					url: "<?php echo admin_url('admin-ajax.php') ?>",
					type: 'POST',
					data: {
						action: 'gsi_delete_post',
						post_id: post_id,
					},
					success: function(response){
						if(response.success){
							li.fadeOut(function(){ $(this).remove(); });
						} else {
							alert('Error deleting post');
						}
					}
				});
			});
        });

		
    </script>

    <style>
        .gsi-tab-content { margin-top:20px; }
        .gsi-tab-content form input { padding:5px; }
        .gsi-tab-content ul li { margin:5px 0; }
    </style>
    <?php
}

add_action('wp_ajax_gsi_delete_post', function(){   
    $post_id = intval($_POST['post_id']);
    if($post_id && get_post_type($post_id) == 'gsi_portal'){
        wp_delete_post($post_id, true);
        wp_send_json_success();
    } else {
        wp_send_json_error();
    }
});





function gsi_portal_tabs_shortcode($atts){
	if (!is_user_logged_in()) {
		return '<p>Please log in to view the portal.</p>';
	}
    $terms = get_terms(array(
        'taxonomy' => 'gsi_category',
        'hide_empty' => false,
    ));

    if(empty($terms)) return '<p>No categories found.</p>';

    ob_start(); ?>
    <div class="gsi-portal-tabs-container">
        <!-- Left Sidebar -->
        <aside class="gsi-sidebar">
            <div class="sidebar-header">
                <h3>Categories</h3>
            </div>
            <ul class="category-list">
                <?php foreach($terms as $i => $term): ?>
                    <li class="category-item <?php echo $i==0?'active':''; ?>" 
                        data-tab="tab-<?php echo $term->term_id; ?>">
                        <i class="category-icon fas fa-folder"></i>
                        <span class="category-name"><?php echo esc_html($term->name); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <div class="gsi-main-content">
            <?php foreach($terms as $i => $term): ?>
                <div class="gsi-tab-content" id="tab-<?php echo $term->term_id; ?>" style="display:<?php echo $i==0?'block':'none'; ?>;">
                    <div class="content-header">
                        <h2><?php echo esc_html($term->name); ?></h2>
                    </div>
                    
                    <div class="documents-container">
                        <?php
                        $posts = get_posts(array(
                            'post_type' => 'gsi_portal',
                            'tax_query' => array(array(
                                'taxonomy' => 'gsi_category',
                                'field' => 'term_id',
                                'terms' => $term->term_id,
                            )),
                            'posts_per_page' => -1
                        ));
                        if($posts):
                        ?>
                            <?php foreach($posts as $post): 
                                $pdf = get_post_meta($post->ID, '_gsi_pdf', true);
                                ?>
                                <div class="document-item">                                   
                                    <div class="document-content">
                                        <span class="document-title"><?php echo esc_html($post->post_title); ?></span>
                                        <?php if($pdf): ?>
                                            <a href="<?php echo esc_url($pdf); ?>" target="_blank" class="document-link">
                                                Download
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-documents">
                                <i class="far fa-folder-open"></i>
                                <p>No documents found in this category.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        jQuery(document).ready(function($){
            $('.category-item').on('click', function(){
                var tab = $(this).data('tab');

                $('.category-item').removeClass('active');
                $(this).addClass('active');

                $('.gsi-tab-content').hide();
                $('#' + tab).fadeIn(300);
            });
            
         
        });
    </script>

    <style>
        .gsi-portal-tabs-container {
            display: flex;
            min-height: 600px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        /* Sidebar Styles */
        .gsi-sidebar {
            width: 280px;
            background: #4a5568;
            color: white;
            flex-shrink: 0;
        }
        
        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: white;
        }
        
        .category-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .category-item {
            display: flex;
            align-items: center;
            padding: 16px 20px;
            cursor: pointer;
            transition: all 0.2s ease;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            color: #cbd5e0;
        }
        
        .category-item:hover {
            background: rgba(255,255,255,0.05);
            color: white;
        }
        
        .category-item.active {
            background: #ed8936;
            color: white;
            position: relative;
        }
        
        .category-item.active::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border-left: 8px solid #ed8936;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
        }
        
        .category-icon {
            margin-right: 12px;
            font-size: 16px;
            width: 20px;
            text-align: center;
        }
        
        .category-name {
            font-weight: 500;
            font-size: 14px;
        }
        
        /* Main Content Styles */
        .gsi-main-content {
            flex: 1;
            background: #f7fafc;
            overflow-y: auto;
        }
        
       .content-header {
				padding: 32px 32px 0;
				background: #4a5568;
			}
        
        .content-header h2 {
            margin: 0 0 32px 0;
            font-size: 24px;
            font-weight: 600;
            color: #2d3748;
        }
        
       .documents-container {
			background: #f7fafc;
			padding: 0px 40px;
		}
        
        /* Document Item Styles */
        .document-item {
            display: flex;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #e2e8f0;
            transition: all 0.2s ease;
        }
        
        .document-item:last-child {
            border-bottom: none;
        }
        
        .document-item.selected {
            background: #f0fff4;
        }
        
        .document-checkbox {
            margin-right: 16px;
            position: relative;
        }
        
        .document-check {
            width: 18px;
            height: 18px;
            margin: 0;
            cursor: pointer;
            opacity: 0;
            position: absolute;
        }
        
        .document-check + label {
            display: block;
            width: 18px;
            height: 18px;
            border: 2px solid #cbd5e0;
            border-radius: 3px;
            cursor: pointer;
            position: relative;
            background: white;
            transition: all 0.2s ease;
        }
        
        .document-check:checked + label {
            background: #48bb78;
            border-color: #48bb78;
        }
        
        .document-check:checked + label::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .document-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .document-title {
            color: #2d3748;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.4;
        }
        
        .document-download-btn {
            background: #4299e1;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .document-download-btn:hover {
            background: #3182ce;
            transform: translateY(-1px);
            color: white;
            text-decoration: none;
        }
        
        .no-documents {
            text-align: center;
            padding: 60px 20px;
            color: #a0aec0;
        }
        
        .no-documents i {
            font-size: 3rem;
            margin-bottom: 16px;
            display: block;
        }
        
        .no-documents p {
            margin: 0;
            font-size: 16px;
        }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .gsi-portal-tabs-container {
                flex-direction: column;
            }
            
            .gsi-sidebar {
                width: 100%;
                max-height: 300px;
                overflow-y: auto;
            }
            
            .category-item.active::after {
                display: none;
            }
            
            .content-header,
            .documents-container {
                padding-left: 20px;
                padding-right: 20px;
            }
        }
        
        @media (max-width: 576px) {
            .content-header h2 {
                font-size: 20px;
            }
            
            .document-item {
                padding: 12px 0;
            }
            
            .document-title {
                font-size: 13px;
            }
        }
		a.document-link {
			width: 150px;
			padding: 10px 20px;
			background: #4a5568;
			color: #fff;
			text-align: center;
			border-radius: 10px;
		}
		.content-header h2 {
			text-align: center;
			color: #fff;
			padding-bottom: 10px;
		}
    </style>
    <?php

    return ob_get_clean();
}
add_shortcode('gsi_portal_tabs', 'gsi_portal_tabs_shortcode');
?>