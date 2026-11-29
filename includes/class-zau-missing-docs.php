<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «Участники без документов» — диагностика после переноса со старого сайта.
 *
 * Для каждого участника, у которого нет ни одного документа, определяет причину:
 * своё старое заявление есть, но подпись не скопирована; подписи в старом заявлении нет;
 * старая форма не сопоставлена с новой; есть только чужие/спорные заявления;
 * заявление подано на новом сайте, но документ не сформирован; заявлений нет совсем.
 * Ничего не меняет — только показывает, выгружает CSV и ведёт к нужному инструменту.
 */
final class ZAU_Missing_Docs {
    const CAT = [
        'ready'     => ['Есть своё старое заявление с подписью — документ просто не создан', 'Запустите «Пересоздание перенесённых заявлений» для этих участников.'],
        'unmapped'  => ['Старая форма не сопоставлена с новой', 'В «Пересоздании» в шаге 1 выберите для этой старой формы новую форму с PDF-шаблонами, затем запустите для этих участников.'],
        'sig_remote'=> ['Подпись есть на старом сайте, но файл не скопирован', 'Повторите «Точный перенос» (он скачивает файлы заявлений) или создайте документы без подписи: снимите «Пропускать заявления без подписи».'],
        'sig_none'  => ['В старом заявлении нет подписи', 'Документ можно создать без подписи (снять «Пропускать без подписи») или попросить участника подписать заново в кабинете.'],
        'foreign'   => ['Есть только чужие, спорные или скрытые старые заявления', 'Разберите их в «Проверке ФИО и подписей» (очередь переноса): назначьте владельца, затем пересоздайте.'],
        'new_site'  => ['Заявление подано на новом сайте, документ не сформирован', 'Откройте заявление и сформируйте PDF или запустите «Массовое пересоздание».'],
        'nothing'   => ['Заявлений нет совсем', 'Аккаунт перенесён без заявлений. Участнику нужно подать заявление в кабинете (можно разослать push-уведомление или письмо).'],
    ];

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'menu'], 97);
        add_action('admin_post_zau_missing_docs_csv', [__CLASS__, 'csv']);
    }

    public static function menu() {
        add_submenu_page('zau-certificates', 'Участники без документов', 'Без документов', ZAU_Certificate_PDF_Generator::CAP_MANAGE, 'zau-missing-docs', [__CLASS__, 'page']);
    }

    private static function regen_map() {
        $s = (array)get_option('zau_exact_regen_settings', []);
        return array_filter(array_map('absint', (array)($s['map'] ?? [])));
    }

    private static function lower($v) { return function_exists('mb_strtolower') ? mb_strtolower((string)$v, 'UTF-8') : strtolower((string)$v); }

    /** Подпись старого заявления: local — файл на этом сайте, remote — только ссылка на старый сайт, none — нет. */
    private static function signature_state($data) {
        $fields = (array)($data['legacy_fields'] ?? []);
        $files = (array)($data['legacy_files'] ?? []);
        $url = '';
        foreach ($fields as $f) {
            $isSig = (($f['type'] ?? '') === 'signature') || preg_match('/подпис|signature|қолы/u', self::lower($f['label'] ?? ''));
            if (!$isSig) { continue; }
            if (preg_match('#https?://[^\s,"\'<>]+#iu', (string)($f['value'] ?? ''), $m)) { $url = !empty($files[$m[0]]) ? (string)$files[$m[0]] : $m[0]; break; }
        }
        if ($url === '' && !empty($data['signature_url'])) { $url = (string)$data['signature_url']; }
        if ($url === '') { return 'none'; }
        $up = wp_upload_dir();
        $base = (string)wp_parse_url((string)$up['baseurl'], PHP_URL_PATH);
        $host = strtolower((string)wp_parse_url($url, PHP_URL_HOST));
        if ($host !== '' && $host !== strtolower((string)wp_parse_url((string)$up['baseurl'], PHP_URL_HOST))) { return 'remote'; }
        $path = rawurldecode((string)wp_parse_url($url, PHP_URL_PATH));
        if ($base === '' || strpos($path, trailingslashit($base)) !== 0) { return 'remote'; }
        $rel = substr($path, strlen(trailingslashit($base)));
        return (strpos($rel, '..') === false && is_file(trailingslashit((string)$up['basedir']) . $rel)) ? 'local' : 'remote';
    }

    /** Список участников без документов с причиной. */
    public static function analyze() {
        global $wpdb;
        $docs = $wpdb->prefix . 'zau_certificates';
        $subs = $wpdb->prefix . 'zau_union_submissions';
        $forms = $wpdb->prefix . 'zau_union_forms';
        // Участники: есть статус членства или заявления; не скрыты из реестра; без единого документа.
        $ids = array_map('absint', (array)$wpdb->get_col(
            "SELECT u.ID FROM {$wpdb->users} u
             WHERE (EXISTS (SELECT 1 FROM {$wpdb->usermeta} m WHERE m.user_id=u.ID AND m.meta_key='zau_member_status' AND m.meta_value<>'')
                    OR EXISTS (SELECT 1 FROM {$subs} s WHERE s.user_id=u.ID))
               AND NOT EXISTS (SELECT 1 FROM {$docs} d WHERE d.user_id=u.ID)
               AND NOT EXISTS (SELECT 1 FROM {$wpdb->usermeta} h WHERE h.user_id=u.ID AND h.meta_key='zau_hidden_from_registry')
             ORDER BY u.ID ASC LIMIT 20000"));
        if (!$ids) { return []; }
        if (function_exists('cache_users')) { cache_users($ids); }
        $staff = [];
        foreach ($ids as $id) { if (user_can($id, 'manage_options')) { $staff[$id] = true; } }
        $ids = array_values(array_filter($ids, function ($id) use ($staff) { return empty($staff[$id]); }));
        $map = self::regen_map();
        $formNames = [];
        foreach ((array)$wpdb->get_results("SELECT id,name FROM {$forms}") as $f) { $formNames[(int)$f->id] = (string)$f->name; }
        $byUser = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $in = implode(',', $chunk);
            foreach ((array)$wpdb->get_results("SELECT id,user_id,form_id,status,data_json,created_at FROM {$subs} WHERE user_id IN ($in) ORDER BY id ASC") as $r) { $byUser[(int)$r->user_id][] = $r; }
        }
        $out = [];
        foreach ($ids as $uid) {
            $u = get_userdata($uid);
            if (!$u) { continue; }
            $rows = $byUser[$uid] ?? [];
            $own = []; $foreign = 0; $site = 0; $sig = ['local' => 0, 'remote' => 0, 'none' => 0]; $mapped = 0; $unmappedForms = [];
            foreach ($rows as $r) {
                $st = (string)$r->status;
                if ($st === 'legacy') {
                    $own[] = $r;
                    $data = json_decode((string)$r->data_json, true);
                    $sig[self::signature_state(is_array($data) ? $data : [])]++;
                    if (!empty($map[(int)$r->form_id])) { $mapped++; } else { $unmappedForms[(int)$r->form_id] = $formNames[(int)$r->form_id] ?? ('форма #' . (int)$r->form_id); }
                } elseif (strpos($st, 'legacy_') === 0) {
                    $foreign++;
                } else {
                    $site++;
                }
            }
            if ($own) {
                if ($mapped === 0) { $cat = 'unmapped'; }
                elseif ($sig['local'] > 0) { $cat = 'ready'; }
                elseif ($sig['remote'] > 0) { $cat = 'sig_remote'; }
                else { $cat = 'sig_none'; }
            } elseif ($site) { $cat = 'new_site'; }
            elseif ($foreign) { $cat = 'foreign'; }
            else { $cat = 'nothing'; }
            $out[] = [
                'id' => $uid, 'name' => $u->display_name, 'email' => $u->user_email, 'phone' => (string)get_user_meta($uid, 'zau_phone', true),
                'status' => (string)get_user_meta($uid, 'zau_member_status', true), 'cat' => $cat,
                'own' => count($own), 'foreign' => $foreign, 'site' => $site, 'sig' => $sig, 'unmapped' => implode('; ', $unmappedForms),
                'activated' => (bool)get_user_meta($uid, 'zau_exact_activated', true),
            ];
        }
        return $out;
    }

    public static function page() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        @set_time_limit(120);
        $rows = self::analyze();
        $by = [];
        foreach ($rows as $r) { $by[$r['cat']][] = $r; }
        $activated = count(array_filter($rows, function ($r) { return $r['activated']; }));
        $sel = sanitize_key($_GET['cat'] ?? '');
        $csv = function ($cat) { return wp_nonce_url(admin_url('admin-post.php?action=zau_missing_docs_csv' . ($cat ? '&cat=' . $cat : '')), 'zau_missing_docs_csv'); };
        $regen = function ($list) { return add_query_arg(['page' => 'zau-exact-regen', 'users' => implode(',', wp_list_pluck($list, 'id'))], admin_url('admin.php')); };
        ?>
        <div class="wrap">
            <h1>Участники без документов</h1>
            <p>Участники со статусом или заявлениями, у которых нет ни одного документа (PDF). Страница ничего не меняет: только показывает причину и ведёт к нужному инструменту.</p>
            <p><strong>Всего: <?php echo count($rows); ?></strong><?php if ($activated): ?> · из них <?php echo (int)$activated; ?> сделаны «действительными» инструментом пересоздания, хотя документ не создан<?php endif; ?>. <a class="button" href="<?php echo esc_url($csv('')); ?>">Скачать CSV по всем</a></p>
            <table class="widefat striped" style="max-width:1200px"><thead><tr><th>Причина</th><th style="width:90px">Участников</th><th>Что сделать</th><th style="width:260px"></th></tr></thead><tbody>
            <?php foreach (self::CAT as $key => $c): $list = $by[$key] ?? []; ?>
                <tr><td><strong><?php echo esc_html($c[0]); ?></strong></td><td><?php echo count($list); ?></td><td><?php echo esc_html($c[1]); ?></td>
                <td><?php if ($list): ?>
                    <a class="button button-small" href="<?php echo esc_url(add_query_arg(['page' => 'zau-missing-docs', 'cat' => $key], admin_url('admin.php'))); ?>">Список</a>
                    <a class="button button-small" href="<?php echo esc_url($csv($key)); ?>">CSV</a>
                    <?php if (in_array($key, ['ready', 'unmapped', 'sig_remote', 'sig_none'], true) && count($list) <= 1500): ?><a class="button button-small button-primary" href="<?php echo esc_url($regen($list)); ?>">Пересоздание для них</a><?php endif; ?>
                    <?php if ($key === 'foreign'): ?><a class="button button-small" href="<?php echo esc_url(admin_url('admin.php?page=zau-exact-audit')); ?>">Открыть проверку</a><?php endif; ?>
                <?php endif; ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <p class="description">«Пересоздание для них» открывает инструмент с уже подставленными ID этих участников. Сначала нажмите «Подготовить» на 1–3 участниках и проверьте документы.</p>
            <?php if ($sel && isset(self::CAT[$sel])): $list = $by[$sel] ?? []; ?>
                <h2><?php echo esc_html(self::CAT[$sel][0]); ?> — <?php echo count($list); ?></h2>
                <table class="widefat striped"><thead><tr><th>ID</th><th>ФИО</th><th>Email</th><th>Телефон</th><th>Статус</th><th>Своих старых заявлений</th><th>Подпись (файл / ссылка / нет)</th><th>Чужих старых</th><th>С нового сайта</th><th>Несопоставленные формы</th></tr></thead><tbody>
                <?php foreach (array_slice($list, 0, 500) as $r): ?>
                    <tr><td><a href="<?php echo esc_url(get_edit_user_link($r['id'])); ?>"><?php echo (int)$r['id']; ?></a></td><td><?php echo esc_html($r['name']); ?></td><td><?php echo esc_html($r['email']); ?></td><td><?php echo esc_html($r['phone']); ?></td><td><?php echo esc_html($r['status']); ?></td>
                    <td><?php echo (int)$r['own']; ?></td><td><?php echo (int)$r['sig']['local'] . ' / ' . (int)$r['sig']['remote'] . ' / ' . (int)$r['sig']['none']; ?></td><td><?php echo (int)$r['foreign']; ?></td><td><?php echo (int)$r['site']; ?></td><td><?php echo esc_html($r['unmapped']); ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
                <?php if (count($list) > 500): ?><p>Показаны первые 500. Полный список — в CSV.</p><?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function csv() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        check_admin_referer('zau_missing_docs_csv');
        @set_time_limit(120);
        $cat = sanitize_key($_GET['cat'] ?? '');
        $rows = array_filter(self::analyze(), function ($r) use ($cat) { return $cat === '' || $r['cat'] === $cat; });
        while (ob_get_level() > 0) { ob_end_clean(); }
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="bez-dokumentov-' . ($cat ?: 'vse') . '-' . wp_date('Y-m-d-H-i') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        $put = function ($a) use ($out) { fputcsv($out, $a, ';', '"', '\\'); };
        $put(['ID', 'ФИО', 'Email', 'Телефон', 'Статус', 'Причина', 'Что сделать', 'Своих старых заявлений', 'Подпись: файл на сайте', 'Подпись: только ссылка на старый сайт', 'Без подписи', 'Чужих старых заявлений', 'Заявлений с нового сайта', 'Несопоставленные формы', 'Сделан действительным при пересоздании']);
        foreach ($rows as $r) {
            $put([$r['id'], $r['name'], $r['email'], $r['phone'], $r['status'], self::CAT[$r['cat']][0], self::CAT[$r['cat']][1], $r['own'], $r['sig']['local'], $r['sig']['remote'], $r['sig']['none'], $r['foreign'], $r['site'], $r['unmapped'], $r['activated'] ? 'да' : '']);
        }
        fclose($out);
        exit;
    }
}
ZAU_Missing_Docs::init();
