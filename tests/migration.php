<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
define('MOODLE_INTERNAL', true);
require __DIR__.'/../classes/updater.php';
function get_string(...$params) { return "Invalid release"; }
use local_quickaccess\updater;
foreach (['lvlahti/lvl-Moodle-QuickAccess', 'LVL-Moodle/lvl-Moodle-QuickAccess', 'LVL-Moodle/moodle-local_quickaccess', 'other/fake'] as $repo) {
    $url = 'https://github.com/'.$repo.'/releases/download/v0.1.2-beta/quickaccess.zip';
    $asset = ['browser_download_url'=>$url, 'digest'=>'sha256:'.str_repeat('a',64)];
    try {
        $found = updater::latest([['tag_name'=>'v0.1.2-beta', 'assets'=>[$asset]]]);
        $accepted = $found['url'] === $url;
    } catch (RuntimeException $e) {
        $accepted = false;
    }
    if ($accepted !== ($repo === 'LVL-Moodle/moodle-local_quickaccess')) {
        throw new Exception($repo);
    }
}
echo "Migration checks passed\n";
