<?php

if (!defined('ABSPATH')) {
    exit;
}

class TVBR_Vagas_Auto
{
    const CRON_HOOK = 'tvbr_vagas_auto_import_event';
    const CPT = 'vaga';

    private static $instance = null;

    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        add_action('init', [$this, 'register_post_type']);
        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_filter('cron_schedules', [$this, 'register_cron_interval']);
        add_action(self::CRON_HOOK, [$this, 'import_jobs']);
    }

    public static function activate()
    {
        $self = self::instance();
        $self->register_post_type();
        flush_rewrite_rules();

        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + 300, 'tvbr_every_30_minutes', self::CRON_HOOK);
        }
    }

    public static function deactivate()
    {
        $timestamp = wp_next_scheduled(self::CRON_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CRON_HOOK);
        }

        flush_rewrite_rules();
    }

    public function register_post_type()
    {
        register_post_type(self::CPT, [
            'labels' => [
                'name' => __('Vagas', 'tvbr-vagas-auto'),
                'singular_name' => __('Vaga', 'tvbr-vagas-auto'),
            ],
            'public' => true,
            'has_archive' => true,
            'rewrite' => ['slug' => 'vagas'],
            'menu_icon' => 'dashicons-businessman',
            'supports' => ['title', 'editor', 'excerpt', 'custom-fields', 'thumbnail'],
            'show_in_rest' => true,
        ]);
    }

    public function register_cron_interval($schedules)
    {
        $schedules['tvbr_every_30_minutes'] = [
            'interval' => 30 * MINUTE_IN_SECONDS,
            'display' => __('A cada 30 minutos', 'tvbr-vagas-auto'),
        ];

        return $schedules;
    }

    public function register_admin_menu()
    {
        add_submenu_page(
            'edit.php?post_type=' . self::CPT,
            __('Automação de Vagas', 'tvbr-vagas-auto'),
            __('Automação', 'tvbr-vagas-auto'),
            'manage_options',
            'tvbr-vagas-auto',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings()
    {
        register_setting('tvbr_vagas_auto_options', 'tvbr_vagas_source_type');
        register_setting('tvbr_vagas_auto_options', 'tvbr_vagas_source_url');

        add_settings_section('tvbr_main', __('Fonte de vagas', 'tvbr-vagas-auto'), '__return_false', 'tvbr-vagas-auto');

        add_settings_field('tvbr_vagas_source_type', __('Tipo da fonte', 'tvbr-vagas-auto'), [$this, 'render_source_type'], 'tvbr-vagas-auto', 'tvbr_main');
        add_settings_field('tvbr_vagas_source_url', __('URL da fonte', 'tvbr-vagas-auto'), [$this, 'render_source_url'], 'tvbr-vagas-auto', 'tvbr_main');
    }

    public function render_source_type()
    {
        $value = get_option('tvbr_vagas_source_type', 'mock');
        ?>
        <select name="tvbr_vagas_source_type">
            <option value="mock" <?php selected($value, 'mock'); ?>>Mock interno (teste)</option>
            <option value="rss" <?php selected($value, 'rss'); ?>>RSS</option>
            <option value="json" <?php selected($value, 'json'); ?>>JSON</option>
        </select>
        <?php
    }

    public function render_source_url()
    {
        $value = esc_attr((string) get_option('tvbr_vagas_source_url', ''));
        echo '<input type="url" name="tvbr_vagas_source_url" value="' . $value . '" class="regular-text" placeholder="https://..." />';
    }

    public function render_settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (isset($_POST['tvbr_run_now']) && check_admin_referer('tvbr_run_now_action', 'tvbr_run_now_nonce')) {
            $this->import_jobs();
            echo '<div class="notice notice-success"><p>Importação executada com sucesso.</p></div>';
        }
        ?>
        <div class="wrap">
            <h1>Automação de Vagas</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('tvbr_vagas_auto_options');
                do_settings_sections('tvbr-vagas-auto');
                submit_button('Salvar configurações');
                ?>
            </form>
            <hr>
            <form method="post">
                <?php wp_nonce_field('tvbr_run_now_action', 'tvbr_run_now_nonce'); ?>
                <input type="hidden" name="tvbr_run_now" value="1" />
                <?php submit_button('Executar importação agora', 'secondary'); ?>
            </form>
        </div>
        <?php
    }

    public function import_jobs()
    {
        $source_type = get_option('tvbr_vagas_source_type', 'mock');
        $source_url = get_option('tvbr_vagas_source_url', '');

        $jobs = [];

        if ($source_type === 'rss' && !empty($source_url)) {
            $jobs = $this->fetch_rss_jobs($source_url);
        } elseif ($source_type === 'json' && !empty($source_url)) {
            $jobs = $this->fetch_json_jobs($source_url);
        } else {
            $jobs = $this->mock_jobs();
        }

        foreach ($jobs as $job) {
            $this->upsert_job($job);
        }
    }

    private function fetch_rss_jobs($url)
    {
        include_once ABSPATH . WPINC . '/feed.php';
        $feed = fetch_feed($url);

        if (is_wp_error($feed)) {
            return [];
        }

        $items = $feed->get_items(0, 20);
        $jobs = [];

        foreach ($items as $item) {
            $jobs[] = [
                'external_id' => md5($item->get_link()),
                'title' => wp_strip_all_tags($item->get_title()),
                'description' => wp_kses_post($item->get_description()),
                'company' => '',
                'location' => 'São Paulo, SP',
                'apply_url' => esc_url_raw($item->get_link()),
            ];
        }

        return $jobs;
    }

    private function fetch_json_jobs($url)
    {
        $response = wp_remote_get($url, ['timeout' => 20]);
        if (is_wp_error($response)) {
            return [];
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!is_array($data)) {
            return [];
        }

        $jobs = [];
        foreach ($data as $row) {
            if (empty($row['title'])) {
                continue;
            }
            $jobs[] = [
                'external_id' => sanitize_text_field((string)($row['id'] ?? md5($row['title'] . ($row['apply_url'] ?? '')))),
                'title' => sanitize_text_field($row['title']),
                'description' => wp_kses_post($row['description'] ?? ''),
                'company' => sanitize_text_field($row['company'] ?? ''),
                'location' => sanitize_text_field($row['location'] ?? 'São Paulo, SP'),
                'apply_url' => esc_url_raw($row['apply_url'] ?? ''),
            ];
        }

        return $jobs;
    }

    private function mock_jobs()
    {
        return [
            [
                'external_id' => 'mock-1',
                'title' => 'Atendente de Loja',
                'description' => 'Vaga para atendimento ao cliente com escala 6x1.',
                'company' => 'Empresa Exemplo',
                'location' => 'São Paulo, SP',
                'apply_url' => home_url('/contato'),
            ],
            [
                'external_id' => 'mock-2',
                'title' => 'Auxiliar Administrativo',
                'description' => 'Rotinas administrativas e suporte interno.',
                'company' => 'Grupo Modelo',
                'location' => 'Osasco, SP',
                'apply_url' => home_url('/contato'),
            ],
        ];
    }

    private function upsert_job($job)
    {
        $external_id = sanitize_text_field((string)($job['external_id'] ?? ''));
        if (empty($external_id)) {
            return;
        }

        $existing = get_posts([
            'post_type' => self::CPT,
            'post_status' => 'any',
            'meta_key' => '_tvbr_external_id',
            'meta_value' => $external_id,
            'fields' => 'ids',
            'posts_per_page' => 1,
        ]);

        $post_data = [
            'post_type' => self::CPT,
            'post_title' => sanitize_text_field($job['title'] ?? 'Vaga sem título'),
            'post_content' => wp_kses_post($job['description'] ?? ''),
            'post_status' => 'publish',
        ];

        if (!empty($existing)) {
            $post_data['ID'] = (int) $existing[0];
            $post_id = wp_update_post($post_data);
        } else {
            $post_id = wp_insert_post($post_data);
        }

        if (is_wp_error($post_id) || !$post_id) {
            return;
        }

        update_post_meta($post_id, '_tvbr_external_id', $external_id);
        update_post_meta($post_id, '_tvbr_company', sanitize_text_field($job['company'] ?? ''));
        update_post_meta($post_id, '_tvbr_location', sanitize_text_field($job['location'] ?? 'São Paulo, SP'));
        update_post_meta($post_id, '_tvbr_apply_url', esc_url_raw($job['apply_url'] ?? ''));
    }
}
