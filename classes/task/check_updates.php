<?php
namespace local_quickaccess\task;
defined('MOODLE_INTERNAL') || die();

class check_updates extends \core\task\scheduled_task {
    public function get_name() {
        return get_string('update29', 'local_quickaccess');
    }

    public function execute() {
        $enabled = \local_quickaccess\menu::read()['options']['autocheck'];
        if ($enabled === false || (int)$enabled === 1) {
            \local_quickaccess\updater::check();
        }
    }
}
