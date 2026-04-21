<?php
/**
 * Widget: Event Map
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Map extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_map';
    }

    public function get_title() {
        return __('Mapa del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-google-maps';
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

        $this->add_responsive_control(
            'map_height',
            [
                'label'      => __('Altura del Mapa', 'qph-single-builder'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'vh'],
                'range'      => [
                    'px' => ['min' => 100, 'max' => 800],
                    'vh' => ['min' => 10, 'max' => 100],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 400,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .qph-event-map iframe' => 'height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'zoom_level',
            [
                'label'   => __('Nivel de Zoom', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::NUMBER,
                'default' => 15,
                'min'     => 1,
                'max'     => 20,
            ]
        );

        $this->add_control(
            'show_directions_button',
            [
                'label'        => __('Mostrar Botón de Direcciones', 'qph-single-builder'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'button_text',
            [
                'label'     => __('Texto del Botón', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::TEXT,
                'default'   => 'Cómo llegar',
                'condition' => [
                    'show_directions_button' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // Estilos del botón
        $this->start_controls_section(
            'button_style_section',
            [
                'label'     => __('Estilo del Botón', 'qph-single-builder'),
                'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
                'condition' => [
                    'show_directions_button' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'button_bg_color',
            [
                'label'     => __('Color de Fondo', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#4285f4',
                'selectors' => [
                    '{{WRAPPER}} .qph-map-directions-btn' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_text_color',
            [
                'label'     => __('Color del Texto', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .qph-map-directions-btn' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'button_typography',
                'selector' => '{{WRAPPER}} .qph-map-directions-btn',
            ]
        );

        $this->add_responsive_control(
            'button_padding',
            [
                'label'      => __('Padding', 'qph-single-builder'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .qph-map-directions-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'button_border_radius',
            [
                'label'      => __('Radio del Borde', 'qph-single-builder'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 50],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .qph-map-directions-btn' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $event_id = $this->get_event_id();

        if (!$event_id) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="qph-esb-placeholder">' . __('Mapa del Evento', 'qph-single-builder') . '</div>';
            }
            return;
        }

        $place = get_post_meta($event_id, 'qph_place', true);
        $municipio = get_post_meta($event_id, 'qph_municipio', true);

        // Si no hay lugar personalizado, intentar con ubicación de MEC
        if (empty($place)) {
            $location_id = get_post_meta($event_id, 'mec_location_id', true);
            if ($location_id) {
                $term = get_term($location_id, 'mec_location');
                if ($term && !is_wp_error($term)) {
                    $place = $term->name;
                }
            }
        }

        if (empty($place) && empty($municipio)) {
            return;
        }

        $address = trim($place . ', ' . $municipio . ', Colombia');
        $zoom = $settings['zoom_level'];
        $maps_url = 'https://www.google.com/maps?q=' . rawurlencode($address) . '&z=' . $zoom . '&output=embed';
        $directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($address);

        echo '<div class="qph-event-map">';
        
        echo '<iframe 
            src="' . esc_url($maps_url) . '" 
            width="100%" 
            style="border:0;" 
            loading="lazy" 
            referrerpolicy="no-referrer-when-downgrade" 
            allowfullscreen>
        </iframe>';

        if ($settings['show_directions_button'] === 'yes') {
            echo '<a href="' . esc_url($directions_url) . '" 
                class="qph-map-directions-btn" 
                target="_blank" 
                rel="noopener">
                <i class="fas fa-directions"></i> ' . esc_html($settings['button_text']) . '
            </a>';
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