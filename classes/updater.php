<?php
namespace local_quickaccess;
defined('MOODLE_INTERNAL') || die();

final class updater {
    const COMPONENT = 'local_quickaccess';
    const REPO = 'lvlahti/lvl-Moodle-QuickAccess';
    private const SOURCES = [self::REPO, 'LVL-Moodle/lvl-Moodle-QuickAccess', 'LVL-Moodle/moodle-local_quickaccess'];

    public static function latest(array $releases): array {
        $best = [];
        foreach ($releases as $release) {
            $tag = $release['tag_name'] ?? '';
            if (!empty($release['draft']) || !preg_match('/^v(\d+\.\d+\.\d+(?:-(?:beta|rc)\.?\d*)?)$/D', $tag, $m)) {
                continue;
            }
            if ($best && !version_compare($m[1], $best['version'], '>')) {
                continue;
            }
            $allowed = array_map(fn($repo)=>'https://github.com/'.$repo.'/releases/download/'.$tag.'/quickaccess.zip', self::SOURCES);
            foreach ($release['assets'] ?? [] as $asset) {
                $url = $asset['browser_download_url'] ?? '';
                if (in_array($url, $allowed, true) &&
                        preg_match('/^sha256:([0-9a-f]{64})$/D', $asset['digest'] ?? '', $hash)) {
                    $best = ['version'=>$m[1], 'url'=>$url, 'hash'=>$hash[1],
                        'notes'=>mb_substr($release['body'] ?? '',0,4000)];
                }
            }
        }
        if (!$best) {
            throw new \RuntimeException(get_string('update19', 'local_quickaccess'));
        }
        return $best;
    }

    public static function check(): array {
        global $CFG;
        require_once($CFG->libdir.'/filelib.php');
        set_config('lastattempt', time(), self::COMPONENT);
        try {
            $json = download_file_content('https://api.github.com/repositories/1514234409/releases?per_page=30',
                ['User-Agent'=>'Moodle-quickaccess','Accept'=>'application/vnd.github+json'], null, false, 25, 8);
            $latest = self::latest(json_decode($json, true, 32, JSON_THROW_ON_ERROR));
            set_config('latest', json_encode($latest, JSON_THROW_ON_ERROR), self::COMPONENT);
            set_config('checkfailed', 0, self::COMPONENT);
            return $latest;
        } catch (\Throwable $e) {
            set_config('checkfailed', 1, self::COMPONENT);
            throw new \RuntimeException(get_string('update20', 'local_quickaccess'));
        }
    }

    public static function verify(string $path, array $release, int $installed): void {
        if (!is_file($path) || !hash_equals($release['hash'], hash_file('sha256',$path))) {
            throw new \RuntimeException(get_string('update21', 'local_quickaccess'));
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException(get_string('update22', 'local_quickaccess'));
        }
        try {
            for ($i=0; $i<$zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (!str_starts_with($name,'quickaccess/') || str_contains($name,'..') || str_contains($name,chr(92))) {
                    throw new \RuntimeException(get_string('update23', 'local_quickaccess'));
                }
            }
            $code = $zip->getFromName('quickaccess/version.php');
            if (!$code || !preg_match('/\$plugin->component\s*=\s*[\x22\x27]local_quickaccess[\x22\x27]\s*;/', $code)) {
                throw new \RuntimeException(get_string('update24', 'local_quickaccess'));
            }
            if (!preg_match('/\$plugin->version\s*=\s*(\d+)\s*;/',$code,$build) || (int)$build[1] <= $installed ||
                    !preg_match('/\$plugin->release\s*=\s*[\x22\x27]([^\x22\x27]+)[\x22\x27]/',$code,$version) ||
                    $version[1] !== $release['version']) {
                throw new \RuntimeException(get_string('update25', 'local_quickaccess'));
            }
        } finally {
            $zip->close();
        }
    }

    public static function prepare(string $approved): \moodle_url {
        global $CFG;
        if (!is_siteadmin() || !empty($CFG->disableupdateautodeploy)) {
            throw new \RuntimeException(get_string('update26', 'local_quickaccess'));
        }
        $plugin = \core_plugin_manager::instance()->get_plugin_info(self::COMPONENT);
        $release = self::check();
        if (!hash_equals($release['hash'],$approved) || !version_compare($release['version'],$plugin->release,'>')) {
            throw new \RuntimeException(get_string('update27', 'local_quickaccess'));
        }
        $file = make_request_directory().'/candidate.zip';
        download_file_content($release['url'], ['User-Agent'=>'Moodle-quickaccess'], null, false, 90, 10, false, $file);
        self::verify($file, $release, max($plugin->versiondisk,$plugin->versiondb));
        $installer = \tool_installaddon_installer::instance();
        if ($installer->detect_plugin_component($file) !== self::COMPONENT) {
            throw new \RuntimeException(get_string('update24', 'local_quickaccess'));
        }
        $storage = $installer->make_installfromzip_storage();
        if (!copy($file,$storage.'/plugin.zip')) {
            throw new \RuntimeException(get_string('update28', 'local_quickaccess'));
        }
        return $installer->index_url(['installzipcomponent'=>self::COMPONENT,
            'installzipstorage'=>basename($storage),'sesskey'=>sesskey()]);
    }
}
