<?php
use local_quickaccess\updater;
require_once('../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_login();
require_capability('local/quickaccess:manageupdates', context_system::instance());
admin_externalpage_setup('local_quickaccess', '', [], new moodle_url('/local/quickaccess/updates.php'));
if (!is_siteadmin()) {
    throw new moodle_exception('nopermissions','error','',get_string('update0', 'local_quickaccess'));
}
$url = new moodle_url('/local/quickaccess/updates.php');
$p = updater::COMPONENT;
$plugin = core_plugin_manager::instance()->get_plugin_info($p);
$error = '';
if (data_submitted()) {
    require_sesskey();
    try {
        if (optional_param('prepare',0,PARAM_BOOL)) {
            $next = updater::prepare(required_param('approved',PARAM_ALPHANUM));
        } else {
            updater::check();
            $next = $url;
        }
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : get_string('update1', 'local_quickaccess');
    }
    if (!$error) {
        redirect($next);
    }
}
$cfg = get_config($p);
$latest = json_decode($cfg->latest ?? '',true);
$new = $latest && version_compare($latest['version'],$plugin->release,'>');
$PAGE->requires->js_call_amd('local_quickaccess/ui', 'theme', ['lqa-updates']);
echo $OUTPUT->header();
echo '<div id="lqa-updates">';
echo $OUTPUT->heading(get_string('update2', 'local_quickaccess'));
if ($error || !empty($cfg->checkfailed)) {
    echo $OUTPUT->notification(s($error ?: get_string('update3', 'local_quickaccess')),'warning');
}
$table = new html_table();
$table->data = [
    [get_string('update4', 'local_quickaccess'),s($plugin->release)],
    [get_string('update5', 'local_quickaccess'),s($latest['version'] ?? get_string('update6', 'local_quickaccess'))],
    [get_string('update7', 'local_quickaccess'),empty($cfg->lastattempt)?'—':(new IntlDateFormatter('fa_IR@calendar=persian',
        0,0,'Asia/Tehran',IntlDateFormatter::TRADITIONAL,'d MMMM yyyy · HH:mm'))->format((int)$cfg->lastattempt)],
    [get_string('update8', 'local_quickaccess'),(\local_quickaccess\menu::read()['options']['autocheck'])?get_string('update9', 'local_quickaccess'):get_string('update10', 'local_quickaccess')],
];
echo html_writer::table($table);
echo $OUTPUT->single_button($url,get_string('update11', 'local_quickaccess'),'post');
if ($latest) {
    echo $OUTPUT->notification($new?get_string('update12', 'local_quickaccess'):get_string('update13', 'local_quickaccess'),$new?'info':'success');
    echo html_writer::tag('h4',get_string('update14', 'local_quickaccess'));
    echo html_writer::div(nl2br(s($latest['notes'])));
    echo html_writer::link('https://github.com/'.updater::REPO.'/releases',get_string('update15', 'local_quickaccess'));
    if ($new && empty($CFG->disableupdateautodeploy)) {
        echo '<p>' . get_string('update16', 'local_quickaccess') . '</p>';
        $action = new moodle_url($url,['prepare'=>1,'approved'=>$latest['hash']]);
        echo $OUTPUT->single_button($action,get_string('update17', 'local_quickaccess'),'post');
    } else if ($new) {
        echo '<p>' . get_string('update18', 'local_quickaccess') . '</p>';
    }
}
echo '</div>';
echo $OUTPUT->footer();
