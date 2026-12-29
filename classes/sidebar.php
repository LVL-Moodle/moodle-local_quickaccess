<?php
namespace local_quickaccess;
defined('MOODLE_INTERNAL') || die();

final class sidebar {
    // Partition on the server. A box is a hard boundary, even for explicit descendant grants.
    public static function boxes(array $data, bool $editing = false): array {
        global $USER, $CFG;
        $data = menu::upgrade($data);
        if (!menu::allowed('view') || (!$editing && !$data['options']['enabled'])) {
            return [];
        }
        $editing = $editing && self::editable();
        $admin = is_siteadmin();
        $roles = array_column(get_user_roles(\context_system::instance(), $USER->id, false), 'shortname');
        $roles = array_intersect($roles, array_keys(menu::roles()));
        $matches = static fn(array $selected): bool => $selected
            ? (bool)array_intersect($roles, $selected) : $admin;
        $boxes = $owner = $allowed = $used = $nearest = $active = [];
        foreach ($data['boxes'] as $box) {
            $id = $box['id'];
            if (!$editing && !$matches($box['roles'])) {
                continue;
            }
            if (!$editing) {
                unset($box['roles']);
            }
            $box['title'] = $box['title'] ?: get_string('quick', menu::NAME);
            $boxes[$id] = $box + ['items' => []];
            $owner[$id] = $id;
            $allowed[$id] = $active[$id] = true;
        }
        foreach (menu::ordered($data['items'], $data['boxes']) as $id => $row) {
            $parent = $row['parent'];
            if (!isset($owner[$parent])) {
                continue;
            }
            $key = $owner[$id] = $owner[$parent];
            if ($editing) {
                if ($parent === $key) {
                    $row['parent'] = '';
                }
                $boxes[$key]['items'][] = $row;
                continue;
            }
            $active[$id] = $row['active'] && $active[$parent];
            $allowed[$id] = !empty($row['inherit']) ? $allowed[$parent] : $matches($row['roles']);
            $nearest[$id] = $nearest[$parent] ?? '';
            if (!$active[$id] || !$allowed[$id]) {
                continue;
            }
            if ($row['kind'] !== 'category') {
                if (!$row['phone'] && !$row['desktop']) {
                    continue;
                }
                $used[$id] = true;
                $row['href'] = str_starts_with($row['url'], '/') ? $CFG->wwwroot . $row['url'] : $row['url'];
            }
            $row['parent'] = $data['options']['groups'] ? $nearest[$id] : '';
            $nearest[$id] = $row['id'];
            unset($row['roles'], $row['inherit']);
            $boxes[$key]['items'][$id] = $row;
        }
        if (!$editing) {
            foreach ($boxes as $key => $box) {
                foreach (array_reverse($box['items'], true) as $id => $row) {
                    if (isset($used[$id])) {
                        $used[$row['parent']] = true;
                    } else {
                        unset($boxes[$key]['items'][$id]);
                    }
                }
                $boxes[$key]['items'] = array_values($boxes[$key]['items']);
                if (!$boxes[$key]['items']) {
                    unset($boxes[$key]);
                }
            }
        }
        return array_values($boxes);
    }

    public static function visible(array $data): array {
        return array_merge([], ...array_column(self::boxes($data), 'items'));
    }

    public static function editable(): bool {
        return menu::allowed('manage') && menu::allowed('managecategories') &&
            menu::allowed('manageshortcuts') && menu::allowed('view');
    }

    public static function config(array $data, bool $edit, bool $panel): array {
        global $CFG, $USER;
        $o = $data['options'];
        $config = [
            'boxes' => self::boxes($data, $edit),
            'key' => $o['remember'] ? 'qa:' . $CFG->wwwroot . ':' . $USER->id : '',
            'below' => $o['below'], 'panel' => $panel, 'edit' => $edit,
        ];
        if ($edit) {
            $config['revision'] = sha1(get_config(menu::NAME, 'document') ?: '');
            $config['roles'] = menu::roles();
            $config['icons'] = explode(' ', menu::ICONS);
            foreach (explode(' ', 'quick heading roles inherit title parent category shortcuts url icon color open active phone desktop expanded invalid hint addbranch addlink additem optionalurl root drag policy access adminonly addbox boxsettings boxpolicy') as $name) {
                $config['labels'][$name] = get_string($name, menu::NAME);
            }
            foreach (['savechanges', 'cancel', 'delete', 'settings', 'search'] as $name) {
                $config['labels'][$name] = get_string($name);
            }
        }
        return $config;
    }

    public static function render(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $USER, $OUTPUT, $CFG;
        if (during_initial_install() || !menu::allowed('view') || in_array($PAGE->pagelayout, ['popup', 'embedded', 'maintenance'])) {
            return;
        }
        $data = menu::read();
        $o = $data['options'];
        $editing = $PAGE->user_is_editing();
        $edit = $editing && self::editable();
        $config = self::config($data, $edit, false);
        $manage = $editing && $o['management'] && menu::allowed('manage');
        if (!$o['enabled'] || (!$config['boxes'])) {
            return;
        }
        $o['heading'] = $config['boxes'][0]['title'];
        $o['symbol'] = $config['boxes'][0]['icon'];
        $o['manageurl'] = $manage ? $CFG->wwwroot . '/local/quickaccess/index.php' : '';
        if (count($config['boxes']) > 1) {
            $o['showtitle'] = 1;
        }
        if ($edit) {
            $o['showtitle'] = $o['mobile'] = $o['expanded'] = 1;
        }
        $o['treeconfig'] = json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $hook->add_html($OUTPUT->render_from_template('local_quickaccess/menu', $o));
        $PAGE->requires->js_call_amd('local_quickaccess/menu', 'init', [false]);
    }
}
