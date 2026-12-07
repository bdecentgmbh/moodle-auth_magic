<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Event observer for Magic authentication.
 *
 * @package    auth_magic
 * @copyright  2023 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_magic\event;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . "/auth/magic/auth.php");
require_once($CFG->dirroot . "/auth/magic/lib.php");

/**
 * Event observer for auth_magic.
 */
class observer {
    /**
     * Create user data creation request when the user is created.
     *
     * @param \core\event\user_created $event
     */
    public static function created_user_data_request(\core\event\user_created $event) {
        $userid = $event->objectid;
        $user = \core_user::get_user($userid);
        if ($user->auth == 'magic') {
            $auth = get_auth_plugin('magic');
            // Request login url.
            $auth->create_magic_instance($user);
        }
        return true;
    }

    /**
     * Create user data deletion request when the user is deleted.
     *
     * @param \core\event\user_deleted $event
     *
     * @return bool
     */
    public static function create_delete_data_request(\core\event\user_deleted $event) {
        get_auth_plugin('magic')->delete_magic_instance($event->objectid);
        return true;
    }

    /**
     * Create user data update request when the user is updated.
     *
     * Accounts that move to a login method that may not use magic links lose their link.
     *
     * @param \core\event\user_updated $event
     *
     * @return bool
     */
    public static function create_update_data_request(\core\event\user_updated $event) {
        global $DB;
        $userid = $event->objectid;
        $user = \core_user::get_user($userid);
        $auth = get_auth_plugin('magic');
        if ($user->auth == 'magic') {
            // Request login url.
            $auth->create_magic_instance($user);
        } else if (!$auth->can_login_with_link($user) && $DB->record_exists('auth_magic_loginlinks', ['userid' => $userid])) {
            $auth->delete_magic_instance($userid);
        }
        return true;
    }
}
