<?php
/**
 * Widget: Event Location
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Location extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_location';
    }

    public function get_title() {
        return __('Ubicación del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-map-pin';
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
                    'value'   => 'fas fa-map-marker-alt',
                    'library' => 'fa-solid',
                ],
                'condition' => [
                    'show_icon' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'link_to_archive',
            [
                'label'        => __('Enlazar a Archivo', 'qph-single-builder'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('Enlazar a la página de la ubicación', 'qph-single-builder'),
            ]
        );

        $this->add_control(
            'show_address',
            [
                'label'        => __('Mostrar Dirección', 'qph-single-builder'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default'      => '',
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
                    '{{WRAPPER}} .qph-event-location' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .qph-event-location a' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'link_hover_color',
            [
                'label'     => __('Color Hover', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .qph-event-location a:hover' => 'color: {{VALUE}};',
                ],
                'condition' => [
                    'link_to_archive' => 'yes',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'location_typography',
                'selector' => '{{WRAPPER}} .qph-event-location',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $event_id = $this->get_event_id();

        if (!$event_id) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<p class="qph-esb-placeholder">' . __('Ubicación del Evento', 'qph-single-builder') . '</p>';
            }
            return;
        }

        $location_id = get_post_meta($event_id, 'mec_location_id', true);

        if (!$location_id) {
            return;
        }

        $term = get_term($location_id, 'mec_location');

        if (!$term || is_wp_error($term)) {
            return;
        }

        $location_name = $term->name;
        $location_url = get_term_link($term);

        echo '<div class="qph-event-location">';

        if ($settings['show_icon'] === 'yes') {
            \Elementor\Icons_Manager::render_icon($settings['icon'], ['aria-hidden' => 'true']);
        }

        if ($settings['link_to_archive'] === 'yes' && !is_wp_error($location_url)) {
            echo '<a href="' . esc_url($location_url) . '">' . esc_html($location_name) . '</a>';
        } else {
            echo '<span>' . esc_html($location_name) . '</span>';
        }

        if ($settings['show_address'] === 'yes') {
            $address = get_post_meta($event_id, 'qph_place', true);
            if ($address) {
                echo '<div class="qph-event-address">' . esc_html($address) . '</div>';
            }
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