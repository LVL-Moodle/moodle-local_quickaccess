<?php
namespace local_quickaccess;
defined('MOODLE_INTERNAL') || die();

final class menu {
    public const NAME = 'local_quickaccess';
    public const ICONS = 'bolt star book calendar users user cog gears trash folder file chart-bar clock list link home globe graduation-cap tasks wrench database bell eye search check flag lock key desktop school clipboard table archive download upload tools user-graduate plus times laptop laptop-code mobile-screen tablet-screen-button computer print keyboard mouse wifi network-wired server hard-drive memory microchip cloud cloud-arrow-up cloud-arrow-down code code-branch terminal bug shield-halved fingerprint user-shield user-lock unlock id-card address-card address-book user-plus user-minus user-check user-clock user-group users-gear person-chalkboard chalkboard-user chalkboard school-flag building-columns building book-open book-reader book-bookmark bookmark pen pen-nib pencil pen-to-square eraser highlighter ruler ruler-combined compass-drafting calculator square-root-variable infinity shapes palette paintbrush music guitar camera image images video film microphone headphones podcast volume-high play circle-play gamepad basketball volleyball football medal trophy award ranking-star certificate crown gem bullseye puzzle-piece lightbulb brain robot atom flask microscope dna magnet rocket satellite earth-asia map map-location-dot location-dot bus car plane bicycle person-walking person-running heart heart-pulse stethoscope hospital briefcase kit-medical child children people-roof hands-holding-child handshake hand-holding-heart comments comment-dots message envelope envelope-open-text paper-plane phone bullhorn newspaper rss calendar-days calendar-check calendar-plus calendar-week stopwatch hourglass-half bell-slash clock-rotate-left business-time list-ol list-ul table-cells table-columns chart-line chart-pie chart-column chart-simple diagram-project sitemap bars layer-group sliders filter tags tag thumbtack paperclip folder-open folder-tree folder-plus box-open boxes-stacked file-lines file-pdf file-word file-excel file-powerpoint file-zipper file-image file-code file-circle-check file-invoice-dollar file-signature paste copy floppy-disk share-nodes arrow-up-right-from-square rotate recycle trash-arrow-up coins wallet money-bill credit-card receipt cart-shopping gift store sun moon snowflake fire leaf seedling tree mountain water mug-hot utensils smile face-laugh face-grin-stars thumbs-up circle-check circle-info circle-question triangle-exclamation circle-xmark circle-plus square-check toggle-on eye-slash wand-magic-sparkles feather dragon ghost cat dog paw fish horse dove anchor binoculars compass hourglass star-half-stroke icons qrcode barcode ticket stamp signature hashtag at clipboard-check file-user clipboard-list clipboard-pen clipboard-x clipboard-minus clipboard-plus clipboard-copy clipboard-type notebook notebook-pen notebook-tabs notebook-text book-a book-check book-copy book-dashed book-headphones book-heart book-key book-lock book-minus book-plus book-text book-type book-x library library-big books backpack bus-front contact-round user-round user-round-check user-round-plus user-round-minus user-round-search user-round-x user-cog user-pen group accessibility baby-carriage friends-off hand-coins speech earth-lock share unlink scan scan-face scan-eye scan-qr-code badge-alert badge-info badge-plus badge-dollar-sign badge-cent badge-indian-rupee file-audio file-chart-column file-check-2 file-cog file-diff file-heart file-json file-lock file-music file-pen-line file-question file-search file-symlink file-up file-x folder-check folder-cog folder-heart folder-key folder-minus folder-search folder-up folders archive-x package-check package-plus package-x database-zap hard-drive-upload cloud-cog cloud-rain cloud-snow sunrise rainbow umbrella snowman desk armchair door-open key-round lock-keyhole shield shield-check shield-minus shield-plus shield-x shield-ban shield-checkered alert-octagon ban octagon-pause circle diamond pentagon circle-minus square-minus circle-dot check-check list-plus list-music list-todo list-x list-end list-video table-2 layout-dashboard layout-list layout-template panel-left panel-top columns-2 gallery-horizontal align-right align-center indent-increase wrap-text type italic strikethrough subscript pi plus-minus equal math-function chart-bar-big chart-column-big chart-network chart-spline trending-up activity timer-reset alarm-clock alarm-clock-minus alarm-clock-off clock-arrow-up calendar-arrow-down calendar-cog calendar-heart calendar-off calendar-sync bell-dot bell-plus bell-electric mail-minus mail-search mail-x inbox message-circle message-circle-heart message-square-text phone-call phone-outgoing phone-off mic-off volume volume-x video-off screen-share monitor-check tv clapperboard image-plus image-up pause skip-back rewind shuffle wifi-off router plug battery-charging keyboard-music smartphone-charging binary braces github bug-off brain-circuit test-tube flask-round telescope dna-off syringe ambulance apple cherry salad cake milk utensils-crossed dumbbell ball-football ball-volleyball ticket-check train ship map-pin-house building-2 warehouse shopping-basket wallet-cards circle-percent scale key-square arrow-right arrow-down move expand maximize fullscreen log-out undo trash-2 circle-fading-plus zoom-in search-check locate focus lightbulb-off pencil-ruler scissors flower trees tree-deciduous sun-dim turtle squirrel smile-plus frown thumbs-down cake-slice ribbon user-round-cog user-search user-x user-star person-standing wheelchair hand-helping hand-metal languages globe-lock link-2 scan-line scan-text scan-search badge badge-help badge-minus badge-x badge-percent badge-euro file-video file-chart-pie';
    public const OPTIONS = [
        'enabled' => 1, 'heading' => '', 'symbol' => 'bolt', 'below' => 0, 'showtitle' => 1,
        'showicons' => 1, 'size' => 16, 'compact' => 0, 'gap' => 3, 'groups' => 1,
        'search' => 0, 'expanded' => 1, 'remember' => 1, 'management' => 1, 'mobile' => 1,
        'autocheck' => 1,
    ];

    public static function read(): array {
        $cache = \cache::make(self::NAME, 'menu');
        $raw = get_config(self::NAME, 'document') ?: '';
        $key = sha1($raw);
        if (($data = $cache->get($key)) === false) {
            $data = $raw ? json_decode($raw, true, 32, JSON_THROW_ON_ERROR) : ['format' => 1, 'items' => []];
            $data['options'] = ($data['options'] ?? []) + self::OPTIONS;
            $cache->set($key, $data);
        }
        return self::upgrade($data);
    }

    // Upgrade in memory until the first successful write. Preserve explicit legacy permissions.
    public static function upgrade(array $data): array {
        if (($data['format'] ?? null) === 1 && !array_key_exists('boxes', $data)) {
            $roles = [];
            foreach ($data['items'] as $row) {
                foreach ($row['roles'] as $role) {
                    $roles[$role] = $role;
                }
            }
            $data['boxes'] = [['id' => '', 'title' => $data['options']['heading'],
                'icon' => $data['options']['symbol'], 'roles' => array_values($roles)]];
            $data['format'] = 2;
        }
        return $data;
    }

    public static function roles(): array {
        global $DB;
        $out = [];
        foreach ($DB->get_records('role') as $role) {
            if (!in_array($role->archetype, ['guest', 'student', 'user', 'frontpage'])) {
                $out[$role->shortname] = role_get_name($role);
            }
        }
        return $out;
    }

    public static function allowed(string $cap): bool {
        return isloggedin() && !isguestuser() && has_capability('local/quickaccess:' . $cap, \context_system::instance());
    }

    public static function url(string $url): string {
        global $CFG;
        $url = trim($url);
        if (str_starts_with($url, $CFG->wwwroot . '/')) {
            $url = substr($url, strlen($CFG->wwwroot));
        }
        $parts = parse_url($url);
        $decoded = rawurldecode($url);
        if (!$parts || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url) ||
                preg_match('~[\x00-\x1f\\\\]|%[a-f0-9]{2}|(?:^|/)\.\.?(?:/|$)|sesskey|token|password|passwd|secret|api[_-]?key|(?:[?&#;])(?:key|pwd|auth|code|signature|sid|session|pass)(?:\[.*?\])?=~i', $decoded) ||
                isset($parts['user']) || isset($parts['pass'])) {
            throw new \InvalidArgumentException('url');
        }
        if (!str_starts_with($url, '/')) {
            if (!str_starts_with($url, 'https://') || !filter_var($url, FILTER_VALIDATE_URL) || empty($parts['host'])) {
                throw new \InvalidArgumentException('url');
            }
            return $url;
        }
        if (str_starts_with($decoded, '//') || isset($parts['host'])) {
            throw new \InvalidArgumentException('url');
        }
        parse_str($parts['query'] ?? '', $params);
        $path = $parts['path'];
        if ((preg_match('~^/(course/(view|editsection)|mod/[^/]+/view|group/index|user/profile)\.php$~', $path)
                && !self::positive($params['id'] ?? null)) ||
                ($path === '/admin/settings.php' && (empty($params['section']) || !is_string($params['section'])))) {
            throw new \InvalidArgumentException('id');
        }
        return $url;
    }

    private static function positive($id): bool {
        return is_string($id) && ctype_digit($id) && (int)$id > 0;
    }

    public static function validate(array $data): array {
        $fail = static function() {
            throw new \InvalidArgumentException('format');
        };
        if (!in_array($data['format'] ?? null, [1, 2], true)
                || count($data) !== ($data['format'] === 1 ? 3 : 4) || !is_array($data['items'] ?? null)
                || !array_is_list($data['items']) || !is_array($data['options'] ?? null)
                || count($data['options']) !== count(self::OPTIONS)) {
            $fail();
        }
        $icons = explode(' ', self::ICONS);
        foreach (self::OPTIONS as $key => $default) {
            $v = $data['options'][$key] ?? null;
            if (is_int($default) ? (!is_int($v) || $v < ($key === 'size' ? 10 : 0)
                    || $v > (['size' => 32, 'gap' => 24][$key] ?? 1)) :
                    (!is_string($v) || mb_strlen($v) > 100 || ($key === 'symbol' && !in_array($v, $icons, true)))) {
                $fail();
            }
        }
        $roles = self::roles();
        $ids = [];
        foreach ($data['items'] as &$item) {
            if (!is_array($item) || count($item) !== (array_key_exists('inherit', $item) ? 14 : 13) ||
                    !in_array(array_key_exists('inherit', $item) ? $item['inherit'] : 0, [0, 1], true)) {
                $fail();
            }
            foreach (['id', 'title', 'icon', 'color', 'kind', 'url', 'hint', 'parent'] as $field) {
                if (!is_string($item[$field] ?? null) || mb_strlen($item[$field]) > ($field === 'url' ? 2048 : 255)) {
                    $fail();
                }
            }
            foreach (['active', 'open', 'phone', 'desktop'] as $flag) {
                if (!in_array($item[$flag] ?? null, [0, 1], true)) {
                    $fail();
                }
            }
            if (!preg_match('/^[a-f0-9]{16}$/D', $item['id']) || isset($ids[$item['id']]) || !trim($item['title'])
                    || !in_array($item['icon'], $icons, true) || !preg_match('/^(#[a-fA-F0-9]{6})?$/D', $item['color'])
                    || !is_array($item['roles'] ?? null) || !array_is_list($item['roles'])) {
                $fail();
            }
            foreach ($item['roles'] as $role) {
                if (!is_string($role) || !isset($roles[$role])) {
                    $fail();
                }
            }
            $ids[$item['id']] = true;
            if ($item['kind'] === 'category') {
                if ($item['url'] !== '') {
                    $fail();
                }
            } else {
                $item['url'] = self::url($item['url']);
                if (!in_array($item['kind'], ['page', 'plugin', 'internal', 'external'], true)
                        || ($item['kind'] === 'external') !== str_starts_with($item['url'], 'https://')) {
                    $fail();
                }
            }
        }
        unset($item);
        if ($data['format'] === 1 && array_key_exists('boxes', $data)) {
            $fail();
        }
        $data = self::upgrade($data);
        if (!is_array($data['boxes'] ?? null) || !array_is_list($data['boxes']) || !$data['boxes']) {
            $fail();
        }
        $roots = [];
        foreach ($data['boxes'] as $n => $box) {
            if (!is_array($box) || array_diff_key($box, array_flip(['id', 'title', 'icon', 'roles', 'showadmin']))
                    || (array_key_exists('showadmin', $box) && !in_array($box['showadmin'], [0, 1], true))
                    || !is_string($box['id'] ?? null)
                    || ($n === 0 ? $box['id'] !== '' : !preg_match('/^box[a-f0-9]{16}$/D', $box['id']))
                    || isset($roots[$box['id']]) || !is_string($box['title'] ?? null) || mb_strlen($box['title']) > 100
                    || ($n && trim($box['title']) === '') || !in_array($box['icon'] ?? null, $icons, true)
                    || !is_array($box['roles'] ?? null) || !array_is_list($box['roles'])) {
                $fail();
            }
            foreach ($box['roles'] as $role) {
                if (!is_string($role) || !isset($roles[$role])) {
                    $fail();
                }
            }
            $roots[$box['id']] = true;
        }
        $data['options']['heading'] = $data['boxes'][0]['title'];
        $data['options']['symbol'] = $data['boxes'][0]['icon'];
        self::ordered($data['items'], $data['boxes']);
        return $data;
    }

    // Keep storage flat. An unreachable node has a missing parent or is part of a cycle.
    public static function ordered(array $items, array $boxes = []): array {
        $children = [];
        foreach ($items as $item) {
            $children[$item['parent']][] = $item;
        }
        $stack = [];
        foreach (array_reverse($boxes ?: [['id' => '']]) as $box) {
            foreach (array_reverse($children[$box['id']] ?? []) as $child) {
                $stack[] = $child;
            }
        }
        $out = [];
        while ($stack) {
            $item = array_pop($stack);
            if (isset($out[$item['id']])) {
                throw new \InvalidArgumentException('cycle');
            }
            $out[$item['id']] = $item;
            foreach (array_reverse($children[$item['id']] ?? []) as $child) {
                $stack[] = $child;
            }
        }
        if (count($out) !== count($items)) {
            throw new \InvalidArgumentException('cycle');
        }
        return $out;
    }

    public static function merge(array $old, array $new): array {
        $map = ['' => ''];
        $known = array_column($old['boxes'] ?? [], 'id');
        foreach ($new['boxes'] ?? [] as $box) {
            $map[$box['id']] = $box['id'];
            if (!in_array($box['id'], $known, true)) {
                $old['boxes'][] = $box;
            }
        }
        foreach (self::ordered($new['items'], $new['boxes'] ?? []) as $row) {
            $group = $row['kind'] === 'category';
            $row['parent'] = $row['parent'] === '' ? '' : $map[$row['parent']];
            foreach ($old['items'] as $existing) {
                $sameparent = $existing['parent'] === $row['parent'];
                $duplicate = $group ? ($existing['kind'] === 'category' && $existing['title'] === $row['title'])
                    : $existing['url'] === $row['url'];
                if ($row['id'] === $existing['id'] || ($sameparent && $duplicate)) {
                    if ($group !== ($existing['kind'] === 'category')) {
                        throw new \InvalidArgumentException('conflict');
                    }
                    $map[$row['id']] = $existing['id'];
                    continue 2;
                }
            }
            $map[$row['id']] = $row['id'];
            $old['items'][] = $row;
        }
        return $old;
    }

    public static function save(array $data, string $change, string $revision): void {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory(self::NAME)->get_lock('edit', 5);
        if (!$lock) {
            throw new \RuntimeException('busy');
        }
        try {
            $raw = $DB->get_field('config_plugins', 'value', ['plugin' => self::NAME, 'name' => 'document']);
            if (!hash_equals(sha1($raw ?: ''), $revision)) {
                throw new \RuntimeException('stale');
            }
            $json = json_encode(self::validate($data), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (strlen($json) > 1000000) {
                throw new \InvalidArgumentException('size');
            }
            $tx = $DB->start_delegated_transaction();
            try {
                if (!set_config('document', $json, self::NAME)) {
                    throw new \RuntimeException('save');
                }
                event\menu_updated::create(['context' => \context_system::instance(),
                    'other' => ['change' => $change]])->trigger();
                $tx->allow_commit();
            } catch (\Throwable $e) {
                $tx->rollback($e);
            }
            \cache::make(self::NAME, 'menu')->purge();
        } finally {
            $lock->release();
        }
    }
}
