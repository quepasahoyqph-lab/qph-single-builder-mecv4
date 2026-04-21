<?php
/**
 * Widgets de Elementor para QPH Single Builder
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Elementor_Widgets {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('elementor/widgets/register', array($this, 'register_widgets'));
        add_action('elementor/elements/categories_registered', array($this, 'add_widget_categories'));
        add_action('elementor/preview/enqueue_styles', array($this, 'preview_styles'));
        add_action('elementor/editor/after_enqueue_styles', array($this, 'editor_styles'));
    }

    /**
     * Registrar widgets
     */
    public function register_widgets($widgets_manager) {
        // Cargar archivos de widgets
        require_once QPH_ESB_PATH . 'widgets/class-widget-title.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-date.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-time.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-location.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-cost.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-organizer.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-content.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-image.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-category.php';
        require_once QPH_ESB_PATH . 'widgets/class-widget-map.php';

        // Registrar widgets
        $widgets_manager->register(new QPH_ESB_Widget_Title());
        $widgets_manager->register(new QPH_ESB_Widget_Date());
        $widgets_manager->register(new QPH_ESB_Widget_Time());
        $widgets_manager->register(new QPH_ESB_Widget_Location());
        $widgets_manager->register(new QPH_ESB_Widget_Cost());
        $widgets_manager->register(new QPH_ESB_Widget_Organizer());
        $widgets_manager->register(new QPH_ESB_Widget_Content());
        $widgets_manager->register(new QPH_ESB_Widget_Image());
        $widgets_manager->register(new QPH_ESB_Widget_Category());
        $widgets_manager->register(new QPH_ESB_Widget_Map());
    }

    /**
     * Añadir categoría de widgets
     */
    public function add_widget_categories($elements_manager) {
        $elements_manager->add_category(
            'qph_single_builder',
            array(
                'title' => __('QPH Event Builder', 'qph-single-builder'),
                'icon'  => 'fa fa-calendar',
            )
        );
    }

    /**
     * Estilos de preview
     */
    public function preview_styles() {
        if (\Elementor\Plugin::$instance->preview->is_preview_mode() && get_post_type(get_the_ID()) === 'mec_esb') {
            add_filter('body_class', function($classes) {
                $classes[] = 'mec-single-event mec-wrap';
                return $classes;
            });
        }
    }

    /**
     * Estilos del editor
     */
    public function editor_styles() {
        if (get_post_type(get_the_ID()) === 'mec_esb') {
            wp_enqueue_style('mec-font-icons');
        }
    }
}