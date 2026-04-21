<?php
/**
 * Widget: Event Featured Image
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Image extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_image';
    }

    public function get_title() {
        return __('Imagen del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-image';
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
            'image_size',
            [
                'label'   => __('Tamaño de Imagen', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'large',
                'options' => [
                    'thumbnail' => __('Miniatura', 'qph-single-builder'),
                    'medium'    => __('Mediano', 'qph-single-builder'),
                    'large'     => __('Grande', 'qph-single-builder'),
                    'full'      => __('Completo', 'qph-single-builder'),
                ],
            ]
        );

        $this->add_control(
            'link_to',
            [
                'label'   => __('Enlazar a', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'none',
                'options' => [
                    'none'  => __('Ninguno', 'qph-single-builder'),
                    'file'  => __('Archivo de Imagen', 'qph-single-builder'),
                    'event' => __('Evento', 'qph-single-builder'),
                ],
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

        $this->add_responsive_control(
            'width',
            [
                'label'      => __('Ancho', 'qph-single-builder'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%', 'vw'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 1200],
                    '%'  => ['min' => 0, 'max' => 100],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .qph-event-image img' => 'width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'height',
            [
                'label'      => __('Alto', 'qph-single-builder'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'vh'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 800],
                    'vh' => ['min' => 0, 'max' => 100],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .qph-event-image img' => 'height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'object_fit',
            [
                'label'     => __('Ajuste de Objeto', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::SELECT,
                'default'   => 'cover',
                'options'   => [
                    'cover'   => __('Cubrir', 'qph-single-builder'),
                    'contain' => __('Contener', 'qph-single-builder'),
                    'fill'    => __('Llenar', 'qph-single-builder'),
                ],
                'selectors' => [
                    '{{WRAPPER}} .qph-event-image img' => 'object-fit: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'image_border',
                'selector' => '{{WRAPPER}} .qph-event-image img',
            ]
        );

        $this->add_responsive_control(
            'border_radius',
            [
                'label'      => __('Radio del Borde', 'qph-single-builder'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .qph-event-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'image_shadow',
                'selector' => '{{WRAPPER}} .qph-event-image img',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $event_id = $this->get_event_id();

        if (!$event_id) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="qph-esb-placeholder">' . __('Imagen del Evento', 'qph-single-builder') . '</div>';
            }
            return;
        }

        if (!has_post_thumbnail($event_id)) {
            return;
        }

        $image = get_the_post_thumbnail($event_id, $settings['image_size']);

        echo '<div class="qph-event-image">';

        switch ($settings['link_to']) {
            case 'file':
                $image_url = get_the_post_thumbnail_url($event_id, 'full');
                echo '<a href="' . esc_url($image_url) . '" target="_blank">' . $image . '</a>';
                break;

            case 'event':
                echo '<a href="' . get_permalink($event_id) . '">' . $image . '</a>';
                break;

            default:
                echo $image;
                break;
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