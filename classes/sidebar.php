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
        $parents = $children = [];
        foreach ($data['items'] as $row) {
            if (!$row['active'] || (!$admin && !array_intersect($roles, $row['roles']))) {
                continue;
            }
            if ($row['kind'] === 'category') {
                $parents[$row['id']] = $row;
            } else if ($row['phone'] || $row['desktop']) {
                $row['href'] = str_starts_with($row['url'], '/') ? $CFG->wwwroot . $row['url'] : $row['url'];
                $children[$row['parent']][] = $row;
            }
        }
        $items = $children[''] ?? [];
        foreach ($parents as $id => $row) {
            if (!empty($children[$id])) {
                if ($data['options']['groups']) {
                    $items[] = $row + ['children' => $children[$id]];
                } else {
                    array_push($items, ...$children[$id]);
                }
            }
        }
        return $items;
    }

    public static function render(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $USER, $OUTPUT, $CFG;
        if (during_initial_install() || !menu::allowed('view') || in_array($PAGE->pagelayout, ['popup', 'embedded', 'maintenance'])) {
            return;
        }
        $data = menu::read();
        $o = $data['options'];
        $items = self::visible($data);
        $manage = $o['management'] && menu::allowed('manage');
        if (!$o['enabled'] || (!$items && !$manage)) {
            return;
        }
        $o['heading'] = $o['heading'] ?: get_string('quick', menu::NAME);
        $o['manageurl'] = $manage ? $CFG->wwwroot . '/local/quickaccess/index.php' : '';
        $o['items'] = $items;
        $hook->add_html($OUTPUT->render_from_template('local_quickaccess/menu', $o));
        $PAGE->requires->js_call_amd('local_quickaccess/menu', 'init',
            [$o['below'], $o['remember'] ? 'qa:' . $CFG->wwwroot . ':' . $USER->id : '']);
    }
}
