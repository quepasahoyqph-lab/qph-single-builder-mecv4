<?php
/**
 * Plugin Name: QPH Single Builder for MEC
 * Plugin URI: https://quepasahoy.com.co
 * Description: Permite usar Elementor Theme Builder para diseñar la página individual de eventos de MEC. Optimizado para rendimiento.
 * Version: 1.0.0
 * Author: QuePasaHoy
 * Author URI: https://quepasahoy.com.co
 * Text Domain: qph-single-builder
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes
define('QPH_ESB_VERSION', '1.0.0');
define('QPH_ESB_PATH', plugin_dir_path(__FILE__));
define('QPH_ESB_URL', plugin_dir_url(__FILE__));

/**
 * Clase principal del plugin
 */
class QPH_Single_Builder_MEC {

    /**
     * Instancia única
     */
    private static $instance = null;

    /**
     * Obtener instancia
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        // Verificar dependencias
        add_action('plugins_loaded', array($this, 'init'), 20);
    }

    /**
     * Inicializar plugin
     */
    public function init() {
        // Verificar que MEC esté activo
        if (!$this->is_mec_active()) {
            add_action('admin_notices', array($this, 'mec_missing_notice'));
            return;
        }

        // Verificar que Elementor esté activo
        if (!$this->is_elementor_active()) {
            add_action('admin_notices', array($this, 'elementor_missing_notice'));
            return;
        }

        // Hooks principales
        $this->setup_hooks();
    }

    /**
     * Verificar si MEC está activo
     */
    private function is_mec_active() {
        return class_exists('MEC') || defined('MEC_VERSION');
    }

    /**
     * Verificar si Elementor está activo
     */
    private function is_elementor_active() {
        return did_action('elementor/loaded');
    }

    /**
     * Configurar hooks
     */
    private function setup_hooks() {
        // Filtro principal: interceptar template de evento individual
        add_filter('template_include', array($this, 'override_single_template'), 99999);

        // Añadir configuración en MEC Settings
        add_action('mec_single_style_setting_after', array($this, 'add_settings_option'));

        // Guardar configuración
        add_action('mec_save_options', array($this, 'save_settings'));

        // Estilos admin
        add_action('admin_enqueue_scripts', array($this, 'admin_styles'));

        // Registrar mec-events en Elementor
        add_filter('elementor/utils/get_public_post_types', array($this, 'register_post_type_elementor'));

        // Soporte de Elementor para mec-events
        add_action('init', array($this, 'add_elementor_support'), 99);
    }

    /**
     * Sobrescribir template de evento individual
     */
    public function override_single_template($template) {
        // Solo para eventos individuales de MEC
        if (!is_singular('mec-events')) {
            return $template;
        }

        // Verificar si está habilitado el builder
        $use_builder = $this->is_builder_enabled();

        if (!$use_builder) {
            return $template;
        }

        // Usar nuestro template optimizado
        $custom_template = QPH_ESB_PATH . 'templates/single-mec-events.php';

        if (file_exists($custom_template)) {
            return $custom_template;
        }

        return $template;
    }

    /**
     * Verificar si el builder está habilitado
     */
    private function is_builder_enabled() {
        // Verificar configuración global
        $settings = get_option('mec_options', array());
        $single_style = isset($settings['settings']['single_single_style']) 
            ? $settings['settings']['single_single_style'] 
            : '';

        // Si está configurado como 'builder' o 'elementor'
        if (in_array($single_style, array('builder', 'elementor', 'qph_builder'))) {
            return true;
        }

        // Verificar configuración por evento
        $event_id = get_the_ID();
        $event_style = get_post_meta($event_id, 'mec_style_per_event', true);

        if (in_array($event_style, array('builder', 'elementor', 'qph_builder'))) {
            return true;
        }

        // Si el evento dice "global", usar configuración global
        if ($event_style === 'global' || empty($event_style)) {
            return in_array($single_style, array('builder', 'elementor', 'qph_builder'));
        }

        return false;
    }

    /**
     * Añadir opción en MEC Settings
     */
    public function add_settings_option() {
        $settings = get_option('mec_options', array());
        $current = isset($settings['settings']['single_single_style']) 
            ? $settings['settings']['single_single_style'] 
            : '';
        ?>
        <div class="mec-form-row">
            <label class="mec-col-3" for="mec_settings_qph_builder">
                <i class="mec-sl-magic-wand"></i>
                <?php esc_html_e('QPH Elementor Builder', 'qph-single-builder'); ?>
            </label>
            <div class="mec-col-9">
                <label>
                    <input type="radio" 
                           name="mec[settings][single_single_style]" 
                           value="qph_builder" 
                           <?php checked($current, 'qph_builder'); ?> />
                    <?php esc_html_e('Usar Elementor Theme Builder (QPH)', 'qph-single-builder'); ?>
                </label>
                <p class="description">
                    <?php esc_html_e('Crea un template en Elementor → Theme Builder → Single y asígnalo a "mec-events". Este plugin lo detectará automáticamente.', 'qph-single-builder'); ?>
                </p>
            </div>
        </div>
        
        <div class="mec-form-row qph-builder-help" style="background: #f0f7ff; padding: 15px; border-radius: 8px; margin-top: 10px;">
            <div class="mec-col-12">
                <h4 style="margin-top: 0;">📘 Cómo usar QPH Builder:</h4>
                <ol>
                    <li>Ve a <strong>Elementor → Theme Builder → Single</strong></li>
                    <li>Crea un nuevo template</li>
                    <li>Diseña tu página de evento</li>
                    <li>En "Display Conditions" selecciona: <code>Singular → mec-events</code></li>
                    <li>Publica el template</li>
                    <li>¡Listo! Tus eventos usarán el diseño de Elementor</li>
                </ol>
                <p><strong>Shortcodes disponibles:</strong></p>
                <code>[qph_mec_badge_date]</code>
                <code>[qph_mec_location]</code>
                <code>[qph_mec_price]</code>
                <code>[qph_mec_organizer]</code>
                <code>[qph_mec_time_range]</code>
            </div>
        </div>
        <?php
    }

    /**
     * Guardar configuración
     */
    public function save_settings() {
        // MEC maneja esto automáticamente
    }

    /**
     * Estilos de admin
     */
    public function admin_styles($hook) {
        if (strpos($hook, 'mec') === false) {
            return;
        }
        ?>
        <style>
            .qph-builder-help {
                border-left: 4px solid #0073aa;
            }
            .qph-builder-help h4 {
                color: #0073aa;
            }
            .qph-builder-help code {
                background: #e7e7e7;
                padding: 2px 6px;
                border-radius: 3px;
                margin: 2px;
                display: inline-block;
            }
        </style>
        <?php
    }

    /**
     * Registrar mec-events en Elementor
     */
    public function register_post_type_elementor($post_types) {
        if (post_type_exists('mec-events')) {
            $post_types['mec-events'] = esc_html__('Eventos MEC', 'qph-single-builder');
        }
        return $post_types;
    }

    /**
     * Añadir soporte de Elementor a mec-events
     */
    public function add_elementor_support() {
        if (post_type_exists('mec-events')) {
            add_post_type_support('mec-events', 'elementor');
        }
    }

    /**
     * Notice: MEC no está activo
     */
    public function mec_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong>QPH Single Builder for MEC:</strong> 
                <?php esc_html_e('Requiere Modern Events Calendar activo.', 'qph-single-builder'); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Notice: Elementor no está activo
     */
    public function elementor_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong>QPH Single Builder for MEC:</strong> 
                <?php esc_html_e('Requiere Elementor activo.', 'qph-single-builder'); ?>
            </p>
        </div>
        <?php
    }
}

// Inicializar plugin
QPH_Single_Builder_MEC::get_instance();

/**
 * Función helper para verificar si estamos en modo builder
 */
function qph_is_mec_builder_mode() {
    return is_singular('mec-events') && 
           function_exists('elementor_theme_do_location') && 
           did_action('elementor/loaded');
}