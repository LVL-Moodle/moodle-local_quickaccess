<?php
namespace local_quickaccess;
defined('MOODLE_INTERNAL') || die();

final class sidebar {
    public static function visible(array $data): array {
        global $USER, $CFG;
        if (!menu::allowed('view') || !$data['options']['enabled']) {
            return [];
        }
        $admin = is_siteadmin();
        $roles = $admin ? [] : array_column(get_user_roles(\context_system::instance(), $USER->id, false), 'shortname');
        $allowed = $used = $visible = $nearest = $active = [];
        foreach (menu::ordered($data['items']) as $id => $row) {
            $parent = $row['parent'];
            // A disabled ancestor hides the subtree. An explicit role list starts a new access rule.
            $active[$id] = $row['active'] && ($parent === '' || $active[$parent]);
            $allowed[$id] = $admin || ($parent !== '' && !empty($row['inherit'])
                ? $allowed[$parent] : (bool)array_intersect($roles, $row['roles']));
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
            // Promote a permitted descendant without sending restricted ancestor metadata.
            $row['parent'] = $data['options']['groups'] ? $nearest[$id] : '';
            $nearest[$id] = $row['id'];
            unset($row['roles'], $row['inherit']);
            $visible[$id] = $row;
        }
        foreach (array_reverse($visible, true) as $id => $row) {
            if (isset($used[$id])) {
                $used[$row['parent']] = true;
            } else {
                unset($visible[$id]);
            }
        }
        return array_values($visible);
    }

    public static function editable(): bool {
        return menu::allowed('manage') && menu::allowed('managecategories') &&
            menu::allowed('manageshortcuts') && menu::allowed('view');
    }

    public static function config(array $data, bool $edit, bool $panel): array {
        global $CFG, $USER;
        $o = $data['options'];
        $config = [
            'items' => $edit ? $data['items'] : self::visible($data),
            'heading' => $o['heading'] ?: get_string('quick', menu::NAME),
            'key' => $o['remember'] ? 'qa:' . $CFG->wwwroot . ':' . $USER->id : '',
            'below' => $o['below'], 'panel' => $panel, 'edit' => $edit,
        ];
        if ($edit) {
            $config['revision'] = sha1(get_config(menu::NAME, 'document') ?: '');
            $config['roles'] = menu::roles();
            $config['icons'] = explode(' ', menu::ICONS);
            foreach (explode(' ', 'quick heading roles inherit title parent category shortcuts url icon color open active phone desktop expanded invalid hint addbranch addlink additem optionalurl root drag policy access adminonly') as $name) {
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
        if (!$o['enabled'] || (!$config['items'] && !$manage && !$edit)) {
            return;
        }
        $o['heading'] = $o['heading'] ?: get_string('quick', menu::NAME);
        $o['manageurl'] = $manage ? $CFG->wwwroot . '/local/quickaccess/index.php' : '';
        if ($edit) {
            $o['showtitle'] = $o['mobile'] = $o['expanded'] = 1;
        }
        $o['treeconfig'] = json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $hook->add_html($OUTPUT->render_from_template('local_quickaccess/menu', $o));
        $PAGE->requires->js_call_amd('local_quickaccess/menu', 'init', [false]);
    }
}
