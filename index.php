<?php
use local_quickaccess\menu;
use local_quickaccess\catalog;
use local_quickaccess\form\editor;

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_login();
$context = context_system::instance();
require_capability('local/quickaccess:manage', $context);
$tabs = [
    'shortcuts' => 'manageshortcuts', 'categories' => 'managecategories', 'general' => 'manage',
    'access' => 'manage', 'appearance' => 'manage', 'backup' => 'importexport',
    'updates' => 'manageupdates', 'history' => 'manage',
];
$tabs = array_filter($tabs, [menu::class, 'allowed']);
if (!is_siteadmin()) {
    unset($tabs['updates']);
}
$tab = optional_param('tab', array_key_first($tabs), PARAM_ALPHA);
if (!isset($tabs[$tab])) {
    throw new moodle_exception('nopermissions', 'error', '', $tab);
}
$base = new moodle_url('/local/quickaccess/index.php', ['tab' => $tab]);
admin_externalpage_setup('local_quickaccess', '', [], $base);
$t = static fn($name) => get_string($name, menu::NAME);
$data = menu::read();
$revision = sha1(get_config(menu::NAME, 'document') ?: '');
$rows = array_column($data['items'], null, 'id');
$parents = [];
foreach ($data['boxes'] as $box) {
    $parents[$box['id']] = '▣ ' . ($box['title'] ?: $t('quick'));
}
$roles = menu::roles();
$iscat = $tab === 'categories';
$list = $iscat || $tab === 'shortcuts';
$subset = [];
foreach ($rows as $id => $item) {
    $parents[$id] = $item['title'];
    if (($item['kind'] === 'category') === $iscat) {
        $subset[$id] = $item;
    }
}
$edit = optional_param('edit', '', PARAM_ALPHANUM);
$action = optional_param('operation', '', PARAM_ALPHA);
$form = null;
$error = '';
$preview = null;
$ajax = $action === 'order';
$hidden = html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]) .
    html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'revision', 'value' => $revision]);
if (data_submitted()) {
    require_sesskey();
}
try {
    if (data_submitted() && $action !== '') {
        $rev = required_param('revision', PARAM_ALPHANUM);
        $change = $tab . ' / ' . $action;
        if ($tab === 'general' && $action === 'purge') {
            cache::make(menu::NAME, 'menu')->purge();
            redirect($base);
        } else if ($tab === 'backup' && $action === 'export') {
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="quickaccess.json"');
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        } else if ($tab === 'backup' && in_array($action, ['preview', 'merge', 'replace'])) {
            $source = $action === 'preview' ? ($_FILES['document']['tmp_name'] ?? '') : '';
            if ($action === 'preview' && (!is_uploaded_file($source) || filesize($source) > 8000000)) {
                throw new InvalidArgumentException();
            }
            $raw = $action === 'preview' ? file_get_contents($source) : base64_decode(required_param('payload', PARAM_RAW), true);
            $import = menu::validate(json_decode($raw, true, 32, JSON_THROW_ON_ERROR));
            if ($action === 'preview') {
                $preview = $import;
            } else if ($action === 'merge') {
                $data = menu::merge($data, $import);
            } else if (optional_param('confirm', 0, PARAM_BOOL)) {
                $data = $import;
            } else {
                throw new InvalidArgumentException();
            }
        } else if ($list && in_array($action, ['order', 'delete', 'clone', 'active', 'inactive', 'move'])) {
            $ids = required_param_array('ids', PARAM_ALPHANUM);
            if (!$ids || array_diff($ids, array_keys($subset)) || count($ids) !== count(array_unique($ids))) {
                throw new InvalidArgumentException();
            }
            if ($ajax) {
                if (count($ids) !== count($subset)) {
                    throw new InvalidArgumentException();
                }
                $i = 0;
                foreach ($data['items'] as $index => $row) {
                    if (isset($subset[$row['id']])) {
                        $data['items'][$index] = $subset[$ids[$i++]];
                    }
                }
            } else {
                foreach ($ids as $id) {
                    $change .= ' / ' . $rows[$id]['title'];
                    if ($action === 'delete') {
                        if (!optional_param('confirmed', 0, PARAM_BOOL)) {
                            throw new InvalidArgumentException();
                        }
                        unset($rows[$id]);
                    } else if ($action === 'clone') {
                        $copy = $rows[$id];
                        $copy['id'] = bin2hex(random_bytes(8));
                        $copy['active'] = 0;
                        $copy['title'] .= ' (2)';
                        $rows[$copy['id']] = $copy;
                    } else if ($action === 'move') {
                        $rows[$id]['parent'] = required_param('destination', PARAM_ALPHANUM);

                    } else {
                        $rows[$id]['active'] = (int)($action === 'active');
                    }
                }
                $data['items'] = array_values($rows);
            }
        } else {
            throw new InvalidArgumentException();
        }
        if ($preview === null) {
            menu::save($data, $change, $rev);
            if ($ajax) {
                header('Content-Type: application/json');
                echo json_encode(['revision' => sha1(get_config(menu::NAME, 'document')),
                    'items' => \local_quickaccess\sidebar::editable() ? \local_quickaccess\sidebar::boxes($data, true) : [],
                    'visible' => \local_quickaccess\sidebar::boxes($data)]);
                exit;
            }
            redirect($base);
        }
    } else if (($list && $edit) || in_array($tab, ['general', 'appearance'])) {
        $formurl = new moodle_url($base);
        if ($list) {
            if ($edit !== 'new' && !isset($subset[$edit])) {
                throw new InvalidArgumentException();
            }
            $formurl->param('edit', $edit);
            $row = $subset[$edit] ?? [
                'id' => bin2hex(random_bytes(8)), 'title' => '', 'hint' => '', 'kind' => $iscat ? 'category' : 'internal',
                'url' => '', 'icon' => $iscat ? 'folder' : 'link', 'color' => '', 'parent' => '', 'roles' => [],
                'open' => 0, 'active' => 1, 'phone' => 1, 'desktop' => 1,
            ];
            $fields = $row;
            unset($fields['id']);
            if ($iscat) {
                unset($fields['kind'], $fields['url'], $fields['phone'], $fields['desktop'], $fields['hint']);
            }
            $fields['inherit'] = $row['inherit'] ?? (int)($edit === 'new');
            $excluded = [$edit => true];
            foreach (menu::ordered($data['items'], $data['boxes']) as $candidate) {
                if (isset($excluded[$candidate['parent']])) {
                    $excluded[$candidate['id']] = true;
                }
            }
            $parents = array_diff_key($parents, $excluded);
            $fields['position'] = $edit === 'new' ? count($subset) + 1 : array_search($edit, array_keys($subset)) + 1;
        } else {
            $appearance = array_flip(['heading', 'symbol', 'showtitle', 'showicons', 'size', 'compact', 'gap']);
            $fields = $tab === 'appearance' ? array_intersect_key($data['options'], $appearance)
                : array_diff_key($data['options'], $appearance);
        }
        $form = new editor($formurl, [$fields, $parents, $roles, $revision]);
        if ($form->is_cancelled()) {
            redirect($base);
        }
        if ($input = $form->get_data()) {
            $values = [];
            foreach ($fields as $key => $default) {
                $values[$key] = is_array($default) ? array_values((array)($input->$key ?? [])) :
                    (is_int($default) ? (int)($input->$key ?? 0) : (string)$input->$key);
            }
            $change = $tab;
            if ($list) {
                $pos = max(0, $values['position'] - 1);
                unset($values['position']);
                $row = $values + $row;

                if ($row['inherit']) {
                    $row['roles'] = [];
                }
                unset($subset[$edit]);
                $ordered = array_values($subset);
                array_splice($ordered, $pos, 0, [$row]);
                $cursor = 0;
                foreach ($data['items'] as $slot => $existing) {
                    if (($existing['kind'] === 'category') === $iscat) {
                        $data['items'][$slot] = $ordered[$cursor++];
                    }
                }
                if (isset($ordered[$cursor])) {
                    $data['items'][] = $ordered[$cursor];
                }
                $change .= ($edit === 'new' ? ' / create / ' : ' / edit / ') . $row['title'] . ' / ' . implode(',', $row['roles']);
            } else {
                $data['options'] = $values + $data['options'];
                $data['boxes'][0]['title'] = $data['options']['heading'];
                $data['boxes'][0]['icon'] = $data['options']['symbol'];
            }
            menu::save($data, $change, $input->revision);
            redirect($base);
        }
    }
} catch (InvalidArgumentException | JsonException | RuntimeException | TypeError $e) {
    if ($ajax) {
        http_response_code(409);
        exit;
    }
    $error = $t('invalid');
}

$PAGE->requires->js_call_amd('local_quickaccess/admin', 'init', [$t('remove'), $t('invalid'), $t('resetcolor')]);
echo $OUTPUT->header();
echo $OUTPUT->heading($t('pluginname'));
if (isset($tabs['updates'])) {
    $latest = json_decode(get_config(menu::NAME, 'latest') ?: '{}', true);
    if (!empty($latest['version']) && version_compare($latest['version'],
            core_plugin_manager::instance()->get_plugin_info(menu::NAME)->release, '>')) {
        echo $OUTPUT->notification(html_writer::link(new moodle_url('/local/quickaccess/updates.php'),
            $t('update12') . ' ' . s($latest['version'])), 'info');
    }
}
echo '<div id="lqa-admin">';
$links = [];
foreach ($tabs as $key => $cap) {
    $url = $key === 'updates' ? new moodle_url('/local/quickaccess/updates.php') :
        new moodle_url('/local/quickaccess/index.php', ['tab' => $key]);
    $links[] = new tabobject($key, $url, $t($key));
}
echo $OUTPUT->tabtree($links, $tab);
if ($error) {
    echo $OUTPUT->notification($error);
}
$start = '<form method="post" enctype="multipart/form-data" action="' . $base->out() . '">' . $hidden;
$button = static fn($op, $label) => html_writer::tag('button', $label, [
    'disabled' => $op === 'delete' ? 'disabled' : null,
    'type' => 'submit', 'name' => 'operation', 'value' => $op, 'class' => 'btn btn-outline-primary m-1']);
if ($form) {
    if ($tab === 'shortcuts') {
        echo '<label for="lqa-catalog">' . $t('catalog') . '</label><input class="form-control mb-3" list="lqa-pages" id="lqa-catalog"><datalist id="lqa-pages">';
        foreach (catalog::pages() as $path => $name) {
            echo html_writer::tag('option', '', ['value' => $name . ' · ' . $path, 'data-url' => $path, 'data-name' => $name]);
        }
        echo '</datalist>';
    }
    if ($list) {
        echo html_writer::div($t('policy'), 'alert alert-info');
    }
    echo '<dialog><input type="search" class="form-control" aria-label="' . get_string('search') . '"><div></div><button type="button" class="btn btn-secondary">' . get_string('closebuttontitle') . '</button></dialog>';
    echo '<div class="card card-body mb-3"><strong>' . $t('preview') . '</strong><span id="lqa-preview"></span></div>';
    $form->display();
    if ($tab === 'general') {
        echo $start . $button('purge', $t('purge')) . '</form>';
    }
} else if ($list) {
    if (\local_quickaccess\sidebar::editable()) {
        $config = \local_quickaccess\sidebar::config($data, true, true);
        echo '<section id="lqa-panel" class="card card-body mb-3"><h4 class="lqa-heading">' .
            s($config['boxes'][0]['title']) . '</h4>' . html_writer::div('', 'lqa-tree',
                ['data-config' => json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]) . '</section>';
        $PAGE->requires->js_call_amd('local_quickaccess/menu', 'init', [true]);
    }
    echo '<div id="lqa-table-wrap">';
    require(__DIR__ . '/table.php');
    echo '</div>';
} else if ($tab === 'backup') {
    echo $start . $button('export', $t('export')) . '</form>';
    echo $start . '<input type="file" name="document" required accept=".json">' . $button('preview', $t('preview')) . '</form>';
    if ($preview) {
        echo $OUTPUT->heading($t('preview'), 3);
        echo count($rows) . ' → ' . count($preview['items']) . ' / ' . $t('merge') . ' → ' . count(menu::merge($data, $preview)['items']);
        echo '<pre>' . s(json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>';
        echo $start . '<input type="hidden" name="payload" value="' . base64_encode(json_encode($preview, JSON_UNESCAPED_UNICODE)) . '">';
        echo $button('merge', $t('merge')) . '<label><input type="checkbox" name="confirm" value="1"> ' . $t('confirm') . '</label>';
        echo $button('replace', $t('replace')) . '</form>';
    }
} else if ($tab === 'access') {
    echo html_writer::div($t('policy'), 'alert alert-info');
    echo html_writer::link(new moodle_url('/admin/roles/manage.php'), get_string('defineroles', 'role'), ['class' => 'btn btn-primary']);
    echo html_writer::link(new moodle_url('/admin/roles/assign.php', ['contextid' => $context->id]), get_string('assignroles', 'role'), ['class' => 'btn btn-secondary']);
} else if ($tab === 'history') {
    $table = new html_table();
    $table->head = [get_string('time'), get_string('user'), $t('history')];
    if ($DB->get_manager()->table_exists('logstore_standard_log')) {
        $where = 'component = :plugin';
        $params = ['plugin' => menu::NAME];
        if (has_capability('moodle/role:manage', $context)) {
            $where .= ' OR eventname = :roleevent';
            $params['roleevent'] = '\core\event\role_capabilities_updated';
        }
        $logs = $DB->get_records_select('logstore_standard_log', $where, $params, 'id DESC', '*', 0, 150);
        $fmt = new IntlDateFormatter('fa_IR@calendar=persian', 0, 0, 'Asia/Tehran', IntlDateFormatter::TRADITIONAL, 'yyyy/MM/dd HH:mm');
        foreach ($logs as $log) {
            $other = [];
            if ($log->component === menu::NAME && $log->other) {
                $other = json_decode($log->other, true) ?? unserialize($log->other, ['allowed_classes' => false]);
            }
            $table->data[] = [$fmt->format($log->timecreated), html_writer::link(new moodle_url('/user/profile.php',
                ['id' => $log->userid]), '#' . $log->userid), s($other['change'] ??
                    get_string('eventrolecapabilitiesupdated', 'role') . ' #' . $log->objectid)];
        }
    }
    echo html_writer::table($table);
}
echo '</div>';
echo $OUTPUT->footer();
