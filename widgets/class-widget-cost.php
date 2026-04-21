<?php
/**
 * Widget: Event Cost/Price
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Cost extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_cost';
    }

    public function get_title() {
        return __('Precio del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-price-table';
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
                    'value'   => 'fas fa-tag',
                    'library' => 'fa-solid',
                ],
                'condition' => [
                    'show_icon' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'prefix_text',
            [
                'label'   => __('Texto Prefijo', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::TEXT,
                'default' => '',
                'description' => __('Ej: "Desde" o "Precio:"', 'qph-single-builder'),
            ]
        );

        $this->add_control(
            'free_text',
            [
                'label'   => __('Texto para Gratis', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::TEXT,
                'default' => 'Gratis',
                'description' => __('Texto a mostrar si no hay precio', 'qph-single-builder'),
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
                    '{{WRAPPER}} .qph-event-cost' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'price_color',
            [
                'label'     => __('Color del Precio', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .qph-event-cost .qph-price-value' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'cost_typography',
                'selector' => '{{WRAPPER}} .qph-event-cost',
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'price_typography',
                'label'    => __('Tipografía del Precio', 'qph-single-builder'),
                'selector' => '{{WRAPPER}} .qph-event-cost .qph-price-value',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $event_id = $this->get_event_id();

        if (!$event_id) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<p class="qph-esb-placeholder">' . __('Precio del Evento', 'qph-single-builder') . '</p>';
            }
            return;
        }

        $cost = get_post_meta($event_id, 'mec_cost', true);

        echo '<div class="qph-event-cost">';

        if ($settings['show_icon'] === 'yes') {
            \Elementor\Icons_Manager::render_icon($settings['icon'], ['aria-hidden' => 'true']);
        }

        if (!empty($settings['prefix_text'])) {
            echo '<span class="qph-price-prefix">' . esc_html($settings['prefix_text']) . ' </span>';
        }

        if (!empty($cost)) {
            echo '<span class="qph-price-value">' . esc_html($cost) . '</span>';
        } else {
            echo '<span class="qph-price-value qph-price-free">' . esc_html($settings['free_text']) . '</span>';
        }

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