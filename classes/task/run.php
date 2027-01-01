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

namespace tool_siteporter\task;

use tool_siteporter\engine\runner;
use tool_siteporter\site;

/**
 * Goes on with transfers and backups, a little every minute.
 *
 * @package    tool_siteporter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class run extends \core\task\scheduled_task {
    #[\Override]
    public function get_name() {
        return get_string('taskrun', 'tool_siteporter');
    }

    #[\Override]
    public function execute() {
        $r = new runner(new site());
        if ($r->busy()) {
            $r->tick(50);
        }
    }
}
