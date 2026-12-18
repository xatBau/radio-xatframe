<?php
/**
 * Plugin Name: Radio Bau XatFrame Manager
 * Description: Gestão inicial de xatframes Radio Bau.
 * Version: 0.4.5
 * Author: Radio Bau
 * Text Domain: radio-bau-xatframe
 */
if (!defined('ABSPATH')) { exit; }

final class Radio_Bau_XatFrame_Manager {
    const VERSION = '0.4.5';
    const TABLE_SUFFIX = 'rb_xatframes';
    const NONCE_ACTION = 'rbxf_create_player';
    const EDIT_NONCE_ACTION = 'rbxf_edit_player';
    const QUERY_VAR = 'rbxf_player';

    public function __construct() {
        register_activation_hook(__FILE__, array(__CLASS__, 'activate'));
        add_shortcode('radio_bau_xatframe_manager', array($this, 'render_shortcode'));
        add_action('init', array($this, 'handle_submission'));
        add_action('init', array($this, 'register_route'));
        add_filter('query_vars', array($this, 'query_vars'));
        add_action('template_redirect', array($this, 'render_player'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('admin_post_rbxf_test_github', array($this, 'test_github_connection'));
    }

    private static function table_name() {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_SUFFIX;
    }

    private static function add_rule() {
        add_rewrite_rule('^xatframe/([a-zA-Z0-9_-]+)/?$', 'index.php?rbxf_player=$matches[1]', 'top');
    }

    public function register_route() { self::add_rule(); }
    public function query_vars($vars) { $vars[] = self::QUERY_VAR; return $vars; }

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
        self::add_rule();
        flush_rewrite_rules();
    }

    public function render_shortcode() {
        $message = '';
        $published_url = '';
        if (isset($_GET['rbxf_status'])) {
            $status = sanitize_key(wp_unslash($_GET['rbxf_status']));
            if ($status === 'saved') $message = 'Configuração guardada como rascunho. Ainda não existe link público.';
            if ($status === 'updated') $message = 'Configuração atualizada com sucesso.';
            if ($status === 'published') {
                $candidate = isset($_GET['rbxf_url']) ? esc_url_raw(wp_unslash($_GET['rbxf_url'])) : '';
                $expected_host = 'xatbau.github.io';
                if ($candidate && wp_parse_url($candidate, PHP_URL_HOST) === $expected_host && strpos($candidate, '/radio-xatframe/players/') !== false) {
                    $published_url = $candidate;
                }
                $message = 'Player publicado com sucesso.';
            }
            if ($status === 'publish_error') $message = 'A publicação falhou. Confirma a ligação ao GitHub e tenta novamente através da edição do player.';
            if ($status === 'error') $message = 'Não foi possível guardar. Verifica os campos e tenta novamente.';
            if ($status === 'login') $message = 'Inicia sessão para criares um player associado à tua conta.';
            if ($status === 'rate_limited') $message = 'Atingiste o limite de criações sem registo. Tenta novamente mais tarde ou inicia sessão.';
        }
        ob_start(); ?>
        <div class="rbxf-manager">
          <style>
          .rbxf-manager{max-width:900px;margin:24px auto;padding:24px;background:#111827;color:#f4f6fb;border:1px solid #354157;border-radius:16px;font:15px/1.5 system-ui,sans-serif}
          .rbxf-manager h2,.rbxf-manager h3{color:#f4d58c}.rbxf-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}
          .rbxf-option{padding:18px;border:1px solid #48536a;border-radius:12px;background:#1a2232}.rbxf-manager p{color:#cbd5e1}
          .rbxf-manager .notice{padding:12px;border:1px solid #80652f;background:#2a2316;border-radius:10px;color:#ffe2a1;margin:12px 0}
          .rbxf-manager label{display:block;margin:10px 0 5px;color:#e5e7eb}.rbxf-manager input,.rbxf-manager select{width:100%;padding:10px;border:1px solid #48536a;border-radius:8px;background:#0b1220;color:#fff}
          .rbxf-manager button{margin-top:14px;padding:11px 18px;border:0;border-radius:8px;background:#e4b85c;color:#17130b;font-weight:700;cursor:pointer}
          .rbxf-manager small{font-size:12px;color:#a6b0c2}.rbxf-manager audio{width:100%}
          </style>
          <h2>Radio Bau XatFrame Manager</h2>
          <p>Cria o teu player gratuito para o xat chat. Escolhe primeiro como queres continuar.</p>
          <?php if ($message) : ?><div class="notice" role="status"><?php echo esc_html($message); ?>
            <?php if ($published_url) : ?>
              <p><a href="<?php echo esc_url($published_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($published_url); ?></a></p>
              <label for="rbxf-embed-code">Código para incorporar o player</label>
              <textarea id="rbxf-embed-code" readonly rows="3" style="width:100%;padding:10px;border-radius:8px;background:#0b1220;color:#fff;border:1px solid #80652f"><?php echo esc_textarea('<iframe src="' . $published_url . '" title="Radio player" width="100%" height="220" frameborder="0" scrolling="no" allow="autoplay"></iframe>'); ?></textarea>
              <button type="button" class="rbxf-copy-embed" onclick="var f=this.parentNode.querySelector('#rbxf-embed-code');f.select();f.setSelectionRange(0,99999);if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(f.value).then(()=>{this.textContent='Copiado!';});}else{document.execCommand('copy');this.textContent='Copiado!';}">Copiar código</button>
            <?php endif; ?>
          </div><?php endif; ?>

          <div class="rbxf-choice-screen" id="rbxf-choice-screen">
            <div class="rbxf-options">
              <section class="rbxf-option">
                <h3>Player gratuito · Sem registo</h3>
                <p>Cria e publica o teu player sem criar uma conta.</p>
                <ul><li>Link público e código HTML</li><li>Sem histórico nem edição posterior</li><li>Se perderes o link, não será possível recuperá-lo</li></ul>
                <button type="button" class="rbxf-choice-button" data-rbxf-show="guest">Criar player gratuito</button>
              </section>
              <section class="rbxf-option">
                <h3>Player gratuito · Com conta</h3>
                <p>Cria uma conta gratuita para guardar e gerir os teus players.</p>
                <ul><li>Histórico e recuperação dos links</li><li>Editar e atualizar os teus players</li><li>Manter o mesmo link público ao atualizar</li></ul>
                <?php if (is_user_logged_in()) : ?>
                  <button type="button" class="rbxf-choice-button" data-rbxf-show="registered">Continuar com a minha conta</button>
                <?php else : ?>
                  <p class="rbxf-account-links"><a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">Já tens conta? Log in</a></p>
                  <p class="rbxf-account-links"><a href="<?php echo esc_url(wp_registration_url()); ?>">Ainda não tens conta? Register here</a></p>
                <?php endif; ?>
              </section>
            </div>
          </div>

          <div class="rbxf-form-panel" id="rbxf-guest-panel" hidden>
            <button type="button" class="rbxf-back-button" data-rbxf-back>← Voltar às opções</button>
            <section class="rbxf-option">
              <h3>Criar player gratuito sem registo</h3>
              <p>Preenche os dados da tua rádio. Esta modalidade não guarda histórico nem permite edição posterior.</p>
              <form method="post">
                <?php wp_nonce_field(self::NONCE_ACTION, '_wpnonce'); ?>
                <input type="hidden" name="rbxf_return_url" value="<?php echo esc_url(get_permalink()); ?>">
                <input type="hidden" name="rbxf_action" value="create_player"><input type="hidden" name="rbxf_mode" value="guest">
                <label>Nome da rádio</label><input name="rbxf_radio_name" maxlength="120" required>
                <label>Servidor</label><select name="rbxf_platform"><option value="azuracast">AzuraCast</option><option value="icecast">Icecast</option><option value="shoutcast">SHOUTcast</option><option value="custom">API JSON personalizada</option></select>
                <label>URL do stream</label><input name="rbxf_stream_url" type="url" maxlength="500" required placeholder="https://...">
                <label>URL da API Now Playing (opcional)</label><input name="rbxf_api_url" type="url" maxlength="500" placeholder="https://...">
                <label>URL do logótipo (opcional)</label><input name="rbxf_logo_url" type="url" maxlength="500" placeholder="https://...">
                <label>Cor principal</label><input type="color" name="rbxf_accent" value="#e4b85c">
                <label>Fundo do player</label><select name="rbxf_theme"><option value="dark">Escuro</option><option value="transparent">Transparente</option><option value="light">Claro</option></select>
                <label>Largura do player</label><select name="rbxf_width"><option value="320">Compacto (320px)</option><option value="420" selected>Normal (420px)</option><option value="560">Largo (560px)</option></select>
                <label><input type="checkbox" name="rbxf_show_dj" value="1" checked> Mostrar DJ</label>
                <label><input type="checkbox" name="rbxf_show_listeners" value="1" checked> Mostrar ouvintes</label>
                <label><input type="checkbox" name="rbxf_show_footer" value="1" checked> Mostrar Powered by Radio Bau</label>
                <p><small>Ao continuar, confirmas que não poderás recuperar nem editar este player.</small></p><button type="submit">Publicar player gratuito</button>
              </form>
            </section>
          </div>

          <?php if (is_user_logged_in()) : ?>
          <div class="rbxf-form-panel" id="rbxf-registered-panel" hidden>
            <button type="button" class="rbxf-back-button" data-rbxf-back>← Voltar às opções</button>
            <section class="rbxf-option">
              <h3>Criar player com a minha conta</h3>
              <p>O player ficará guardado na tua conta para poderes consultar o histórico, recuperar o link e editar as configurações.</p>
              <form method="post">
                <?php wp_nonce_field(self::NONCE_ACTION, '_wpnonce'); ?>
                <input type="hidden" name="rbxf_return_url" value="<?php echo esc_url(get_permalink()); ?>">
                <input type="hidden" name="rbxf_action" value="create_player"><input type="hidden" name="rbxf_mode" value="registered">
                <label>Nome da rádio</label><input name="rbxf_radio_name" maxlength="120" required>
                <label>Servidor</label><select name="rbxf_platform"><option value="azuracast">AzuraCast</option><option value="icecast">Icecast</option><option value="shoutcast">SHOUTcast</option><option value="custom">API JSON personalizada</option></select>
                <label>URL do stream</label><input name="rbxf_stream_url" type="url" maxlength="500" required placeholder="https://...">
                <label>URL da API Now Playing (opcional)</label><input name="rbxf_api_url" type="url" maxlength="500" placeholder="https://...">
                <label>URL do logótipo (opcional)</label><input name="rbxf_logo_url" type="url" maxlength="500" placeholder="https://...">
                <label>Cor principal</label><input type="color" name="rbxf_accent" value="#e4b85c">
                <label>Fundo do player</label><select name="rbxf_theme"><option value="dark">Escuro</option><option value="transparent">Transparente</option><option value="light">Claro</option></select>
                <label>Largura do player</label><select name="rbxf_width"><option value="320">Compacto (320px)</option><option value="420" selected>Normal (420px)</option><option value="560">Largo (560px)</option></select>
                <label><input type="checkbox" name="rbxf_show_dj" value="1" checked> Mostrar DJ</label>
                <label><input type="checkbox" name="rbxf_show_listeners" value="1" checked> Mostrar ouvintes</label>
                <label><input type="checkbox" name="rbxf_show_footer" value="1" checked> Mostrar Powered by Radio Bau</label>
                <button type="submit">Guardar e publicar player</button>
              </form>
            </section>
          </div>
          <?php endif; ?>

          <style>
            .rbxf-choice-button{width:100%;margin-top:12px}
            .rbxf-back-button{margin:0 0 14px;background:transparent!important;color:#f4d58c!important;border:1px solid #80652f!important}
            .rbxf-account-links{margin:8px 0}
            .rbxf-account-links a{color:#f4d58c;text-decoration:underline}
            .rbxf-option ul{color:#cbd5e1;padding-left:20px}
            .rbxf-form-panel[hidden],.rbxf-choice-screen[hidden]{display:none!important}
          </style>
          <script>
          (function(){
            var root=document.currentScript&&document.currentScript.closest('.rbxf-manager');
            if(!root) return;
            var choices=root.querySelector('#rbxf-choice-screen');
            var guest=root.querySelector('#rbxf-guest-panel');
            var registered=root.querySelector('#rbxf-registered-panel');
            root.querySelectorAll('[data-rbxf-show]').forEach(function(button){
              button.addEventListener('click',function(){
                var mode=button.getAttribute('data-rbxf-show');
                choices.hidden=true;
                if(guest) guest.hidden=mode!=='guest';
                if(registered) registered.hidden=mode!=='registered';
              });
            });
            root.querySelectorAll('[data-rbxf-back]').forEach(function(button){
              button.addEventListener('click',function(){
                if(guest) guest.hidden=true;
                if(registered) registered.hidden=true;
                choices.hidden=false;
              });
            });
          })();
          </script>
          <p><small>Português · Română · English. As configurações ficam em rascunho até a publicação ser configurada.</small></p>
          <script>
          (function(){
            document.querySelectorAll('.rbxf-manager #rbxf-guest-panel form, .rbxf-manager #rbxf-registered-panel form').forEach(function(form){
              if(!form.querySelector('[name="rbxf_radio_name"]')) return;
              var card=form.closest('.rbxf-option'); card.classList.add('rbxf-editor-card');
              var preview=document.createElement('div'); preview.className='rbxf-preview rbxf-live-preview';
              preview.innerHTML='<h3>Pré-visualização</h3><div class="rbxf-preview-screen"><img class="rbxf-preview-logo" alt="Logótipo" style="display:none;max-width:100%;max-height:72px;object-fit:contain;margin:0 auto 12px"><strong class="rbxf-preview-title">Nome da rádio</strong><p class="rbxf-preview-track">A transmitir agora</p><p class="rbxf-preview-dj">DJ: Nome do DJ</p><p class="rbxf-preview-listeners">Ouvintes: 123</p><div class="rbxf-preview-audio">▶　Player de áudio</div><small class="rbxf-preview-footer">Powered by <a href="https://baumusic.com/" target="_blank" rel="noopener">Radio Bau</a></small></div><small>A pré-visualização acompanha as alterações do formulário.</small>';
              form.insertAdjacentElement('afterend',preview);
              function update(){
                var value=function(n,d){var e=form.querySelector('[name="'+n+'"]');return e?e.value:d;};
                var checked=function(n){var e=form.querySelector('[name="'+n+'"]');return !e||e.checked;};
                var logo=preview.querySelector('.rbxf-preview-logo'),url=value('rbxf_logo_url','');
                logo.style.display=url?'block':'none';if(url)logo.src=url;else logo.removeAttribute('src');
                var title=preview.querySelector('.rbxf-preview-title');title.textContent=value('rbxf_radio_name','Nome da rádio')||'Nome da rádio';
                var accent=value('rbxf_accent','#e4b85c'),theme=value('rbxf_theme','dark'),width=parseInt(value('rbxf_width','420'),10)||420;
                var screen=preview.querySelector('.rbxf-preview-screen');
                screen.style.maxWidth=width+'px';screen.style.background=theme==='transparent'?'transparent':(theme==='light'?'#f8fafc':'#111827');
                screen.style.color=theme==='light'?'#172033':'#f4f6fb';screen.style.borderColor=accent;title.style.color=accent;
                preview.querySelector('.rbxf-preview-dj').style.display=checked('rbxf_show_dj')?'':'none';
                preview.querySelector('.rbxf-preview-listeners').style.display=checked('rbxf_show_listeners')?'':'none';
                preview.querySelector('.rbxf-preview-footer').style.display=checked('rbxf_show_footer')?'':'none';
              }
              form.addEventListener('input',update);form.addEventListener('change',update);update();
            });
            var players=document.getElementById('rbxf-user-players');
            document.querySelectorAll('[data-rbxf-show]').forEach(function(btn){btn.addEventListener('click',function(){if(players)players.hidden=btn.getAttribute('data-rbxf-show')!=='registered';});});
            document.querySelectorAll('[data-rbxf-back]').forEach(function(btn){btn.addEventListener('click',function(){if(players)players.hidden=true;});});
          })();
          </script>
          <style>
            .rbxf-editor-card{display:grid;grid-template-columns:minmax(0,1fr) minmax(260px,.9fr);column-gap:22px;align-items:start}
            .rbxf-editor-card>h3,.rbxf-editor-card>p{grid-column:1/-1}
            .rbxf-editor-card>form{grid-column:1;min-width:0}
            .rbxf-live-preview{grid-column:2;grid-row:3;position:sticky;top:22px;align-self:start;margin:0;padding:14px;border:1px solid #48536a;border-radius:12px;background:#141c2b}
            .rbxf-preview-screen{margin-top:10px;padding:16px;border:1px solid #e4b85c;border-radius:14px;color:#f4f6fb;background:#111827}
            .rbxf-preview-title{display:block;font-size:19px;color:#e4b85c}
            .rbxf-preview-screen p{margin:7px 0}
            .rbxf-preview-audio{height:34px;border-radius:8px;background:#263247;display:flex;align-items:center;padding:0 12px}
            .rbxf-preview-footer{text-align:center;display:block;margin-top:12px;opacity:.8}
            .rbxf-preview-footer a{color:inherit;text-decoration:underline}
            .rbxf-live-preview>small{display:block;margin-top:10px}
            @media(max-width:700px){.rbxf-editor-card{display:block}.rbxf-live-preview{position:static;margin-top:18px}}
          </style>
          <?php if (is_user_logged_in()) : ?><div id="rbxf-user-players" hidden><?php $this->render_user_players(); ?></div><?php endif; ?>
        </div>
        <?php return ob_get_clean();
    }

    private function render_user_players() {
        global $wpdb;
        $items = $wpdb->get_results($wpdb->prepare("SELECT id,radio_name,status,created_at,config FROM " . self::table_name() . " WHERE owner_user_id=%d ORDER BY id DESC LIMIT 50", get_current_user_id()));
        echo '<h3>Os meus players</h3>';
        if (!$items) { echo '<p>Ainda não tens players guardados.</p>'; return; }
        foreach ($items as $item) {
            $cfg = json_decode($item->config, true);
            if (!is_array($cfg)) $cfg = array();
            echo '<section class="rbxf-option"><p><strong>' . esc_html($item->radio_name) . '</strong> — ' . esc_html($item->status) . ' — ' . esc_html($item->created_at) . '</p>';
            if (!empty($cfg['public_url'])) echo '<p><a href="' . esc_url($cfg['public_url']) . '" target="_blank" rel="noopener">Abrir player publicado</a></p>';
            echo '<details><summary>Editar configuração</summary><form method="post">';
            wp_nonce_field(self::EDIT_NONCE_ACTION . '_' . (int)$item->id, '_wpnonce');
            echo '<input type="hidden" name="rbxf_action" value="edit_player"><input type="hidden" name="rbxf_player_id" value="' . esc_attr((int)$item->id) . '">';
            echo '<div class="rbxf-preview" style="max-width:' . esc_attr(isset($cfg['width'])?(int)$cfg['width']:420) . 'px;margin:12px 0;padding:16px;border:1px solid ' . esc_attr(isset($cfg['accent'])?$cfg['accent']:'#e4b85c') . ';border-radius:16px;background:' . esc_attr(isset($cfg['theme']) && $cfg['theme']==='light'?'#f8fafc':(isset($cfg['theme']) && $cfg['theme']==='transparent'?'transparent':'#111827')) . ';color:' . esc_attr(isset($cfg['theme']) && $cfg['theme']==='light'?'#172033':'#f4f6fb') . '"><img class="rbxf-preview-logo" alt="Pré-visualização do logótipo" style="display:' . (!empty($cfg['logo_url'])?'block':'none') . ';max-width:100%;max-height:72px;object-fit:contain;margin:0 auto 12px"' . (!empty($cfg['logo_url'])?' src="' . esc_url($cfg['logo_url']) . '"':'') . '><strong class="rbxf-preview-title" style="display:block;color:' . esc_attr(isset($cfg['accent'])?$cfg['accent']:'#e4b85c') . ';font-size:19px">' . esc_html($item->radio_name) . '</strong><p>A transmitir agora</p><p class="rbxf-preview-dj">DJ: Nome do DJ</p><p class="rbxf-preview-listeners">Ouvintes: 123</p><div style="height:34px;border-radius:8px;background:#263247;padding:8px">▶ Player de áudio</div><small class="rbxf-preview-footer">Powered by Radio Bau</small></div>';
            echo '<label>Nome da rádio</label><input name="rbxf_radio_name" maxlength="120" required value="' . esc_attr($item->radio_name) . '">';
            echo '<label>Servidor</label><select name="rbxf_platform">';
            foreach (array('azuracast'=>'AzuraCast','icecast'=>'Icecast','shoutcast'=>'SHOUTcast','custom'=>'API JSON personalizada') as $key=>$label) echo '<option value="' . esc_attr($key) . '"' . selected(isset($cfg['platform'])?$cfg['platform']:'',$key,false) . '>' . esc_html($label) . '</option>';
            echo '</select><label>URL do stream</label><input type="url" name="rbxf_stream_url" required maxlength="500" value="' . esc_attr(isset($cfg['stream_url'])?$cfg['stream_url']:'') . '">';
            echo '<label>URL da API Now Playing</label><input type="url" name="rbxf_api_url" maxlength="500" value="' . esc_attr(isset($cfg['api_url'])?$cfg['api_url']:'') . '">';
            echo '<label>URL do logótipo (opcional)</label><input type="url" name="rbxf_logo_url" maxlength="500" value="' . esc_attr(isset($cfg['logo_url'])?$cfg['logo_url']:'') . '">';
            echo '<label>Cor principal</label><input type="color" name="rbxf_accent" value="' . esc_attr(isset($cfg['accent'])?$cfg['accent']:'#e4b85c') . '">';
            echo '<label>Fundo do player</label><select name="rbxf_theme">';
            foreach (array('dark'=>'Escuro','transparent'=>'Transparente','light'=>'Claro') as $key=>$label) echo '<option value="' . esc_attr($key) . '"' . selected(isset($cfg['theme'])?$cfg['theme']:'dark',$key,false) . '>' . esc_html($label) . '</option>';
            echo '</select><label>Largura</label><select name="rbxf_width">';
            foreach (array(320=>'Compacto (320px)',420=>'Normal (420px)',560=>'Largo (560px)') as $key=>$label) echo '<option value="' . esc_attr($key) . '"' . selected(isset($cfg['width'])?(int)$cfg['width']:420,$key,false) . '>' . esc_html($label) . '</option>';
            echo '</select>';
            echo '<label><input type="checkbox" name="rbxf_show_dj" value="1" ' . checked(!isset($cfg['show_dj']) || $cfg['show_dj'],true,false) . '> Mostrar DJ</label>';
            echo '<label><input type="checkbox" name="rbxf_show_listeners" value="1" ' . checked(!isset($cfg['show_listeners']) || $cfg['show_listeners'],true,false) . '> Mostrar ouvintes</label>';
            echo '<label><input type="checkbox" name="rbxf_show_footer" value="1" ' . checked(!isset($cfg['show_footer']) || $cfg['show_footer'],true,false) . '> Mostrar assinatura Radio Bau</label>';
            echo '<button type="submit">Guardar alterações</button></form></details></section>';
        }
    }

    public function handle_submission() {
        if (!isset($_POST['rbxf_action'])) return;
        $action = sanitize_key(wp_unslash($_POST['rbxf_action']));
        if ($action === 'edit_player') { $this->handle_edit_submission(); return; }
        if ($action !== 'create_player') return;

        $redirect = isset($_POST['rbxf_return_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_return_url'])) : '';
        $site_host = wp_parse_url(home_url('/'), PHP_URL_HOST);
        if (!$redirect || wp_parse_url($redirect, PHP_URL_HOST) !== $site_host) {
            $redirect = wp_get_referer() ? wp_get_referer() : home_url('/');
        }
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), self::NONCE_ACTION)) {
            wp_safe_redirect(add_query_arg('rbxf_status','error',$redirect)); exit;
        }

        $mode = isset($_POST['rbxf_mode']) ? sanitize_key(wp_unslash($_POST['rbxf_mode'])) : '';
        if (!in_array($mode,array('guest','registered'),true) || ($mode === 'registered' && !is_user_logged_in())) {
            wp_safe_redirect(add_query_arg('rbxf_status', $mode === 'registered' ? 'login' : 'error', $redirect)); exit;
        }

        $name = isset($_POST['rbxf_radio_name']) ? sanitize_text_field(wp_unslash($_POST['rbxf_radio_name'])) : '';
        $stream = isset($_POST['rbxf_stream_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_stream_url'])) : '';
        $api = isset($_POST['rbxf_api_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_api_url'])) : '';
        $logo = isset($_POST['rbxf_logo_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_logo_url'])) : '';
        $platform = isset($_POST['rbxf_platform']) ? sanitize_key(wp_unslash($_POST['rbxf_platform'])) : '';
        if ($name === '' || !wp_http_validate_url($stream) || !in_array($platform,array('azuracast','icecast','shoutcast','custom'),true) || ($api !== '' && !wp_http_validate_url($api)) || ($logo !== '' && !wp_http_validate_url($logo))) {
            wp_safe_redirect(add_query_arg('rbxf_status','error',$redirect)); exit;
        }

        // Limit anonymous publishing to reduce automated abuse. Only a salted hash
        // is used as a temporary transient key; the raw IP is never stored.
        if ($mode === 'guest') {
            $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
            if ($ip === '') {
                wp_safe_redirect(add_query_arg('rbxf_status','rate_limited',$redirect)); exit;
            }
            $rate_key = 'rbxf_guest_' . substr(hash_hmac('sha256', $ip, wp_salt('auth')), 0, 32);
            $attempts = (int) get_transient($rate_key);
            if ($attempts >= 5) {
                wp_safe_redirect(add_query_arg('rbxf_status','rate_limited',$redirect)); exit;
            }
            set_transient($rate_key, $attempts + 1, HOUR_IN_SECONDS);
        }

        global $wpdb;
        $slug = 'xatframe_' . gmdate('Ymd') . '_' . strtolower(wp_generate_password(12,false,false));
        $now = current_time('mysql');
        $accent = isset($_POST['rbxf_accent']) ? sanitize_hex_color(wp_unslash($_POST['rbxf_accent'])) : '#e4b85c';
        $theme = isset($_POST['rbxf_theme']) ? sanitize_key(wp_unslash($_POST['rbxf_theme'])) : 'dark';
        $width = isset($_POST['rbxf_width']) ? absint($_POST['rbxf_width']) : 420;
        if (!$accent) $accent = '#e4b85c';
        if (!in_array($theme, array('dark','transparent','light'), true)) $theme = 'dark';
        if (!in_array($width, array(320,420,560), true)) $width = 420;
        $config = array(
            'platform'=>$platform,'stream_url'=>$stream,'api_url'=>$api,'logo_url'=>$logo,'language'=>'pt',
            'accent'=>$accent,'theme'=>$theme,'width'=>$width,
            'show_dj'=>!empty($_POST['rbxf_show_dj']),
            'show_listeners'=>!empty($_POST['rbxf_show_listeners']),
            'show_next'=>true,'show_history'=>true,
            'show_footer'=>!empty($_POST['rbxf_show_footer'])
        );

        // Guests publish without creating a WordPress database record or history.
        // Registered users get a persistent record tied to their own account.
        $player_id = 0;
        if ($mode === 'registered') {
            $data = array(
                'public_id'=>bin2hex(random_bytes(16)),
                'slug'=>$slug,
                'owner_user_id'=>get_current_user_id(),
                'mode'=>'registered',
                'radio_name'=>$name,
                'config'=>wp_json_encode($config),
                'status'=>'draft',
                'created_at'=>$now,
                'updated_at'=>$now
            );
            $ok = $wpdb->insert(self::table_name(),$data);
            if (!$ok) {
                wp_safe_redirect(add_query_arg('rbxf_status','error',$redirect)); exit;
            }
            $player_id = (int)$wpdb->insert_id;
        }

        $published = $this->publish_to_github($slug, $name, $config);
        if ($published) {
            if ($mode === 'registered' && $player_id > 0) {
                $config['public_url'] = $published;
                $wpdb->update(self::table_name(), array(
                    'config'=>wp_json_encode($config),
                    'status'=>'published',
                    'updated_at'=>current_time('mysql')
                ), array('id'=>$player_id,'owner_user_id'=>get_current_user_id()));
            }
            wp_safe_redirect(add_query_arg(array('rbxf_status'=>'published','rbxf_url'=>$published),$redirect)); exit;
        }

        wp_safe_redirect(add_query_arg('rbxf_status','publish_error',$redirect)); exit;
    }


    private function publish_to_github($slug, $radio_name, $config) {
        if (!defined('RBXF_GITHUB_TOKEN') || !RBXF_GITHUB_TOKEN) return false;
        $branch = defined('RBXF_GITHUB_BRANCH') ? RBXF_GITHUB_BRANCH : 'development';
        $repo = 'xatBau/radio-xatframe';
        $path = 'players/' . rawurlencode($slug) . '/index.html';
        $html = $this->build_player_html($radio_name, $config);
        $endpoint = 'https://api.github.com/repos/' . $repo . '/contents/' . $path;
        // Read the existing file from the same branch that receives the update.
        $existing = wp_remote_get($endpoint . '?ref=' . rawurlencode($branch), array(
            'timeout' => 15,
            'headers' => array(
                'Accept' => 'application/vnd.github+json',
                'Authorization' => 'Bearer ' . RBXF_GITHUB_TOKEN,
                'X-GitHub-Api-Version' => '2022-11-28',
                'User-Agent' => 'Radio-Bau-XatFrame-Manager'
            )
        ));
        if (is_wp_error($existing)) return false;
        $existing_code = (int) wp_remote_retrieve_response_code($existing);
        $existing_sha = '';
        if ($existing_code === 200) {
            $existing_data = json_decode(wp_remote_retrieve_body($existing), true);
            if (!is_array($existing_data) || empty($existing_data['sha'])) return false;
            $existing_sha = sanitize_text_field($existing_data['sha']);
        } elseif ($existing_code !== 404) {
            return false;
        }
        $payload = array(
            'message' => 'Publish Radio Bau player ' . $slug,
            'content' => base64_encode($html),
            'branch' => $branch
        );
        if ($existing_sha !== '') $payload['sha'] = $existing_sha;
        $response = wp_remote_request($endpoint, array(
            'method' => 'PUT',
            'timeout' => 25,
            'headers' => array(
                'Accept' => 'application/vnd.github+json',
                'Authorization' => 'Bearer ' . RBXF_GITHUB_TOKEN,
                'X-GitHub-Api-Version' => '2022-11-28',
                'User-Agent' => 'Radio-Bau-XatFrame-Manager'
            ),
            'body' => wp_json_encode($payload)
        ));
        if (is_wp_error($response)) return false;
        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code !== 201 && $code !== 200) return false;
        return 'https://xatbau.github.io/radio-xatframe/players/' . rawurlencode($slug) . '/';
    }

    private function build_player_html($radio_name, $config) {
        $stream = isset($config['stream_url']) ? esc_url($config['stream_url']) : '';
        $api = isset($config['api_url']) ? esc_url($config['api_url']) : '';
        $title = esc_html($radio_name);
        $logo = isset($config['logo_url']) ? esc_url($config['logo_url']) : '';
        $logo_html = $logo !== '' ? '<img class="rb-logo" src="' . $logo . '" alt="' . $title . '" loading="lazy">' : '';
        $accent = isset($config['accent']) && sanitize_hex_color($config['accent']) ? sanitize_hex_color($config['accent']) : '#e4b85c';
        $theme = isset($config['theme']) && in_array($config['theme'], array('dark','transparent','light'), true) ? $config['theme'] : 'dark';
        $width = isset($config['width']) && in_array((int)$config['width'], array(320,420,560), true) ? (int)$config['width'] : 420;
        $background = $theme === 'transparent' ? 'transparent' : ($theme === 'light' ? '#f8fafc' : '#111827');
        $foreground = $theme === 'light' ? '#172033' : '#f4f6fb';
        $muted = $theme === 'light' ? '#526078' : '#cbd5e1';
        $show_dj = !isset($config['show_dj']) || $config['show_dj'];
        $show_listeners = !isset($config['show_listeners']) || $config['show_listeners'];
        $show_footer = !isset($config['show_footer']) || $config['show_footer'];
        $api_json = wp_json_encode($api);
        $script = '';
        if ($api !== '') {
            $script = '<script>(function(){
              const api=' . $api_json . ';
              const track=document.getElementById("track");
              const dj=document.getElementById("dj");
              const listeners=document.getElementById("listeners");
              function firstSource(value){return Array.isArray(value)?(value[0]||{}):(value||{});}
              function parse(data){
                const azSong=data.now_playing&&data.now_playing.song?data.now_playing.song:null;
                const ice=data.icestats&&data.icestats.source?firstSource(data.icestats.source):null;
                const song=azSong||data.song||data.track||{};
                let title="";
                if(typeof song==="string") title=song;
                else title=[song.artist,song.title].filter(Boolean).join(" — ");
                if(!title) title=(ice&&ice.title)||data.songtitle||data.title||"";
                const live=data.live||{};
                const djName=live.streamer_name||data.dj||data.streamer_name||"";
                const count=(data.listeners&&data.listeners.current!==undefined)?data.listeners.current:
                  (ice&&ice.listeners!==undefined?ice.listeners:
                  (data.currentlisteners!==undefined?data.currentlisteners:
                  (data.listeners!==undefined&&typeof data.listeners!=="object"?data.listeners:null)));
                return {title:title,dj:djName,listeners:count};
              }
              async function update(){
                try{
                  const response=await fetch(api,{cache:"no-store"});
                  if(!response.ok) throw new Error("API unavailable");
                  const result=parse(await response.json());
                  track.textContent=result.title||"A transmitir agora";
                  if(dj) dj.textContent=result.dj?"DJ: "+result.dj:"";
                  if(listeners) listeners.textContent=result.listeners!==null?"Ouvintes: "+result.listeners:"";
                }catch(error){track.textContent="A rádio está online";}
              }
              update();setInterval(update,15000);
            })();</script>';
        }
        $dj_html = $show_dj ? '<p id="dj"></p>' : '';
        $listeners_html = $show_listeners ? '<p id="listeners"></p>' : '';
        $footer_html = $show_footer ? '<p class="powered"><a href="https://baumusic.com/" target="_blank" rel="noopener noreferrer">Powered by Radio Bau</a></p>' : '';
        return '<!doctype html><html lang="pt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $title . '</title><style>*{box-sizing:border-box}body{margin:0;background:transparent;color:' . $foreground . ';font:14px/1.45 system-ui,Arial,sans-serif}.rb-player{width:calc(100% - 24px);max-width:' . $width . 'px;margin:12px auto;padding:16px;border:1px solid ' . $accent . '66;border-radius:16px;background:' . $background . '}.rb-player h1{font-size:19px;margin:0 0 8px;color:' . $accent . '}.rb-logo{display:block;max-width:100%;max-height:88px;object-fit:contain;margin:0 auto 12px}.rb-player p{margin:5px 0;color:' . $muted . '}.rb-player audio{width:100%;margin-top:12px}.powered{text-align:center;font-size:11px;margin-top:12px;opacity:.8}.powered a{color:inherit;text-decoration:none}.powered a:hover{text-decoration:underline}</style></head><body><main class="rb-player">' . $logo_html . '<h1>' . $title . '</h1><p id="track">A carregar informação da rádio…</p>' . $dj_html . $listeners_html . '<audio controls preload="none" src="' . $stream . '"></audio>' . $footer_html . '</main>' . $script . '</body></html>';
    }

    private function handle_edit_submission() {
        if (!is_user_logged_in()) { $this->redirect_status('error'); }
        $id = isset($_POST['rbxf_player_id']) ? absint($_POST['rbxf_player_id']) : 0;
        if (!$id || !isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), self::EDIT_NONCE_ACTION . '_' . $id)) { $this->redirect_status('error'); }
        global $wpdb;
        $owned = $wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::table_name() . " WHERE id=%d AND owner_user_id=%d AND mode='registered'", $id, get_current_user_id()));
        if (!$owned) { $this->redirect_status('error'); }
        $name = isset($_POST['rbxf_radio_name']) ? sanitize_text_field(wp_unslash($_POST['rbxf_radio_name'])) : '';
        $stream = isset($_POST['rbxf_stream_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_stream_url'])) : '';
        $api = isset($_POST['rbxf_api_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_api_url'])) : '';
        $logo = isset($_POST['rbxf_logo_url']) ? esc_url_raw(wp_unslash($_POST['rbxf_logo_url'])) : '';
        $platform = isset($_POST['rbxf_platform']) ? sanitize_key(wp_unslash($_POST['rbxf_platform'])) : '';
        if ($name === '' || !wp_http_validate_url($stream) || !in_array($platform, array('azuracast','icecast','shoutcast','custom'), true) || ($api !== '' && !wp_http_validate_url($api)) || ($logo !== '' && !wp_http_validate_url($logo))) { $this->redirect_status('error'); }
        $accent = isset($_POST['rbxf_accent']) ? sanitize_hex_color(wp_unslash($_POST['rbxf_accent'])) : '#e4b85c';
        $theme = isset($_POST['rbxf_theme']) ? sanitize_key(wp_unslash($_POST['rbxf_theme'])) : 'dark';
        $width = isset($_POST['rbxf_width']) ? absint($_POST['rbxf_width']) : 420;
        if (!$accent) $accent = '#e4b85c';
        if (!in_array($theme, array('dark','transparent','light'), true)) $theme = 'dark';
        if (!in_array($width, array(320,420,560), true)) $width = 420;
        $config = array(
            'platform'=>$platform,'stream_url'=>$stream,'api_url'=>$api,'logo_url'=>$logo,'language'=>'pt',
            'accent'=>$accent,'theme'=>$theme,'width'=>$width,
            'show_dj'=>!empty($_POST['rbxf_show_dj']),
            'show_listeners'=>!empty($_POST['rbxf_show_listeners']),
            'show_next'=>true,'show_history'=>true,
            'show_footer'=>!empty($_POST['rbxf_show_footer'])
        );
        $existing = $wpdb->get_row($wpdb->prepare("SELECT slug,status,config,radio_name FROM " . self::table_name() . " WHERE id=%d AND owner_user_id=%d AND mode='registered'", $id, get_current_user_id()));
        if (!$existing) $this->redirect_status('error');
        $old_config = json_decode($existing->config, true);
        if (!is_array($old_config)) $old_config = array();
        if (!empty($old_config['public_url'])) $config['public_url'] = $old_config['public_url'];

        // Publish both drafts and existing players before updating the database.
        // This lets a previously failed publication be retried from the edit form.
        $url = $this->publish_to_github($existing->slug, $name, $config);
        if (!$url) $this->redirect_status('publish_error');
        $config['public_url'] = $url;

        $ok = $wpdb->update(
            self::table_name(),
            array('radio_name'=>$name,'config'=>wp_json_encode($config),'status'=>'published','updated_at'=>current_time('mysql')),
            array('id'=>$id,'owner_user_id'=>get_current_user_id(),'mode'=>'registered')
        );
        if ($ok === false) {
            // Best-effort restore the previous public player if the database update fails.
            if ($existing->status === 'published' && !empty($old_config['stream_url'])) {
                $this->publish_to_github($existing->slug, $existing->radio_name, $old_config);
            }
            $this->redirect_status('error');
        }
        $this->redirect_status('updated');
    }

    private function redirect_status($status) {
        $url = wp_get_referer() ? wp_get_referer() : home_url('/');
        wp_safe_redirect(add_query_arg('rbxf_status', $status, $url));
        exit;
    }

    public function render_player() {
        $slug = get_query_var(self::QUERY_VAR);
        if (!$slug) return;
        global $wpdb;
        $player = $wpdb->get_row($wpdb->prepare(
            "SELECT radio_name,config,status FROM " . self::table_name() . " WHERE slug=%s LIMIT 1",
            sanitize_title($slug)
        ));
        if (!$player || $player->status !== 'published') {
            status_header(404);
            nocache_headers();
            wp_die(esc_html__('Este player ainda não está disponível.','radio-bau-xatframe'), '', array('response'=>404));
        }
        $config = json_decode($player->config, true);
        if (!is_array($config)) {
            status_header(500);
            nocache_headers();
            exit;
        }
        nocache_headers();
        header('Content-Type: text/html; charset=UTF-8');
        echo $this->build_player_html($player->radio_name, $config);
        exit;
    }

    public function admin_menu() {
        add_menu_page('Radio Bau XatFrame','Radio Bau XatFrame','manage_options','radio-bau-xatframe',array($this,'render_admin_page'),'dashicons-format-audio',58);
    }

    public function test_github_connection() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Acesso não autorizado.','radio-bau-xatframe'));
        check_admin_referer('rbxf_test_github');
        $status = 'error';
        if (defined('RBXF_GITHUB_TOKEN') && RBXF_GITHUB_TOKEN !== '') {
            $branch = defined('RBXF_GITHUB_BRANCH') ? sanitize_text_field(RBXF_GITHUB_BRANCH) : 'development';
            $url = 'https://api.github.com/repos/xatBau/radio-xatframe/branches/' . rawurlencode($branch);
            $response = wp_remote_get($url, array(
                'timeout' => 15,
                'headers' => array(
                    'Accept' => 'application/vnd.github+json',
                    'Authorization' => 'Bearer ' . RBXF_GITHUB_TOKEN,
                    'X-GitHub-Api-Version' => '2022-11-28',
                    'User-Agent' => 'Radio-Bau-XatFrame-Manager'
                )
            ));
            if (!is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200) {
                $status = 'success';
            } elseif (!is_wp_error($response)) {
                $status = 'http_' . (int) wp_remote_retrieve_response_code($response);
            } else {
                $status = 'request_error';
            }
        } else {
            $status = 'missing_token';
        }
        wp_safe_redirect(add_query_arg('rbxf_github_test', rawurlencode($status), admin_url('admin.php?page=radio-bau-xatframe')));
        exit;
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $count = (int)$wpdb->get_var("SELECT COUNT(*) FROM " . self::table_name());
        $published = (int)$wpdb->get_var("SELECT COUNT(*) FROM " . self::table_name() . " WHERE status='published'");
        $drafts = (int)$wpdb->get_var("SELECT COUNT(*) FROM " . self::table_name() . " WHERE status='draft'");
        $branch = defined('RBXF_GITHUB_BRANCH') ? RBXF_GITHUB_BRANCH : 'development';
        echo '<div class="wrap"><h1>Radio Bau XatFrame Manager</h1>';
        echo '<p>Versão ' . esc_html(self::VERSION) . '</p>';
        echo '<p>Configurações guardadas: ' . esc_html(number_format_i18n($count)) . ' | Publicados: ' . esc_html(number_format_i18n($published)) . ' | Rascunhos: ' . esc_html(number_format_i18n($drafts)) . '</p>';
        echo '<p>Branch de publicação: <code>' . esc_html($branch) . '</code></p>';
        if (!defined('RBXF_GITHUB_TOKEN') || RBXF_GITHUB_TOKEN === '') {
            echo '<div class="notice notice-warning"><p>Token GitHub não configurado no wp-config.php.</p></div>';
        } else {
            echo '<div class="notice notice-info"><p>Token encontrado. A ligação ainda não foi testada.</p></div>';
        }
        if (isset($_GET['rbxf_github_test'])) {
            $result = sanitize_key(wp_unslash($_GET['rbxf_github_test']));
            if ($result === 'success') echo '<div class="notice notice-success"><p>Ligação ao GitHub confirmada. O token conseguiu ler a branch configurada.</p></div>';
            elseif ($result === 'missing_token') echo '<div class="notice notice-error"><p>Token não encontrado. Confirma as constantes no wp-config.php.</p></div>';
            elseif (strpos($result, 'http_') === 0) echo '<div class="notice notice-error"><p>GitHub respondeu com código ' . esc_html(substr($result, 5)) . '. Confirma o token, as permissões e o nome da branch.</p></div>';
            else echo '<div class="notice notice-error"><p>Não foi possível testar a ligação. Verifica a ligação externa do alojamento e tenta novamente.</p></div>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="rbxf_test_github">';
        wp_nonce_field('rbxf_test_github');
        submit_button('Testar ligação ao GitHub');
        echo '</form></div>';
    }
}
new Radio_Bau_XatFrame_Manager();
