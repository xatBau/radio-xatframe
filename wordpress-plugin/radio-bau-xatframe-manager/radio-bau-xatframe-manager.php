<?php
/**
 * Plugin Name: Radio Bau XatFrame Manager
 * Description: Base de gestão de xatframes Radio Bau com fluxos para visitantes e utilizadores registados.
 * Version: 0.1.0
 * Author: Radio Bau
 * Text Domain: radio-bau-xatframe
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Radio_Bau_XatFrame_Manager {
    const VERSION = '0.1.0';
    const DB_VERSION = '1';
    const TABLE_SUFFIX = 'rb_xatframes';
    const NONCE_ACTION = 'rbxf_create_player';
    const PLAYER_QUERY_VAR = 'rbxf_player';

    public function __construct() {
        register_activation_hook(__FILE__, array(__CLASS__, 'activate'));
        add_shortcode('radio_bau_xatframe_manager', array($this, 'render_shortcode'));
        add_action('init', array($this, 'handle_submission'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('init', array($this, 'register_player_route'));
        add_filter('query_vars', array($this, 'register_query_var'));
        add_action('template_redirect', array($this, 'render_public_player'));
    }

    private static function add_player_rewrite_rule() {
        add_rewrite_rule('^xatframe/([a-zA-Z0-9_-]+)/?
        global $wpdb;
        return $wpdb->prefix . self::TABLE_SUFFIX;
    }

    public static function activate() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table_name();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            public_id char(32) NOT NULL,
            slug varchar(100) NOT NULL,
            owner_user_id bigint(20) unsigned NULL,
            mode varchar(16) NOT NULL DEFAULT 'guest',
            radio_name varchar(120) NOT NULL DEFAULT '',
            config longtext NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'draft',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY public_id (public_id),
            UNIQUE KEY slug (slug),
            KEY owner_user_id (owner_user_id),
            KEY mode_status (mode,status)
        ) {$charset};";
        dbDelta($sql);
        update_option('rbxf_db_version', self::DB_VERSION);
        self::add_player_rewrite_rule();
        flush_rewrite_rules();
    }

    public function render_shortcode() {
        $message = '';
        if (isset($_GET['rbxf_status'])) {
            $status = sanitize_key(wp_unslash($_GET['rbxf_status']));
            if ($status === 'saved') {
                $message = '<div class="rbxf-notice">Configuração guardada como rascunho. Ainda não existe link público: a publicação automática está em desenvolvimento.</div>';
            } elseif ($status === 'login') {
                $message = '<div class="rbxf-notice">Inicia sessão para criares um player associado à tua conta.</div>';
            } elseif ($status === 'error') {
                $message = '<div class="rbxf-notice">Não foi possível guardar. Verifica os campos e tenta novamente.</div>';
            }
        }

        ob_start();
        ?>
        <div class="rbxf-manager">
            <style>
                .rbxf-manager{max-width:900px;margin:24px auto;padding:24px;background:#111827;color:#f4f6fb;border:1px solid #354157;border-radius:16px;font:15px/1.5 system-ui,sans-serif}
                .rbxf-manager h2,.rbxf-manager h3{color:#f4d58c}.rbxf-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}
                .rbxf-option{padding:18px;border:1px solid #48536a;border-radius:12px;background:#1a2232}
                .rbxf-manager p{color:#cbd5e1}.rbxf-notice{padding:12px;border:1px solid #80652f;background:#2a2316;border-radius:10px;color:#ffe2a1;margin:12px 0}
                .rbxf-manager label{display:block;margin:10px 0 5px;color:#e5e7eb}.rbxf-manager input,.rbxf-manager select{width:100%;padding:10px;border:1px solid #48536a;border-radius:8px;background:#0b1220;color:#fff}
                .rbxf-manager button{margin-top:14px;padding:11px 18px;border:0;border-radius:8px;background:#e4b85c;color:#17130b;font-weight:700;cursor:pointer}
                .rbxf-small{font-size:12px;color:#a6b0c2!important}
            </style>
            <h2>Radio Bau XatFrame Manager</h2>
            <p>Escolhe como pretendes criar o teu player.</p>
            <?php echo wp_kses_post($message); ?>
            <div class="rbxf-options">
                <section class="rbxf-option">
                    <h3>Criar sem registo</h3>
                    <p>Sem histórico, recuperação ou edição posterior. Se perderes o link ou quiseres alterar o player, terás de criar outro.</p>
                    <p><strong>Gratuito</strong></p>
                    <form method="post">
                        <?php wp_nonce_field(self::NONCE_ACTION, '_wpnonce'); ?>
                        <input type="hidden" name="rbxf_action" value="create_player">
                        <input type="hidden" name="rbxf_mode" value="guest">
                        <label for="rbxf_guest_name">Nome da rádio</label>
                        <input id="rbxf_guest_name" name="rbxf_radio_name" maxlength="120" required>
                        <label for="rbxf_guest_platform">Servidor</label>
                        <select id="rbxf_guest_platform" name="rbxf_platform">
                            <option value="azuracast">AzuraCast</option><option value="icecast">Icecast</option><option value="shoutcast">SHOUTcast</option><option value="custom">API JSON personalizada</option>
                        </select>
                        <label for="rbxf_guest_stream">URL do stream</label>
                        <input id="rbxf_guest_stream" name="rbxf_stream_url" type="url" maxlength="500" required placeholder="https://...">
                        <label for="rbxf_guest_api">URL da API Now Playing (opcional)</label>
                        <input id="rbxf_guest_api" name="rbxf_api_url" type="url" maxlength="500" placeholder="https://...">
                        <p class="rbxf-small">Ao continuar, aceitas que esta modalidade não permite recuperar ou editar o player.</p>
                        <button type="submit">Continuar sem registo</button>
                    </form>
                </section>
                <section class="rbxf-option">
                    <h3>Criar com registo</h3>
                    <p>Guarda os teus players na conta, consulta o histórico, recupera links e edita as configurações.</p>
                    <p><strong>Gratuito</strong></p>
                    <?php if (is_user_logged_in()) : ?>
                    <form method="post">
                        <?php wp_nonce_field(self::NONCE_ACTION, '_wpnonce'); ?>
                        <input type="hidden" name="rbxf_action" value="create_player">
                        <input type="hidden" name="rbxf_mode" value="registered">
                        <label for="rbxf_user_name">Nome da rádio</label>
                        <input id="rbxf_user_name" name="rbxf_radio_name" maxlength="120" required>
                        <label for="rbxf_user_platform">Servidor</label>
                        <select id="rbxf_user_platform" name="rbxf_platform">
                            <option value="azuracast">AzuraCast</option><option value="icecast">Icecast</option><option value="shoutcast">SHOUTcast</option><option value="custom">API JSON personalizada</option>
                        </select>
                        <label for="rbxf_user_stream">URL do stream</label>
                        <input id="rbxf_user_stream" name="rbxf_stream_url" type="url" maxlength="500" required placeholder="https://...">
                        <label for="rbxf_user_api">URL da API Now Playing (opcional)</label>
                        <input id="rbxf_user_api" name="rbxf_api_url" type="url" maxlength="500" placeholder="https://...">
                        <button type="submit">Guardar configuração</button>
                    </form>
                    <?php else : ?>
                        <p><a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">Iniciar sessão ou criar conta</a> para guardar e gerir os teus players.</p>
                    <?php endif; ?>
                </section>
            </div>
            <p class="rbxf-small">Português · Română · English. Nesta versão, as configurações são guardadas como rascunho; a publicação pública será ativada após configurar e testar a integração GitHub Pages.</p>
            <?php if (is_user_logged_in()) : $this->render_user_players(); endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_user_players() {
        global $wpdb;
        $table = self::table_name();
        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT public_id, radio_name, status, created_at FROM {$table} WHERE owner_user_id = %d ORDER BY id DESC LIMIT 50",
            get_current_user_id()
        ));
        echo '<h3>Os meus players</h3>';
        if (!$items) {
            echo '<p>Ainda não tens players guardados.</p>';
            return;
        }
        echo '<ul>';
        foreach ($items as $item) {
            echo '<li>' . esc_html($item->radio_name) . ' — ' . esc_html($item->status) . ' — ' . esc_html($item->created_at) . '</li>';
        }
        echo '</ul>';
    }

    public function handle_submission() {
        if (!isset($_POST['rbxf_action']) || sanitize_key(wp_unslash($_POST['rbxf_action'])) !== 'create_player') {
            return;
        }
        $redirect = wp_get_referer() ? wp_get_referer() : home_url('/');
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), self::NONCE_ACTION)) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'error', $redirect));
            exit;
        }

        $mode = isset($_POST['rbxf_mode']) ? sanitize_key(wp_unslash($_POST['rbxf_mode'])) : '';
        if (!in_array($mode, array('guest', 'registered'), true)) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'error', $redirect));
            exit;
        }
        if ($mode === 'registered' && !is_user_logged_in()) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'login', $redirect));
            exit;
        }

        $radio_name = isset($_POST['rbxf_radio_name']) ? sanitize_text_field(wp_unslash($_POST['rbxf_radio_name'])) : '';
        $stream_url = isset($_POST['rbxf_stream_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_stream_url'])) : '';
        $api_url = isset($_POST['rbxf_api_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_api_url'])) : '';
        $platform = isset($_POST['rbxf_platform']) ? sanitize_key(wp_unslash($_POST['rbxf_platform'])) : '';
        $allowed_platforms = array('azuracast', 'icecast', 'shoutcast', 'custom');

        if ($radio_name === '' || !wp_http_validate_url($stream_url) || !in_array($platform, $allowed_platforms, true) || ($api_url !== '' && !wp_http_validate_url($api_url))) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'error', $redirect));
            exit;
        }

        global $wpdb;
        $table = self::table_name();
        $public_id = strtolower(wp_generate_password(32, false, false));
        $slug = 'xatframe_' . gmdate('Ymd') . '_' . strtolower(wp_generate_password(10, false, false));
        $now = current_time('mysql');
        $config = array(
            'platform' => $platform,
            'stream_url' => $stream_url,
            'api_url' => $api_url,
            'language' => 'pt',
            'background' => 'transparent',
            'show_dj' => true,
            'show_listeners' => true,
            'show_next' => true,
            'show_history' => true,
            'show_footer' => true
        );
        $inserted = $wpdb->insert($table, array(
            'public_id' => $public_id,
            'slug' => $slug,
            'owner_user_id' => $mode === 'registered' ? get_current_user_id() : null,
            'mode' => $mode,
            'radio_name' => $radio_name,
            'config' => wp_json_encode($config),
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now
        ));

        if (!$inserted) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'error', $redirect));
            exit;
        }
        wp_safe_redirect(add_query_arg('rbxf_status', 'saved', $redirect));
        exit;
    }

    public function admin_menu() {
        add_menu_page(
            'Radio Bau XatFrame',
            'Radio Bau XatFrame',
            'manage_options',
            'radio-bau-xatframe',
            array($this, 'render_admin_page'),
            'dashicons-format-audio',
            58
        );
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        global $wpdb;
        $table = self::table_name();
        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        ?>
        <div class="wrap">
            <h1>Radio Bau XatFrame Manager</h1>
            <p><strong>Versão:</strong> <?php echo esc_html(self::VERSION); ?></p>
            <p><strong>Players registados na base de dados:</strong> <?php echo esc_html(number_format_i18n($count)); ?></p>
            <div class="notice notice-warning"><p>A publicação GitHub Pages ainda não está configurada. O plugin não publica nem apresenta links como ativos nesta versão.</p></div>
            <h2>Próximas integrações</h2>
            <ul>
                <li>Publicador seguro no servidor para GitHub Pages, sem tokens no navegador.</li>
                <li>Criação de players para visitantes e utilizadores autenticados.</li>
                <li>Histórico, recuperação e edição para contas registadas.</li>
                <li>Gestão e moderação de players no painel administrativo.</li>
            </ul>
        </div>
        <?php
    }
}

new Radio_Bau_XatFrame_Manager();
, 'index.php?rbxf_player=$matches[1]', 'top');
    }

    public function register_player_route() {
        self::add_player_rewrite_rule();
    }

    public function register_query_var($vars) {
        $vars[] = self::PLAYER_QUERY_VAR;
        return $vars;
    }

    public function render_public_player() {
        $slug = get_query_var(self::PLAYER_QUERY_VAR);
        if (!$slug) {
            return;
        }
        global $wpdb;
        $table = self::table_name();
        $player = $wpdb->get_row($wpdb->prepare(
            "SELECT radio_name, config, status FROM {$table} WHERE slug = %s LIMIT 1",
            sanitize_title($slug)
        ));
        if (!$player || $player->status !== 'published') {
            status_header(404);
            nocache_headers();
            wp_die(esc_html__('Este player ainda não está disponível.', 'radio-bau-xatframe'), '', array('response' => 404));
        }
        $config = json_decode($player->config, true);
        if (!is_array($config)) {
            status_header(500);
            exit;
        }
        $stream = isset($config['stream_url']) ? esc_url($config['stream_url']) : '';
        $name = $player->radio_name;
        nocache_headers();
        header('Content-Type: text/html; charset=' . get_bloginfo('charset'));
        ?><!doctype html>
        <html lang="pt"><head><meta charset="<?php echo esc_attr(get_bloginfo('charset')); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo esc_html($name); ?></title>
        <style>*{box-sizing:border-box}body{margin:0;background:transparent;color:#f4f6fb;font:14px/1.45 system-ui,Arial,sans-serif}.rb-player{max-width:420px;margin:0 auto;padding:16px;border:1px solid #39465d;border-radius:16px;background:#111827}.rb-player h1{font-size:19px;margin:0 0 4px;color:#f4d58c}.rb-player p{margin:5px 0;color:#a6b0c2}.rb-player audio{width:100%;margin-top:12px}.rb-player .powered{text-align:center;font-size:11px;margin-top:12px}</style>
        </head><body><main class="rb-player"><h1><?php echo esc_html($name); ?></h1><p>Radio Bau · Player</p><audio controls preload="none" src="<?php echo esc_url($stream); ?>"></audio><p class="powered">Powered by Radio Bau</p></main></body></html><?php
        exit;
    }

    private static function table_name() {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_SUFFIX;
    }

    public static function activate() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table_name();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            public_id char(32) NOT NULL,
            slug varchar(100) NOT NULL,
            owner_user_id bigint(20) unsigned NULL,
            mode varchar(16) NOT NULL DEFAULT 'guest',
            radio_name varchar(120) NOT NULL DEFAULT '',
            config longtext NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'draft',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY public_id (public_id),
            UNIQUE KEY slug (slug),
            KEY owner_user_id (owner_user_id),
            KEY mode_status (mode,status)
        ) {$charset};";
        dbDelta($sql);
        update_option('rbxf_db_version', self::DB_VERSION);
        self::add_player_rewrite_rule();
        flush_rewrite_rules();
    }

    public function render_shortcode() {
        $message = '';
        if (isset($_GET['rbxf_status'])) {
            $status = sanitize_key(wp_unslash($_GET['rbxf_status']));
            if ($status === 'saved') {
                $message = '<div class="rbxf-notice">Configuração guardada como rascunho. Ainda não existe link público: a publicação automática está em desenvolvimento.</div>';
            } elseif ($status === 'login') {
                $message = '<div class="rbxf-notice">Inicia sessão para criares um player associado à tua conta.</div>';
            } elseif ($status === 'error') {
                $message = '<div class="rbxf-notice">Não foi possível guardar. Verifica os campos e tenta novamente.</div>';
            }
        }

        ob_start();
        ?>
        <div class="rbxf-manager">
            <style>
                .rbxf-manager{max-width:900px;margin:24px auto;padding:24px;background:#111827;color:#f4f6fb;border:1px solid #354157;border-radius:16px;font:15px/1.5 system-ui,sans-serif}
                .rbxf-manager h2,.rbxf-manager h3{color:#f4d58c}.rbxf-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}
                .rbxf-option{padding:18px;border:1px solid #48536a;border-radius:12px;background:#1a2232}
                .rbxf-manager p{color:#cbd5e1}.rbxf-notice{padding:12px;border:1px solid #80652f;background:#2a2316;border-radius:10px;color:#ffe2a1;margin:12px 0}
                .rbxf-manager label{display:block;margin:10px 0 5px;color:#e5e7eb}.rbxf-manager input,.rbxf-manager select{width:100%;padding:10px;border:1px solid #48536a;border-radius:8px;background:#0b1220;color:#fff}
                .rbxf-manager button{margin-top:14px;padding:11px 18px;border:0;border-radius:8px;background:#e4b85c;color:#17130b;font-weight:700;cursor:pointer}
                .rbxf-small{font-size:12px;color:#a6b0c2!important}
            </style>
            <h2>Radio Bau XatFrame Manager</h2>
            <p>Escolhe como pretendes criar o teu player.</p>
            <?php echo wp_kses_post($message); ?>
            <div class="rbxf-options">
                <section class="rbxf-option">
                    <h3>Criar sem registo</h3>
                    <p>Sem histórico, recuperação ou edição posterior. Se perderes o link ou quiseres alterar o player, terás de criar outro.</p>
                    <p><strong>Gratuito</strong></p>
                    <form method="post">
                        <?php wp_nonce_field(self::NONCE_ACTION, '_wpnonce'); ?>
                        <input type="hidden" name="rbxf_action" value="create_player">
                        <input type="hidden" name="rbxf_mode" value="guest">
                        <label for="rbxf_guest_name">Nome da rádio</label>
                        <input id="rbxf_guest_name" name="rbxf_radio_name" maxlength="120" required>
                        <label for="rbxf_guest_platform">Servidor</label>
                        <select id="rbxf_guest_platform" name="rbxf_platform">
                            <option value="azuracast">AzuraCast</option><option value="icecast">Icecast</option><option value="shoutcast">SHOUTcast</option><option value="custom">API JSON personalizada</option>
                        </select>
                        <label for="rbxf_guest_stream">URL do stream</label>
                        <input id="rbxf_guest_stream" name="rbxf_stream_url" type="url" maxlength="500" required placeholder="https://...">
                        <label for="rbxf_guest_api">URL da API Now Playing (opcional)</label>
                        <input id="rbxf_guest_api" name="rbxf_api_url" type="url" maxlength="500" placeholder="https://...">
                        <p class="rbxf-small">Ao continuar, aceitas que esta modalidade não permite recuperar ou editar o player.</p>
                        <button type="submit">Continuar sem registo</button>
                    </form>
                </section>
                <section class="rbxf-option">
                    <h3>Criar com registo</h3>
                    <p>Guarda os teus players na conta, consulta o histórico, recupera links e edita as configurações.</p>
                    <p><strong>Gratuito</strong></p>
                    <?php if (is_user_logged_in()) : ?>
                    <form method="post">
                        <?php wp_nonce_field(self::NONCE_ACTION, '_wpnonce'); ?>
                        <input type="hidden" name="rbxf_action" value="create_player">
                        <input type="hidden" name="rbxf_mode" value="registered">
                        <label for="rbxf_user_name">Nome da rádio</label>
                        <input id="rbxf_user_name" name="rbxf_radio_name" maxlength="120" required>
                        <label for="rbxf_user_platform">Servidor</label>
                        <select id="rbxf_user_platform" name="rbxf_platform">
                            <option value="azuracast">AzuraCast</option><option value="icecast">Icecast</option><option value="shoutcast">SHOUTcast</option><option value="custom">API JSON personalizada</option>
                        </select>
                        <label for="rbxf_user_stream">URL do stream</label>
                        <input id="rbxf_user_stream" name="rbxf_stream_url" type="url" maxlength="500" required placeholder="https://...">
                        <label for="rbxf_user_api">URL da API Now Playing (opcional)</label>
                        <input id="rbxf_user_api" name="rbxf_api_url" type="url" maxlength="500" placeholder="https://...">
                        <button type="submit">Guardar configuração</button>
                    </form>
                    <?php else : ?>
                        <p><a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">Iniciar sessão ou criar conta</a> para guardar e gerir os teus players.</p>
                    <?php endif; ?>
                </section>
            </div>
            <p class="rbxf-small">Português · Română · English. Nesta versão, as configurações são guardadas como rascunho; a publicação pública será ativada após configurar e testar a integração GitHub Pages.</p>
            <?php if (is_user_logged_in()) : $this->render_user_players(); endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_user_players() {
        global $wpdb;
        $table = self::table_name();
        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT public_id, radio_name, status, created_at FROM {$table} WHERE owner_user_id = %d ORDER BY id DESC LIMIT 50",
            get_current_user_id()
        ));
        echo '<h3>Os meus players</h3>';
        if (!$items) {
            echo '<p>Ainda não tens players guardados.</p>';
            return;
        }
        echo '<ul>';
        foreach ($items as $item) {
            echo '<li>' . esc_html($item->radio_name) . ' — ' . esc_html($item->status) . ' — ' . esc_html($item->created_at) . '</li>';
        }
        echo '</ul>';
    }

    public function handle_submission() {
        if (!isset($_POST['rbxf_action']) || sanitize_key(wp_unslash($_POST['rbxf_action'])) !== 'create_player') {
            return;
        }
        $redirect = wp_get_referer() ? wp_get_referer() : home_url('/');
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), self::NONCE_ACTION)) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'error', $redirect));
            exit;
        }

        $mode = isset($_POST['rbxf_mode']) ? sanitize_key(wp_unslash($_POST['rbxf_mode'])) : '';
        if (!in_array($mode, array('guest', 'registered'), true)) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'error', $redirect));
            exit;
        }
        if ($mode === 'registered' && !is_user_logged_in()) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'login', $redirect));
            exit;
        }

        $radio_name = isset($_POST['rbxf_radio_name']) ? sanitize_text_field(wp_unslash($_POST['rbxf_radio_name'])) : '';
        $stream_url = isset($_POST['rbxf_stream_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_stream_url'])) : '';
        $api_url = isset($_POST['rbxf_api_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_api_url'])) : '';
        $platform = isset($_POST['rbxf_platform']) ? sanitize_key(wp_unslash($_POST['rbxf_platform'])) : '';
        $allowed_platforms = array('azuracast', 'icecast', 'shoutcast', 'custom');

        if ($radio_name === '' || !wp_http_validate_url($stream_url) || !in_array($platform, $allowed_platforms, true) || ($api_url !== '' && !wp_http_validate_url($api_url))) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'error', $redirect));
            exit;
        }

        global $wpdb;
        $table = self::table_name();
        $public_id = strtolower(wp_generate_password(32, false, false));
        $slug = 'xatframe_' . gmdate('Ymd') . '_' . strtolower(wp_generate_password(10, false, false));
        $now = current_time('mysql');
        $config = array(
            'platform' => $platform,
            'stream_url' => $stream_url,
            'api_url' => $api_url,
            'language' => 'pt',
            'background' => 'transparent',
            'show_dj' => true,
            'show_listeners' => true,
            'show_next' => true,
            'show_history' => true,
            'show_footer' => true
        );
        $inserted = $wpdb->insert($table, array(
            'public_id' => $public_id,
            'slug' => $slug,
            'owner_user_id' => $mode === 'registered' ? get_current_user_id() : null,
            'mode' => $mode,
            'radio_name' => $radio_name,
            'config' => wp_json_encode($config),
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now
        ));

        if (!$inserted) {
            wp_safe_redirect(add_query_arg('rbxf_status', 'error', $redirect));
            exit;
        }
        wp_safe_redirect(add_query_arg('rbxf_status', 'saved', $redirect));
        exit;
    }

    public function admin_menu() {
        add_menu_page(
            'Radio Bau XatFrame',
            'Radio Bau XatFrame',
            'manage_options',
            'radio-bau-xatframe',
            array($this, 'render_admin_page'),
            'dashicons-format-audio',
            58
        );
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        global $wpdb;
        $table = self::table_name();
        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        ?>
        <div class="wrap">
            <h1>Radio Bau XatFrame Manager</h1>
            <p><strong>Versão:</strong> <?php echo esc_html(self::VERSION); ?></p>
            <p><strong>Players registados na base de dados:</strong> <?php echo esc_html(number_format_i18n($count)); ?></p>
            <div class="notice notice-warning"><p>A publicação GitHub Pages ainda não está configurada. O plugin não publica nem apresenta links como ativos nesta versão.</p></div>
            <h2>Próximas integrações</h2>
            <ul>
                <li>Publicador seguro no servidor para GitHub Pages, sem tokens no navegador.</li>
                <li>Criação de players para visitantes e utilizadores autenticados.</li>
                <li>Histórico, recuperação e edição para contas registadas.</li>
                <li>Gestão e moderação de players no painel administrativo.</li>
            </ul>
        </div>
        <?php
    }
}

new Radio_Bau_XatFrame_Manager();
