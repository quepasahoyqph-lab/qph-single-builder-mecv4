<?php
/**
 * Widget: Event Organizer
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Organizer extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_organizer';
    }

    public function get_title() {
        return __('Organizador del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-user-circle-o';
    }

    public function get_categories() {
        return ['qph_single_builder'];
    }

    protected function register_controls() {
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Contenido', 'qph-single-builder'),
                'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_icon',
            [
                'label'        => __('Mostrar Icono', 'qph-single-builder'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'icon',
            [
                'label'     => __('Icono', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::ICONS,
                'default'   => [
                    'value'   => 'fas fa-user',
                    'library' => 'fa-solid',
                ],
                'condition' => [
                    'show_icon' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'label_text',
            [
                'label'   => __('Etiqueta', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::TEXT,
                'default' => 'Organiza:',
            ]
        );

        $this->end_controls_section();

        // Estilos
        $this->start_controls_section(
            'style_section',
            [
                'label' => __('Estilo', 'qph-single-builder'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'text_color',
            [
                'label'     => __('Color', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .qph-event-organizer' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'organizer_typography',
                'selector' => '{{WRAPPER}} .qph-event-organizer',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $event_id = $this->get_event_id();

        if (!$event_id) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<p class="qph-esb-placeholder">' . __('Organizador', 'qph-single-builder') . '</p>';
            }
            return;
        }

        $organizer_name = get_post_meta($event_id, 'mec_organizer_name', true);

        if (empty($organizer_name)) {
            // Intentar obtener de mec_organizer_id
            $organizer_id = get_post_meta($event_id, 'mec_organizer_id', true);
            if ($organizer_id) {
                $organizer_name = get_the_title($organizer_id);
            }
        }

        if (empty($organizer_name)) {
            return;
        }

        echo '<div class="qph-event-organizer">';

        if ($settings['show_icon'] === 'yes') {
            \Elementor\Icons_Manager::render_icon($settings['icon'], ['aria-hidden' => 'true']);
        }

        if (!empty($settings['label_text'])) {
            echo '<span class="qph-organizer-label">' . esc_html($settings['label_text']) . ' </span>';
        }

        echo '<span class="qph-organizer-name">' . esc_html($organizer_name) . '</span>';
        echo '</div>';
    }

    protected function get_event_id() {
        if (\Elementor\Plugin::$instance->editor->is_edit_mode() || 
            (isset($_GET['preview_id']) && !empty($_GET['preview_id']))) {
            $settings = get_option('mec_options', array());
            return isset($settings['settings']['custom_event_for_set_settings'])
                ? (int) $settings['settings']['custom_event_for_set_settings']
                : 0;
        }

        global $post, $eventt;

        if (isset($eventt) && is_object($eventt) && isset($eventt->ID)) {
            return $eventt->ID;
        }

        if ($post && $post->post_type === 'mec-events') {
            return $post->ID;
        }

        return 0;
    }
}