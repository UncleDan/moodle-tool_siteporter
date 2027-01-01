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

use tool_siteporter\engine\web;

/**
 * What the pages need from Moodle.
 *
 * @package    tool_siteporter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page implements web {
    /** Classes of the elements. */
    const CSS = [
        'button' => 'btn btn-secondary', 'primary' => 'btn btn-primary', 'danger' => 'btn btn-outline-danger', 'table' => 'table generaltable',
        'input' => 'form-control', 'select' => 'form-control form-select custom-select', 'warning' => 'alert alert-warning', 'error' => 'alert alert-danger',
    ];

    #[\Override]
    public function url(array $params = []): string {
        return (new \moodle_url('/admin/tool/siteporter/index.php', $params))->out(false);
    }

    #[\Override]
    public function token(): string {
        return '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
    }

    #[\Override]
    public function is_my_password(string $password): bool {
        global $USER;
        $auth = get_auth_plugin($USER->auth);
        return $password !== '' && $auth->user_login($USER->username, $password);
    }

    #[\Override]
    public function keep(string $name, array $x): void {
        global $SESSION;
        $SESSION->{"tool_siteporter_$name"} = $x;
    }

    #[\Override]
    public function take(string $name): ?array {
        global $SESSION;
        $x = $SESSION->{"tool_siteporter_$name"} ?? null;
        unset($SESSION->{"tool_siteporter_$name"});
        return $x;
    }

    #[\Override]
    public function css(string $what): string {
        return self::CSS[$what] ?? '';
    }

    #[\Override]
    public function can_close(): bool {
        return true;
    }

    #[\Override]
    public function close(): void {
        set_config('maintenance_enabled', 1);
    }

    #[\Override]
    public function download(string $path, string $name): void {
        \core\session\manager::write_close();
        send_file($path, $name, 0, 0, false, true, 'application/octet-stream');
    }
}
