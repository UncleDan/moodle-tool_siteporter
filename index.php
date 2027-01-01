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
 * Transfers and backups.
 *
 * @package    tool_siteporter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use tool_siteporter\engine\pages;
use tool_siteporter\page;
use tool_siteporter\site;

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/filelib.php');

admin_externalpage_setup('tool_siteporter');
if (!is_siteadmin() || \core\session\manager::is_loggedinas()) {
    throw new required_capability_exception(context_system::instance(), 'tool/siteporter:manage', 'nopermissions', '');
}

$pages = new pages(new site(), new page());
$action = optional_param('action2', '', PARAM_ALPHA);
if ($action !== '') {
    require_sesskey();
    if ($action === 'advance') {
        \core\session\manager::write_close(); // Or every other page of this person would wait.
    }
    $r = $pages->action($action, $_POST);
    if (isset($r['json'])) {
        header('Content-Type: application/json');
        echo json_encode($r['json']);
        die;
    }
    if (isset($r['location'])) {
        redirect($r['location']);
    }
    redirect(
        new moodle_url('/admin/tool/siteporter/index.php', $r['to'] ?? []),
        s($r['ok'] ?? $r['error']),
        null,
        isset($r['ok']) ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_ERROR
    );
}
$download = optional_param('download', 0, PARAM_INT);
if ($download) {
    try {
        $pages->download($download, required_param('n', PARAM_INT));
    } catch (\tool_siteporter\engine\problem $x) {
        redirect(new moodle_url('/admin/tool/siteporter/index.php'), s((new site())->explain($x)), null, \core\output\notification::NOTIFY_ERROR);
    }
    die;
}

$PAGE->requires->css(new moodle_url('/admin/tool/siteporter/assets/siteporter.css'));
$PAGE->requires->js(new moodle_url('/admin/tool/siteporter/assets/siteporter.js'));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'tool_siteporter'));
echo $pages->show($_GET);
echo $OUTPUT->footer();
