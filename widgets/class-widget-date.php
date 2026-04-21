<?php
/**
 * Widget: Event Date
 */

if (!defined('ABSPATH')) {
    exit;
}

class QPH_ESB_Widget_Date extends \Elementor\Widget_Base {

    public function get_name() {
        return 'qph_esb_date';
    }

    public function get_title() {
        return __('Fecha del Evento', 'qph-single-builder');
    }

    public function get_icon() {
        return 'eicon-calendar';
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
            'date_format',
            [
                'label'   => __('Formato', 'qph-single-builder'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'full',
                'options' => [
                    'full'   => __('Completo (Lun 05 Ene - Dom 11 Ene)', 'qph-single-builder'),
                    'short'  => __('Corto (05/01/2026)', 'qph-single-builder'),
                    'badge'  => __('Badge (05 ENE)', 'qph-single-builder'),
                    'custom' => __('Personalizado', 'qph-single-builder'),
                ],
            ]
        );

        $this->add_control(
            'custom_format',
            [
                'label'       => __('Formato Personalizado', 'qph-single-builder'),
                'type'        => \Elementor\Controls_Manager::TEXT,
                'default'     => 'j F Y',
                'description' => __('Usa formato de fecha PHP', 'qph-single-builder'),
                'condition'   => [
                    'date_format' => 'custom',
                ],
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
                    'value'   => 'fas fa-calendar-alt',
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
                'label'     => __('Color del Texto', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .qph-event-date' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'icon_color',
            [
                'label'     => __('Color del Icono', 'qph-single-builder'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .qph-event-date i' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .qph-event-date svg' => 'fill: {{VALUE}};',
                ],
                'condition' => [
                    'show_icon' => 'yes',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'date_typography',
                'selector' => '{{WRAPPER}} .qph-event-date',
            ]
        );

        $this->add_responsive_control(
            'icon_size',
            [
                'label'      => __('Tamaño del Icono', 'qph-single-builder'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 10, 'max' => 100],
                    'em' => ['min' => 0.5, 'max' => 5],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .qph-event-date i' => 'font-size: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .qph-event-date svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
                'condition'  => [
                    'show_icon' => 'yes',
                ],
            ]
        );

        $this->add_responsive_control(
            'icon_spacing',
            [
                'label'      => __('Espacio del Icono', 'qph-single-builder'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 50],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .qph-event-date i, {{WRAPPER}} .qph-event-date svg' => 'margin-right: {{SIZE}}{{UNIT}};',
                ],
                'condition'  => [
                    'show_icon' => 'yes',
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
                echo '<p class="qph-esb-placeholder">' . __('Fecha del Evento', 'qph-single-builder') . '</p>';
            }
            return;
        }

        $start_date = get_post_meta($event_id, 'mec_start_date', true);
        $end_date = get_post_meta($event_id, 'mec_end_date', true);

        if (!$start_date) {
            return;
        }

        $date_output = $this->format_date($start_date, $end_date, $settings);

        echo '<div class="qph-event-date">';
        
        if ($settings['show_icon'] === 'yes') {
            \Elementor\Icons_Manager::render_icon($settings['icon'], ['aria-hidden' => 'true']);
        }

        echo '<span class="qph-date-text">' . esc_html($date_output) . '</span>';
        echo '</div>';
    }

    private function format_date($start, $end, $settings) {
        $start_ts = strtotime($start);
        $end_ts = strtotime($end);

        switch ($settings['date_format']) {
            case 'badge':
                $day = date_i18n('d', $start_ts);
                $month = strtoupper(date_i18n('M', $start_ts));
                return $day . ' ' . $month;

            case 'short':
                return date_i18n('d/m/Y', $start_ts);

            case 'custom':
                return date_i18n($settings['custom_format'], $start_ts);

            case 'full':
            default:
                if ($start === $end || empty($end)) {
                    return date_i18n('D d M Y', $start_ts);
                }

                if (date('mY', $start_ts) === date('mY', $end_ts)) {
                    return date_i18n('D d', $start_ts) . ' - ' . date_i18n('d M Y', $end_ts);
                }

                return date_i18n('D d M', $start_ts) . ' - ' . date_i18n('D d M Y', $end_ts);
        }
    }

    protected function get_event_id() {
        if (\Elementor\Plugin::$instance->editor->is_edit_mode() || 
            (isset($_GET['preview_id']) && !empty($_GET['preview_id']))) {
            $settings = get_option('mec_options', array());
            $custom_event = isset($settings['settings']['custom_event_for_set_settings'])
                ? (int) $settings['settings']['custom_event_for_set_settings']
                : 0;

            if ($custom_event) {
                return $custom_event;
            }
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