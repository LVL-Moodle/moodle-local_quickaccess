<?php
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig || has_capability('local/quickaccess:manage', context_system::instance())) {
    $ADMIN->add('localplugins', new admin_externalpage('local_quickaccess',
        get_string('pluginname', 'local_quickaccess'), new moodle_url('/local/quickaccess/index.php'),
        'local/quickaccess:manage'));
}
