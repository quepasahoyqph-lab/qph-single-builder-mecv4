<?php
/**
 * Widget: Event Content/Description
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Content extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_content';
    }

    public function get_title() {
        return __('Descripción del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-post-content';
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
            'content_type',
            [
                'label'   => __('Tipo de Contenido', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'content',
                'options' => [
                    'content' => __('Contenido Completo', 'qph-single-builder'),
                    'excerpt' => __('Extracto', 'qph-single-builder'),
                ],
            ]
        );

        $this->add_control(
            'excerpt_length',
            [
                'label'     => __('Longitud del Extracto', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::NUMBER,
                'default'   => 55,
                'condition' => [
                    'content_type' => 'excerpt',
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

        $this->add_control(
            'text_color',
            [
                'label'     => __('Color', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .qph-event-content' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'content_typography',
                'selector' => '{{WRAPPER}} .qph-event-content',
            ]
        );

        $this->add_responsive_control(
            'text_align',
            [
                'label'     => __('Alineación', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::CHOOSE,
                'options'   => [
                    'left'    => ['title' => __('Izquierda', 'qph-single-builder'), 'icon' => 'eicon-text-align-left'],
                    'center'  => ['title' => __('Centro', 'qph-single-builder'), 'icon' => 'eicon-text-align-center'],
                    'right'   => ['title' => __('Derecha', 'qph-single-builder'), 'icon' => 'eicon-text-align-right'],
                    'justify' => ['title' => __('Justificado', 'qph-single-builder'), 'icon' => 'eicon-text-align-justify'],
                ],
                'selectors' => [
                    '{{WRAPPER}} .qph-event-content' => 'text-align: {{VALUE}};',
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
                echo '<div class="qph-esb-placeholder">' . __('Descripción del Evento', 'qph-single-builder') . '</div>';
            }
            return;
        }

        $post = get_post($event_id);

        if (!$post) {
            return;
        }

        echo '<div class="qph-event-content">';

        if ($settings['content_type'] === 'excerpt') {
            $excerpt = has_excerpt($event_id) 
                ? get_the_excerpt($event_id) 
                : wp_trim_words($post->post_content, $settings['excerpt_length']);
            echo wp_kses_post($excerpt);
        } else {
            echo apply_filters('the_content', $post->post_content);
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