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

    public function __construct() {
        register_activation_hook(__FILE__, array(__CLASS__, 'activate'));
        add_shortcode('radio_bau_xatframe_manager', array($this, 'render_shortcode'));
        add_action('init', array($this, 'handle_submission'));
        add_action('admin_menu', array($this, 'admin_menu'));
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
    }

    public function render_shortcode() {
        if (!get_option('rbxf_publishing_configured')) {
            $notice = '<div class="rbxf-notice" role="status">O sistema de publicação automática ainda está em configuração. Podes consultar esta página, mas a criação e publicação de players ainda não está disponível.</div>';
        } else {
            $notice = '';
        }

        ob_start();
        ?>
        <div class="rbxf-manager">
            <style>
                .rbxf-manager{max-width:760px;margin:24px auto;padding:24px;background:#111827;color:#f4f6fb;border:1px solid #354157;border-radius:16px;font:15px/1.5 system-ui,sans-serif}
                .rbxf-manager h2{color:#f4d58c;margin-top:0}.rbxf-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}
                .rbxf-option{padding:18px;border:1px solid #48536a;border-radius:12px;background:#1a2232}
                .rbxf-option h3{margin:0 0 8px;color:#f4d58c}.rbxf-manager p{color:#cbd5e1}
                .rbxf-notice{padding:12px;border:1px solid #80652f;background:#2a2316;border-radius:10px;color:#ffe2a1}
            </style>
            <h2>Radio Bau XatFrame Manager</h2>
            <p>Escolhe como pretendes criar o teu player.</p>
            <?php echo wp_kses_post($notice); ?>
            <div class="rbxf-options">
                <section class="rbxf-option">
                    <h3>Criar sem registo</h3>
                    <p>Sem conta, sem histórico e sem recuperação ou edição posterior. Se precisares de alterações, terás de criar um novo player.</p>
                    <p><strong>Gratuito</strong></p>
                </section>
                <section class="rbxf-option">
                    <h3>Criar com registo</h3>
                    <p>Guarda os teus players na tua conta, consulta o histórico, recupera os links e edita as configurações.</p>
                    <p><strong>Gratuito</strong></p>
                    <?php if (!is_user_logged_in()) : ?>
                        <p><a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">Iniciar sessão ou criar conta</a></p>
                    <?php endif; ?>
                </section>
            </div>
            <p><small>Português · Română · English</small></p>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_submission() {
        // Publishing is intentionally disabled until the server-side GitHub publisher is configured.
        // This prevents records being presented as live players when no public artifact was deployed.
        if (!isset($_POST['rbxf_action']) || $_POST['rbxf_action'] !== 'create_player') {
            return;
        }
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), self::NONCE_ACTION)) {
            return;
        }
        if (!get_option('rbxf_publishing_configured')) {
            return;
        }
        // Creation handler will be enabled together with the authenticated publishing service.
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
