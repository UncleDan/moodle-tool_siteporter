<?php
// This file is part of Site Porter.
//
// Site Porter is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Site Porter is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Site Porter.  If not, see <http://www.gnu.org/licenses/>.

namespace tool_siteporter;

use tool_siteporter\engine\database;
use tool_siteporter\engine\platform;
use tool_siteporter\engine\problem;
use tool_siteporter\engine\tree;

/**
 * What the engine has to know about Moodle. The differences between its versions are all here.
 *
 * @package    tool_siteporter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site extends platform {
    /** Files at the root of the web space that belong to the server, not to the site. */
    const SERVERFILES = ['.htaccess', '.user.ini', 'php.ini', 'error_log', '.well-known', 'cgi-bin'];

    /** Folders of moodledata that are created again, or do not belong to the site. */
    const SKIPDATA = ['cache', 'localcache', 'temp', 'sessions', 'trashdir', 'muc', 'siteporter', 'filedir', 'lock', 'climaintenance.html',
        'antivirus_quarantine', 'phpunit', 'behat', 'phpunittestdir.txt', 'behattestdir.txt', 'phpunit.test.lock'];

    /** Settings of config.php that hold on any server. */
    const CARRIED = ['admin', 'lang', 'passwordsaltmain', 'passwordpeppers', 'maildomain', 'noreplyuserid', 'supportuserid', 'preventexecpath',
        'filelifetime', 'disableupdatenotifications', 'disableupdateautodeploy', 'disablelogintoken', 'disableonclickaddoninstall',
        'disablestatsprocessing', 'disablegradehistory', 'disablebyteserving', 'defaultblocks_override', 'defaultblocks_site',
        'defaultblocks_social', 'defaultblocks_topics', 'defaultblocks_weeks', 'defaultblocks', 'upgradekey', 'site_is_public', 'customfiletypes',
        'divertallemailsto', 'divertallemailsexcept', 'noemailever', 'customscripts_disabled', 'allowframembedding', 'extramemorylimit',
        'keepmessagingallowedconverters', 'showcampaigncontent', 'showservicesandsupportcontent', 'enable_read_only_sessions', 'forcedefaultmymoodle',
        'sitemailcharset', 'includeuserpasswordsinbackup', 'undeletableblocktypes', 'adminsetuppending'];

    /** Settings of config.php written again by the installer. */
    const OWN = ['dbtype', 'dblibrary', 'dbhost', 'dbname', 'dbuser', 'dbpass', 'dboptions', 'prefix', 'wwwroot', 'dataroot', 'directorypermissions',
        'forced_plugin_settings'];

    /**
     * Whether only a part of Moodle is public: since 5.1 that part is the folder "public".
     */
    private static function split(): bool {
        global $CFG;
        return !empty($CFG->root) && basename($CFG->dirroot) === 'public' && is_file("$CFG->root/config.php");
    }

    #[\Override]
    public function id(): string {
        return 'moodle';
    }

    #[\Override]
    public function site_name(): string {
        global $SITE;
        return format_string($SITE->fullname);
    }

    #[\Override]
    public function version(): string {
        return (string) get_config('tool_siteporter', 'version');
    }

    #[\Override]
    public function work_dir(): string {
        global $CFG;
        $d = "$CFG->dataroot/siteporter";
        if (!is_dir($d) && !@mkdir($d, $CFG->directorypermissions, true) && !is_dir($d)) {
            throw new problem('write', 'siteporter');
        }
        return $d;
    }

    #[\Override]
    public function check(): void {
        global $CFG;
        $missing = array_filter(['mysqli', 'openssl', 'zlib', 'mbstring', 'curl', 'json'], function ($x) {
            return !extension_loaded($x);
        });
        if (!in_array($CFG->dbtype, ['mysqli', 'mariadb', 'auroramysql'], true) || $CFG->dblibrary !== 'native') {
            throw new problem('databasetype', $CFG->dbtype);
        }
        if ($missing) {
            throw new problem('extensions', implode(', ', $missing));
        }
        if (!empty($CFG->alternative_file_system_class)) {
            throw new problem('filesystem', $CFG->alternative_file_system_class);
        }
    }

    #[\Override]
    public function code_dir(): string {
        global $CFG;
        return self::split() ? $CFG->root : $CFG->dirroot;
    }

    #[\Override]
    public function code_files(): iterable {
        global $CFG;
        $root = $this->code_dir();
        $public = self::split() ? 'public/' : '';
        $own = array_merge(['config.php', 'node_modules'], array_map(function ($x) use ($public) {
            return $public . $x;
        }, self::SERVERFILES));
        $data = realpath($CFG->dataroot);
        return tree::files($root, function ($r, $f) use ($own, $data) {
            return in_array($r, $own, true) || (is_dir($f) && realpath($f) === $data);
        });
    }

    #[\Override]
    public function wanted_files(\mysqli $db): iterable {
        $r = $db->query("SELECT DISTINCT contenthash FROM `{$this->prefix()}files` WHERE filesize > 0", MYSQLI_USE_RESULT);
        while ($x = $r->fetch_row()) {
            yield $x[0];
        }
        $r->close();
    }

    #[\Override]
    public function private_files(array $wanted, callable $missing): iterable {
        global $CFG;
        $filedir = $CFG->filedir ?? "$CFG->dataroot/filedir";
        $trash = $CFG->trashdir ?? "$CFG->dataroot/trashdir";
        foreach ($wanted as $x) {
            $n = substr($x, 0, 2) . '/' . substr($x, 2, 2) . "/$x";
            if (is_file("$filedir/$n")) {
                yield ['data', "filedir/$n", "$filedir/$n"];
            } else if (is_file("$trash/$n")) {
                yield ['data', "filedir/$n", "$trash/$n"]; // Deleted after the database was read.
            } else {
                $missing("filedir/$n");
            }
        }
        $skip = array_merge(self::SKIPDATA, self::SERVERFILES);
        foreach (
            tree::files($CFG->dataroot, function ($r) use ($skip) {
                return in_array($r, $skip, true) || preg_match('/\.(log|lock)$/', $r);
            }) as $r
        ) {
            yield ['data', $r, "$CFG->dataroot/$r"];
        }
    }

    #[\Override]
    public function connect(): \mysqli {
        global $CFG;
        $o = (array) ($CFG->dboptions ?? []);
        $socket = !empty($o['dbsocket']) && strpos((string) $o['dbsocket'], '/') !== false ? $o['dbsocket'] : ini_get('mysqli.default_socket');
        $flags = 0;
        if (!empty($o['ssl'])) {
            $flags = MYSQLI_CLIENT_SSL | ($o['ssl'] === 'verify-full' ? 0 : MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
        }
        return database::open([
            'host' => $CFG->dbhost, 'user' => $CFG->dbuser, 'password' => $CFG->dbpass, 'name' => $CFG->dbname,
            'port' => ($o['dbport'] ?? 0) ?: ini_get('mysqli.default_port'), 'socket' => $socket ?: null, 'flags' => $flags,
        ]);
    }

    #[\Override]
    public function prefix(): string {
        global $CFG;
        return (string) $CFG->prefix;
    }

    #[\Override]
    public function empty_tables(): array {
        return ['sessions', 'backup_files_temp', 'backup_ids_temp', 'cache_flags', 'upgrade_log'];
    }

    #[\Override]
    public function config(): array {
        global $CFG;
        $all = (array) $CFG->config_php_settings;
        $forced = (array) ($CFG->forced_plugin_settings ?? []);
        $carried = array_intersect_key($all, array_flip(self::CARRIED));
        // Moodle adds something of its own to that list: only what is written in the file counts.
        preg_match_all('/^\s*\$CFG->(\w+)\s*(?:\[|=[^=>])/m', (string) @file_get_contents($this->code_dir() . '/config.php'), $written);
        $left = array_diff(array_unique($written[1]), self::CARRIED, self::OWN);
        return [
            'address' => $CFG->wwwroot, 'prefix' => $this->prefix(), 'dbtype' => $CFG->dbtype === 'mariadb' ? 'mariadb' : 'mysqli',
            'collation' => $CFG->dboptions['dbcollation'] ?? 'utf8mb4_unicode_ci', 'settings' => $carried, 'forced' => $forced,
            'left' => array_values($left),
        ];
    }

    #[\Override]
    public function manifest(): array {
        $db = $this->connect();
        [$family] = $db->family();
        $db->close();
        $need = self::requirements($family);
        return [
            'layout' => self::split() ? 'public' : 'plain', 'datadir' => true, 'dbfamily' => $family, 'dbmin' => $need['db'], 'phpmin' => $need['php'],
            'extensions' => array_values(array_unique(array_merge(['mysqli', 'openssl', 'zlib', 'zip', 'mbstring'], $need['extensions']))),
        ];
    }

    /**
     * What this version of Moodle asks of the server, from its own list.
     *
     * @param string $family
     */
    private static function requirements(string $family): array {
        global $CFG;
        $x = simplexml_load_file("$CFG->dirroot/$CFG->admin/environment.xml");
        $mine = preg_replace('/^(\d+\.\d+).*$/', '$1', $CFG->release);
        $best = null;
        foreach ($x->MOODLE as $m) {
            if (version_compare((string) $m['version'], $mine, '<=') && (!$best || version_compare((string) $m['version'], (string) $best['version'], '>'))) {
                $best = $m;
            }
        }
        $r = ['php' => '7.3.0', 'db' => '5.7', 'extensions' => []];
        if ($best) {
            $r['php'] = (string) $best->PHP['version'] ?: $r['php'];
            foreach ($best->DATABASE->VENDOR as $v) {
                if ((string) $v['name'] === $family) {
                    $r['db'] = (string) $v['version'];
                }
            }
            foreach ($best->PHP_EXTENSIONS->PHP_EXTENSION as $e) {
                if ((string) $e['level'] === 'required') {
                    $r['extensions'][] = (string) $e['name'];
                }
            }
        }
        return $r;
    }

    #[\Override]
    public function installer_file(): string {
        return __DIR__ . '/../installer/moodle.php';
    }

    /**
     * A row of our table as the engine wants it.
     *
     * @param \stdClass $r
     */
    private static function record(\stdClass $r): array {
        return ['id' => (int) $r->id] + json_decode($r->data, true);
    }

    #[\Override]
    public function all(string $type): array {
        global $DB;
        return array_map([self::class, 'record'], $DB->get_records('tool_siteporter', ['type' => $type], 'id'));
    }

    #[\Override]
    public function get(string $type, int $id): ?array {
        global $DB;
        $r = $DB->get_record('tool_siteporter', ['type' => $type, 'id' => $id]);
        return $r ? self::record($r) : null;
    }

    #[\Override]
    public function put(string $type, array $data): int {
        global $DB;
        $id = $data['id'] ?? 0;
        unset($data['id']);
        $r = ['type' => $type, 'data' => json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE), 'timemodified' => time()];
        if (!$id) {
            return $DB->insert_record('tool_siteporter', (object) $r);
        }
        $DB->update_record('tool_siteporter', (object) (['id' => $id] + $r));
        return $id;
    }

    #[\Override]
    public function forget(string $type, int $id): void {
        global $DB;
        $DB->delete_records('tool_siteporter', ['type' => $type, 'id' => $id]);
    }

    #[\Override]
    public function seal(string $x): string {
        return \core\encryption::encrypt($x);
    }

    #[\Override]
    public function unseal(string $x): string {
        try {
            return \core\encryption::decrypt($x);
        } catch (\moodle_exception $e) {
            throw new problem('sealed');
        }
    }

    #[\Override]
    public function admin_emails(): array {
        return array_values(array_filter(array_column(get_admins(), 'email')));
    }

    #[\Override]
    public function mail(string $to, string $subject, string $text): bool {
        $u = \core_user::get_noreply_user(); // Any address, also of someone who has no account here.
        $u->email = $to;
        $u->firstname = $to;
        $u->lastname = '';
        $u->mailformat = 0;
        $u->emailstop = 0;
        return (bool) email_to_user($u, \core_user::get_noreply_user(), $subject, $text);
    }

    #[\Override]
    public function t(string $key, $a = null): string {
        return get_string($key, 'tool_siteporter', is_array($a) ? (object) $a : $a);
    }

    #[\Override]
    public function timezone(): \DateTimeZone {
        return \core_date::get_server_timezone_object();
    }

    #[\Override]
    public function date(int $time): string {
        return userdate($time, get_string('strftimedatetimeshort', 'langconfig'), \core_date::get_server_timezone());
    }

    #[\Override]
    public function log(\Throwable $x): void {
        // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative
        error_log('tool_siteporter: ' . get_class($x) . ': ' . $x->getMessage() . ' in ' . $x->getFile() . ':' . $x->getLine());
    }

    #[\Override]
    public function curl_options(): array {
        global $CFG;
        $o = [];
        $ca = \curl::get_cacert();
        if ($ca) {
            $o[CURLOPT_CAINFO] = $ca;
        }
        if (!empty($CFG->proxyhost)) {
            $o[CURLOPT_PROXY] = $CFG->proxyhost . (!empty($CFG->proxyport) ? ":$CFG->proxyport" : '');
            $o[CURLOPT_PROXYTYPE] = ($CFG->proxytype ?? '') === 'SOCKS5' ? CURLPROXY_SOCKS5_HOSTNAME : CURLPROXY_HTTP;
            $o[CURLOPT_NOPROXY] = str_replace(['*', ' '], '', $CFG->proxybypass ?? '');
            if (!empty($CFG->proxyuser)) {
                $o[CURLOPT_PROXYUSERPWD] = $CFG->proxyuser . ':' . ($CFG->proxypassword ?? '');
            }
        }
        return $o;
    }

    #[\Override]
    public function oauth_url(): string {
        return (new \moodle_url('/admin/tool/siteporter/oauth.php'))->out(false);
    }
}
