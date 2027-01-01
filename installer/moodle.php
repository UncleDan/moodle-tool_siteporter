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

/**
 * Part of the installer that knows Moodle. It goes into the file downloaded with each package; here it does nothing.
 *
 * @package    tool_siteporter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignoreFile
defined('MOODLE_INTERNAL') || die();
// BEGIN
// ---------------------------------------------------------------- Moodle.
function site_name() {
    return 'Moodle';
}
function site_texts() {
    return array(
        'copy_help' => array('No emails are sent, the cron is off, backups are suspended and their access data are not carried over.', 'Le email non partono, il cron è spento, i backup sono sospesi e i loro dati di accesso non vengono riportati.'),
        'replace_help' => array('Scheduled tasks and backups start here too: turn off the old site first.', 'Attività programmate e backup partono anche qui: spegni prima il vecchio sito.'),
        'n_cron' => array('Last thing: in the control panel, add this task, every minute:', 'Ultima cosa: nel pannello aggiungi questa attività pianificata, ogni minuto:'),
        'n_cronoff' => array('Being a test copy, the cron is off. To turn it on: Site administration, Server, Tasks. The command would be:', 'Essendo una copia di prova, il cron è spento. Si riaccende da Amministrazione del sito, Server, Attività. Il comando sarebbe:'),
        'n_left' => array('These settings of the old config.php depend on the old server and were not carried over:', 'Queste impostazioni del vecchio config.php dipendono dal vecchio server e non sono state riportate:'),
    );
}
function site_login() {
    return 'login/index.php';
}
function site_login_mark() {
    return 'name="logintoken"';
}
function site_checks() {
    $n = (int) ini_get('max_input_vars');
    return $n && $n < 5000 ? array(array('warn', t('vars', $n))) : array();
}
/**
 * What to do with a text column when the address changes. Almost the same choices as Moodle's own tool, which leaves out the
 * settings too: here they are changed, or menus and footers would go on pointing to the old site.
 */
function site_replaces($table, $column) {
    if ($table === 'block_instances') {
        return $column === 'configdata' ? 'encoded' : 'text';
    }
    if (in_array($table, array('sessions', 'events_queue', 'files', 'tool_siteporter'), true)
            || preg_match('/(^|_)logs?($|_)/', $table) || preg_match('/hash$/', $column)) {
        return 'text';
    }
    return 'replace';
}
function site_rules($P, $c, $rules) {
    return '';
}
/**
 * Writes config.php and adjusts the database. Gives the notes for the last page.
 */
function site_settings($P, $c, $cfg, $d, $dir, $rules) {
    $p = $cfg['prefix'];
    $set = function ($name, $value) use ($d, $p) {
        $v = $d->real_escape_string($value);
        $d->query('DELETE FROM ' . q($p . 'config') . " WHERE name = '$name'");
        $d->query('INSERT INTO ' . q($p . 'config') . " (name, value) VALUES ('$name', '$v')");
    };
    $has = array();
    foreach ($d->query('SHOW TABLES')->fetch_all() as $x) {
        $has[$x[0]] = 1;
    }
    $set('maintenance_enabled', '0');
    foreach (array('themerev', 'jsrev', 'templaterev', 'langrev') as $x) {
        $set($x, (string) time());
    }
    // What was running on the old server is not running here.
    foreach (array('task_scheduled', 'task_adhoc') as $x) {
        if (isset($has[$p . $x]) && $d->query('SHOW COLUMNS FROM ' . q($p . $x) . " LIKE 'timestarted'")->num_rows) {
            $d->query('UPDATE ' . q($p . $x) . ' SET timestarted = NULL, hostname = NULL, pid = NULL');
        }
    }
    if (isset($has[$p . 'tool_siteporter'])) {
        // The packages have stayed on the old server.
        $t = q($p . 'tool_siteporter');
        $d->query("DELETE FROM $t WHERE type IN ('run', 'log')");
        if ($c['copy']) {
            foreach ($d->query("SELECT id, type, data FROM $t WHERE type IN ('plan', 'destination')")->fetch_all() as $x) {
                $y = json_decode($x[2], true);
                $y = ($x[1] === 'plan' ? array('active' => false, 'next' => null) : array('data' => '', 'tested' => 0, 'error' => null)) + $y;
                $d->query("UPDATE $t SET data = '" . $d->real_escape_string(json_encode($y)) . "' WHERE id = " . (int) $x[0]);
            }
        }
    }
    if ($c['copy']) {
        $set('cron_enabled', '0');
        if (isset($has[$p . 'registration_hubs'])) {
            $d->query('DELETE FROM ' . q($p . 'registration_hubs'));
        }
    }
    $b = $c['db'];
    $o = array('dbpersist' => 0, 'dbport' => $b['socket'] !== '' || $b['port'] === 3306 ? '' : $b['port'], 'dbsocket' => $b['socket'], 'dbcollation' => knows($d, $cfg['collation']) ? $cfg['collation'] : 'utf8mb4_unicode_ci');
    $s = "<?php  // Moodle configuration file, written by Site Porter.\n\nunset(\$CFG);\nglobal \$CFG;\n\$CFG = new stdClass();\n\n";
    if ($c['mode'] === 'rewrite') {
        $q = var_export('/' . basename($c['code']) . '/public/', true);
        $s .= "// The hosting publishes the folder above: the .htaccess there sends the requests to the folder \"public\" of Moodle.\n"
            . "foreach (['SCRIPT_NAME', 'PHP_SELF'] as \$k) {\n    if (isset(\$_SERVER[\$k])) {\n"
            . "        \$_SERVER[\$k] = preg_replace('~' . preg_quote($q, '~') . '~', '/', \$_SERVER[\$k], 1);\n    }\n}\nunset(\$k);\n\n";
    }
    $l = array(
        'dbtype' => $cfg['dbtype'], 'dblibrary' => 'native', 'dbhost' => $b['host'], 'dbname' => $b['name'], 'dbuser' => $b['user'], 'dbpass' => $b['password'],
        'prefix' => $p, 'dboptions' => $o, 'wwwroot' => $c['address'], 'dataroot' => $c['data'],
    ) + array_diff_key($cfg['settings'], $c['copy'] ? array('noemailever' => 1) : array()) + array('admin' => 'admin');
    foreach ($l as $k => $v) {
        $s .= "\$CFG->$k = " . var_export($v, true) . ";\n";
    }
    $s .= "\$CFG->directorypermissions = 02770;\n";
    if ($cfg['forced']) {
        $s .= '$CFG->forced_plugin_settings = ' . var_export($cfg['forced'], true) . ";\n";
    }
    if ($c['copy']) {
        $s .= "\n// This is a test copy: no emails to real people. Delete this line if it becomes the real site.\n\$CFG->noemailever = true;\n";
    }
    write_file("$dir/config.php", $s . "\nrequire_once(__DIR__ . '/lib/setup.php');\n", 0640);
    deny($c['data']);

    $n = array();
    $php = defined('PHP_BINDIR') && @is_executable(PHP_BINDIR . '/php') ? PHP_BINDIR . '/php' : 'php';
    $home = $c['mode'] === 'plain' ? root() : $c['code'];
    $n[] = array(t($c['copy'] ? 'n_cronoff' : 'n_cron'), '* * * * * ' . $php . ' ' . $home . '/' . $l['admin'] . '/cli/cron.php >/dev/null 2>&1');
    if ($cfg['left']) {
        $n[] = array(t('n_left'), implode(', ', $cfg['left']));
    }
    return $n;
}
