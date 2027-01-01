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
 * The cloud services send the administrator back here, after the consent.
 *
 * @package    tool_siteporter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use tool_siteporter\engine\pages;
use tool_siteporter\page;
use tool_siteporter\site;

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');

require_login(null, false);
if (!is_siteadmin() || \core\session\manager::is_loggedinas()) {
    throw new required_capability_exception(context_system::instance(), 'tool/siteporter:manage', 'nopermissions', '');
}
// The state parameter, checked by consent(), does here what the sesskey does elsewhere.
$r = (new pages(new site(), new page()))->consent($_GET);
redirect(
    new moodle_url('/admin/tool/siteporter/index.php'),
    s($r['ok'] ?? $r['error']),
    null,
    isset($r['ok']) ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_ERROR
);
