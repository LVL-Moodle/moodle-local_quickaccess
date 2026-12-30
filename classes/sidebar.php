<?php
namespace local_quickaccess;
defined('MOODLE_INTERNAL') || die();

final class sidebar {
    // Calculate permissions downwards, then prune unused paths upwards.
    public static function boxes(array $data, bool $editing = false): array {
        global $USER, $CFG;
        if (!isloggedin() || isguestuser()) {
            return [];
        }
        $editing = $editing && self::editable();
        if (!$editing && !$data['options']['enabled']) {
            return [];
        }
        $data = menu::upgrade($data);
        $admin = is_siteadmin();
        // Sidebar visibility is site-wide. Only these three assignment contexts qualify.
        global $DB;
        $prefix = $DB->sql_substr('ra.component', 1, 6);
        $component = $DB->sql_concat("'enrol_'", 'e.enrol');
        $now = time();
        $roles = $DB->get_fieldset_sql("SELECT DISTINCT r.shortname
              FROM {role_assignments} ra
              JOIN {context} ctx ON ctx.id = ra.contextid
              JOIN {role} r ON r.id = ra.roleid
             WHERE ra.userid = :userid
               AND ctx.contextlevel IN (:system, :category, :course)
               AND (ctx.contextlevel <> :courselevel OR
                    (($prefix <> 'enrol_' OR ra.component IS NULL) AND NOT EXISTS (
                        SELECT 1 FROM {enrol} en
                          JOIN {user_enrolments} u ON u.enrolid = en.id
                         WHERE en.courseid = ctx.instanceid AND u.userid = ra.userid
                    )) OR EXISTS (
                    SELECT 1 FROM {enrol} e
                      JOIN {user_enrolments} ue ON ue.enrolid = e.id
                     WHERE e.courseid = ctx.instanceid AND ue.userid = ra.userid
                       AND ($prefix <> 'enrol_' OR ra.component IS NULL OR (e.id = ra.itemid AND ra.component = $component))
                       AND e.status = :enabled AND ue.status = :active
                       AND ue.timestart <= :started AND (ue.timeend = 0 OR ue.timeend > :now)
               ))", [
            'userid' => $USER->id, 'system' => CONTEXT_SYSTEM, 'category' => CONTEXT_COURSECAT,
            'courselevel' => CONTEXT_COURSE, 'course' => CONTEXT_COURSE, 'enabled' => ENROL_INSTANCE_ENABLED, 'active' => ENROL_USER_ACTIVE,
            'started' => $now, 'now' => $now,
        ]);
        if (!$editing && !$admin && !$roles) {
            return [];
        }
        $roles = array_intersect($roles, array_keys(menu::roles()));
        if (!$editing && !$admin && !$roles) {
            return [];
        }
        $matches = static fn(array $selected): bool => $admin || (bool)array_intersect($roles, $selected);
        $boxes = $owner = $allowed = $used = $active = [];
        foreach ($data['boxes'] as $box) {
            // Site admins opt in per box, independently of any other roles they hold.
            if (!$editing && $admin && empty($box['showadmin'])) {
                continue;
            }
            $id = $box['id'];
            $allowed[$id] = $matches($box['roles']);
            if (!$editing) {
                unset($box['roles'], $box['showadmin']);
            }
            $box['title'] = $box['title'] ?: get_string('quick', menu::NAME);
            $boxes[$id] = $box + ['items' => []];
            $owner[$id] = $id;
            $active[$id] = true;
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
            if (!$active[$id]) {
                continue;
            }
            if (!$allowed[$id] || $row['kind'] === 'category' || (!$row['phone'] && !$row['desktop'])) {
                if (!$data['options']['groups']) {
                    continue;
                }
                // A path is not a grant. Never include an inaccessible URL, hint or role list.
                $row = [
                    'id' => $row['id'], 'kind' => 'category', 'title' => $row['title'],
                    'icon' => $row['icon'], 'color' => $row['color'], 'hint' => '',
                    'open' => $row['kind'] === 'category' ? $row['open'] : 0,
                ];
            } else {
                $used[$id] = true;
                $row['href'] = str_starts_with($row['url'], '/') ? $CFG->wwwroot . $row['url'] : $row['url'];
            }
            $row['parent'] = $data['options']['groups'] && $parent !== $key ? $parent : '';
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
            menu::allowed('manageshortcuts');
    }

    public static function config(array $data, bool $edit, bool $panel): array {
        global $CFG, $USER;
        $edit = $edit && self::editable();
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
            foreach (explode(' ', 'quick heading roles inherit title parent category shortcuts url icon color open active phone desktop expanded invalid hint addbranch addlink additem optionalurl root drag policy access adminonly addbox boxsettings boxpolicy showadmin') as $name) {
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
        if (during_initial_install() || !isloggedin() || isguestuser() ||
                in_array($PAGE->pagelayout, ['popup', 'embedded', 'maintenance'])) {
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
