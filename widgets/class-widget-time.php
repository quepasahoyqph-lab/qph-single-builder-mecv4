<?php
/**
 * Widget: Event Time
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Time extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_time';
    }

    public function get_title() {
        return __('Horario del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-clock-o';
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
            'time_format',
            [
                'label'   => __('Formato', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => '12h',
                'options' => [
                    '12h' => __('12 horas (4:00 p.m.)', 'qph-single-builder'),
                    '24h' => __('24 horas (16:00)', 'qph-single-builder'),
                ],
            ]
        );

        $this->add_control(
            'show_range',
            [
                'label'        => __('Mostrar Rango', 'qph-single-builder'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => __('Sí', 'qph-single-builder'),
                'label_off'    => __('No', 'qph-single-builder'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('Mostrar hora de inicio y fin', 'qph-single-builder'),
            ]
        );

        $this->add_control(
            'show_icon',
            [
                'label'        => __('Mostrar Icono', 'qph-single-builder'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => __('Sí', 'qph-single-builder'),
                'label_off'    => __('No', 'qph-single-builder'),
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
                    'value'   => 'fas fa-clock',
                    'library' => 'fa-solid',
                ],
                'condition' => [
                    'show_icon' => 'yes',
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
                    '{{WRAPPER}} .qph-event-time' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'time_typography',
                'selector' => '{{WRAPPER}} .qph-event-time',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $event_id = $this->get_event_id();

        if (!$event_id) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<p class="qph-esb-placeholder">' . __('Horario del Evento', 'qph-single-builder') . '</p>';
            }
            return;
        }

        $allday = get_post_meta($event_id, 'mec_allday', true);
        
        if ($allday == '1') {
            echo '<div class="qph-event-time">';
            if ($settings['show_icon'] === 'yes') {
                \Elementor\Icons_Manager::render_icon($settings['icon'], ['aria-hidden' => 'true']);
            }
            echo '<span>' . __('Todo el día', 'qph-single-builder') . '</span>';
            echo '</div>';
            return;
        }

        $start_time = get_post_meta($event_id, 'mec_start_time', true);
        $end_time = get_post_meta($event_id, 'mec_end_time', true);

        if (!$start_time) {
            return;
        }

        $output = $this->format_time($start_time, $settings['time_format']);

        if ($settings['show_range'] === 'yes' && $end_time && $end_time !== $start_time) {
            $output .= ' - ' . $this->format_time($end_time, $settings['time_format']);
        }

        echo '<div class="qph-event-time">';
        
        if ($settings['show_icon'] === 'yes') {
            \Elementor\Icons_Manager::render_icon($settings['icon'], ['aria-hidden' => 'true']);
        }

        echo '<span>' . esc_html($output) . '</span>';
        echo '</div>';
    }

    private function format_time($time_str, $format) {
        if (!$time_str) return '';

        $parts = explode(':', $time_str);
        $h = isset($parts[0]) ? (int) $parts[0] : 0;
        $m = isset($parts[1]) ? (int) $parts[1] : 0;

        if ($format === '24h') {
            return sprintf('%02d:%02d', $h, $m);
        }

        // 12h format
        $ampm = ($h >= 12) ? 'p.m.' : 'a.m.';
        $h12 = $h % 12;
        if ($h12 === 0) $h12 = 12;

        return sprintf('%d:%02d %s', $h12, $m, $ampm);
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