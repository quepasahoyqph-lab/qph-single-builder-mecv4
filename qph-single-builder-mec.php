<?php
/**
 * Plugin Name: QPH Single Builder for MEC
 * Plugin URI: https://quepasahoy.com.co
 * Description: Usa Elementor para diseñar eventos de MEC.
 * Version: 3.3.1
 * Author: QuePasaHoy
 * Author URI: https://quepasahoy.com.co
 * Text Domain: qph-single-builder
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 */

if (!defined('ABSPATH')) {
    exit;
}

define('QPH_ESB_VERSION', '3.3.0');
define('QPH_ESB_PATH', plugin_dir_path(__FILE__));
define('QPH_ESB_URL', plugin_dir_url(__FILE__));

final class QPH_Single_Builder_MEC {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('plugins_loaded', array($this, 'init'), 20);
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    public function init() {
        // Log de inicio
        $this->log('=== QPH ESB Plugin Init ===');

        // Verificar MEC
        if (!class_exists('MEC') && !defined('MEC_VERSION')) {
            $this->log('ERROR: MEC no está activo');
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p><strong>QPH Single Builder:</strong> Requiere Modern Events Calendar.</p></div>';
            });
            return;
        }

        // Verificar Elementor
        if (!did_action('elementor/loaded')) {
            $this->log('ERROR: Elementor no está activo');
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p><strong>QPH Single Builder:</strong> Requiere Elementor.</p></div>';
            });
            return;
        }

        $this->log('Dependencias OK - Iniciando hooks');
        $this->setup_hooks();
        $this->setup_elementor();
    }

    private function log($message) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[QPH-ESB] ' . $message);
        }
    }
      
      

    // ============================================
    // ELEMENTOR
    // ============================================

    private function setup_elementor() {
        add_action('elementor/init', array($this, 'register_elementor_cpt'));
        add_filter('template_include', array($this, 'elementor_canvas_template'), 99998);
        add_action('init', function() { add_post_type_support('mec_esb', 'elementor'); }, 999);
        add_action('elementor/preview/enqueue_styles', array($this, 'preview_styles'));
        add_action('elementor/editor/after_enqueue_styles', array($this, 'editor_styles'));
        add_action('elementor/widgets/register', array($this, 'register_widgets'));
        add_action('elementor/elements/categories_registered', array($this, 'register_widget_category'));
    }

    public function register_elementor_cpt() {
        $cpt = get_option('elementor_cpt_support', array('page', 'post'));
        if (!is_array($cpt)) $cpt = array('page', 'post');
        if (!in_array('mec_esb', $cpt)) {
            $cpt[] = 'mec_esb';
            update_option('elementor_cpt_support', $cpt);
            $this->log('mec_esb registrado en Elementor CPT support');
        }
    }

    public function elementor_canvas_template($template) {
        if (!is_singular('mec_esb')) return $template;
        if (!class_exists('\Elementor\Plugin')) return $template;

        $document = \Elementor\Plugin::$instance->documents->get(get_the_ID());
        if ($document && $document->is_built_with_elementor()) {
            $canvas = ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';
            if (file_exists($canvas)) return $canvas;
        }

        return QPH_ESB_PATH . 'templates/single-mec_esb.php';
    }

    public function preview_styles() {
        if (\Elementor\Plugin::$instance->preview->is_preview_mode() && get_post_type(get_the_ID()) === 'mec_esb') {
            add_filter('body_class', function($c) { $c[] = 'mec-single-event'; $c[] = 'mec-wrap'; return $c; });
        }
    }

    public function editor_styles() {
        if (get_post_type(get_the_ID()) === 'mec_esb') {
            wp_enqueue_style('mec-font-icons');
        }
    }

    // ============================================
    // HOOKS
    // ============================================

    private function setup_hooks() {
        // CPT - Prioridad 5 para que se registre antes que MEC busque
        add_action('init', array($this, 'register_post_type'), 5);

        // MENÚ - Usar AMBOS hooks para asegurar que aparezca
        add_action('after_mec_submenu_action', array($this, 'add_submenu'));
        add_action('admin_menu', array($this, 'add_submenu_fallback'), 999);

        // MEC INTEGRACIÓN
        add_action('mec_esb_content', array($this, 'render_builder_content'), 10, 1);
        add_action('mec-ajax-load-single-page-before', array($this, 'render_builder_modal'), 10, 1);
        add_filter('mec_filter_single_style', array($this, 'filter_single_style'), 10, 1);

        // MEC SETTINGS - Usar hook correcto
        add_action('mec_single_style_setting_after', array($this, 'add_settings'), 10, 1);

        // JavaScript para MEC Settings
        add_action('admin_footer', array($this, 'mec_settings_scripts'));

        // POPUP
        add_action('admin_enqueue_scripts', array($this, 'show_setup_popup'));
        add_action('admin_post_qph_esb_apply_style_direct', array($this, 'handle_direct_apply'));
        add_action('admin_post_qph_esb_skip_setup_direct', array($this, 'handle_direct_skip'));

        // META
        add_action('add_meta_boxes', array($this, 'add_event_metabox'));
        add_action('save_post_mec-events', array($this, 'save_event_meta'), 10, 1);

        // CATEGORÍAS
        add_action('mec_category_add_form_fields', array($this, 'category_add_fields'));
        add_action('mec_category_edit_form_fields', array($this, 'category_edit_fields'), 10, 2);
        add_action('created_mec_category', array($this, 'save_category_meta'));
        add_action('edited_mec_category', array($this, 'save_category_meta'));

        // ELEMENTOR
        add_filter('elementor/utils/get_public_post_types', array($this, 'register_elementor_post_type'));
        add_filter('mec_event_supports', array($this, 'add_elementor_support'));
        add_action('save_post_mec_esb', array($this, 'clear_elementor_cache'));

        // MISC
        add_filter('post_row_actions', array($this, 'remove_view_action'), 10, 2);

        $this->log('Todos los hooks registrados');
    }

    // ============================================
    // POST TYPE
    // ============================================

    public function register_post_type() {
        register_post_type('mec_esb', array(
            'labels' => array(
                'name'          => 'QPH Event Builder',
                'singular_name' => 'Event Template',
                'add_new'       => 'Crear Nuevo',
                'add_new_item'  => 'Crear Nuevo Template',
                'edit_item'     => 'Editar Template',
                'all_items'     => 'QPH Event Builder',
                'not_found'     => 'No hay templates',
            ),
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => true,
            'show_in_menu'        => false,
            'query_var'           => true,
            'rewrite'             => array('slug' => 'qph_esb'),
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array('title', 'editor', 'thumbnail', 'custom-fields'),
            'exclude_from_search' => true,
            'show_in_rest'        => true,
        ));
        add_post_type_support('mec_esb', 'elementor');
        $this->log('Post type mec_esb registrado');
    }

    // ============================================
    // MENÚ - CON FALLBACK
    // ============================================

    public function add_submenu() {
        $this->log('add_submenu ejecutado via after_mec_submenu_action');
        add_submenu_page(
            'mec-intro',
            'QPH Event Builder',
            'QPH Event Builder',
            'edit_posts',
            'edit.php?post_type=mec_esb'
        );
    }

    public function add_submenu_fallback() {
        global $submenu;

        // Verificar si ya se añadió el submenu
        if (isset($submenu['mec-intro'])) {
            foreach ($submenu['mec-intro'] as $item) {
                if (isset($item[2]) && $item[2] === 'edit.php?post_type=mec_esb') {
                    $this->log('Submenu ya existe, no se añade de nuevo');
                    return;
                }
            }
        }

        // Si el menú de MEC existe pero nuestro submenu no, añadirlo
        if (isset($submenu['mec-intro'])) {
            $this->log('Añadiendo submenu via fallback admin_menu');
            add_submenu_page(
                'mec-intro',
                'QPH Event Builder',
                'QPH Event Builder',
                'edit_posts',
                'edit.php?post_type=mec_esb'
            );
        }
    }

    public function remove_view_action($actions, $post) {
        if ($post->post_type === 'mec_esb') unset($actions['view']);
        return $actions;
    }

    // ============================================
    // RENDERIZADO SINGLE
    // ============================================

    public function render_builder_content($event) {
        $this->log('render_builder_content llamado - Event ID: ' . (isset($event->ID) ? $event->ID : 'N/A'));

        if (self::get_event_template_style($event->ID) !== 'builder') {
            $this->log('Estilo no es builder, saliendo');
            return;
        }

        if (!class_exists('\Elementor\Plugin')) {
            $this->log('Elementor no disponible');
            return;
        }

        if (isset($_REQUEST['elementor-preview']) && \Elementor\Plugin::$instance->preview->is_preview_mode()) {
            the_content();
            return;
        }

        global $eventt;
        $eventt = $event;

        $template_id = $this->resolve_template_id($event->ID, 'single');
        $this->log('Template ID resuelto: ' . $template_id);

        if (!$template_id || !get_post($template_id)) {
            $this->log('Template no encontrado');
            printf('<div class="qph-esb-notice"><p>Por favor <a href="%s">crea un template</a> y selecciónalo en MEC Settings.</p></div>',
                esc_url(admin_url('post-new.php?post_type=mec_esb')));
            return;
        }

        echo '<div class="mec-wrap mec-single-builder-wrap qph-esb-wrapper">';
        echo '<div class="row mec-single-event"><div class="wn-single">';
        echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($template_id, true);
        echo '</div></div></div>';

        $this->load_template_css($template_id);
        $this->log('Contenido renderizado exitosamente');
    }

    // ============================================
    // RENDERIZADO MODAL
    // ============================================

    public function render_builder_modal($event_id) {
        $this->log('render_builder_modal llamado - Event ID: ' . $event_id);

        if (!class_exists('\Elementor\Plugin')) return;
        if (self::get_event_template_style($event_id) !== 'builder') return;

        $template_id = $this->resolve_template_id($event_id, 'modal');
        if (!$template_id || !get_post($template_id)) return;

        global $post;
        $event_post = get_post($event_id);
        if (!$event_post) return;

        $post = $event_post;
        setup_postdata($post);

        echo '<div class="mec-wrap mec-single-builder-wrap clearfix">';
        echo '<div class="row mec-single-event"><div class="wn-single">';
        echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($template_id, true);
        echo '</div></div></div>';

        $this->load_template_css($template_id);
        wp_reset_postdata();
        die();
    }

    // ============================================
    // HELPERS
    // ============================================

    public static function get_event_template_style($event_id) {
        $opts = get_option('mec_options', array());
        $per_event = isset($opts['settings']['style_per_event']) ? $opts['settings']['style_per_event'] : '';

        if ($per_event) {
            $style = get_post_meta($event_id, 'mec_style_per_event', true);
            if (!empty($style) && $style !== 'global') return $style;
        }

        return isset($opts['settings']['single_single_style']) ? $opts['settings']['single_single_style'] : 'default';
    }

    private function resolve_template_id($event_id, $type = 'single') {
        $opts = get_option('mec_options', array());
        $s = isset($opts['settings']) ? $opts['settings'] : array();

        $mk = ($type === 'modal') ? 'single_modal_design_page' : 'single_design_page';
        $dk = ($type === 'modal') ? 'single_modal_default_builder' : 'single_single_default_builder';

        $id = (int) get_post_meta($event_id, $mk, true);
        if ($id > 0 && get_post($id)) return $id;

        $cats = wp_get_post_terms($event_id, 'mec_category', array('fields' => 'ids'));
        if (!is_wp_error($cats)) {
            foreach ($cats as $cid) {
                $ct = (int) get_term_meta($cid, $mk, true);
                if ($ct > 0 && get_post($ct)) return $ct;
            }
        }

        $gid = isset($s[$dk]) ? (int) $s[$dk] : 0;
        if ($gid > 0 && get_post($gid)) return $gid;

        if ($type === 'modal') {
            $sid = isset($s['single_single_default_builder']) ? (int) $s['single_single_default_builder'] : 0;
            if ($sid > 0 && get_post($sid)) return $sid;
        }

        $any = get_posts(array('post_type' => 'mec_esb', 'posts_per_page' => 1, 'post_status' => 'publish', 'fields' => 'ids'));
        return !empty($any) ? (int) $any[0] : 0;
    }

    private function load_template_css($tid) {
        if (class_exists('\Elementor\Core\Files\CSS\Post')) {
            $css = new \Elementor\Core\Files\CSS\Post($tid);
            $css->enqueue();
        }
        echo '<style>.mec-wrap .elementor-text-editor p{margin:inherit;color:inherit;font-size:inherit;line-height:inherit}.mec-container{width:auto!important}.qph-esb-wrapper .elementor-section-wrap{width:100%}</style>';
    }

    // ============================================
    // FILTROS MEC
    // ============================================

    public function filter_single_style($style) {
        if (is_singular('mec-events')) return self::get_event_template_style(get_the_ID());
        return $style;
    }

    public function add_elementor_support($supports) { $supports[] = 'elementor'; return $supports; }

    public function register_elementor_post_type($pt) {
        $pt['mec_esb'] = 'QPH Event Builder';
        $pt['mec-events'] = 'Eventos MEC';
        return $pt;
    }

    public function clear_elementor_cache($pid) {
        if (class_exists('\Elementor\Plugin')) \Elementor\Plugin::instance()->files_manager->clear_cache();
    }

    // ============================================
    // MEC SETTINGS - INTEGRACIÓN NATIVA
    // ============================================

    public function add_settings($mec) {
        $this->log('add_settings ejecutado - hook mec_single_style_setting_after');

        $settings = isset($mec->settings) ? $mec->settings : array();
        $current = isset($settings['single_single_style']) ? $settings['single_single_style'] : '';
        $builders = $this->get_all_templates();
        $is_builder = ($current === 'builder');

        $events = get_posts(array(
            'post_type'      => 'mec-events',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ));

        $v_selected = isset($settings['custom_event_for_set_settings'])
            ? (int) $settings['custom_event_for_set_settings']
            : 0;
        ?>

        <div class="mec-form-row">
            <label class="mec-col-3" for="mec_settings_single_style_builder">
                <input type="radio"
                       name="mec[settings][single_single_style]"
                       id="mec_settings_single_style_builder"
                       value="builder"
                       <?php echo $is_builder ? 'checked="checked"' : ''; ?> />
                <?php _e('QPH Single Builder (Elementor)', 'qph-single-builder'); ?>
            </label>
        </div>

        <div class="mec-form-row" id="mec_settings_single_event_single_default_builder_wrap" style="<?php echo $is_builder ? '' : 'display:none;'; ?>">
            <?php if (!$builders) : ?>
                <?php _e('Please Create New Design for Single Event Page', 'qph-single-builder'); ?>
                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=mec_esb')); ?>" class="taxonomy-add-new">
                    <?php _e('Create new', 'qph-single-builder'); ?>
                </a>
            <?php endif; ?>
            <label class="mec-col-3" for="mec_settings_single_event_single_default_builder">
                <?php _e('Default Builder for Single Event', 'qph-single-builder'); ?>
            </label>
            <div class="mec-col-9">
                <select id="mec_settings_single_event_single_default_builder" name="mec[settings][single_single_default_builder]">
                    <?php foreach ($builders as $b) : ?>
                        <option value="<?php echo esc_attr($b->ID); ?>"
                            <?php echo (isset($settings['single_single_default_builder']) and $settings['single_single_default_builder'] == $b->ID) ? 'selected="selected"' : ''; ?>>
                            <?php echo esc_html($b->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="mec-form-row" id="mec_settings_single_event_single_modal_default_builder_wrap" style="<?php echo $is_builder ? '' : 'display:none;'; ?>">
            <?php if (!$builders) : ?>
                <?php _e('Please Create New Design for Single Event Page', 'qph-single-builder'); ?>
                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=mec_esb')); ?>" class="taxonomy-add-new">
                    <?php _e('Create new', 'qph-single-builder'); ?>
                </a>
            <?php endif; ?>
            <label class="mec-col-3" for="mec_settings_single_event_single_modal_default_builder">
                <?php _e('Default Builder for Modal View', 'qph-single-builder'); ?>
            </label>
            <div class="mec-col-9">
                <select id="mec_settings_single_event_single_modal_default_builder" name="mec[settings][single_modal_default_builder]">
                    <?php foreach ($builders as $b) : ?>
                        <option value="<?php echo esc_attr($b->ID); ?>"
                            <?php echo (isset($settings['single_modal_default_builder']) and $settings['single_modal_default_builder'] == $b->ID) ? 'selected="selected"' : ''; ?>>
                            <?php echo esc_html($b->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="mec-form-row" id="mec_settings_custom_event_for_set_settings_wrap">
            <label class="mec-col-3" for="mec_settings_custom_event_for_set_settings">
                <?php _e('Custom Event For Set Settings', 'qph-single-builder'); ?>
            </label>
            <div class="mec-col-9">
                <select id="mec_settings_custom_event_for_set_settings" name="mec[settings][custom_event_for_set_settings]">
                    <?php foreach ($events as $ev) :
                        $selected = ($ev->ID == $v_selected) ? 'selected="selected"' : '';
                    ?>
                        <option value="<?php echo esc_attr($ev->ID); ?>" <?php echo $selected; ?>>
                            <?php echo esc_html($ev->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="mec-tooltip">
                    <div class="box left">
                        <h5 class="title"><?php _e('Default Single Event Template on Elementor', 'qph-single-builder'); ?></h5>
                        <div class="content"><p><?php _e('Choose your event for single builder addon.', 'qph-single-builder'); ?></p></div>
                    </div>
                    <i title="" class="dashicons-before dashicons-editor-help"></i>
                </span>
            </div>
        </div>
        <?php
    }

    // ============================================
    // JAVASCRIPT PARA MEC SETTINGS
    // ============================================

    public function mec_settings_scripts() {
        $screen = get_current_screen();
        if (!$screen || strpos($screen->id, 'mec') === false) return;
        ?>
        <script>
        jQuery(document).ready(function($) {
            function qphToggleBuilderOptions() {
                var val = $('input[name="mec[settings][single_single_style]"]:checked').val();
                var wraps = '#mec_settings_single_event_single_default_builder_wrap, #mec_settings_single_event_single_modal_default_builder_wrap';
                if (val === 'builder') {
                    $(wraps).slideDown(300);
                } else {
                    $(wraps).slideUp(300);
                }
            }
            $('input[name="mec[settings][single_single_style]"]').on('change', qphToggleBuilderOptions);
            qphToggleBuilderOptions();
        });
        </script>
        <?php
    }

    private function get_all_templates() {
        return get_posts(array('post_type' => 'mec_esb', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC'));
    }

    // ============================================
    // POPUP
    // ============================================

    public function show_setup_popup() {
        if (get_option('qph_esb_setup_done')) return;

        $screen = get_current_screen();
        if (!$screen || (strpos($screen->id, 'mec') === false && $screen->post_type !== 'mec_esb')) return;

        $builders = $this->get_all_templates();
        ?>
        <div id="qph-esb-setup-popup">
            <div class="qph-esb-popup-overlay"></div>
            <div class="qph-esb-popup-content">
                <div style="background:#0073aa;padding:20px 25px;color:#fff;">
                    <h3 style="margin:0;color:#fff;">Select Single Event Style</h3>
                </div>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <div style="padding:25px;">
                        <input type="hidden" name="action" value="qph_esb_apply_style_direct" />
                        <?php wp_nonce_field('qph_esb_setup', '_wpnonce'); ?>

                        <div style="background:#f0f7ff;padding:12px 15px;border-radius:6px;border:2px solid #0073aa;margin:10px 0;">
                            <label><input type="radio" name="qph_style" value="builder" checked /> <strong>Builder</strong></label>
                        </div>

                        <?php if (!empty($builders)) : ?>
                            <div style="margin:15px 0;">
                                <select name="template_id" style="width:100%;padding:8px;">
                                    <?php foreach ($builders as $b) : ?>
                                        <option value="<?php echo esc_attr($b->ID); ?>"><?php echo esc_html($b->post_title); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else : ?>
                            <input type="hidden" name="template_id" value="0" />
                        <?php endif; ?>

                        <p style="color:#888;font-size:12px;">If you are using the QPH Single Builder for MEC for the first time, simply ignore this pop-up.</p>
                    </div>
                    <div style="padding:15px 25px;background:#f9f9f9;text-align:right;border-top:1px solid #eee;">
                        <button type="submit" class="button button-primary">Apply</button>
                        <button type="submit" name="action" value="qph_esb_skip_setup_direct" class="button" style="margin-left:10px;">Skip</button>
                    </div>
                </form>
            </div>
        </div>
        <style>
            #qph-esb-setup-popup{position:fixed;top:0;left:0;right:0;bottom:0;z-index:999999;display:flex;align-items:center;justify-content:center}
            .qph-esb-popup-overlay{position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.6)}
            .qph-esb-popup-content{position:relative;background:#fff;border-radius:12px;max-width:480px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,.3);overflow:hidden}
        </style>
        <?php
    }

    public function handle_direct_apply() {
        check_admin_referer('qph_esb_setup', '_wpnonce');
        $tid = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;

        $opts = get_option('mec_options', array());
        if (!is_array($opts)) $opts = array();
        if (!isset($opts['settings'])) $opts['settings'] = array();

        $opts['settings']['single_single_style'] = 'builder';
        if ($tid > 0) $opts['settings']['single_single_default_builder'] = $tid;

        update_option('mec_options', $opts);
        update_option('qph_esb_setup_done', '1');
        $this->log('Setup aplicado - Style: builder, Template: ' . $tid);

        wp_redirect(admin_url('admin.php?page=MEC-settings&qph_applied=1'));
        exit;
    }

    public function handle_direct_skip() {
        check_admin_referer('qph_esb_setup', '_wpnonce');
        update_option('qph_esb_setup_done', '1');
        wp_redirect(admin_url('admin.php?page=MEC-settings'));
        exit;
    }

    // ============================================
    // METABOX
    // ============================================

    public function add_event_metabox() {
        add_meta_box('qph_esb_tpl', 'QPH Template', array($this, 'render_event_metabox'), 'mec-events', 'side');
    }

    public function render_event_metabox($post) {
        $builders = $this->get_all_templates();
        $s = get_post_meta($post->ID, 'single_design_page', true);
        $m = get_post_meta($post->ID, 'single_modal_design_page', true);
        wp_nonce_field('qph_esb_meta', 'qph_esb_nonce');
        ?>
        <p><label><strong>Template Single:</strong></label>
        <select name="mec[single_design_page]" style="width:100%;margin-top:4px">
            <option value="">-- Por defecto --</option>
            <?php foreach ($builders as $b) : ?><option value="<?php echo $b->ID; ?>" <?php selected($s, $b->ID); ?>><?php echo esc_html($b->post_title); ?></option><?php endforeach; ?>
        </select></p>
        <p><label><strong>Template Modal:</strong></label>
        <select name="mec[single_modal_design_page]" style="width:100%;margin-top:4px">
            <option value="">-- Por defecto --</option>
            <?php foreach ($builders as $b) : ?><option value="<?php echo $b->ID; ?>" <?php selected($m, $b->ID); ?>><?php echo esc_html($b->post_title); ?></option><?php endforeach; ?>
        </select></p>
        <?php
    }

    public function save_event_meta($pid) {
        if (!isset($_POST['qph_esb_nonce']) || !wp_verify_nonce($_POST['qph_esb_nonce'], 'qph_esb_meta')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        $mec = isset($_POST['mec']) ? $_POST['mec'] : array();
        if (isset($mec['single_design_page'])) update_post_meta($pid, 'single_design_page', sanitize_text_field($mec['single_design_page']));
        if (isset($mec['single_modal_design_page'])) update_post_meta($pid, 'single_modal_design_page', sanitize_text_field($mec['single_modal_design_page']));
    }

    // ============================================
    // CATEGORÍAS
    // ============================================

    public function category_add_fields() {
        $bs = $this->get_all_templates();
        if (empty($bs)) return;
        foreach (array('single_design_page' => 'Template Single (QPH)', 'single_modal_design_page' => 'Template Modal (QPH)') as $k => $l) {
            echo '<div class="form-field"><label>' . $l . '</label><select name="' . $k . '"><option value="">-- Por defecto --</option>';
            foreach ($bs as $b) echo '<option value="' . $b->ID . '">' . esc_html($b->post_title) . '</option>';
            echo '</select></div>';
        }
    }

    public function category_edit_fields($term) {
        $bs = $this->get_all_templates();
        if (empty($bs)) return;
        foreach (array('single_design_page' => 'Template Single (QPH)', 'single_modal_design_page' => 'Template Modal (QPH)') as $k => $l) {
            $v = get_term_meta($term->term_id, $k, true);
            echo '<tr class="form-field"><th><label>' . $l . '</label></th><td><select name="' . $k . '"><option value="">-- Por defecto --</option>';
            foreach ($bs as $b) echo '<option value="' . $b->ID . '"' . selected($v, $b->ID, false) . '>' . esc_html($b->post_title) . '</option>';
            echo '</select></td></tr>';
        }
    }

    public function save_category_meta($tid) {
        foreach (array('single_design_page', 'single_modal_design_page') as $k) {
            if (isset($_POST[$k])) update_term_meta($tid, $k, sanitize_text_field($_POST[$k]));
        }
    }

    // ============================================
    // WIDGETS
    // ============================================

    public function register_widgets($wm) {
        $widgets = array(
            'class-widget-title' => 'QPH_ESB_Widget_Title',
            'class-widget-date' => 'QPH_ESB_Widget_Date',
            'class-widget-time' => 'QPH_ESB_Widget_Time',
            'class-widget-location' => 'QPH_ESB_Widget_Location',
            'class-widget-cost' => 'QPH_ESB_Widget_Cost',
            'class-widget-organizer' => 'QPH_ESB_Widget_Organizer',
            'class-widget-content' => 'QPH_ESB_Widget_Content',
            'class-widget-image' => 'QPH_ESB_Widget_Image',
            'class-widget-category' => 'QPH_ESB_Widget_Category',
            'class-widget-map' => 'QPH_ESB_Widget_Map',
        );

        foreach ($widgets as $file => $class) {
            $path = QPH_ESB_PATH . 'widgets/' . $file . '.php';
            if (file_exists($path)) {
                require_once $path;
                if (class_exists($class)) {
                    $wm->register(new $class());
                }
            }
        }
        $this->log('Widgets registrados');
    }

    public function register_widget_category($em) {
        $em->add_category('qph_single_builder', array('title' => 'QPH Event Builder', 'icon' => 'fa fa-calendar'));
    }

    // ============================================
    // ACTIVACIÓN
    // ============================================

    public function activate() {
        $this->register_post_type();
        $cpt = get_option('elementor_cpt_support', array('page', 'post'));
        if (!is_array($cpt)) $cpt = array('page', 'post');
        if (!in_array('mec_esb', $cpt)) {
            $cpt[] = 'mec_esb';
            update_option('elementor_cpt_support', $cpt);
        }
        delete_option('qph_esb_setup_done');
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }
}
add_action('init', function() {
    error_log('MEC STYLE: ' . get_option('mec_options')['settings']['single_single_style']);
});

QPH_Single_Builder_MEC::get_instance();