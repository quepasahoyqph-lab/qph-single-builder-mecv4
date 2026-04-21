<?php
/**
 * Widget: Event Category
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Category extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_category';
    }

    public function get_title() {
        return __('Categoría del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-tags';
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
            'link_to_archive',
            [
                'label'        => __('Enlazar a Archivo', 'qph-single-builder'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'separator',
            [
                'label'   => __('Separador', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::TEXT,
                'default' => ', ',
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
                    '{{WRAPPER}} .qph-event-category' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .qph-event-category a' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'link_hover_color',
            [
                'label'     => __('Color Hover', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .qph-event-category a:hover' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'category_typography',
                'selector' => '{{WRAPPER}} .qph-event-category',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $event_id = $this->get_event_id();

        if (!$event_id) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<p class="qph-esb-placeholder">' . __('Categoría', 'qph-single-builder') . '</p>';
            }
            return;
        }

        $categories = get_the_terms($event_id, 'mec_category');

        if (!$categories || is_wp_error($categories)) {
            return;
        }

        echo '<div class="qph-event-category">';

        if ($settings['show_icon'] === 'yes') {
            echo '<i class="fas fa-tag"></i> ';
        }

        $cat_links = array();

        foreach ($categories as $cat) {
            if ($settings['link_to_archive'] === 'yes') {
                $cat_links[] = '<a href="' . esc_url(get_term_link($cat)) . '">' . esc_html($cat->name) . '</a>';
            } else {
                $cat_links[] = '<span>' . esc_html($cat->name) . '</span>';
            }
        }

        echo implode(esc_html($settings['separator']), $cat_links);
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