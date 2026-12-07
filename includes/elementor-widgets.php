<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Common Elementor base for all public ZAU interfaces.
 * Every widget wraps the existing shortcode so business logic stays in one place,
 * while Elementor owns the visual layer through scoped selectors/CSS variables.
 */
abstract class ZAU_Union_Elementor_Widget_Base extends \Elementor\Widget_Base {
    public function get_categories() { return ['zau-union']; }
    public function get_keywords() { return ['ZAU', 'AQNIET', 'профсоюз', 'личный кабинет', 'форма', 'документы']; }

    /** true, когда страницу открывает обычный посетитель: списки для панели Elementor тогда не нужны. */
    protected static function is_visitor_view() {
        if (is_admin() || wp_doing_ajax()) { return false; }
        if (isset($_GET['elementor-preview'])) { return false; }
        return !(class_exists('\\Elementor\\Plugin') && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode());
    }

    protected function get_form_options() {
        if (self::is_visitor_view()) { return [0 => 'Основная активная форма']; }
        global $wpdb;
        $table = $wpdb->prefix . 'zau_union_forms';
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
        if ($exists !== $table) { return [0 => 'Основная активная форма']; }
        $rows = $wpdb->get_results("SELECT id,name,active FROM {$table} ORDER BY active DESC,id ASC");
        $options = [0 => 'Основная активная форма'];
        foreach ((array)$rows as $row) {
            $options[(int)$row->id] = '#' . (int)$row->id . ' — ' . $row->name . ((int)$row->active ? '' : ' (отключена)');
        }
        return $options;
    }

    protected function render_shortcode_in_wrapper($shortcode, $extra_classes = '') {
        $classes = trim('zau-elementor-interface zau-aqniet-blue zau-elementor-' . sanitize_html_class($this->get_name()) . ' ' . $extra_classes);
        $output = do_shortcode($shortcode);
        // Safety net: if a shortcode attribute ever contains characters that
        // break WordPress's [tag] parsing, do_shortcode() leaves the raw,
        // unparsed tag text in the output instead of real HTML — never show
        // that broken text on the live page.
        if (strpos($output, '[zau_union_') !== false) { $output = ''; }
        echo '<div class="' . esc_attr($classes) . '">';
        echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
    }

    protected function register_common_content_controls() {
        $this->start_controls_section('zau_content_display', ['label' => 'Отображение']);
        $this->add_control('hide_native_heading', [
            'label' => 'Скрыть встроенный заголовок',
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'label_on' => 'Да', 'label_off' => 'Нет', 'return_value' => 'yes', 'default' => '',
            'selectors' => [
                '{{WRAPPER}} .zau-elementor-interface > .zau-union-panel > h2' => 'display:none;',
                '{{WRAPPER}} .zau-elementor-interface .zau-union-form-head' => 'display:none;',
                '{{WRAPPER}} .zau-elementor-interface .zau-org-registry-head > div' => 'display:none;',
                '{{WRAPPER}} .zau-elementor-interface .zau-public-head' => 'display:none;',
            ],
        ]);
        $this->add_control('hide_descriptions', [
            'label' => 'Скрыть поясняющие тексты',
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'label_on' => 'Да', 'label_off' => 'Нет', 'return_value' => 'yes', 'default' => '',
            'selectors' => [
                '{{WRAPPER}} .zau-elementor-interface .zau-union-panel > p' => 'display:none;',
                '{{WRAPPER}} .zau-elementor-interface .zau-union-form-head p' => 'display:none;',
                '{{WRAPPER}} .zau-elementor-interface .zau-section-head p' => 'display:none;',
                '{{WRAPPER}} .zau-elementor-interface .zau-org-registry-head p' => 'display:none;',
            ],
        ]);
        $toggles = [
            'hide_icons' => ['Скрыть значки', '{{WRAPPER}} .zau-elementor-interface .zau-doc-icon, {{WRAPPER}} .zau-elementor-interface .zau-cabinet-avatar, {{WRAPPER}} .zau-elementor-interface .zau-public-icon'],
            'hide_statuses' => ['Скрыть статусы', '{{WRAPPER}} .zau-elementor-interface .zau-doc-state, {{WRAPPER}} .zau-elementor-interface .zau-member-status, {{WRAPPER}} .zau-elementor-interface .zau-submission-status, {{WRAPPER}} .zau-elementor-interface .zau-public-status'],
            'hide_metadata' => ['Скрыть номера, даты и метаданные', '{{WRAPPER}} .zau-elementor-interface .zau-doc-card dl, {{WRAPPER}} .zau-elementor-interface .zau-submission-row small, {{WRAPPER}} .zau-elementor-interface .zau-my-doc small'],
            'hide_primary_actions' => ['Скрыть основные кнопки', '{{WRAPPER}} .zau-elementor-interface .zau-union-button:not(.zau-secondary-button), {{WRAPPER}} .zau-elementor-interface .zau-bin-button'],
            'hide_secondary_actions' => ['Скрыть дополнительные кнопки', '{{WRAPPER}} .zau-elementor-interface .zau-secondary-button, {{WRAPPER}} .zau-elementor-interface .zau-link-button, {{WRAPPER}} .zau-elementor-interface .zau-registry-doc-button'],
            'hide_empty_states' => ['Скрыть пустые состояния', '{{WRAPPER}} .zau-elementor-interface .zau-empty-state'],
            'hide_required_marks' => ['Скрыть звёздочки обязательных полей', '{{WRAPPER}} .zau-elementor-interface .zau-required-mark'],
            'hide_branch_details' => ['Скрыть карточку реквизитов филиала', '{{WRAPPER}} .zau-elementor-interface .zau-branch-summary'],
            'hide_bin_suggestions' => ['Скрыть подсказки поиска по БИН', '{{WRAPPER}} .zau-elementor-interface .zau-bin-suggestions, {{WRAPPER}} .zau-elementor-interface .zau-bin-status'],
            'hide_signature_clear' => ['Скрыть кнопку очистки подписи', '{{WRAPPER}} .zau-elementor-interface [data-zau-clear-signature]'],
            'hide_profile_block' => ['Скрыть шапку профиля', '{{WRAPPER}} .zau-elementor-interface .zau-cabinet-hero'],
            'hide_navigation_block' => ['Скрыть навигацию кабинета', '{{WRAPPER}} .zau-elementor-interface .zau-cabinet-nav'],
            'hide_home_block' => ['Скрыть вкладку «Главная»', '{{WRAPPER}} .zau-elementor-interface #zau-home'],
            'hide_stats_block' => ['Скрыть статистику кабинета', '{{WRAPPER}} .zau-elementor-interface .zau-cabinet-stats'],
            'hide_documents_block' => ['Скрыть раздел документов', '{{WRAPPER}} .zau-elementor-interface #zau-documents'],
            'hide_submissions_block' => ['Скрыть раздел заявлений', '{{WRAPPER}} .zau-elementor-interface #zau-submissions'],
            'hide_card_block' => ['Скрыть личную карточку', '{{WRAPPER}} .zau-elementor-interface #zau-card'],
            'hide_benefits_block' => ['Скрыть акции и скидки', '{{WRAPPER}} .zau-elementor-interface #zau-benefits'],
            'hide_members_block' => ['Скрыть участников организации', '{{WRAPPER}} .zau-elementor-interface #zau-members'],
            'hide_registry_block' => ['Скрыть реестр организации', '{{WRAPPER}} .zau-elementor-interface #zau-registry'],
            'hide_info_block' => ['Скрыть материалы', '{{WRAPPER}} .zau-elementor-interface #zau-info'],
            'hide_logins_block' => ['Скрыть историю входов', '{{WRAPPER}} .zau-elementor-interface #zau-logins'],
            'hide_logout' => ['Скрыть выход', '{{WRAPPER}} .zau-elementor-interface .zau-cabinet-logout, {{WRAPPER}} .zau-elementor-interface .zau-cabinet-builder-logout'],
            'hide_registry_filters' => ['Скрыть фильтры реестра', '{{WRAPPER}} .zau-elementor-interface .zau-org-registry-filters'],
            'hide_registry_exports' => ['Скрыть панель экспорта', '{{WRAPPER}} .zau-elementor-interface .zau-org-registry-actions, {{WRAPPER}} .zau-elementor-interface .zau-registry-export-actions'],
            'hide_document_actions' => ['Скрыть просмотр и скачивание документов', '{{WRAPPER}} .zau-elementor-interface .zau-doc-actions, {{WRAPPER}} .zau-elementor-interface .zau-registry-doc-button, {{WRAPPER}} .zau-elementor-interface .zau-my-doc a'],
            'hide_modal' => ['Отключить всплывающий предпросмотр', '{{WRAPPER}} .zau-elementor-interface .zau-document-modal'],
        ];
        foreach ($toggles as $id=>$data) {
            $this->add_control($id, [
                'label'=>$data[0], 'type'=>\Elementor\Controls_Manager::SWITCHER,
                'label_on'=>'Да','label_off'=>'Нет','return_value'=>'yes','default'=>'',
                'selectors'=>[$data[1]=>'display:none!important;'],
            ]);
        }
        $this->end_controls_section();
    }

    protected function register_auth_method_controls() {
        $this->start_controls_section('zau_auth_methods', ['label'=>'Способы входа']);
        $this->add_control('enable_otp', ['label'=>'Одноразовый код','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('enable_pin', ['label'=>'Постоянный PIN','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('enable_password', ['label'=>'Логин и пароль','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('otp_email', ['label'=>'Код на email','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','condition'=>['enable_otp'=>'yes']]);
        $this->add_control('otp_phone', ['label'=>'Код по SMS','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','condition'=>['enable_otp'=>'yes']]);
        $this->add_control('default_method', ['label'=>'Открывать первым','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'otp','options'=>['otp'=>'Одноразовый код','pin'=>'Постоянный PIN','password'=>'Логин и пароль']]);
        $this->add_control('show_method_tabs', ['label'=>'Показывать вкладки','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_recovery', ['label'=>'Показывать восстановление','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_help', ['label'=>'Показывать кнопку справки «Как зарегистрироваться или войти?»','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_remember', ['label'=>'Показывать «Запомнить меня»','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('pin_device_only', ['label'=>'PIN без email на привязанном устройстве','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','condition'=>['enable_pin'=>'yes']]);
        $this->end_controls_section();
    }

    /** Тексты первого экрана: заголовок, пояснение, карточки «Зарегистрироваться» и «Войти», кнопка справки. */
    protected function register_auth_text_controls() {
        $C = \Elementor\Controls_Manager::class;
        $this->start_controls_section('zau_auth_texts', ['label' => 'Тексты первого экрана']);
        $this->add_control('texts_note', ['type' => $C::RAW_HTML, 'raw' => 'Оставьте поле пустым, чтобы использовалась стандартная надпись (она показана серым).', 'content_classes' => 'elementor-panel-alert elementor-panel-alert-info']);
        $fields = [
            'text_heading' => ['Главный заголовок', 'Личный кабинет профсоюза'],
            'text_description' => ['Пояснение под заголовком', 'Сначала выберите: создать новый кабинет или войти в существующий.'],
            'text_choice_title' => ['Вопрос над карточками', 'Что вы хотите сделать?'],
            'text_choice_text' => ['Пояснение под вопросом', 'После выбора откроется только нужный раздел.'],
            'text_register_title' => ['Карточка регистрации: название', 'Зарегистрироваться'],
            'text_register_text' => ['Карточка регистрации: подпись', 'Создать кабинет и заполнить заявление'],
            'text_register_icon' => ['Карточка регистрации: значок', '+'],
            'text_login_title' => ['Карточка входа: название', 'Войти'],
            'text_login_text' => ['Карточка входа: подпись', 'Открыть существующий личный кабинет'],
            'text_login_icon' => ['Карточка входа: значок', '↪'],
            'text_help_label' => ['Кнопка справки', 'Как зарегистрироваться или войти?'],
        ];
        foreach ($fields as $id => $f) {
            $this->add_control($id, ['label' => $f[0], 'type' => $C::TEXT, 'placeholder' => $f[1], 'label_block' => true]);
        }
        $this->end_controls_section();
    }

    protected function auth_text_attributes($settings) {
        $map = ['heading'=>'text_heading','description'=>'text_description','choice_title'=>'text_choice_title','choice_text'=>'text_choice_text','register_title'=>'text_register_title','register_text'=>'text_register_text','register_icon'=>'text_register_icon','login_title'=>'text_login_title','login_text'=>'text_login_text','login_icon'=>'text_login_icon','help_label'=>'text_help_label'];
        $out = '';
        foreach ($map as $attr => $key) {
            $v = trim((string)($settings[$key] ?? ''));
            if ($v !== '') { $out .= ' ' . $attr . '="' . esc_attr(str_replace(['"', '[', ']'], ['', '', ''], sanitize_text_field($v))) . '"'; }
        }
        return $out;
    }

    protected function auth_shortcode_attributes($settings) {
        $methods=[]; if(($settings['enable_otp']??'yes')==='yes')$methods[]='otp'; if(($settings['enable_pin']??'yes')==='yes')$methods[]='pin'; if(($settings['enable_password']??'yes')==='yes')$methods[]='password';
        $channels=[]; if(($settings['otp_email']??'yes')==='yes')$channels[]='email'; if(($settings['otp_phone']??'yes')==='yes')$channels[]='phone';
        return ' methods="'.esc_attr($methods?implode(',',$methods):'none').'" otp_channels="'.esc_attr($channels?implode(',',$channels):'none').'" default_method="'.esc_attr(sanitize_key($settings['default_method']??'otp')).'" show_tabs="'.((($settings['show_method_tabs']??'yes')==='yes')?'yes':'no').'" show_recovery="'.((($settings['show_recovery']??'yes')==='yes')?'yes':'no').'" show_remember="'.((($settings['show_remember']??'yes')==='yes')?'yes':'no').'" pin_device_only="'.((($settings['pin_device_only']??'yes')==='yes')?'yes':'no').'" show_help="'.((($settings['show_help']??'yes')==='yes')?'yes':'no').'"';
    }

    protected function register_style_controls() {
        $scope = '{{WRAPPER}} .zau-elementor-interface';
        $containers = $scope . ' .zau-union-panel, ' . $scope . ' .zau-union-form, ' . $scope . ' .zau-cabinet, ' . $scope . ' .zau-org-registry, ' . $scope . ' .zau-public-card, ' . $scope . ' .zau-my-docs, ' . $scope . ' .zau-cabinet-builder-block';
        $cards = $scope . ' .zau-doc-card, ' . $scope . ' .zau-info-card, ' . $scope . ' .zau-submission-row, ' . $scope . ' .zau-org-member-card, ' . $scope . ' .zau-cabinet-stats>div, ' . $scope . ' .zau-registry-doc, ' . $scope . ' .zau-my-doc, ' . $scope . ' .zau-empty-state, ' . $scope . ' .zau-cabinet-section, ' . $scope . ' .zau-org-members';
        $inputs = $scope . ' input[type="text"], ' . $scope . ' input[type="email"], ' . $scope . ' input[type="password"], ' . $scope . ' input[type="tel"], ' . $scope . ' input[type="number"], ' . $scope . ' input[type="date"], ' . $scope . ' input[type="search"], ' . $scope . ' textarea, ' . $scope . ' select';
        $primary_buttons = $scope . ' .zau-union-button:not(.zau-secondary-button), ' . $scope . ' .zau-bin-button';
        $secondary_buttons = $scope . ' .zau-secondary-button, ' . $scope . ' .zau-registry-doc-button';
        $primary_hover = $scope . ' .zau-union-button:not(.zau-secondary-button):hover, ' . $scope . ' .zau-union-button:not(.zau-secondary-button):focus, ' . $scope . ' .zau-bin-button:hover, ' . $scope . ' .zau-bin-button:focus';
        $secondary_hover = $scope . ' .zau-secondary-button:hover, ' . $scope . ' .zau-secondary-button:focus, ' . $scope . ' .zau-registry-doc-button:hover, ' . $scope . ' .zau-registry-doc-button:focus';

        $this->start_controls_section('zau_style_layout', ['label' => 'Контейнер и ширина', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_responsive_control('zau_max_width', [
            'label' => 'Максимальная ширина', 'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px','%','vw'], 'range' => ['px'=>['min'=>280,'max'=>1800],'%'=>['min'=>20,'max'=>100],'vw'=>['min'=>20,'max'=>100]],
            'selectors' => [$containers => 'max-width:{{SIZE}}{{UNIT}}; width:100%;'],
        ]);
        $this->add_responsive_control('zau_outer_margin', [
            'label' => 'Внешние отступы', 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => ['px','em','%'],
            'selectors' => [$containers => 'margin:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('zau_container_padding', [
            'label' => 'Внутренние отступы', 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => ['px','em','%'],
            'selectors' => [$containers => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_control('zau_container_background', [
            'label' => 'Фон контейнера', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$containers => 'background:{{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'zau_container_border', 'selector' => $containers,
        ]);
        $this->add_responsive_control('zau_container_radius', [
            'label' => 'Скругление', 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => ['px','%'],
            'selectors' => [$containers => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'zau_container_shadow', 'selector' => $containers,
        ]);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_palette', ['label' => 'Цветовая схема', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        // Палитра управляет обеими системами переменных: --zau-e-* (Elementor) и --zau-* (дизайн AQNIET),
        // иначе кнопки, вкладки и карточки продолжают читать фирменный синий и не реагируют на выбор цвета.
        $palette = [
            'zau_accent' => ['Акцентный цвет', ['--zau-e-accent','--zau-brand','--zau-primary']],
            'zau_accent_hover' => ['Акцент при наведении', ['--zau-e-accent-hover','--zau-brand-dark','--zau-brand-hover']],
            'zau_accent_soft' => ['Светлый акцентный фон', ['--zau-e-accent-soft','--zau-brand-soft','--zau-brand-faint']],
            'zau_surface' => ['Фон карточек', ['--zau-e-surface','--zau-surface']],
            'zau_surface_alt' => ['Дополнительный фон', ['--zau-e-surface-alt','--zau-surface-alt']],
            'zau_text' => ['Основной текст', ['--zau-e-text','--zau-ink','--zau-text']],
            'zau_muted' => ['Вторичный текст', ['--zau-e-muted','--zau-muted']],
            'zau_border_color' => ['Цвет границ', ['--zau-e-border','--zau-border']],
            'zau_success' => ['Успешный статус', ['--zau-e-success','--zau-success']],
            'zau_danger' => ['Ошибка / отозван', ['--zau-e-danger','--zau-danger']],
        ];
        foreach ($palette as $id => $data) {
            $css = '';
            foreach ($data[1] as $var) { $css .= $var . ':{{VALUE}};'; }
            $this->add_control($id, [
                'label' => $data[0], 'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [$scope => $css],
            ]);
        }
        $this->end_controls_section();

        $this->start_controls_section('zau_style_typography', ['label' => 'Тексты и заголовки', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_heading_color', [
            'label' => 'Цвет заголовков', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$scope . ' h1, ' . $scope . ' h2, ' . $scope . ' h3, ' . $scope . ' h4' => 'color:{{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'zau_heading_typography', 'label' => 'Типографика заголовков',
            'selector' => $scope . ' h1, ' . $scope . ' h2, ' . $scope . ' h3, ' . $scope . ' h4',
        ]);
        $this->add_control('zau_text_color', [
            'label' => 'Цвет текста', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$scope => 'color:{{VALUE}};', $scope . ' p, ' . $scope . ' dd, ' . $scope . ' td' => 'color:{{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'zau_text_typography', 'label' => 'Типографика текста', 'selector' => $scope,
        ]);
        $this->add_control('zau_muted_color', [
            'label' => 'Цвет пояснений', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$scope . ' small, ' . $scope . ' .zau-muted, ' . $scope . ' .zau-section-head p, ' . $scope . ' .zau-cabinet-person p, ' . $scope . ' dt' => 'color:{{VALUE}};'],
        ]);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_forms', ['label' => 'Формы и поля', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_label_color', [
            'label' => 'Цвет подписей полей', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$scope . ' label, ' . $scope . ' .zau-org-registry-filters label' => 'color:{{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'zau_label_typography', 'label' => 'Типографика подписей', 'selector' => $scope . ' label, ' . $scope . ' .zau-org-registry-filters label',
        ]);
        $this->add_control('zau_input_text', [
            'label' => 'Цвет текста в полях', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$inputs => 'color:{{VALUE}};'],
        ]);
        $this->add_control('zau_input_bg', [
            'label' => 'Фон полей', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$inputs => 'background-color:{{VALUE}};'],
        ]);
        $this->add_control('zau_input_border_color', [
            'label' => 'Граница полей', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$inputs => 'border-color:{{VALUE}};'],
        ]);
        $this->add_control('zau_input_focus_color', [
            'label' => 'Граница при фокусе', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$inputs . ':focus' => 'border-color:{{VALUE}}; outline:2px solid {{VALUE}}; outline-offset:1px;'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'zau_input_typography', 'label' => 'Типографика полей', 'selector' => $inputs,
        ]);
        $this->add_responsive_control('zau_input_padding', [
            'label' => 'Отступы полей', 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => ['px','em'],
            'selectors' => [$inputs => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('zau_input_radius', [
            'label' => 'Скругление полей', 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => ['px','%'],
            'selectors' => [$inputs => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('zau_field_spacing', [
            'label' => 'Расстояние между полями', 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => ['px','em'],
            'range' => ['px'=>['min'=>0,'max'=>80],'em'=>['min'=>0,'max'=>6,'step'=>0.1]],
            'selectors' => [$scope . ' .zau-form-field' => 'margin-bottom:{{SIZE}}{{UNIT}};'],
        ]);
        $this->add_control('zau_signature_bg', [
            'label' => 'Фон поля подписи', 'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [$scope . ' .zau-signature-wrap, ' . $scope . ' .zau-signature-canvas' => 'background-color:{{VALUE}};'],
        ]);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_primary_button', ['label' => 'Основные кнопки', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'zau_button_typography', 'selector' => $primary_buttons,
        ]);
        $this->start_controls_tabs('zau_button_tabs');
        $this->start_controls_tab('zau_button_normal', ['label' => 'Обычная']);
        $this->add_control('zau_button_text_color', ['label'=>'Текст','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$primary_buttons=>'color:{{VALUE}}!important;']]);
        $this->add_control('zau_button_bg', ['label'=>'Фон','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$primary_buttons=>'background-color:{{VALUE}};']]);
        $this->add_control('zau_button_border_color', ['label'=>'Граница','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$primary_buttons=>'border-color:{{VALUE}}; border-style:solid;']]);
        $this->end_controls_tab();
        $this->start_controls_tab('zau_button_hover', ['label' => 'Наведение']);
        $this->add_control('zau_button_hover_text', ['label'=>'Текст','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$primary_hover=>'color:{{VALUE}}!important;']]);
        $this->add_control('zau_button_hover_bg', ['label'=>'Фон','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$primary_hover=>'background-color:{{VALUE}};']]);
        $this->add_control('zau_button_hover_border', ['label'=>'Граница','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$primary_hover=>'border-color:{{VALUE}};']]);
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->add_responsive_control('zau_button_padding', [
            'label'=>'Отступы','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','em'],
            'selectors'=>[$primary_buttons=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('zau_button_radius', [
            'label'=>'Скругление','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],
            'selectors'=>[$primary_buttons=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name'=>'zau_button_shadow','selector'=>$primary_buttons]);
        $this->add_responsive_control('zau_button_border_width', [
            'label'=>'Толщина границы','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px'],
            'selectors'=>[$primary_buttons=>'border-style:solid; border-width:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('zau_button_min_height', [
            'label'=>'Минимальная высота','type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>32,'max'=>90]],
            'selectors'=>[$primary_buttons=>'min-height:{{SIZE}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('zau_button_width', [
            'label'=>'Ширина кнопок','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'','options'=>[''=>'Авто','100%'=>'На всю ширину'],
            'selectors'=>[$primary_buttons=>'width:{{VALUE}};'],
        ]);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_secondary_button', ['label' => 'Дополнительные кнопки и ссылки', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_secondary_typography','selector'=>$secondary_buttons]);
        $this->start_controls_tabs('zau_secondary_tabs');
        $this->start_controls_tab('zau_secondary_normal', ['label'=>'Обычная']);
        $this->add_control('zau_secondary_text', ['label'=>'Цвет текста','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$secondary_buttons=>'color:{{VALUE}}!important;']]);
        $this->add_control('zau_secondary_bg', ['label'=>'Фон','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$secondary_buttons=>'background-color:{{VALUE}};']]);
        $this->add_control('zau_secondary_border_color', ['label'=>'Граница','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$secondary_buttons=>'border-color:{{VALUE}}; border-style:solid;']]);
        $this->end_controls_tab();
        $this->start_controls_tab('zau_secondary_hover_tab', ['label'=>'Наведение']);
        $this->add_control('zau_secondary_hover_text', ['label'=>'Цвет текста','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$secondary_hover=>'color:{{VALUE}}!important;']]);
        $this->add_control('zau_secondary_hover', ['label'=>'Фон','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$secondary_hover=>'background-color:{{VALUE}};']]);
        $this->add_control('zau_secondary_hover_border', ['label'=>'Граница','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$secondary_hover=>'border-color:{{VALUE}};']]);
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->add_responsive_control('zau_secondary_padding', ['label'=>'Отступы','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','em'],'selectors'=>[$secondary_buttons=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('zau_secondary_radius', ['label'=>'Скругление','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$secondary_buttons=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name'=>'zau_secondary_shadow','selector'=>$secondary_buttons]);
        $this->add_control('zau_link_color', ['label'=>'Цвет текстовых ссылок','type'=>\Elementor\Controls_Manager::COLOR,'separator'=>'before','selectors'=>[$scope.' a:not(.zau-union-button):not(.zau-registry-doc-button), '.$scope.' .zau-link-button'=>'color:{{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_cards', ['label' => 'Карточки и разделы', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_card_bg', ['label'=>'Фон','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$cards=>'background:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name'=>'zau_card_border','selector'=>$cards]);
        $this->add_responsive_control('zau_card_radius', ['label'=>'Скругление','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$cards=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('zau_card_padding', ['label'=>'Отступы','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','em'],'selectors'=>[$cards=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name'=>'zau_card_shadow','selector'=>$cards]);
        $this->add_responsive_control('zau_card_gap', ['label'=>'Расстояние между карточками','type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px','em'],'range'=>['px'=>['min'=>0,'max'=>60],'em'=>['min'=>0,'max'=>5,'step'=>0.1]],'selectors'=>[$scope.' .zau-doc-grid, '.$scope.' .zau-info-list, '.$scope.' .zau-submission-list, '.$scope.' .zau-org-member-list'=>'gap:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('zau_docs_columns', ['label'=>'Колонок документов','type'=>\Elementor\Controls_Manager::SELECT,'options'=>['1'=>'1','2'=>'2','3'=>'3','4'=>'4'],'selectors'=>[$scope.' .zau-doc-grid'=>'grid-template-columns:repeat({{VALUE}},minmax(0,1fr));']]);
        $this->end_controls_section();

        // Карточки «Зарегистрироваться / Войти» и переключатель способов входа «Код / PIN / Пароль».
        $card=$scope.' .zau-auth-flow-tab';
        $card_hover=$card.':hover, '.$card.':focus';
        $card_active=$card.'.is-active';
        $C=\Elementor\Controls_Manager::class;
        $this->start_controls_section('zau_style_auth_choice', ['label' => 'Выбор: войти или зарегистрироваться', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_choice_heading', ['label'=>'Карточки «Зарегистрироваться» и «Войти»','type'=>\Elementor\Controls_Manager::HEADING]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_choice_title_typography','label'=>'Типографика названия','selector'=>$card.' strong']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_choice_text_typography','label'=>'Типографика подписи','selector'=>$card.' small']);
        $this->start_controls_tabs('zau_choice_tabs');
        $this->start_controls_tab('zau_choice_normal', ['label'=>'Обычная']);
        $this->add_control('zau_choice_text', ['label'=>'Цвет названия','type'=>$C::COLOR,'selectors'=>[$card.' strong'=>'color:{{VALUE}};']]);
        $this->add_control('zau_choice_sub', ['label'=>'Цвет подписи','type'=>$C::COLOR,'selectors'=>[$card.' small'=>'color:{{VALUE}};']]);
        $this->add_control('zau_choice_bg', ['label'=>'Фон','type'=>$C::COLOR,'selectors'=>[$card=>'background:{{VALUE}};']]);
        $this->add_control('zau_choice_border', ['label'=>'Граница','type'=>$C::COLOR,'selectors'=>[$card=>'border-color:{{VALUE}};']]);
        $this->add_control('zau_choice_icon_bg', ['label'=>'Фон значка','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-auth-flow-number, '.$scope.' .zau-auth-flow-icon'=>'background:{{VALUE}};']]);
        $this->add_control('zau_choice_icon_color', ['label'=>'Цвет значка','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-auth-flow-number, '.$scope.' .zau-auth-flow-icon'=>'color:{{VALUE}};']]);
        $this->end_controls_tab();
        $this->start_controls_tab('zau_choice_hover_tab', ['label'=>'Наведение']);
        $hov=function($suffix) use ($card){return $card.':hover'.$suffix.', '.$card.':focus'.$suffix;};
        $this->add_control('zau_choice_hover_text', ['label'=>'Цвет названия','type'=>$C::COLOR,'selectors'=>[$hov(' strong')=>'color:{{VALUE}};']]);
        $this->add_control('zau_choice_hover_sub', ['label'=>'Цвет подписи','type'=>$C::COLOR,'selectors'=>[$hov(' small')=>'color:{{VALUE}};']]);
        $this->add_control('zau_choice_hover_bg', ['label'=>'Фон','type'=>$C::COLOR,'selectors'=>[$card_hover=>'background:{{VALUE}};']]);
        $this->add_control('zau_choice_hover_border', ['label'=>'Граница','type'=>$C::COLOR,'selectors'=>[$card_hover=>'border-color:{{VALUE}};']]);
        $this->add_control('zau_choice_hover_icon_bg', ['label'=>'Фон значка','type'=>$C::COLOR,'selectors'=>[$hov(' .zau-auth-flow-number')=>'background:{{VALUE}};',$hov(' .zau-auth-flow-icon')=>'background:{{VALUE}};']]);
        $this->add_control('zau_choice_hover_icon_color', ['label'=>'Цвет значка','type'=>$C::COLOR,'selectors'=>[$hov(' .zau-auth-flow-number')=>'color:{{VALUE}};',$hov(' .zau-auth-flow-icon')=>'color:{{VALUE}};']]);
        $this->end_controls_tab();
        $this->start_controls_tab('zau_choice_active_tab', ['label'=>'Выбрана']);
        $this->add_control('zau_choice_active_text', ['label'=>'Цвет названия','type'=>$C::COLOR,'selectors'=>[$card_active.' strong'=>'color:{{VALUE}};']]);
        $this->add_control('zau_choice_active_sub', ['label'=>'Цвет подписи','type'=>$C::COLOR,'selectors'=>[$card_active.' small'=>'color:{{VALUE}};']]);
        $this->add_control('zau_choice_active_bg', ['label'=>'Фон','type'=>$C::COLOR,'selectors'=>[$card_active=>'background:{{VALUE}};']]);
        $this->add_control('zau_choice_active_border', ['label'=>'Граница','type'=>$C::COLOR,'selectors'=>[$card_active=>'border-color:{{VALUE}};']]);
        $this->add_control('zau_choice_active_icon_bg', ['label'=>'Фон значка','type'=>$C::COLOR,'selectors'=>[$card_active.' .zau-auth-flow-number, '.$card_active.' .zau-auth-flow-icon'=>'background:{{VALUE}};']]);
        $this->add_control('zau_choice_active_icon_color', ['label'=>'Цвет значка','type'=>$C::COLOR,'selectors'=>[$card_active.' .zau-auth-flow-number, '.$card_active.' .zau-auth-flow-icon'=>'color:{{VALUE}};']]);
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->add_responsive_control('zau_choice_padding', ['label'=>'Отступы','type'=>$C::DIMENSIONS,'size_units'=>['px','em'],'separator'=>'before','selectors'=>[$card=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('zau_choice_radius', ['label'=>'Скругление','type'=>$C::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$card=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('zau_choice_height', ['label'=>'Минимальная высота','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>50,'max'=>220]],'selectors'=>[$card=>'min-height:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('zau_choice_gap', ['label'=>'Расстояние между карточками','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>0,'max'=>40]],'selectors'=>[$scope.' .zau-auth-flow-tabs'=>'gap:{{SIZE}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name'=>'zau_choice_shadow','selector'=>$card]);

        $tab=$scope.' .zau-auth-tab';
        $this->add_control('zau_methods_heading', ['label'=>'Переключатель «Код / PIN / Пароль»','type'=>$C::HEADING,'separator'=>'before']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_method_typography','selector'=>$tab]);
        $this->add_control('zau_method_panel_bg', ['label'=>'Фон панели','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-auth-tabs'=>'background:{{VALUE}};']]);
        $this->add_control('zau_method_text', ['label'=>'Цвет текста','type'=>$C::COLOR,'selectors'=>[$tab=>'color:{{VALUE}};']]);
        $this->add_control('zau_method_hover_bg', ['label'=>'Фон при наведении','type'=>$C::COLOR,'selectors'=>[$tab.':hover, '.$tab.':focus'=>'background:{{VALUE}};']]);
        $this->add_control('zau_method_hover_text', ['label'=>'Текст при наведении','type'=>$C::COLOR,'selectors'=>[$tab.':hover, '.$tab.':focus'=>'color:{{VALUE}};']]);
        $this->add_control('zau_method_active_bg', ['label'=>'Фон выбранного способа','type'=>$C::COLOR,'selectors'=>[$tab.'.is-active'=>'background:{{VALUE}};']]);
        $this->add_control('zau_method_active_text', ['label'=>'Текст выбранного способа','type'=>$C::COLOR,'selectors'=>[$tab.'.is-active'=>'color:{{VALUE}};']]);
        $this->add_responsive_control('zau_method_radius', ['label'=>'Скругление способов','type'=>$C::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$tab=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('zau_method_padding', ['label'=>'Отступы способов','type'=>$C::DIMENSIONS,'size_units'=>['px','em'],'selectors'=>[$tab=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->end_controls_section();

        $C2=\Elementor\Controls_Manager::class;
        $help_btn=$scope.' .zau-help-open';
        $this->start_controls_section('zau_style_help', ['label' => 'Справка, подсказки и ссылки входа', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_help_btn_heading', ['label'=>'Кнопка справки','type'=>$C2::HEADING]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_help_btn_typography','selector'=>$help_btn]);
        $this->add_control('zau_help_btn_text', ['label'=>'Цвет текста','type'=>$C2::COLOR,'selectors'=>[$help_btn=>'color:{{VALUE}};']]);
        $this->add_control('zau_help_btn_bg', ['label'=>'Фон','type'=>$C2::COLOR,'selectors'=>[$help_btn=>'background:{{VALUE}};']]);
        $this->add_control('zau_help_btn_border', ['label'=>'Граница','type'=>$C2::COLOR,'selectors'=>[$help_btn=>'border-color:{{VALUE}};']]);
        $this->add_control('zau_help_btn_hover_bg', ['label'=>'Фон при наведении','type'=>$C2::COLOR,'selectors'=>[$help_btn.':hover, '.$help_btn.':focus-visible'=>'background:{{VALUE}};']]);
        $this->add_control('zau_help_icon_bg', ['label'=>'Фон значка «?»','type'=>$C2::COLOR,'selectors'=>[$help_btn.' span'=>'background:{{VALUE}};']]);
        $this->add_control('zau_help_icon_color', ['label'=>'Цвет значка «?»','type'=>$C2::COLOR,'selectors'=>[$help_btn.' span'=>'color:{{VALUE}};']]);
        $this->add_responsive_control('zau_help_btn_radius', ['label'=>'Скругление','type'=>$C2::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$help_btn=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('zau_help_btn_padding', ['label'=>'Отступы','type'=>$C2::DIMENSIONS,'size_units'=>['px','em'],'selectors'=>[$help_btn=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);

        $this->add_control('zau_help_modal_heading', ['label'=>'Окно справки','type'=>$C2::HEADING,'separator'=>'before']);
        $this->add_control('zau_help_overlay', ['label'=>'Затемнение','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-help-backdrop'=>'background:{{VALUE}};']]);
        $this->add_control('zau_help_dialog_bg', ['label'=>'Фон окна','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-help-dialog'=>'background:{{VALUE}};']]);
        $this->add_control('zau_help_title_color', ['label'=>'Цвет заголовка окна','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-help-head strong'=>'color:{{VALUE}};']]);
        $this->add_control('zau_help_text_color', ['label'=>'Цвет заголовков и шагов','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-help-panel h3, '.$scope.' .zau-help-steps strong'=>'color:{{VALUE}};']]);
        $this->add_control('zau_help_tab_active', ['label'=>'Активная вкладка: текст','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-help-tabs button.is-active'=>'color:{{VALUE}};']]);
        $this->add_control('zau_help_step_number', ['label'=>'Номера шагов: фон','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-help-steps li::before'=>'background:{{VALUE}};']]);
        $this->add_responsive_control('zau_help_dialog_radius', ['label'=>'Скругление окна','type'=>$C2::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-help-dialog'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('zau_help_dialog_width', ['label'=>'Ширина окна','type'=>$C2::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>320,'max'=>900]],'selectors'=>[$scope.' .zau-help-dialog'=>'width:min({{SIZE}}{{UNIT}},100%);']]);

        $this->add_control('zau_login_extras_heading', ['label'=>'Подсказки на странице входа','type'=>$C2::HEADING,'separator'=>'before']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_intro_title_typography','label'=>'Типографика «Что вы хотите сделать?»','selector'=>$scope.' .zau-auth-choice-intro strong']);
        $this->add_control('zau_intro_title_color', ['label'=>'Цвет «Что вы хотите сделать?»','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-auth-choice-intro strong'=>'color:{{VALUE}};']]);
        $this->add_control('zau_intro_text_color', ['label'=>'Цвет пояснения под ним','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-auth-choice-intro span'=>'color:{{VALUE}};']]);
        $this->add_control('zau_back_color', ['label'=>'Ссылка «← Вернуться к выбору»','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-auth-back'=>'color:{{VALUE}};']]);
        $this->add_control('zau_note_bg', ['label'=>'Фон подсказок (под способом входа)','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-auth-method-note, '.$scope.' .zau-auth-login-help, '.$scope.' .zau-pin-reset'=>'background:{{VALUE}};']]);
        $this->add_control('zau_note_color', ['label'=>'Цвет текста подсказок','type'=>$C2::COLOR,'selectors'=>[$scope.' .zau-auth-method-note, '.$scope.' .zau-auth-login-help, '.$scope.' .zau-pin-reset'=>'color:{{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_navigation', ['label' => 'Навигация кабинета', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_nav_bg', ['label'=>'Фон панели','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-cabinet-nav'=>'background:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name'=>'zau_nav_border','selector'=>$scope.' .zau-cabinet-nav']);
        $this->add_responsive_control('zau_nav_radius', ['label'=>'Скругление панели','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-cabinet-nav'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_control('zau_nav_text', ['label'=>'Цвет пунктов','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-cabinet-nav a'=>'color:{{VALUE}};', $scope=>'--zau-nav-color:{{VALUE}};']]);
        $this->add_control('zau_nav_hover_bg', ['label'=>'Фон пункта при наведении','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-cabinet-nav a:hover, '.$scope.' .zau-cabinet-nav a:focus'=>'background:{{VALUE}};']]);
        $this->add_control('zau_nav_hover_text', ['label'=>'Текст при наведении','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-cabinet-nav a:hover, '.$scope.' .zau-cabinet-nav a:focus'=>'color:{{VALUE}};']]);
        $nav_active=$scope.' .zau-cabinet-nav a.is-active, '.$scope.' .zau-cabinet-nav a[aria-selected="true"]';
        $this->add_control('zau_nav_active_bg', ['label'=>'Фон активного пункта','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$nav_active=>'background:{{VALUE}};']]);
        $this->add_control('zau_nav_active_text', ['label'=>'Текст активного пункта','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$nav_active=>'color:{{VALUE}}!important;', $scope=>'--zau-nav-active-color:{{VALUE}};']]);
        $this->add_responsive_control('zau_nav_item_radius', ['label'=>'Скругление пунктов','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-cabinet-nav a'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_nav_typography','selector'=>$scope.' .zau-cabinet-nav a']);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_table', ['label' => 'Таблица реестра', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_table_header_bg', ['label'=>'Фон заголовка','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-org-registry-table th'=>'background:{{VALUE}};']]);
        $this->add_control('zau_table_header_text', ['label'=>'Текст заголовка','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-org-registry-table th'=>'color:{{VALUE}};']]);
        $this->add_control('zau_table_row_bg', ['label'=>'Фон строк','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-org-registry-table td'=>'background:{{VALUE}};']]);
        $this->add_control('zau_table_row_alt_bg', ['label'=>'Фон чётных строк','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-org-registry-table tr:nth-child(even) td'=>'background:{{VALUE}};']]);
        $this->add_control('zau_table_border', ['label'=>'Разделители','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-org-registry-table td, '.$scope.' .zau-org-registry-table-wrap'=>'border-color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_table_typography','selector'=>$scope.' .zau-org-registry-table']);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_status', ['label' => 'Статусы и значки', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_status_active_bg', ['label'=>'Фон активного статуса','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-doc-state.is-active, '.$scope.' .zau-public-status'=>'background-color:{{VALUE}};']]);
        $this->add_control('zau_status_active_text', ['label'=>'Текст активного статуса','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-doc-state.is-active, '.$scope.' .zau-member-status strong, '.$scope.' .zau-public-status'=>'color:{{VALUE}};']]);
        $this->add_control('zau_status_danger_bg', ['label'=>'Фон отозванного статуса','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-doc-state.is-revoked'=>'background-color:{{VALUE}};']]);
        $this->add_control('zau_status_danger_text', ['label'=>'Текст отозванного статуса','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-doc-state.is-revoked, '.$scope.' .zau-revoked .zau-public-status'=>'color:{{VALUE}};']]);
        $this->add_control('zau_icon_bg', ['label'=>'Фон значков','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-doc-icon, '.$scope.' .zau-cabinet-avatar, '.$scope.' .zau-public-icon'=>'background:{{VALUE}};']]);
        $this->add_control('zau_icon_color', ['label'=>'Цвет значков','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-doc-icon, '.$scope.' .zau-cabinet-avatar, '.$scope.' .zau-public-icon'=>'color:{{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('zau_style_modal', ['label' => 'Всплывающий просмотр PDF', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('zau_modal_overlay', ['label'=>'Затемнение','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-document-modal-backdrop'=>'background:{{VALUE}};']]);
        $this->add_control('zau_modal_bg', ['label'=>'Фон окна','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-document-modal-dialog, '.$scope.' .zau-document-modal-head'=>'background:{{VALUE}};']]);
        $this->add_control('zau_modal_body_bg', ['label'=>'Фон области документа','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-document-modal-body'=>'background:{{VALUE}};']]);
        $this->add_responsive_control('zau_modal_width', ['label'=>'Ширина окна','type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px','vw','%'],'range'=>['px'=>['min'=>320,'max'=>1600],'vw'=>['min'=>30,'max'=>100],'%'=>['min'=>30,'max'=>100]],'selectors'=>[$scope.' .zau-document-modal-dialog'=>'width:{{SIZE}}{{UNIT}};']]);
        $this->add_control('zau_modal_close_heading', ['label'=>'Кнопка закрытия','type'=>\Elementor\Controls_Manager::HEADING,'separator'=>'before']);
        $this->add_control('zau_modal_close_position', ['label'=>'Положение','type'=>\Elementor\Controls_Manager::CHOOSE,'options'=>['-1'=>['title'=>'Слева','icon'=>'eicon-h-align-left'],'0'=>['title'=>'Справа','icon'=>'eicon-h-align-right']],'selectors'=>[$scope.' .zau-document-modal'=>'--zau-close-order:{{VALUE}};']]);
        $this->add_responsive_control('zau_modal_close_size', ['label'=>'Размер','type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>24,'max'=>72]],'selectors'=>[$scope.' .zau-document-modal'=>'--zau-close-size:{{SIZE}}{{UNIT}};']]);
        $this->add_control('zau_modal_close_bg', ['label'=>'Фон кнопки','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-document-modal'=>'--zau-close-bg:{{VALUE}};']]);
        $this->add_control('zau_modal_close_bg_hover', ['label'=>'Фон при наведении','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-document-modal'=>'--zau-close-bg-hover:{{VALUE}};']]);
        $this->add_control('zau_modal_close_color', ['label'=>'Цвет крестика','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-document-modal'=>'--zau-close-color:{{VALUE}};']]);
        $this->add_control('zau_modal_close_border', ['label'=>'Цвет рамки','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-document-modal'=>'--zau-close-border:{{VALUE}};']]);
        $this->add_control('zau_modal_close_radius', ['label'=>'Скругление кнопки','type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px','%'],'range'=>['px'=>['min'=>0,'max'=>40],'%'=>['min'=>0,'max'=>50]],'selectors'=>[$scope.' .zau-document-modal'=>'--zau-close-radius:{{SIZE}}{{UNIT}};']]);
        $this->add_control('zau_modal_title_color', ['label'=>'Цвет заголовка окна','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-document-modal-head>strong'=>'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_modal_title_typo','label'=>'Шрифт заголовка окна','selector'=>$scope.' .zau-document-modal-head>strong']);
        $this->add_responsive_control('zau_modal_radius', ['label'=>'Скругление окна','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-document-modal-dialog'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->end_controls_section();
    }

    protected function wrapper_classes_from_settings($settings) {
        $classes = [];
        if (($settings['hide_native_heading'] ?? '') === 'yes') { $classes[] = 'zau-e-hide-heading'; }
        if (($settings['hide_descriptions'] ?? '') === 'yes') { $classes[] = 'zau-e-hide-descriptions'; }
        $tab_classes=[
            'hide_home_block'=>'zau-e-hide-home','hide_documents_block'=>'zau-e-hide-documents',
            'hide_submissions_block'=>'zau-e-hide-submissions','hide_card_block'=>'zau-e-hide-card','hide_benefits_block'=>'zau-e-hide-benefits','hide_members_block'=>'zau-e-hide-members',
            'hide_registry_block'=>'zau-e-hide-registry','hide_info_block'=>'zau-e-hide-info',
            'hide_logins_block'=>'zau-e-hide-logins',
        ];
        foreach($tab_classes as $setting=>$class){if(($settings[$setting]??'')==='yes')$classes[]=$class;}
        return implode(' ', $classes);
    }
}

class ZAU_Union_Elementor_Auth_Widget extends ZAU_Union_Elementor_Widget_Base {
    public function get_name() { return 'zau-union-auth'; }
    public function get_title() { return 'ZAU — вход в кабинет'; }
    public function get_icon() { return 'eicon-lock-user'; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label'=>'Содержимое']);
        $this->add_control('return_url', ['label'=>'Куда перейти после входа','type'=>\Elementor\Controls_Manager::URL,'placeholder'=>home_url('/lk-profsoyuz/')]);
        $this->end_controls_section();
        $this->register_auth_text_controls();
        $this->register_auth_method_controls();
        $this->register_common_content_controls();
        $this->register_style_controls();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $url = !empty($s['return_url']['url']) ? esc_url_raw($s['return_url']['url']) : '';
        $shortcode = '[zau_union_auth' . ($url ? ' return_url="' . esc_attr($url) . '"' : '') . $this->auth_shortcode_attributes($s) . $this->auth_text_attributes($s) . ']';
        $this->render_shortcode_in_wrapper($shortcode, $this->wrapper_classes_from_settings($s));
    }
}

class ZAU_Union_Elementor_Form_Widget extends ZAU_Union_Elementor_Widget_Base {
    public function get_name() { return 'zau-union-form'; }
    public function get_title() { return 'ZAU — форма регистрации'; }
    public function get_icon() { return 'eicon-form-horizontal'; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label'=>'Форма']);
        $this->add_control('form_id', ['label'=>'Выберите форму','type'=>\Elementor\Controls_Manager::SELECT,'options'=>$this->get_form_options(),'default'=>0]);
        $this->add_control('pin_setup', ['label'=>'Создание постоянного PIN','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'inherit','options'=>['inherit'=>'Как в общих настройках','off'=>'Не показывать','optional'=>'Предлагать','required'=>'Требовать']]);
        $this->add_control('login_return_url', ['label'=>'После входа перейти','type'=>\Elementor\Controls_Manager::URL,'placeholder'=>home_url('/lk-profsoyuz/'),'description'=>'Для уже зарегистрированного участника. Регистрация после кода останется на странице анкеты.']);
        $this->add_control('mobile_steps', ['label'=>'Пошаговая форма AQNIET','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','description'=>'Разбивает длинную анкету на удобные шаги с кнопками «Назад» и «Далее».']);
        $this->end_controls_section();
        $this->register_auth_method_controls();
        $this->register_common_content_controls();
        $this->register_style_controls();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $id = absint($s['form_id'] ?? 0);
        $pin=in_array(($s['pin_setup']??'inherit'),['inherit','off','optional','required'],true)?$s['pin_setup']:'inherit';
        $loginUrl=!empty($s['login_return_url']['url'])?esc_url_raw($s['login_return_url']['url']):'';
        $mobileSteps=(($s['mobile_steps']??'yes')==='yes')?'yes':'no';
        $this->render_shortcode_in_wrapper('[zau_union_form' . ($id ? ' id="'.$id.'"' : '') . ' pin_setup="'.esc_attr($pin).'" mobile_steps="'.$mobileSteps.'"' . ($loginUrl?' login_return_url="'.esc_attr($loginUrl).'"':'') . $this->auth_shortcode_attributes($s) . ']', $this->wrapper_classes_from_settings($s));
    }
}

class ZAU_Union_Elementor_Portal_Widget extends ZAU_Union_Elementor_Widget_Base {
    public function get_name() { return 'zau-union-portal'; }
    public function get_title() { return 'ZAU — вход + регистрация'; }
    public function get_icon() { return 'eicon-sign-in'; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label'=>'Портал']);
        $this->add_control('form_id', ['label'=>'Форма после входа','type'=>\Elementor\Controls_Manager::SELECT,'options'=>$this->get_form_options(),'default'=>0]);
        $this->add_control('pin_setup', ['label'=>'Создание постоянного PIN','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'inherit','options'=>['inherit'=>'Как в общих настройках','off'=>'Не показывать','optional'=>'Предлагать','required'=>'Требовать']]);
        $this->add_control('default_flow', ['label'=>'Что показывать первым','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'choice','options'=>['choice'=>'Сначала выбор «Войти / Зарегистрироваться»','register'=>'Сразу регистрация нового участника','login'=>'Сразу вход существующего участника']]);
        $this->add_control('show_start_choice', ['label'=>'Сначала показывать выбор «Войти / Зарегистрироваться»','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_flow_tabs', ['label'=>'Показывать выбор «Регистрация / Вход»','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('login_return_url', ['label'=>'После входа перейти','type'=>\Elementor\Controls_Manager::URL,'placeholder'=>home_url('/lk-profsoyuz/'),'description'=>'Переход только для существующего участника. После подтверждения новой регистрации откроется анкета на этой странице.']);
        $this->add_control('mobile_steps', ['label'=>'Пошаговая форма AQNIET','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->end_controls_section();
        $this->register_auth_text_controls();
        $this->register_auth_method_controls();
        $this->register_common_content_controls();
        $this->register_style_controls();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $id = absint($s['form_id'] ?? 0);
        $pin=in_array(($s['pin_setup']??'inherit'),['inherit','off','optional','required'],true)?$s['pin_setup']:'inherit';
        $flow=in_array(($s['default_flow']??'choice'),['choice','register','login'],true)?$s['default_flow']:'choice';
        $showFlow=(($s['show_flow_tabs']??'yes')==='yes')?'yes':'no';
        $loginUrl=!empty($s['login_return_url']['url'])?esc_url_raw($s['login_return_url']['url']):'';
        $mobileSteps=(($s['mobile_steps']??'yes')==='yes')?'yes':'no';
        $startScreen=(($s['show_start_choice']??'yes')==='yes')?'yes':'no';
        if($flow==='choice')$startScreen='yes';
        $fallbackFlow=$flow==='choice'?'register':$flow;
        $this->render_shortcode_in_wrapper('[zau_union_portal' . ($id ? ' id="'.$id.'"' : '') . ' pin_setup="'.esc_attr($pin).'" mobile_steps="'.$mobileSteps.'" default_flow="'.esc_attr($fallbackFlow).'" start_screen="'.$startScreen.'" show_flow_tabs="'.$showFlow.'"' . ($loginUrl?' login_return_url="'.esc_attr($loginUrl).'"':'') . $this->auth_shortcode_attributes($s) . $this->auth_text_attributes($s) . ']', $this->wrapper_classes_from_settings($s));
    }
}

class ZAU_Union_Cabinet_Section_Widget extends ZAU_Union_Elementor_Widget_Base {
    public function get_name() { return 'zau-union-cabinet-section'; }
    public function get_title() { return 'ZAU — личный кабинет / раздел'; }
    public function get_icon() { return 'eicon-dashboard'; }
    protected function register_controls() {
        $builtInTabs=['home'=>'Главная','documents'=>'Документы','submissions'=>'Заявления','card'=>'Личная карточка','benefits'=>'Акции и скидки','members'=>'Участники','registry'=>'Реестр организации','info'=>'Материалы','logins'=>'История входов'];
        $customTabs=[];
        $tabPosts=self::is_visitor_view() ? [] : get_posts(['post_type'=>'zau_union_tab','post_status'=>'publish','numberposts'=>-1,'orderby'=>['menu_order'=>'ASC','date'=>'ASC']]);
        foreach($tabPosts as $tabPost){
            if(get_post_meta($tabPost->ID,'_zau_tab_enabled',true)==='0')continue;
            $slug=sanitize_title((string)get_post_meta($tabPost->ID,'_zau_tab_slug',true));
            if(!$slug)$slug='custom-'.$tabPost->ID;
            $customTabs[$slug]='Своя вкладка: '.$tabPost->post_title;
        }
        $allTabs=$builtInTabs+$customTabs;
        $sectionOptions=['full'=>'Личный кабинет целиком','profile'=>'Шапка профиля и статус','navigation'=>'Навигация','stats'=>'Статистика','documents'=>'Мои документы','submissions'=>'Мои заявления','card'=>'Личная карточка','benefits'=>'Акции и скидки','members'=>'Участники организации','registry'=>'Реестр организации','info'=>'Материалы','logins'=>'История входов','logout'=>'Кнопка выхода'];
        foreach($customTabs as $slug=>$label)$sectionOptions[$slug]=$label;
        $this->start_controls_section('content_section', ['label'=>'Содержимое']);
        $this->add_control('section_type', [
            'label'=>'Что вывести','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'full',
            'options'=>$sectionOptions,
        ]);
        $this->add_control('cabinet_default_tab', ['label'=>'Открывать вкладку','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'home','options'=>$allTabs,'condition'=>['section_type'=>'full']]);
        $this->add_control('cabinet_tabs', ['label'=>'Стандартные вкладки','type'=>\Elementor\Controls_Manager::SELECT2,'multiple'=>true,'default'=>array_keys($builtInTabs),'options'=>$builtInTabs,'condition'=>['section_type'=>'full'],'description'=>'Для обычного участника вкладки ответственного автоматически скрываются. Собственные вкладки управляются отдельным переключателем ниже.']);
        $this->add_control('show_custom_tabs', ['label'=>'Показывать собственные вкладки','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','condition'=>['section_type'=>'full'],'description'=>'Создание и доступ: «Профсоюз → Вкладки кабинета».']);
        $this->add_control('show_quick_actions', ['label'=>'Быстрые действия на главной','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','condition'=>['section_type'=>'full']]);
        $this->add_control('show_document_search', ['label'=>'Поиск и фильтр документов','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','condition'=>['section_type'=>'full']]);
        $this->add_control('show_member_card', ['label'=>'Показывать личную карточку','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','condition'=>['section_type'=>'full'],'description'=>'Скрывает вкладку, быстрый переход и содержимое личной карточки в этом экземпляре кабинета.']);
        $this->add_control('mobile_bottom_nav', ['label'=>'Закреплённые вкладки на телефоне','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes','prefix_class'=>'zau-nav-mobile-fixed-','condition'=>['section_type'=>'full']]);
        $this->add_control('custom_title', ['label'=>'Свой заголовок','type'=>\Elementor\Controls_Manager::TEXT,'condition'=>['section_type'=>['documents','submissions','card','benefits','members','info','logins']]]);
        $this->add_control('custom_subtitle', ['label'=>'Своё описание','type'=>\Elementor\Controls_Manager::TEXTAREA,'rows'=>3,'condition'=>['section_type'=>['documents','submissions','card','benefits','members','info','logins']]]);
        $this->add_control('show_heading', ['label'=>'Показывать заголовок раздела','type'=>\Elementor\Controls_Manager::SWITCHER,'label_on'=>'Да','label_off'=>'Нет','return_value'=>'yes','default'=>'yes','condition'=>['section_type'=>['documents','submissions','card','benefits','members','info','logins']]]);
        $this->add_control('nav_items', ['label'=>'Пункты навигации','type'=>\Elementor\Controls_Manager::TEXT,'default'=>'home,documents,submissions,card,benefits,members,registry,info,logins','description'=>'Допустимо: home, documents, submissions, card, benefits, members, registry, info, logins.','condition'=>['section_type'=>'navigation']]);
        $this->end_controls_section();

        $this->start_controls_section('content_nav_style', ['label'=>'Пункты меню: иконки и подписи','condition'=>['section_type'=>['full','navigation']]]);
        $iconGlyphs=['' =>'По умолчанию','dashicons-admin-home'=>'⌂ Дом','dashicons-media-document'=>'▤ Документ','dashicons-yes-alt'=>'✓ Галочка','dashicons-id-alt'=>'▣ Карточка','dashicons-tag'=>'% Процент/тег','dashicons-groups'=>'◎ Люди','dashicons-list-view'=>'☰ Список','dashicons-info'=>'ℹ Информация','dashicons-clock'=>'⏱ Часы','dashicons-star-filled'=>'★ Звезда','dashicons-heart'=>'♥ Сердце','dashicons-flag'=>'⚑ Флаг','dashicons-admin-generic'=>'⚙ Шестерня','dashicons-email-alt'=>'✉ Конверт','custom'=>'Свой символ / эмодзи… (может задваиваться на некоторых телефонах)'];
        $repeater = new \Elementor\Repeater();
        $repeater->add_control('tab_key', ['label'=>'Вкладка','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'home','options'=>$builtInTabs]);
        $repeater->add_control('icon_choice', ['label'=>'Иконка','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'','options'=>$iconGlyphs]);
        $repeater->add_control('icon_custom', ['label'=>'Свой символ / эмодзи','type'=>\Elementor\Controls_Manager::TEXT,'condition'=>['icon_choice'=>'custom']]);
        $repeater->add_control('label_short', ['label'=>'Короткое название (телефон)','type'=>\Elementor\Controls_Manager::TEXT,'placeholder'=>'Например: Акции']);
        $repeater->add_control('label_full', ['label'=>'Полное название (компьютер)','type'=>\Elementor\Controls_Manager::TEXT,'placeholder'=>'Оставьте пустым для стандартного']);
        $this->add_control('nav_item_styles', [
            'label'=>'Пункты меню','type'=>\Elementor\Controls_Manager::REPEATER,
            'fields'=>$repeater->get_controls(),'title_field'=>'{{{ tab_key }}}',
            'description'=>'Переопределяет иконку и подписи выбранной вкладки. Короткая подпись используется на телефоне, полная — на компьютере. Вкладки, не добавленные сюда, используют стандартный вид.',
        ]);
        $this->end_controls_section();

        $this->start_controls_section('content_benefits', ['label'=>'Акции: содержимое карточек','condition'=>['section_type'=>['benefits','full']]]);
        $this->add_responsive_control('benefits_columns', ['label'=>'Колонок в сетке','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'3','options'=>['1'=>'1','2'=>'2','3'=>'3','4'=>'4'],'selectors'=>['{{WRAPPER}} .zau-elementor-interface .zau-benefit-grid'=>'grid-template-columns:repeat({{VALUE}},minmax(0,1fr));']]);
        $this->add_control('benefits_order_by', ['label'=>'Сортировка','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'menu_order','options'=>['menu_order'=>'Порядок в списке акций','date'=>'Дата публикации','title'=>'Название']]);
        $this->add_control('benefits_order', ['label'=>'Направление','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'ASC','options'=>['ASC'=>'По возрастанию','DESC'=>'По убыванию']]);
        $this->add_control('benefits_limit', ['label'=>'Максимум карточек','type'=>\Elementor\Controls_Manager::NUMBER,'default'=>0,'min'=>0,'max'=>100,'description'=>'0 — показать все доступные (до 100).']);
        $this->add_control('benefits_image_ratio', ['label'=>'Пропорции изображения','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'','options'=>['' =>'Как в оригинале (180px)','1:1'=>'Квадрат 1:1','4:3'=>'Альбомное 4:3','16:9'=>'Широкое 16:9']]);
        $this->add_control('benefits_show_image', ['label'=>'Показывать изображение','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('benefits_show_title', ['label'=>'Показывать название','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('benefits_show_badge', ['label'=>'Показывать бейдж скидки','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('benefits_show_partner', ['label'=>'Показывать партнёра','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('benefits_show_description', ['label'=>'Показывать описание','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('benefits_show_promo', ['label'=>'Показывать промокод','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('benefits_show_expiry', ['label'=>'Показывать срок действия','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('benefits_show_button', ['label'=>'Показывать кнопку','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        ZAU_Display::elementor_content_controls($this, 'zd_');
        $this->end_controls_section();
        $this->register_cabinet_layout_controls();

        $this->register_auth_method_controls();
        $this->register_common_content_controls();
        $this->register_style_controls();
        $this->register_mobile_nav_style_controls();
        $this->register_benefits_style_controls();
    }

    protected function register_cabinet_layout_controls() {
        $C=\Elementor\Controls_Manager::class;
        $cond=['section_type'=>'full'];
        $navOpt=[''=>'Как на большем экране','none'=>'Не закреплять','top'=>'Закрепить вверху'];
        $heroOpt=[''=>'Как на большем экране','none'=>'Не закреплять','top'=>'Закрепить вверху','compact'=>'Закрепить и уменьшать при прокрутке'];
        $this->start_controls_section('content_cabinet_layout', ['label'=>'Закрепление и порядок блоков','condition'=>$cond]);
        $this->add_control('zl_hint', ['type'=>$C::RAW_HTML,'raw'=>'Закреплённые шапка и меню остаются вверху экрана при прокрутке. На телефоне при включённом «Закреплённые вкладки на телефоне» меню и так прикреплено снизу.','content_classes'=>'elementor-descriptor']);
        $this->add_control('zl_nav_heading', ['type'=>$C::HEADING,'label'=>'Меню (вкладки) кабинета']);
        $this->add_control('stick_nav', ['label'=>'Компьютер','type'=>$C::SELECT,'default'=>'none','options'=>['none'=>'Не закреплять','top'=>'Закрепить вверху']]);
        $this->add_control('stick_nav_tablet', ['label'=>'Планшет','type'=>$C::SELECT,'default'=>'','options'=>$navOpt]);
        $this->add_control('stick_nav_mobile', ['label'=>'Телефон','type'=>$C::SELECT,'default'=>'','options'=>$navOpt]);
        $this->add_control('zl_hero_heading', ['type'=>$C::HEADING,'label'=>'Шапка с именем и статусом','separator'=>'before']);
        $this->add_control('stick_hero', ['label'=>'Компьютер','type'=>$C::SELECT,'default'=>'none','options'=>['none'=>'Не закреплять','top'=>'Закрепить вверху','compact'=>'Закрепить и уменьшать при прокрутке']]);
        $this->add_control('stick_hero_tablet', ['label'=>'Планшет','type'=>$C::SELECT,'default'=>'','options'=>$heroOpt]);
        $this->add_control('stick_hero_mobile', ['label'=>'Телефон','type'=>$C::SELECT,'default'=>'','options'=>$heroOpt]);
        $this->add_responsive_control('stick_offset', ['label'=>'Отступ сверху (высота шапки сайта)','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>0,'max'=>200]],'selectors'=>['{{WRAPPER}} .zau-cabinet'=>'--zau-stick-top:{{SIZE}}{{UNIT}};'],'description'=>'Если у сайта своя закреплённая шапка, укажите её высоту, чтобы кабинет не прятался под ней.']);
        $this->add_control('stick_bg', ['label'=>'Фон закреплённого меню','type'=>$C::COLOR,'selectors'=>['{{WRAPPER}} .zau-cabinet'=>'--zau-stick-bg:{{VALUE}};']]);
        $this->add_control('zl_show_heading', ['type'=>$C::HEADING,'label'=>'Что показывать на компьютере, планшете и телефоне','separator'=>'before']);
        $this->add_control('zl_vis_hint', ['type'=>$C::RAW_HTML,'raw'=>'Переключайте устройство значком монитора рядом с названием. «Как на большем экране»: на планшете берётся значение компьютера, на телефоне — планшета.','content_classes'=>'elementor-descriptor']);
        foreach (self::cabinet_visibility_items() as $key => $item) {
            $this->add_responsive_control('vis_'.$key, ['label'=>$item[0],'type'=>$C::SELECT,'default'=>'','options'=>[''=>'Как на большем экране','show'=>'Показывать','hide'=>'Скрыть']]);
        }
        // Старые переключатели 2.43.0 — скрыты, их сохранённые значения учитываются, пока не выбрано новое.
        foreach (['show_hero','hero_contacts','hero_status','show_home_head','show_home_stats'] as $legacy) {
            $this->add_control($legacy, ['type'=>$C::HIDDEN,'default'=>'yes']);
        }
        $this->add_control('tabs_order', ['label'=>'Порядок вкладок','type'=>$C::TEXT,'placeholder'=>'home,benefits,documents,submissions,card,info','description'=>'Через запятую. Не перечисленные вкладки пойдут после. Коды: home, documents, submissions, card, benefits, members, registry, info, logins и коды своих вкладок.','label_block'=>true]);
        $this->add_control('zl_home_heading', ['type'=>$C::HEADING,'label'=>'Главная вкладка','separator'=>'before']);
        $this->add_control('home_benefits', ['label'=>'Блок «Акции»: сколько карточек','type'=>$C::NUMBER,'min'=>0,'max'=>12,'default'=>0,'description'=>'0 — не показывать. Закреплённые акции идут первыми.']);
        $this->add_control('home_news', ['label'=>'Блок «Новости и материалы»: сколько карточек','type'=>$C::NUMBER,'min'=>0,'max'=>12,'default'=>0,'description'=>'0 — не показывать. Закреплённые материалы идут первыми.']);
        $this->add_control('home_layout', ['label'=>'Вид этих блоков на компьютере','type'=>$C::SELECT,'default'=>'grid','options'=>ZAU_Display::LAYOUTS]);
        $this->add_control('home_layout_mobile', ['label'=>'Вид на телефоне','type'=>$C::SELECT,'default'=>'carousel','options'=>ZAU_Display::LAYOUTS]);
        $this->add_control('home_text_chars', ['label'=>'Символов текста новости','type'=>$C::NUMBER,'min'=>0,'max'=>400,'default'=>90,'description'=>'0 — только заголовок.']);
        $this->add_control('home_custom_order', ['label'=>'Свой порядок блоков главной','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'','prefix_class'=>'zau-home-order-','separator'=>'before']);
        foreach (['head'=>'Заголовок','quick'=>'Быстрые действия','stats'=>'Статистика','benefits'=>'Акции','news'=>'Новости'] as $k=>$label) {
            $def=['head'=>1,'quick'=>2,'stats'=>3,'benefits'=>4,'news'=>5][$k];
            $this->add_control('order_'.$k, ['label'=>$label.' — место','type'=>$C::NUMBER,'min'=>1,'max'=>10,'default'=>$def,'selectors'=>['{{WRAPPER}} .zau-cabinet'=>'--zau-o-'.$k.':{{VALUE}};'],'condition'=>['home_custom_order'=>'yes']]);
        }
        $this->end_controls_section();
    }

    protected function register_mobile_nav_style_controls() {
        $this->start_controls_section('style_nav_mobile', ['label'=>'Навигация на телефоне','tab'=>\Elementor\Controls_Manager::TAB_STYLE,'condition'=>['section_type'=>'full']]);
        $this->add_control('nav_mobile_hint', ['type'=>\Elementor\Controls_Manager::RAW_HTML,'raw'=>'Действует, когда включено «Закреплённые вкладки на телефоне» на вкладке «Содержимое».']);
        $this->add_control('nav_mobile_z_index', ['label'=>'Z-index (поверх других элементов)','type'=>\Elementor\Controls_Manager::NUMBER,'min'=>1,'max'=>2147483647,'placeholder'=>'999999','selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav'=>'z-index:{{VALUE}};'],'description'=>'Увеличьте, если футер или другой блок сайта перекрывает панель.']);
        $this->add_responsive_control('nav_mobile_icon_size', ['label'=>'Размер иконки, px','type'=>\Elementor\Controls_Manager::SLIDER,'range'=>['px'=>['min'=>12,'max'=>36]],'selectors'=>['{{WRAPPER}} .zau-cabinet-nav-icon'=>'font-size:{{SIZE}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'nav_mobile_label_typography','label'=>'Шрифт подписи','selector'=>'{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav-label-short, {{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav-label-full']);
        $this->add_responsive_control('nav_mobile_gap', ['label'=>'Промежуток между пунктами, px','type'=>\Elementor\Controls_Manager::SLIDER,'range'=>['px'=>['min'=>0,'max'=>40]],'selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav'=>'gap:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('nav_mobile_padding', ['label'=>'Внутренние отступы панели','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','em'],'selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav'=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('nav_mobile_radius', ['label'=>'Скругление верхних углов','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} 0 0;']]);
        $this->add_control('nav_mobile_background', ['label'=>'Фон нижнего меню','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav'=>'background-color:{{VALUE}};']]);
        $this->add_control('nav_mobile_border_color', ['label'=>'Верхняя граница','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav'=>'border-top:1px solid {{VALUE}};']]);
        $this->add_control('nav_mobile_text_color', ['label'=>'Цвет текста и иконок','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav a'=>'color:{{VALUE}};']]);
        $this->add_control('nav_mobile_active_color', ['label'=>'Цвет активного пункта','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav a.is-active'=>'color:{{VALUE}}!important;']]);
        $this->add_control('nav_mobile_active_background', ['label'=>'Фон-«таблетка» активного пункта','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>['{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav a.is-active'=>'background-color:{{VALUE}};border-radius:12px;']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name'=>'nav_mobile_shadow','selector'=>'{{WRAPPER}}.zau-nav-mobile-fixed-yes .zau-cabinet-nav']);
        $this->end_controls_section();
    }

    protected function register_benefits_style_controls() {
        $scope = '{{WRAPPER}} .zau-elementor-interface';
        $this->start_controls_section('style_benefits', ['label'=>'Оформление акций (сетка и карточка)','tab'=>\Elementor\Controls_Manager::TAB_STYLE,'condition'=>['section_type'=>['benefits','full']]]);
        $this->add_responsive_control('benefits_gap', ['label'=>'Промежуток между карточками, px','type'=>\Elementor\Controls_Manager::SLIDER,'range'=>['px'=>['min'=>0,'max'=>60]],'selectors'=>[$scope.' .zau-benefit-grid'=>'gap:{{SIZE}}{{UNIT}};']]);
        $this->add_control('benefit_card_heading', ['type'=>\Elementor\Controls_Manager::HEADING,'label'=>'Карточка']);
        $this->add_control('benefit_card_background', ['label'=>'Фон карточки','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-benefit-card'=>'background-color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name'=>'benefit_card_border','selector'=>$scope.' .zau-benefit-card']);
        $this->add_responsive_control('benefit_card_radius', ['label'=>'Скругление','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-benefit-card'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('benefit_card_padding', ['label'=>'Внутренние отступы','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','em','%'],'selectors'=>[$scope.' .zau-benefit-content'=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name'=>'benefit_card_shadow','selector'=>$scope.' .zau-benefit-card']);
        $this->add_control('benefit_badge_heading', ['type'=>\Elementor\Controls_Manager::HEADING,'label'=>'Бейдж скидки','separator'=>'before']);
        $this->add_control('benefit_badge_background', ['label'=>'Фон бейджа','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-benefit-badge'=>'background-color:{{VALUE}};']]);
        $this->add_control('benefit_badge_color', ['label'=>'Цвет текста бейджа','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-benefit-badge'=>'color:{{VALUE}};']]);
        $this->add_control('benefit_title_heading', ['type'=>\Elementor\Controls_Manager::HEADING,'label'=>'Название и текст','separator'=>'before']);
        $this->add_control('benefit_title_color', ['label'=>'Цвет названия','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-benefit-card h4'=>'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'benefit_title_typography','selector'=>$scope.' .zau-benefit-card h4']);
        $this->add_control('benefit_partner_color', ['label'=>'Цвет партнёра','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-benefit-partner'=>'color:{{VALUE}};']]);
        $this->add_control('benefit_description_color', ['label'=>'Цвет описания','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-benefit-description'=>'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'benefit_description_typography','selector'=>$scope.' .zau-benefit-description']);
        $this->add_control('benefit_button_heading', ['type'=>\Elementor\Controls_Manager::HEADING,'label'=>'Кнопка','separator'=>'before']);
        $this->add_control('benefit_button_background', ['label'=>'Фон кнопки','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-benefit-card .zau-union-button'=>'background-color:{{VALUE}}!important;']]);
        $this->add_control('benefit_button_color', ['label'=>'Цвет текста кнопки','type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>[$scope.' .zau-benefit-card .zau-union-button'=>'color:{{VALUE}}!important;']]);
        $this->add_responsive_control('benefit_button_radius', ['label'=>'Скругление кнопки','type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-benefit-card .zau-union-button'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $C=\Elementor\Controls_Manager::class;
        $this->add_control('benefit_image_heading', ['type'=>$C::HEADING,'label'=>'Картинка','separator'=>'before']);
        $this->add_responsive_control('benefit_image_height', ['label'=>'Высота картинки','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>60,'max'=>500]],'selectors'=>[$scope.' .zau-benefit-image'=>'aspect-ratio:auto;',$scope.' .zau-benefit-image img'=>'height:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('benefit_image_fit', ['label'=>'Как поместить картинку','type'=>$C::SELECT,'default'=>'','options'=>[''=>'По умолчанию (с обрезкой)','cover'=>'Заполнить (с обрезкой краёв)','contain'=>'Уместить целиком','fill'=>'Растянуть','scale-down'=>'Уменьшить, не увеличивая'],'selectors'=>[$scope.' .zau-benefit-image img'=>'object-fit:{{VALUE}};']]);
        $this->add_responsive_control('benefit_image_focus', ['label'=>'Что видно при обрезке','type'=>$C::SELECT,'default'=>'','options'=>[''=>'По центру','center top'=>'Верх','center bottom'=>'Низ','left center'=>'Левый край','right center'=>'Правый край'],'selectors'=>[$scope.' .zau-benefit-image img'=>'object-position:{{VALUE}};']]);
        $this->add_control('benefit_image_bg', ['label'=>'Фон за картинкой','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-benefit-image'=>'background:{{VALUE}};']]);
        $this->add_responsive_control('benefit_image_radius', ['label'=>'Скругление картинки','type'=>$C::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-benefit-image, '.$scope.' .zau-benefit-image img'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};overflow:hidden;']]);
        $this->end_controls_section();
        ZAU_Display::elementor_style_controls($this, 'zd_', ['wrap'=>$scope.' .zau-benefits','list'=>$scope.' .zau-benefit-grid','image'=>$scope.' .zau-benefit-image','img'=>$scope.' .zau-benefit-image img','title'=>$scope.' .zau-benefit-card h4','text'=>$scope.' .zau-benefit-description:not(.has-chars)'], ['section_type'=>['benefits','full']]);
    }

    protected function nav_style_json($s) {
        $rows=is_array($s['nav_item_styles']??null)?$s['nav_item_styles']:[];
        if(!$rows)return '';
        $clean=[];
        foreach($rows as $row){
            if(empty($row['tab_key']))continue;
            $clean[]=['tab_key'=>$row['tab_key'],'icon_choice'=>$row['icon_choice']??'','icon_custom'=>$row['icon_custom']??'','label_short'=>$row['label_short']??'','label_full'=>$row['label_full']??''];
        }
        if (!$clean) { return ''; }
        // base64-wrapped: a raw JSON array contains literal [ and ] characters,
        // which are also WordPress's shortcode tag delimiters — embedding that
        // directly as a shortcode attribute value corrupts parsing of the
        // whole tag (the browser then shows the unparsed shortcode as text).
        return base64_encode(wp_json_encode($clean, JSON_UNESCAPED_UNICODE));
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $auth = $this->auth_shortcode_attributes($s);
        $type = sanitize_key($s['section_type'] ?? 'full');
        $navStyle = $this->nav_style_json($s);
        if ($type === 'full') {
            $defaultTab=sanitize_key($s['cabinet_default_tab']??'home');
            $tabs=is_array($s['cabinet_tabs']??null)?array_values(array_filter(array_map('sanitize_key',$s['cabinet_tabs']))):['home','documents','submissions','members','registry','info','logins'];
            $showCustom=(($s['show_custom_tabs']??'yes')==='yes')?'yes':'no';
            $quick=(($s['show_quick_actions']??'yes')==='yes')?'yes':'no';
            $docSearch=(($s['show_document_search']??'yes')==='yes')?'yes':'no';
            $memberCard=(($s['show_member_card']??'yes')==='yes')?'yes':'no';
            if($memberCard==='no')$tabs=array_values(array_diff($tabs,['card']));
            $bottomNav=(($s['mobile_bottom_nav']??'yes')==='yes')?'yes':'no';
            $st=function($k,$allowed)use($s){$v=(string)($s[$k]??'');return in_array($v,$allowed,true)?$v:'';};
            $benefitsJson=base64_encode(wp_json_encode($this->cabinet_benefits_atts($s),JSON_UNESCAPED_UNICODE));
            $layout=' tabs_order="'.esc_attr(preg_replace('/[^a-z0-9_,\-]/','',strtolower((string)($s['tabs_order']??'')))).'"'
                .' stick_nav="'.$st('stick_nav',['none','top']).'" stick_nav_tablet="'.$st('stick_nav_tablet',['none','top']).'" stick_nav_mobile="'.$st('stick_nav_mobile',['none','top']).'"'
                .' stick_hero="'.$st('stick_hero',['none','top','compact']).'" stick_hero_tablet="'.$st('stick_hero_tablet',['none','top','compact']).'" stick_hero_mobile="'.$st('stick_hero_mobile',['none','top','compact']).'"'
                .' home_benefits="'.absint($s['home_benefits']??0).'" home_news="'.absint($s['home_news']??0).'" home_layout="'.$st('home_layout',array_keys(ZAU_Display::LAYOUTS)).'" home_layout_mobile="'.$st('home_layout_mobile',array_keys(ZAU_Display::LAYOUTS)).'" home_text_chars="'.absint($s['home_text_chars']??90).'"'
                .' benefits="'.esc_attr($benefitsJson).'"';
            $shortcode = '[zau_union_cabinet default_tab="'.esc_attr($defaultTab).'" tabs="'.esc_attr(implode(',',$tabs)).'" custom_tabs="'.$showCustom.'" quick_actions="'.$quick.'" document_search="'.$docSearch.'" member_card="'.$memberCard.'" mobile_bottom_nav="'.$bottomNav.'" nav_style="'.esc_attr($navStyle).'"' . $layout . $auth . ']';
        }
        elseif ($type === 'registry') { $shortcode = '[zau_union_org_registry' . $auth . ']'; }
        elseif (get_page_by_path($type,OBJECT,'zau_union_tab') || get_posts(['post_type'=>'zau_union_tab','post_status'=>'publish','numberposts'=>1,'meta_key'=>'_zau_tab_slug','meta_value'=>$type])) { $shortcode = '[zau_union_custom_tab slug="'.esc_attr($type).'"' . $auth . ']'; }
        elseif ($type === 'benefits') {
            $shortcode = '[zau_union_benefits title="'.esc_attr(sanitize_text_field($s['custom_title'] ?? '')).'" subtitle="'.esc_attr(sanitize_text_field($s['custom_subtitle'] ?? '')).'" show_heading="'.((($s['show_heading'] ?? 'yes')==='yes')?'yes':'no').'" order_by="'.esc_attr(sanitize_key($s['benefits_order_by']??'menu_order')).'" order="'.esc_attr(sanitize_key($s['benefits_order']??'ASC')).'" limit="'.(int)($s['benefits_limit']??0).'" image_ratio="'.esc_attr(sanitize_text_field($s['benefits_image_ratio']??'')).'" show_image="'.((($s['benefits_show_image']??'yes')==='yes')?'yes':'no').'" show_title="'.((($s['benefits_show_title']??'yes')==='yes')?'yes':'no').'" show_badge="'.((($s['benefits_show_badge']??'yes')==='yes')?'yes':'no').'" show_partner="'.((($s['benefits_show_partner']??'yes')==='yes')?'yes':'no').'" show_description="'.((($s['benefits_show_description']??'yes')==='yes')?'yes':'no').'" show_promo="'.((($s['benefits_show_promo']??'yes')==='yes')?'yes':'no').'" show_expiry="'.((($s['benefits_show_expiry']??'yes')==='yes')?'yes':'no').'" show_button="'.((($s['benefits_show_button']??'yes')==='yes')?'yes':'no').'"' . ZAU_Display::shortcode_atts_from($s, 'zd_') . $auth . ']';
        }
        else {
            $shortcode = '[zau_union_cabinet_section section="'.esc_attr($type).'" title="'.esc_attr(sanitize_text_field($s['custom_title'] ?? '')).'" subtitle="'.esc_attr(sanitize_text_field($s['custom_subtitle'] ?? '')).'" show_heading="'.((($s['show_heading'] ?? 'yes')==='yes')?'yes':'no').'" nav_items="'.esc_attr(sanitize_text_field($s['nav_items'] ?? '')).'" nav_style="'.esc_attr($navStyle).'"' . $auth . ']';
        }
        $extra = $this->wrapper_classes_from_settings($s);
        if ($type === 'full') {
            $extra .= $this->cabinet_visibility_classes($s);
        }
        $this->render_shortcode_in_wrapper($shortcode, trim($extra));
    }

    /** Что можно показывать/скрывать по устройствам: ключ => [подпись, старый переключатель 2.43.0]. */
    public static function cabinet_visibility_items() {
        return [
            'hero' => ['Шапка с именем', 'show_hero'],
            'contacts' => ['Email и телефон в шапке', 'hero_contacts'],
            'status' => ['Статус членства в шапке', 'hero_status'],
            'logout' => ['Кнопка «Выйти» в шапке', ''],
            'home_head' => ['Главная: заголовок «Главная»', 'show_home_head'],
            'quick' => ['Главная: быстрые действия', ''],
            'stats' => ['Главная: статистика', 'show_home_stats'],
            'home_benefits' => ['Главная: блок «Акции»', ''],
            'home_news' => ['Главная: блок «Новости и материалы»', ''],
        ];
    }

    /** Классы zau-vis-{ключ}-{d|t|m}: элемент скрыт на этом устройстве. Пустое значение — как на большем экране. */
    protected function cabinet_visibility_classes($s) {
        $out = '';
        foreach (self::cabinet_visibility_items() as $key => $item) {
            $d = (string)($s['vis_'.$key] ?? '');
            if ($d === '' && $item[1] !== '' && (($s[$item[1]] ?? 'yes') !== 'yes')) { $d = 'hide'; }
            if ($d === '') { $d = 'show'; }
            $t = (string)($s['vis_'.$key.'_tablet'] ?? ''); if ($t === '') { $t = $d; }
            $m = (string)($s['vis_'.$key.'_mobile'] ?? ''); if ($m === '') { $m = $t; }
            foreach (['d' => $d, 't' => $t, 'm' => $m] as $dev => $v) { if ($v === 'hide') { $out .= ' zau-vis-'.$key.'-'.$dev; } }
        }
        return $out;
    }

    /** Настройки вкладки «Акции» для кабинета целиком — те же, что у раздела «Акции и скидки». */
    protected function cabinet_benefits_atts($s) {
        $yn = function ($k) use ($s) { return (($s[$k] ?? 'yes') === 'yes') ? 'yes' : 'no'; };
        return array_merge([
            'order_by' => sanitize_key($s['benefits_order_by'] ?? 'menu_order'), 'order' => sanitize_key($s['benefits_order'] ?? 'ASC'), 'limit' => (int)($s['benefits_limit'] ?? 0),
            'image_ratio' => sanitize_text_field($s['benefits_image_ratio'] ?? ''),
            'show_image' => $yn('benefits_show_image'), 'show_title' => $yn('benefits_show_title'), 'show_badge' => $yn('benefits_show_badge'), 'show_partner' => $yn('benefits_show_partner'),
            'show_description' => $yn('benefits_show_description'), 'show_promo' => $yn('benefits_show_promo'), 'show_expiry' => $yn('benefits_show_expiry'), 'show_button' => $yn('benefits_show_button'),
        ], ZAU_Display::atts_array_from($s, 'zd_'));
    }
}

class ZAU_Union_Elementor_Org_Members_Widget extends ZAU_Union_Elementor_Widget_Base {
    public function get_name() { return 'zau-union-org-members'; }
    public function get_title() { return 'ZAU — участники организации'; }
    public function get_icon() { return 'eicon-users'; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label'=>'Содержимое']);
        $this->add_control('show_heading', ['label'=>'Показывать заголовок','type'=>\Elementor\Controls_Manager::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->end_controls_section();
        $this->register_auth_method_controls();
        $this->register_common_content_controls();
        $this->register_style_controls();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $this->render_shortcode_in_wrapper('[zau_union_org_members show_heading="'.((($s['show_heading'] ?? 'yes')==='yes')?'yes':'no').'"' . $this->auth_shortcode_attributes($s) . ']', $this->wrapper_classes_from_settings($s));
    }
}

class ZAU_Union_Elementor_Org_Registry_Widget extends ZAU_Union_Elementor_Widget_Base {
    public function get_name() { return 'zau-union-org-registry'; }
    public function get_title() { return 'ZAU — реестр организации'; }
    public function get_icon() { return 'eicon-table'; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label'=>'Реестр']);
        $this->add_control('editor_note', ['type'=>\Elementor\Controls_Manager::RAW_HTML,'raw'=>'На сайте реестр увидят только администратор или назначенный ответственный организации.','content_classes'=>'elementor-panel-alert elementor-panel-alert-info']);
        $C=\Elementor\Controls_Manager::class;
        $this->add_control('reg_docs', ['label'=>'Документы в таблице','type'=>$C::SELECT,'default'=>'latest','options'=>['latest'=>'Только актуальные (последний документ каждого вида)','all'=>'Все версии'],'separator'=>'before','label_block'=>true]);
        $this->add_control('reg_desktop', ['label'=>'На компьютере','type'=>$C::SELECT,'default'=>'fit','options'=>['fit'=>'Уместить в блок','scroll'=>'Широкая таблица с прокруткой']]);
        $this->add_control('reg_mobile', ['label'=>'На телефоне','type'=>$C::SELECT,'default'=>'scroll','options'=>['scroll'=>'Таблица, листается вбок (ФИО закреплено)','cards'=>'Карточки друг под другом'],'label_block'=>true]);
        $this->add_control('reg_resize', ['label'=>'Пользователь может тянуть границы колонок','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes','description'=>'Ширина запоминается в браузере, отдельно для телефона и компьютера. Есть кнопка «Сбросить ширину колонок».']);
        $this->end_controls_section();
        $this->start_controls_section('reg_style_cols', ['label'=>'Ширина колонок','tab'=>$C::TAB_STYLE]);
        $this->add_control('reg_cols_hint', ['type'=>$C::RAW_HTML,'raw'=>'Задаётся отдельно для компьютера, планшета и телефона (значок монитора). На телефоне в режиме листания удобнее пиксели, на компьютере — проценты.','content_classes'=>'elementor-descriptor']);
        foreach (['name'=>'ФИО','date'=>'Дата регистрации','org'=>'Организация','phone'=>'Телефон','email'=>'Email','docs'=>'Документы'] as $k=>$label) {
            $this->add_responsive_control('reg_w_'.$k, ['label'=>$label,'type'=>$C::SLIDER,'size_units'=>['%','px'],'range'=>['%'=>['min'=>5,'max'=>60],'px'=>['min'=>60,'max'=>600]],'selectors'=>['{{WRAPPER}} .zau-org-registry'=>'--zau-reg-w-'.$k.':{{SIZE}}{{UNIT}};']]);
        }
        $this->add_responsive_control('reg_min_width', ['label'=>'Минимальная ширина таблицы (листание)','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>500,'max'=>2000]],'separator'=>'before','selectors'=>['{{WRAPPER}} .zau-org-registry'=>'--zau-reg-min:{{SIZE}}{{UNIT}};--zau-reg-min-t:{{SIZE}}{{UNIT}};--zau-reg-min-m:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('reg_font', ['label'=>'Размер текста в таблице','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>10,'max'=>20]],'selectors'=>['{{WRAPPER}} .zau-org-registry-table td, {{WRAPPER}} .zau-org-registry-table th'=>'font-size:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('reg_pad', ['label'=>'Отступы в ячейках','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>2,'max'=>24]],'selectors'=>['{{WRAPPER}} .zau-org-registry-table td, {{WRAPPER}} .zau-org-registry-table th'=>'padding:{{SIZE}}{{UNIT}}!important;']]);
        $this->end_controls_section();
        $this->register_auth_method_controls();
        $this->register_common_content_controls();
        $this->register_style_controls();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $opt = function ($k, $allowed, $def) use ($s) { $v = (string)($s[$k] ?? $def); return in_array($v, $allowed, true) ? $v : $def; };
        $layout = ' docs="' . $opt('reg_docs', ['latest','all'], 'latest') . '" desktop="' . $opt('reg_desktop', ['fit','scroll'], 'fit') . '" mobile="' . $opt('reg_mobile', ['scroll','cards'], 'scroll') . '" resize="' . ((($s['reg_resize'] ?? 'yes') === 'yes') ? 'yes' : 'no') . '"';
        $this->render_shortcode_in_wrapper('[zau_union_org_registry' . $layout . $this->auth_shortcode_attributes($s) . ']', $this->wrapper_classes_from_settings($s));
    }
}

class ZAU_Union_Elementor_Verify_Widget extends ZAU_Union_Elementor_Widget_Base {
    public function get_name() { return 'zau-union-verify'; }
    public function get_title() { return 'ZAU — проверка QR'; }
    public function get_icon() { return 'eicon-check-circle'; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label'=>'Проверка']);
        $this->add_control('editor_note', ['type'=>\Elementor\Controls_Manager::RAW_HTML,'raw'=>'В редакторе показывается состояние без QR-токена. На реальной ссылке данные документа подставятся автоматически.','content_classes'=>'elementor-panel-alert elementor-panel-alert-info']);
        $this->end_controls_section();
        $this->register_common_content_controls();
        $this->register_style_controls();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $this->render_shortcode_in_wrapper('[zau_certificate_verify]', $this->wrapper_classes_from_settings($s));
    }
}

class ZAU_Union_Elementor_My_Documents_Widget extends ZAU_Union_Elementor_Widget_Base {
    public function get_name() { return 'zau-union-my-documents'; }
    public function get_title() { return 'ZAU — мои документы'; }
    public function get_icon() { return 'eicon-document-file'; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label'=>'Документы']);
        $this->add_control('editor_note', ['type'=>\Elementor\Controls_Manager::RAW_HTML,'raw'=>'Компактный список документов текущего пользователя. Для карточек и всплывающего просмотра используйте раздел «Мои документы» виджета личного кабинета.','content_classes'=>'elementor-panel-alert elementor-panel-alert-info']);
        $this->end_controls_section();
        $this->register_auth_method_controls();
        $this->register_common_content_controls();
        $this->register_style_controls();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $this->render_shortcode_in_wrapper('[zau_my_certificates' . $this->auth_shortcode_attributes($s) . ']', $this->wrapper_classes_from_settings($s));
    }
}


/**
 * Общая база для публичных анонсов (акции и новости): свои стили, без обязательной авторизации.
 */
abstract class ZAU_Union_Elementor_Teaser_Widget_Base extends \Elementor\Widget_Base {
    public function get_categories() { return ['zau-union']; }
    public function get_keywords() { return ['ZAU', 'AQNIET', 'профсоюз', 'акции', 'новости', 'анонс']; }

    protected function in_editor() {
        return class_exists('\\Elementor\\Plugin') && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
    }

    protected function post_options($type, $limit = 100) {
        if (!$this->in_editor()) { return []; }
        $options = [];
        foreach (get_posts(['post_type'=>$type,'post_status'=>'publish','numberposts'=>$limit,'orderby'=>'date','order'=>'DESC']) as $p) {
            $options[$p->ID] = $p->post_title !== '' ? $p->post_title : ('#' . $p->ID);
        }
        return $options;
    }

    protected function register_teaser_style_controls() {
        $C = \Elementor\Controls_Manager::class;
        $scope = '{{WRAPPER}} .zau-teasers';
        $card = $scope . ' .zau-teaser-card';
        $this->start_controls_section('zau_ts_layout', ['label'=>'Список и карточки','tab'=>$C::TAB_STYLE]);
        $this->add_responsive_control('zau_ts_columns', ['label'=>'Колонок','type'=>$C::SELECT,'options'=>['1'=>'1','2'=>'2','3'=>'3','4'=>'4'],'selectors'=>[$scope.' .zau-teaser-list'=>'grid-template-columns:repeat({{VALUE}},minmax(0,1fr));']]);
        $this->add_responsive_control('zau_ts_gap', ['label'=>'Расстояние между карточками','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>0,'max'=>60]],'selectors'=>[$scope.' .zau-teaser-list'=>'gap:{{SIZE}}{{UNIT}};']]);
        $this->add_control('zau_ts_card_bg', ['label'=>'Фон карточки','type'=>$C::COLOR,'selectors'=>[$card=>'background:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name'=>'zau_ts_card_border','selector'=>$card]);
        $this->add_responsive_control('zau_ts_card_radius', ['label'=>'Скругление','type'=>$C::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$card=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('zau_ts_card_padding', ['label'=>'Отступы внутри','type'=>$C::DIMENSIONS,'size_units'=>['px','em'],'selectors'=>[$scope.' .zau-teaser-body'=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name'=>'zau_ts_card_shadow','selector'=>$card]);
        $this->end_controls_section();

        $this->start_controls_section('zau_ts_heading', ['label'=>'Заголовок блока','tab'=>$C::TAB_STYLE]);
        $this->add_control('zau_ts_head_color', ['label'=>'Цвет','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teasers-head h3'=>'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_ts_head_typography','selector'=>$scope.' .zau-teasers-head h3']);
        $this->add_control('zau_ts_sub_color', ['label'=>'Цвет описания','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teasers-head p'=>'color:{{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('zau_ts_text', ['label'=>'Тексты карточки','tab'=>$C::TAB_STYLE]);
        $this->add_control('zau_ts_title_color', ['label'=>'Цвет названия','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-title'=>'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_ts_title_typography','label'=>'Типографика названия','selector'=>$scope.' .zau-teaser-title']);
        $this->add_control('zau_ts_text_color', ['label'=>'Цвет текста','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-text, '.$scope.' .zau-teaser-meta'=>'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_ts_text_typography','label'=>'Типографика текста','selector'=>$scope.' .zau-teaser-text, '.$scope.' .zau-teaser-meta']);
        $this->add_control('zau_ts_date_color', ['label'=>'Цвет даты','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-date'=>'color:{{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('zau_ts_badge', ['label'=>'Бейдж скидки','tab'=>$C::TAB_STYLE]);
        $this->add_control('zau_ts_badge_bg', ['label'=>'Фон','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-badge'=>'background:{{VALUE}};']]);
        $this->add_control('zau_ts_badge_color', ['label'=>'Цвет текста','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-badge'=>'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_ts_badge_typography','selector'=>$scope.' .zau-teaser-badge']);
        $this->add_responsive_control('zau_ts_badge_radius', ['label'=>'Скругление','type'=>$C::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-teaser-badge'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->end_controls_section();

        $this->start_controls_section('zau_ts_image', ['label'=>'Картинка','tab'=>$C::TAB_STYLE]);
        $dir = [
            'top' => '--zau-ti-dir:column;',
            'bottom' => '--zau-ti-dir:column-reverse;',
            'left' => '--zau-ti-dir:row;--zau-ti-w:var(--zau-ti-size,40%);--zau-ti-flex:0 0 var(--zau-ti-size,40%);--zau-ti-ratio:auto;--zau-ti-self:stretch;',
            'right' => '--zau-ti-dir:row-reverse;--zau-ti-w:var(--zau-ti-size,40%);--zau-ti-flex:0 0 var(--zau-ti-size,40%);--zau-ti-ratio:auto;--zau-ti-self:stretch;',
            'center' => '--zau-ti-dir:column;--zau-ti-pos:absolute;--zau-ti-inset:0;--zau-ti-w:100%;--zau-ti-h:100%;--zau-ti-ratio:auto;--zau-ti-min:220px;--zau-ti-justify:flex-end;--zau-ti-align:end;--zau-ti-card-bg:linear-gradient(135deg,#1565c0,#0e9aa7);--zau-ti-overlay:linear-gradient(180deg,rgba(10,25,45,.12),rgba(10,25,45,.74));--zau-ti-fg:#fff;--zau-ti-fg-soft:rgba(255,255,255,.9);--zau-ti-link:#fff;',
        ];
        $this->add_responsive_control('zau_ts_image_position', ['label'=>'Расположение картинки','type'=>$C::SELECT,'default'=>'top','options'=>['top'=>'Сверху','bottom'=>'Снизу','left'=>'Слева','right'=>'Справа','center'=>'По центру (фон под текстом)'],'selectors_dictionary'=>$dir,'selectors'=>[$card=>'{{VALUE}}']]);
        $this->add_responsive_control('zau_ts_image_size', ['label'=>'Ширина картинки (слева и справа)','type'=>$C::SLIDER,'size_units'=>['%','px'],'range'=>['%'=>['min'=>15,'max'=>70],'px'=>['min'=>80,'max'=>400]],'default'=>['unit'=>'%','size'=>40],'selectors'=>[$card=>'--zau-ti-size:{{SIZE}}{{UNIT}};'],'condition'=>['zau_ts_image_position'=>['left','right']]]);
        $this->add_responsive_control('zau_ts_image_fit', ['label'=>'Как поместить картинку','type'=>$C::SELECT,'default'=>'cover','options'=>['cover'=>'Заполнить (с обрезкой краёв)','contain'=>'Уместить целиком','fill'=>'Растянуть по рамке','scale-down'=>'Уменьшить, если не помещается','none'=>'Исходный размер'],'selectors'=>[$scope.' .zau-teaser-image img'=>'object-fit:{{VALUE}};']]);
        $this->add_responsive_control('zau_ts_image_focus', ['label'=>'Положение внутри рамки','type'=>$C::SELECT,'default'=>'center center','options'=>['center center'=>'По центру','center top'=>'Вверху','center bottom'=>'Внизу','left center'=>'Слева','right center'=>'Справа','left top'=>'Слева вверху','right top'=>'Справа вверху','left bottom'=>'Слева внизу','right bottom'=>'Справа внизу'],'selectors'=>[$scope.' .zau-teaser-image img'=>'object-position:{{VALUE}};']]);
        $this->add_responsive_control('zau_ts_image_ratio', ['label'=>'Пропорции рамки','type'=>$C::SELECT,'default'=>'','options'=>[''=>'По умолчанию','16/9'=>'16:9','4/3'=>'4:3','3/2'=>'3:2','1/1'=>'Квадрат','21/9'=>'Широкая 21:9','auto'=>'По картинке'],'selectors'=>[$scope.' .zau-teaser-image'=>'aspect-ratio:{{VALUE}};']]);
        $this->add_responsive_control('zau_ts_image_height', ['label'=>'Высота рамки','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>60,'max'=>500]],'selectors'=>[$scope.' .zau-teaser-image'=>'aspect-ratio:auto;height:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('zau_ts_card_min_height', ['label'=>'Минимальная высота карточки','type'=>$C::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>0,'max'=>600]],'selectors'=>[$card=>'min-height:{{SIZE}}{{UNIT}};']]);
        $this->add_control('zau_ts_image_bg', ['label'=>'Фон рамки (виден при «Уместить целиком»)','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-image'=>'background:{{VALUE}};']]);
        $this->add_control('zau_ts_image_overlay', ['label'=>'Затемнение при расположении «По центру»','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-image::after'=>'background:{{VALUE}};'],'condition'=>['zau_ts_image_position'=>'center']]);
        $this->add_responsive_control('zau_ts_image_radius', ['label'=>'Скругление','type'=>$C::DIMENSIONS,'size_units'=>['px','%'],'selectors'=>[$scope.' .zau-teaser-image'=>'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->end_controls_section();

        $this->start_controls_section('zau_ts_link', ['label'=>'Ссылка «Читать полностью / Войдите»','tab'=>$C::TAB_STYLE]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'zau_ts_link_typography','selector'=>$scope.' .zau-teaser-link']);
        $this->add_control('zau_ts_link_color', ['label'=>'Цвет','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-link'=>'color:{{VALUE}};']]);
        $this->add_control('zau_ts_link_hover', ['label'=>'Цвет при наведении','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-link:hover, '.$scope.' .zau-teaser-link:focus'=>'color:{{VALUE}};']]);
        $this->add_control('zau_ts_lock_color', ['label'=>'Цвет ссылки для гостей','type'=>$C::COLOR,'selectors'=>[$scope.' .zau-teaser-lock'=>'color:{{VALUE}};']]);
        $this->end_controls_section();
    }

    protected function yn($settings, $key, $default = 'yes') {
        return (($settings[$key] ?? $default) === 'yes') ? 'yes' : 'no';
    }

    protected function wrap($html) {
        echo '<div class="zau-elementor-interface zau-aqniet-blue zau-elementor-' . esc_attr(sanitize_html_class($this->get_name())) . '">';
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
    }
}

class ZAU_Union_Elementor_Public_Benefits_Widget extends ZAU_Union_Elementor_Teaser_Widget_Base {
    public function get_name() { return 'zau-union-public-benefits'; }
    public function get_title() { return 'ZAU — акции (анонсы для гостей)'; }
    public function get_icon() { return 'eicon-price-list'; }
    protected function register_controls() {
        $C = \Elementor\Controls_Manager::class;
        $this->start_controls_section('content', ['label'=>'Акции']);
        $this->add_control('note', ['type'=>$C::RAW_HTML,'raw'=>'Берутся акции из раздела «Профсоюз → Акции и скидки». Гость видит название, скидку и короткий анонс. Полный текст, промокод и ссылка партнёра открываются только после входа в кабинет.','content_classes'=>'elementor-panel-alert elementor-panel-alert-info']);
        $this->add_control('title', ['label'=>'Заголовок блока','type'=>$C::TEXT,'default'=>'Акции и скидки']);
        $this->add_control('subtitle', ['label'=>'Описание','type'=>$C::TEXTAREA,'rows'=>2]);
        $this->add_control('show_heading', ['label'=>'Показывать заголовок','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('ids', ['label'=>'Показать только эти акции (пусто = все подходящие)','type'=>$C::SELECT2,'multiple'=>true,'options'=>$this->post_options('zau_union_benefit'),'label_block'=>true]);
        $this->add_control('only_public', ['label'=>'Не анонсировать акции, ограниченные по статусу, организации или филиалу','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes','description'=>'Включено: гостям показываются только акции с отметкой «Показывать всем зарегистрированным».']);
        $this->add_control('limit', ['label'=>'Сколько показать','type'=>$C::NUMBER,'default'=>4,'min'=>1,'max'=>24]);
        $this->add_control('order_by', ['label'=>'Сортировка','type'=>$C::SELECT,'default'=>'menu_order','options'=>['menu_order'=>'Как в админке','date'=>'По дате','title'=>'По названию']]);
        $this->add_control('order', ['label'=>'Порядок','type'=>$C::SELECT,'default'=>'ASC','options'=>['ASC'=>'По возрастанию','DESC'=>'По убыванию']]);
        $this->add_control('show_image', ['label'=>'Картинка','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_badge', ['label'=>'Бейдж скидки','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_partner', ['label'=>'Партнёр','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_excerpt', ['label'=>'Короткий анонс','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('excerpt_words', ['label'=>'Слов в анонсе','type'=>$C::NUMBER,'default'=>22,'min'=>5,'max'=>80,'condition'=>['show_excerpt'=>'yes']]);
        $this->add_control('show_expiry', ['label'=>'Срок действия','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_lock', ['label'=>'Показывать гостю ссылку «Войдите, чтобы прочитать»','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('guest_url', ['label'=>'Куда ведёт ссылка для гостя','type'=>$C::TEXT,'default'=>'#zau-login','description'=>'Якорь формы входа: задайте виджету входа в «Дополнительно → CSS ID» значение zau-login. Можно указать и адрес страницы входа.']);
        $this->add_control('button_text', ['label'=>'Текст ссылки для вошедшего','type'=>$C::TEXT,'default'=>'Подробнее в кабинете']);
        $this->add_control('detail_url', ['label'=>'Адрес для вошедшего (пусто = вкладка акций в кабинете)','type'=>$C::TEXT]);
        ZAU_Display::elementor_content_controls($this, 'zd_');
        $this->end_controls_section();
        $this->register_teaser_style_controls();
        ZAU_Display::elementor_style_controls($this, 'zd_', ['wrap'=>'{{WRAPPER}} .zau-teasers','list'=>'{{WRAPPER}} .zau-teaser-list','image'=>'{{WRAPPER}} .zau-teaser-image','img'=>'{{WRAPPER}} .zau-teaser-image img','title'=>'{{WRAPPER}} .zau-teaser-title','text'=>'{{WRAPPER}} .zau-teaser-text']);
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $ids = is_array($s['ids'] ?? null) ? implode(',', array_map('absint', $s['ids'])) : '';
        $sc = '[zau_public_benefits limit="' . absint($s['limit'] ?? 4) . '" ids="' . esc_attr($ids) . '" order_by="' . esc_attr(sanitize_key($s['order_by'] ?? 'menu_order')) . '" order="' . esc_attr(strtoupper($s['order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC') . '"'
            . ' only_public="' . $this->yn($s, 'only_public') . '" show_image="' . $this->yn($s, 'show_image') . '" show_badge="' . $this->yn($s, 'show_badge') . '" show_partner="' . $this->yn($s, 'show_partner') . '"'
            . ' show_excerpt="' . $this->yn($s, 'show_excerpt') . '" excerpt_words="' . absint($s['excerpt_words'] ?? 22) . '" show_expiry="' . $this->yn($s, 'show_expiry') . '" show_lock="' . $this->yn($s, 'show_lock') . '"'
            . ' show_heading="' . $this->yn($s, 'show_heading') . '" title="' . esc_attr(sanitize_text_field($s['title'] ?? '')) . '" subtitle="' . esc_attr(sanitize_text_field($s['subtitle'] ?? '')) . '"'
            . ' guest_url="' . esc_attr(sanitize_text_field($s['guest_url'] ?? '#zau-login')) . '" button_text="' . esc_attr(sanitize_text_field($s['button_text'] ?? '')) . '" detail_url="' . esc_attr(esc_url_raw($s['detail_url'] ?? '')) . '"' . ZAU_Display::shortcode_atts_from($s, 'zd_') . ']';
        $this->wrap(do_shortcode($sc));
    }
}

class ZAU_Union_Elementor_Public_News_Widget extends ZAU_Union_Elementor_Teaser_Widget_Base {
    public function get_name() { return 'zau-union-public-news'; }
    public function get_title() { return 'ZAU — новости (анонсы)'; }
    public function get_icon() { return 'eicon-post-list'; }
    protected function register_controls() {
        $C = \Elementor\Controls_Manager::class;
        $cats = [];
        if ($this->in_editor()) { foreach (get_categories(['hide_empty'=>false]) as $c) { $cats[$c->term_id] = $c->name; } }
        $this->start_controls_section('content', ['label'=>'Новости']);
        $this->add_control('title', ['label'=>'Заголовок блока','type'=>$C::TEXT,'default'=>'Новости профсоюза']);
        $this->add_control('subtitle', ['label'=>'Описание','type'=>$C::TEXTAREA,'rows'=>2]);
        $this->add_control('show_heading', ['label'=>'Показывать заголовок','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('source', ['label'=>'Откуда брать','type'=>$C::SELECT,'default'=>'posts','options'=>['posts'=>'Записи сайта (посты)','plugin'=>'Материалы кабинета (плагин)','both'=>'Записи и материалы вместе']]);
        $this->add_control('categories', ['label'=>'Рубрики записей (пусто = все)','type'=>$C::SELECT2,'multiple'=>true,'options'=>$cats,'label_block'=>true,'condition'=>['source'=>['posts','both']]]);
        $this->add_control('post_ids', ['label'=>'Или выбрать записи вручную','type'=>$C::SELECT2,'multiple'=>true,'options'=>$this->post_options('post'),'label_block'=>true,'condition'=>['source'=>['posts','both']]]);
        $this->add_control('plugin_ids', ['label'=>'Выбрать материалы кабинета (пусто = последние)','type'=>$C::SELECT2,'multiple'=>true,'options'=>$this->post_options('zau_union_info'),'label_block'=>true,'condition'=>['source'=>['plugin','both']]]);
        $this->add_control('limit', ['label'=>'Сколько показать','type'=>$C::NUMBER,'default'=>3,'min'=>1,'max'=>24]);
        $this->add_control('order', ['label'=>'Порядок по дате','type'=>$C::SELECT,'default'=>'DESC','options'=>['DESC'=>'Сначала новые','ASC'=>'Сначала старые']]);
        $this->add_control('show_image', ['label'=>'Картинка','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'']);
        $this->add_control('show_date', ['label'=>'Дата','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('show_excerpt', ['label'=>'Короткий анонс','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes']);
        $this->add_control('excerpt_words', ['label'=>'Слов в анонсе','type'=>$C::NUMBER,'default'=>18,'min'=>5,'max'=>80,'condition'=>['show_excerpt'=>'yes']]);
        $this->add_control('gate', ['label'=>'Ссылка «Читать полностью» только после входа','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes','description'=>'Гость видит анонс и ссылку на вход. Материалы кабинета недоступны гостям. Обычные записи сайта остаются доступны по прямому адресу, закройте их отдельно, если нужно.']);
        $this->add_control('show_lock', ['label'=>'Показывать гостю ссылку «Войдите, чтобы прочитать»','type'=>$C::SWITCHER,'return_value'=>'yes','default'=>'yes','condition'=>['gate'=>'yes']]);
        $this->add_control('guest_url', ['label'=>'Куда ведёт ссылка для гостя','type'=>$C::TEXT,'default'=>'#zau-login','condition'=>['gate'=>'yes']]);
        ZAU_Display::elementor_content_controls($this, 'zd_');
        $this->end_controls_section();
        $this->register_teaser_style_controls();
        ZAU_Display::elementor_style_controls($this, 'zd_', ['wrap'=>'{{WRAPPER}} .zau-teasers','list'=>'{{WRAPPER}} .zau-teaser-list','image'=>'{{WRAPPER}} .zau-teaser-image','img'=>'{{WRAPPER}} .zau-teaser-image img','title'=>'{{WRAPPER}} .zau-teaser-title','text'=>'{{WRAPPER}} .zau-teaser-text']);
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $csv = function ($v) { return is_array($v) ? implode(',', array_map('absint', $v)) : ''; };
        $source = in_array(($s['source'] ?? 'posts'), ['posts','plugin','both'], true) ? $s['source'] : 'posts';
        $sc = '[zau_public_news source="' . $source . '" limit="' . absint($s['limit'] ?? 3) . '" categories="' . esc_attr($csv($s['categories'] ?? null)) . '" post_ids="' . esc_attr($csv($s['post_ids'] ?? null)) . '" plugin_ids="' . esc_attr($csv($s['plugin_ids'] ?? null)) . '"'
            . ' order="' . (strtoupper($s['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC') . '" show_image="' . $this->yn($s, 'show_image', '') . '" show_date="' . $this->yn($s, 'show_date') . '" show_excerpt="' . $this->yn($s, 'show_excerpt') . '" excerpt_words="' . absint($s['excerpt_words'] ?? 18) . '"'
            . ' gate="' . $this->yn($s, 'gate') . '" show_lock="' . $this->yn($s, 'show_lock') . '" guest_url="' . esc_attr(sanitize_text_field($s['guest_url'] ?? '#zau-login')) . '"'
            . ' show_heading="' . $this->yn($s, 'show_heading') . '" title="' . esc_attr(sanitize_text_field($s['title'] ?? '')) . '" subtitle="' . esc_attr(sanitize_text_field($s['subtitle'] ?? '')) . '"' . ZAU_Display::shortcode_atts_from($s, 'zd_') . ']';
        $this->wrap(do_shortcode($sc));
    }
}


class ZAU_Union_Elementor_Header_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'zau-union-header'; }
    public function get_title() { return 'ZAU — шапка сайта'; }
    public function get_icon() { return 'eicon-header'; }
    public function get_categories() { return ['zau-union']; }
    public function get_keywords() { return ['ZAU', 'шапка', 'логотип', 'меню', 'header']; }
    public function get_style_depends() { return ['zau-header']; }
    public function get_script_depends() { return ['zau-header']; }

    private function menu_options() {
        $options = ['' => 'Свои пункты (список ниже)'];
        if (is_admin() || wp_doing_ajax() || isset($_GET['elementor-preview'])) {
            foreach (wp_get_nav_menus() as $m) { $options[$m->term_id] = $m->name; }
        }
        return $options;
    }

    protected function register_controls() {
        $C = \Elementor\Controls_Manager::class;
        $this->start_controls_section('content_logo', ['label' => 'Логотип']);
        $this->add_control('logo_source', ['label' => 'Откуда взять логотип', 'type' => $C::SELECT, 'default' => 'theme', 'options' => ['theme' => 'Логотип сайта из темы (Внешний вид → Настроить → Идентификация)', 'custom' => 'Загрузить свой']]);
        $this->add_control('logo_custom', ['label' => 'Свой логотип', 'type' => $C::MEDIA, 'condition' => ['logo_source' => 'custom']]);
        $this->add_control('logo_link', ['label' => 'Ссылка логотипа', 'type' => $C::URL, 'placeholder' => home_url('/')]);
        $this->end_controls_section();

        $this->start_controls_section('content_menu', ['label' => 'Меню']);
        $this->add_control('menu', ['label' => 'Меню сайта', 'type' => $C::SELECT, 'default' => '', 'options' => $this->menu_options()]);
        $repeater = new \Elementor\Repeater();
        $repeater->add_control('title', ['label' => 'Название', 'type' => $C::TEXT, 'default' => 'Пункт']);
        $repeater->add_control('url', ['label' => 'Ссылка', 'type' => $C::TEXT, 'default' => '/']);
        $this->add_control('items', ['label' => 'Свои пункты', 'type' => $C::REPEATER, 'fields' => $repeater->get_controls(), 'title_field' => '{{{ title }}}', 'condition' => ['menu' => ''],
            'default' => [['title' => 'Главная', 'url' => '/'], ['title' => 'Акции и скидки', 'url' => '#zau-offers'], ['title' => 'Новости', 'url' => '#zau-news']]]);
        $this->end_controls_section();

        $this->start_controls_section('content_actions', ['label' => 'Кнопки справа']);
        $this->add_control('show_lang', ['label' => 'Ссылка на другой язык', 'type' => $C::SWITCHER, 'return_value' => 'yes', 'default' => 'yes']);
        $this->add_control('lang_text', ['label' => 'Текст', 'type' => $C::TEXT, 'default' => 'Қазақша', 'condition' => ['show_lang' => 'yes']]);
        $this->add_control('lang_url', ['label' => 'Ссылка', 'type' => $C::TEXT, 'default' => '#', 'condition' => ['show_lang' => 'yes']]);
        $this->add_control('show_button', ['label' => 'Кнопка входа', 'type' => $C::SWITCHER, 'return_value' => 'yes', 'default' => 'yes']);
        $this->add_control('button_text', ['label' => 'Текст кнопки', 'type' => $C::TEXT, 'default' => 'Войти', 'condition' => ['show_button' => 'yes']]);
        $this->add_control('button_url', ['label' => 'Ссылка кнопки', 'type' => $C::TEXT, 'default' => '#zau-login', 'condition' => ['show_button' => 'yes']]);
        $this->add_control('sticky', ['label' => 'Закреплять шапку при прокрутке', 'type' => $C::SWITCHER, 'return_value' => 'yes', 'default' => 'yes']);
        $this->end_controls_section();

        $h = '{{WRAPPER}} .zau-hdr';
        $this->start_controls_section('style_bar', ['label' => 'Шапка', 'tab' => $C::TAB_STYLE]);
        $this->add_control('hdr_bg', ['label' => 'Фон', 'type' => $C::COLOR, 'selectors' => [$h => 'background:{{VALUE}};--zau-hdr-bg:{{VALUE}};']]);
        $this->add_control('hdr_text', ['label' => 'Цвет текста', 'type' => $C::COLOR, 'selectors' => [$h => 'color:{{VALUE}};--zau-hdr-text:{{VALUE}};']]);
        $this->add_control('hdr_accent', ['label' => 'Акцентный цвет (кнопка, наведение)', 'type' => $C::COLOR, 'selectors' => [$h => '--zau-hdr-accent:{{VALUE}};']]);
        $this->add_control('hdr_border', ['label' => 'Цвет нижней линии', 'type' => $C::COLOR, 'selectors' => [$h => 'border-bottom-color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'hdr_shadow', 'selector' => $h]);
        $this->add_responsive_control('hdr_height', ['label' => 'Минимальная высота', 'type' => $C::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 48, 'max' => 160]], 'selectors' => [$h . ' .zau-hdr-inner' => 'min-height:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('hdr_padding', ['label' => 'Отступы', 'type' => $C::DIMENSIONS, 'size_units' => ['px'], 'selectors' => [$h . ' .zau-hdr-inner' => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('hdr_width', ['label' => 'Максимальная ширина содержимого', 'type' => $C::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 600, 'max' => 1800]], 'selectors' => [$h . ' .zau-hdr-inner' => 'max-width:{{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();

        $this->start_controls_section('style_logo', ['label' => 'Логотип', 'tab' => $C::TAB_STYLE]);
        $this->add_responsive_control('logo_height', ['label' => 'Максимальная высота', 'type' => $C::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 20, 'max' => 140]], 'selectors' => [$h . ' .zau-hdr-logo img' => 'max-height:{{SIZE}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'logo_text_typo', 'label' => 'Типографика названия (если нет картинки)', 'selector' => $h . ' .zau-hdr-logo']);
        $this->end_controls_section();

        $this->start_controls_section('style_menu', ['label' => 'Меню', 'tab' => $C::TAB_STYLE]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'menu_typo', 'selector' => $h . ' .zau-hdr-menu a, ' . $h . ' .zau-hdr-lang']);
        $this->add_control('menu_color', ['label' => 'Цвет пунктов', 'type' => $C::COLOR, 'selectors' => [$h . ' .zau-hdr-menu a, ' . $h . ' .zau-hdr-lang' => 'color:{{VALUE}};']]);
        $this->add_control('menu_hover_color', ['label' => 'Цвет при наведении', 'type' => $C::COLOR, 'selectors' => [$h . ' .zau-hdr-menu a:hover, ' . $h . ' .zau-hdr-menu a:focus-visible, ' . $h . ' .zau-hdr-lang:hover' => 'color:{{VALUE}};']]);
        $this->add_control('menu_hover_bg', ['label' => 'Фон при наведении', 'type' => $C::COLOR, 'selectors' => [$h . ' .zau-hdr-menu a:hover, ' . $h . ' .zau-hdr-menu a:focus-visible' => 'background:{{VALUE}};']]);
        $this->add_control('menu_panel_bg', ['label' => 'Фон раскрытого меню на телефоне', 'type' => $C::COLOR, 'selectors' => [$h . ' .zau-hdr-panel' => 'background:{{VALUE}};']]);
        $this->end_controls_section();

        $b = $h . ' .zau-hdr-cta';
        $this->start_controls_section('style_button', ['label' => 'Кнопка входа', 'tab' => $C::TAB_STYLE]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'btn_typo', 'selector' => $b]);
        $this->add_control('btn_bg', ['label' => 'Фон', 'type' => $C::COLOR, 'selectors' => [$b => 'background:{{VALUE}};']]);
        $this->add_control('btn_text', ['label' => 'Цвет текста', 'type' => $C::COLOR, 'selectors' => [$b => 'color:{{VALUE}};']]);
        $this->add_control('btn_hover_bg', ['label' => 'Фон при наведении', 'type' => $C::COLOR, 'selectors' => [$b . ':hover, ' . $b . ':focus-visible' => 'background:{{VALUE}};filter:none;']]);
        $this->add_responsive_control('btn_radius', ['label' => 'Скругление', 'type' => $C::DIMENSIONS, 'size_units' => ['px', '%'], 'selectors' => [$b => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('btn_padding', ['label' => 'Отступы', 'type' => $C::DIMENSIONS, 'size_units' => ['px'], 'selectors' => [$b => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->end_controls_section();
    }

    private function logo_html($s) {
        $home = !empty($s['logo_link']['url']) ? esc_url($s['logo_link']['url']) : esc_url(home_url('/'));
        $img = '';
        if (($s['logo_source'] ?? 'theme') === 'custom' && !empty($s['logo_custom']['url'])) {
            $img = '<img src="' . esc_url($s['logo_custom']['url']) . '" alt="' . esc_attr(get_bloginfo('name')) . '">';
        } else {
            $id = (int)get_theme_mod('custom_logo');
            if ($id) { $img = wp_get_attachment_image($id, 'full', false, ['class' => 'custom-logo', 'alt' => get_bloginfo('name'), 'loading' => 'eager']); }
        }
        $inner = $img !== '' ? $img : '<span>' . esc_html(get_bloginfo('name')) . '</span>';
        return '<a class="zau-hdr-logo" href="' . $home . '">' . $inner . '</a>';
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        $uid = 'zau-hdr-' . $this->get_id();
        $menuHtml = '';
        $menuId = absint($s['menu'] ?? 0);
        if ($menuId) {
            $menuHtml = wp_nav_menu(['menu' => $menuId, 'container' => false, 'menu_class' => 'zau-hdr-menu', 'depth' => 1, 'fallback_cb' => false, 'echo' => false]);
        }
        if ($menuHtml === '' || $menuHtml === false) {
            $menuHtml = '<ul class="zau-hdr-menu">';
            foreach ((array)($s['items'] ?? []) as $item) {
                if (($item['title'] ?? '') === '') { continue; }
                $menuHtml .= '<li><a href="' . esc_url($item['url'] ?? '#') . '">' . esc_html($item['title']) . '</a></li>';
            }
            $menuHtml .= '</ul>';
        }
        echo '<header class="zau-hdr' . ((($s['sticky'] ?? 'yes') === 'yes') ? ' is-sticky' : '') . '" data-zau-hdr><div class="zau-hdr-inner">';
        echo $this->logo_html($s); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<div class="zau-hdr-panel" id="' . esc_attr($uid) . '"><nav aria-label="Главное меню">' . $menuHtml . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if (($s['show_lang'] ?? 'yes') === 'yes' && ($s['lang_text'] ?? '') !== '') {
            echo '<a class="zau-hdr-lang" href="' . esc_url($s['lang_url'] ?? '#') . '">' . esc_html($s['lang_text']) . '</a>';
        }
        echo '</div>';
        if (($s['show_button'] ?? 'yes') === 'yes' && ($s['button_text'] ?? '') !== '') {
            echo '<a class="zau-hdr-cta" href="' . esc_attr(sanitize_text_field($s['button_url'] ?? '#zau-login')) . '">' . esc_html($s['button_text']) . '</a>';
        }
        echo '<button type="button" class="zau-hdr-burger" data-zau-hdr-burger aria-expanded="false" aria-controls="' . esc_attr($uid) . '" aria-label="Меню"><span></span></button>';
        echo '</div></header>';
    }
}


class ZAU_Union_Elementor_Install_App_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'zau-union-install-app'; }
    public function get_title() { return 'ZAU — установить приложение'; }
    public function get_icon() { return 'eicon-device-mobile'; }
    public function get_categories() { return ['zau-union']; }
    public function get_keywords() { return ['ZAU', 'приложение', 'установить', 'PWA', 'android']; }
    protected function register_controls() {
        $C = \Elementor\Controls_Manager::class;
        $this->start_controls_section('content', ['label' => 'Кнопка']);
        $this->add_control('note', ['type' => $C::RAW_HTML, 'raw' => 'Кнопка появляется только там, где установку можно выполнить: в Chrome на Android и на iPhone (с подсказкой). В уже установленном приложении и на компьютере без поддержки она скрыта. В редакторе её не видно. Название, иконка и цвета: «Профсоюз → Приложение».', 'content_classes' => 'elementor-panel-alert elementor-panel-alert-info']);
        $this->add_control('label', ['label' => 'Текст кнопки', 'type' => $C::TEXT, 'default' => 'Установить приложение']);
        $this->add_control('hint', ['label' => 'Подсказка для iPhone', 'type' => $C::TEXTAREA, 'rows' => 3, 'default' => 'На iPhone: нажмите «Поделиться» в Safari и выберите «На экран Домой».']);
        $this->add_responsive_control('align', ['label' => 'Выравнивание', 'type' => $C::CHOOSE, 'options' => ['left' => ['title' => 'Слева', 'icon' => 'eicon-text-align-left'], 'center' => ['title' => 'По центру', 'icon' => 'eicon-text-align-center'], 'right' => ['title' => 'Справа', 'icon' => 'eicon-text-align-right']], 'selectors' => ['{{WRAPPER}} .zau-pwa-install' => 'text-align:{{VALUE}};']]);
        $this->end_controls_section();
        $b = '{{WRAPPER}} .zau-pwa-btn';
        $this->start_controls_section('style_btn', ['label' => 'Кнопка', 'tab' => $C::TAB_STYLE]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'btn_typo', 'selector' => $b]);
        $this->add_control('btn_bg', ['label' => 'Фон', 'type' => $C::COLOR, 'selectors' => [$b => 'background-color:{{VALUE}};border-color:{{VALUE}};']]);
        $this->add_control('btn_color', ['label' => 'Цвет текста', 'type' => $C::COLOR, 'selectors' => [$b => 'color:{{VALUE}}!important;']]);
        $this->add_control('btn_hover_bg', ['label' => 'Фон при наведении', 'type' => $C::COLOR, 'selectors' => [$b . ':hover, ' . $b . ':focus' => 'background-color:{{VALUE}};border-color:{{VALUE}};']]);
        $this->add_responsive_control('btn_radius', ['label' => 'Скругление', 'type' => $C::DIMENSIONS, 'size_units' => ['px', '%'], 'selectors' => [$b => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('btn_padding', ['label' => 'Отступы', 'type' => $C::DIMENSIONS, 'size_units' => ['px', 'em'], 'selectors' => [$b => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'btn_shadow', 'selector' => $b]);
        $this->end_controls_section();
        $this->start_controls_section('style_hint', ['label' => 'Подсказка', 'tab' => $C::TAB_STYLE]);
        $this->add_control('hint_color', ['label' => 'Цвет текста', 'type' => $C::COLOR, 'selectors' => ['{{WRAPPER}} .zau-pwa-hint' => 'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'hint_typo', 'selector' => '{{WRAPPER}} .zau-pwa-hint']);
        $this->end_controls_section();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        echo '<div class="zau-elementor-interface zau-aqniet-blue zau-elementor-zau-union-install-app">';
        echo do_shortcode('[zau_install_app label="' . esc_attr(sanitize_text_field($s['label'] ?? 'Установить приложение')) . '" hint="' . esc_attr(sanitize_text_field($s['hint'] ?? '')) . '"]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
    }
}


class ZAU_Union_Elementor_Download_Apk_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'zau-union-download-apk'; }
    public function get_title() { return 'ZAU — скачать APK'; }
    public function get_icon() { return 'eicon-download-button'; }
    public function get_categories() { return ['zau-union']; }
    public function get_keywords() { return ['ZAU', 'apk', 'android', 'приложение', 'скачать']; }
    protected function register_controls() {
        $C = \Elementor\Controls_Manager::class;
        $this->start_controls_section('content', ['label' => 'Кнопка']);
        $this->add_control('note_top', ['type' => $C::RAW_HTML, 'raw' => 'Файл загружается в «Профсоюз → Приложение». Пока файл не загружен, кнопка не показывается.', 'content_classes' => 'elementor-panel-alert elementor-panel-alert-info']);
        $this->add_control('label', ['label' => 'Текст кнопки', 'type' => $C::TEXT, 'default' => 'Скачать приложение для Android']);
        $this->add_control('only_android', ['label' => 'Показывать только на Android', 'type' => $C::SWITCHER, 'return_value' => 'yes', 'default' => 'yes', 'description' => 'В редакторе кнопка скрыта на компьютере. Для проверки временно выключите.']);
        $this->add_control('show_info', ['label' => 'Версия и размер файла', 'type' => $C::SWITCHER, 'return_value' => 'yes', 'default' => 'yes']);
        $this->add_control('note', ['label' => 'Подсказка под кнопкой', 'type' => $C::TEXTAREA, 'rows' => 3, 'default' => 'После скачивания откройте файл и разрешите установку из этого источника.']);
        $this->add_responsive_control('align', ['label' => 'Выравнивание', 'type' => $C::CHOOSE, 'options' => ['left' => ['title' => 'Слева', 'icon' => 'eicon-text-align-left'], 'center' => ['title' => 'По центру', 'icon' => 'eicon-text-align-center'], 'right' => ['title' => 'Справа', 'icon' => 'eicon-text-align-right']], 'selectors' => ['{{WRAPPER}} .zau-apk-download' => 'text-align:{{VALUE}};']]);
        $this->end_controls_section();
        $b = '{{WRAPPER}} .zau-apk-btn';
        $this->start_controls_section('style_btn', ['label' => 'Кнопка', 'tab' => $C::TAB_STYLE]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'btn_typo', 'selector' => $b]);
        $this->add_control('btn_bg', ['label' => 'Фон', 'type' => $C::COLOR, 'selectors' => [$b => 'background-color:{{VALUE}};border-color:{{VALUE}};']]);
        $this->add_control('btn_color', ['label' => 'Цвет текста', 'type' => $C::COLOR, 'selectors' => [$b => 'color:{{VALUE}}!important;']]);
        $this->add_control('btn_hover_bg', ['label' => 'Фон при наведении', 'type' => $C::COLOR, 'selectors' => [$b . ':hover, ' . $b . ':focus' => 'background-color:{{VALUE}};border-color:{{VALUE}};']]);
        $this->add_responsive_control('btn_radius', ['label' => 'Скругление', 'type' => $C::DIMENSIONS, 'size_units' => ['px', '%'], 'selectors' => [$b => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('btn_padding', ['label' => 'Отступы', 'type' => $C::DIMENSIONS, 'size_units' => ['px', 'em'], 'selectors' => [$b => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'btn_shadow', 'selector' => $b]);
        $this->end_controls_section();
        $this->start_controls_section('style_txt', ['label' => 'Подписи', 'tab' => $C::TAB_STYLE]);
        $this->add_control('txt_color', ['label' => 'Цвет текста', 'type' => $C::COLOR, 'selectors' => ['{{WRAPPER}} .zau-apk-info, {{WRAPPER}} .zau-pwa-hint' => 'color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'txt_typo', 'selector' => '{{WRAPPER}} .zau-apk-info, {{WRAPPER}} .zau-pwa-hint']);
        $this->end_controls_section();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $yn = function ($k, $d = 'yes') use ($s) { return (($s[$k] ?? $d) === 'yes') ? 'yes' : 'no'; };
        echo '<div class="zau-elementor-interface zau-aqniet-blue zau-elementor-zau-union-download-apk">';
        echo do_shortcode('[zau_download_apk label="' . esc_attr(sanitize_text_field($s['label'] ?? 'Скачать приложение для Android')) . '" only_android="' . $yn('only_android') . '" show_info="' . $yn('show_info') . '" note="' . esc_attr(sanitize_text_field($s['note'] ?? '')) . '"]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
    }
}
