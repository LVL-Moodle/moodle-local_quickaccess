<?php
namespace local_quickaccess\event;
defined('MOODLE_INTERNAL') || die();

final class menu_updated extends \core\event\base {
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    public static function get_name() {
        return get_string('history', 'local_quickaccess');
    }

    public function get_description() {
        return "User $this->userid changed Quick Access: " . $this->other['change'];
    }
}
