<?php
use local_quickaccess\menu;
use local_quickaccess\updater;

if (PHP_SAPI !== 'cli') {
    exit;
}
define('MOODLE_INTERNAL', true);
require __DIR__ . '/../classes/menu.php';
require __DIR__ . '/../classes/updater.php';
require __DIR__ . '/../classes/sidebar.php';
$CFG = (object)['wwwroot' => 'https://school.example/moodle'];
$USER = (object)['id' => 2];
const CONTEXT_SYSTEM = 10, CONTEXT_COURSECAT = 40, CONTEXT_COURSE = 50;
const ENROL_INSTANCE_ENABLED = 0, ENROL_USER_ACTIVE = 0;
$DB = new class {
    public function sql_substr(...$args) {
        return 'prefix';
    }
    public function sql_concat(...$args) {
        return 'component';
    }
    public function get_fieldset_sql($sql, $params) {
        check($params['userid'] === 2);
        if (!in_array($GLOBALS['level'] ?? 10, [$params['system'], $params['category'], $params['course']])) {
            return [];
        }
        return $GLOBALS['actor'] === 'student' ? ['student'] : ['second', 'staff'];
    }
    public function get_records($table) {
        return [(object)['shortname' => 'staff', 'archetype' => 'teacher']];
    }
};
class context_system {
    public static function instance() {
        return new self();
    }
}
function role_get_name($role) {
    return $role->shortname;
}
function get_string($id, $component) {
    return $id;
}
function isloggedin() {
    return true;
}
function isguestuser() {
    return $GLOBALS['actor'] === 'guest';
}
function is_siteadmin() {
    return $GLOBALS['actor'] === 'admin';
}
function has_capability($cap, $context) {
    return is_siteadmin();
}
function check($ok) {
    if (!$ok) {
        throw new Exception('Assertion failed');
    }
}
function rejects($test) {
    try {
        $test();
    } catch (InvalidArgumentException | RuntimeException $e) {
        return;
    }
    throw new Exception('Unexpected acceptance');
}
foreach (['javascript:alert(1)', 'data:,x', '//evil.com', '/%2fevil.com', '/\evil.com', '/?sess%6bey=x',
        '/?access_token=a', '/?password=p', '/course/view.php', '/mod/quiz/view.php?id=0', '/admin/settings.php',
        'https://x:y@example.com', 'http://example.com', '/%00', '/%252Fexample.com'] as $url) {
    rejects(fn() => menu::url($url));
}
check(menu::url($CFG->wwwroot . '/course/view.php?id=2') === '/course/view.php?id=2');
check(menu::url('https://example.com') === 'https://example.com');
$row = ['id' => 'a123456789abcdef', 'title' => 'Test', 'kind' => 'internal', 'url' => '/my/',
    'active' => 1, 'desktop' => 1, 'phone' => 1, 'parent' => '', 'roles' => ['staff'],
    'color' => '', 'icon' => 'bolt', 'open' => 0, 'hint' => ''];
$data = menu::validate(['format' => 1, 'items' => [$row], 'options' => menu::OPTIONS]);
check(menu::merge($data, $data) === $data);
foreach (['admin' => 0, 'teacher' => 1, 'student' => 0, 'guest' => 0] as $actor => $count) {
    check(count(local_quickaccess\sidebar::visible($data)) === $count);
}
$actor = 'teacher';
foreach ([10, 40, 50, 70] as $level) {
    check(count(local_quickaccess\sidebar::visible($data)) === (int)($level !== 70));
}
unset($level);
$data['items'][0]['roles'] = [];
check(!local_quickaccess\sidebar::visible($data));
foreach (['parent' => 'missing', 'icon' => '"><script>', 'color' => 'url(x)', 'roles' => ['missing']] as $key => $bad) {
    $copy = $data;
    $copy['items'][0][$key] = $bad;
    rejects(fn() => menu::validate($copy));
}
$deep = $data;
$deep['items'] = [];
$parent = '';
for ($n = 1; $n <= 1200; $n++) {
    $group = array_replace($row, ['id' => sprintf('%016x', $n), 'kind' => 'category', 'url' => '',
        'parent' => $parent, 'inherit' => (int)($n > 1), 'roles' => $n === 1 ? ['staff'] : []]);
    $deep['items'][] = $group;
    $parent = $group['id'];
}
$deep['items'][] = array_replace($row, ['parent' => $parent, 'inherit' => 1, 'roles' => []]);
$deep['items'] = array_reverse($deep['items']);
menu::validate($deep);
check(count(local_quickaccess\sidebar::visible($deep)) === 1201);
check(count(menu::merge(['items' => []], $deep)['items']) === 1201);
$deep['items'][600]['inherit'] = 0;
check(!local_quickaccess\sidebar::visible($deep));
$deep['items'][1200]['parent'] = $parent;
rejects(fn() => menu::validate($deep));
// A link can own another link and a folder. Explicit grants outrank inherited restrictions.
$root = array_replace($row, ['roles' => [], 'url' => '/private/']);
$child = array_replace($row, ['id' => 'bacdef1234567890', 'parent' => $root['id'], 'inherit' => 1]);
$folder = array_replace($child, ['id' => 'cccccccccccccccc', 'parent' => $child['id'], 'kind' => 'category', 'url' => '']);
$leaf = array_replace($child, ['id' => 'dddddddddddddddd', 'parent' => $folder['id'], 'url' => '/public/']);
$tree = menu::validate(array_replace($data, ['items' => [$leaf, $folder, $child, $root]]));
check(!local_quickaccess\sidebar::visible($tree));
$tree['items'][2]['inherit'] = 0;
$view = local_quickaccess\sidebar::visible($tree);
check(count($view) === 4 && $view[0]['parent'] === '' && $view[1]['parent'] === $root['id']);
check($view[0]['kind'] === 'category' && !isset($view[0]['url']) && !isset($view[0]['href']));
check(!str_contains(json_encode($view), 'private'));
// Revealing a path must not turn it into an inheritance grant.
$limited = $tree;
$limited['items'][3]['hint'] = 'private hint';
$limited['items'][] = array_replace($child, ['id' => 'eeeeeeeeeeeeeeee', 'title' => 'hidden sibling']);
$config = local_quickaccess\sidebar::config($limited, true, false);
check(!$config['edit'] && !isset($config['roles']) && count($config['boxes'][0]['items']) === 4);
check(!preg_match('/private|hidden sibling|staff/', json_encode($config)));
$limited['items'][2]['inherit'] = 1;
check(!local_quickaccess\sidebar::boxes($limited));
$merged = menu::validate(menu::merge(array_replace($data, ['items' => []]), $tree));
check(local_quickaccess\sidebar::visible($merged) === $view);
$tree['items'][3]['active'] = 0;
check(!local_quickaccess\sidebar::visible($tree));
$tree['items'][3]['parent'] = $leaf['id'];
rejects(fn() => menu::validate($tree));
$second = 'box1234567890abcdef';
$boxes = $data;
$boxes['boxes'][0]['roles'] = [];
$boxes['boxes'][] = ['id' => $second, 'title' => 'Reports', 'icon' => 'star', 'roles' => ['staff']];
$boxes['items'] = [$row, array_replace($row, [
    'id' => 'cccccccccccccccc', 'parent' => $second, 'url' => '/reports/', 'inherit' => 1, 'roles' => [],
])];
$boxes = menu::validate($boxes);
$actor = 'admin';
check(!local_quickaccess\sidebar::boxes($boxes));
check(count(local_quickaccess\sidebar::boxes($boxes, true)) === 2);
$optin = $boxes;
$optin['boxes'][1]['showadmin'] = 1;
$optin['items'][1]['inherit'] = 0;
$optin['items'][1]['roles'] = [];
$optin = menu::validate($optin);
$shown = local_quickaccess\sidebar::boxes($optin);
check(count($shown) === 1 && $shown[0]['id'] === $second && !isset($shown[0]['showadmin']));
$optin['items'][1]['active'] = 0;
check(!local_quickaccess\sidebar::boxes($optin));
$optin['items'][1]['active'] = 1;
$actor = 'teacher';
check(count(local_quickaccess\sidebar::boxes($optin)) === 1);
$optin['boxes'][1]['showadmin'] = 'false';
rejects(fn() => menu::validate($optin));
$filtered = local_quickaccess\sidebar::boxes($boxes);
check(count($filtered) === 2 && $filtered[1]['title'] === 'Reports');
check($filtered[0]['items'][0]['parent'] === '' && !isset($filtered[0]['roles']));
check($filtered[0]['items'][0]['id'] === $row['id']);
check(menu::validate(menu::merge($data, $boxes))['items'][1]['parent'] === $second);
$boxes['boxes'][1]['roles'] = [];
check(count(local_quickaccess\sidebar::boxes($boxes)) === 1);
$boxes['items'][0]['inherit'] = 1;
check(!local_quickaccess\sidebar::boxes($boxes));
$boxes['items'][1]['parent'] = 'box4444444444444444';
rejects(fn() => menu::validate($boxes));
$library = file_get_contents(__DIR__ . '/../pix/library.svg');
preg_match_all('/<symbol id="qa-([a-z0-9-]+)"/', $library, $symbols);
check($symbols[1] === explode(' ', menu::ICONS));
check(count(array_unique($symbols[1])) === 546);
check(substr_count($library, 'stroke-width="1.75"') === 546);
check(substr_count($library, 'fill="none" stroke="currentColor"') === 546);
if (isset($argv[1])) {
    $file = $argv[1];
    $zip = new ZipArchive();
    check($zip->open($file) === true);
    foreach (['version.php', 'lang/en/local_quickaccess.php', 'lang/fa/local_quickaccess.php',
            'amd/build/menu.min.js', 'amd/build/admin.min.js', 'amd/build/ui.min.js',
            'pix/library.svg', 'ICON-LICENSES.txt', 'db/hooks.php'] as $required) {
        check($zip->locateName('quickaccess/' . $required) !== false);
    }
    $zip->close();
    $asset = ['hash' => hash_file('sha256', $file), 'version' => '0.4.3-beta'];
    updater::verify($file, $asset, 0);
    rejects(fn() => updater::verify($file, $asset, 2026123003));
    $asset['hash'] = str_repeat('0', 64);
    rejects(fn() => updater::verify($file, $asset, 0));
}
echo "Checks passed\n";
