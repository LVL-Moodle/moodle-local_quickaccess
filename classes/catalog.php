<?php
namespace local_quickaccess;
defined('MOODLE_INTERNAL') || die();

final class catalog {
    public static function pages(): array {
        global $CFG;
        $pages = [];
        $walk = static function($node) use (&$walk, &$pages, $CFG) {
            if ($node instanceof \admin_category) {
                foreach ($node->get_children() as $child) {
                    $walk($child);
                }
                return;
            }
            if (!$node->check_access() || $node->is_hidden()) {
                return;
            }
            if ($node instanceof \admin_externalpage) {
                $url = (new \moodle_url($node->url))->out(false);
            } else if ($node instanceof \admin_settingpage) {
                $url = '/' . $CFG->admin . '/settings.php?section=' . rawurlencode($node->name);
            } else {
                return;
            }
            try {
                $url = menu::url($url);
                if (str_starts_with($url, '/')) {
                    $pages[$url] = strip_tags($node->visiblename);
                }
            } catch (\InvalidArgumentException $e) {
                // Exclude parameter-dependent and sensitive links.
            }
        };
        $walk(admin_get_root());
        foreach (\core_component::get_plugin_list('local') as $name => $dir) {
            if (is_file($dir . '/index.php')) {
                $path = '/local/' . $name . '/index.php';
                $pages[$path] ??= get_string('pluginname', 'local_' . $name);
            }
        }
        asort($pages);
        return $pages;
    }
}
