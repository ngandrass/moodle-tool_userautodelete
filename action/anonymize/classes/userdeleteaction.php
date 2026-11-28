<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * User action that anonymizes users.
 *
 * @package     userdeleteaction_anonymize
 * @copyright   2026 Niels Gandraß <niels@gandrass.de>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace userdeleteaction_anonymize;

use tool_userautodelete\local\type\instance_setting_descriptor;
use tool_userautodelete\process;

// phpcs:ignore
defined('MOODLE_INTERNAL') || die(); // @codeCoverageIgnore


/**
 * User action that anonymizes users.
 */
class userdeleteaction extends \tool_userautodelete\userdeleteaction {
    /**
     * Columns of the core user table that are intentionally kept unchanged
     * during anonymization, because they do not contain personal data.
     *
     * Every column of the core user table must either be listed here or be
     * part of get_anonymized_field_values(). This prevents new fields in the
     * Moodle user table from being accidentally left unanonymized. This is
     * enforced by a unit test.
     *
     * @var string[]
     */
    public const RETAINED_USER_FIELDS = [
        'id',
        'auth',
        'confirmed',
        'policyagreed',
        'deleted',
        'suspended',
        'mnethostid',
        'emailstop',
        'lang',
        'calendartype',
        'theme',
        'timezone',
        'firstaccess',
        'lastaccess',
        'lastlogin',
        'currentlogin',
        'descriptionformat',
        'mailformat',
        'maildigest',
        'maildisplay',
        'autosubscribe',
        'trackforums',
        'timecreated',
        'timemodified',
        'trustbitmask',
    ];

    /**
     * Returns the anonymized values for all personal data columns of the core
     * user table.
     *
     * Columns that do not exist in the current Moodle version (e.g.,
     * 'moodlenetprofile' on newer releases) are ignored by the DML layer.
     *
     * @param int $userid ID of the user to generate anonymized values for
     * @return array Map of user table column names to their anonymized values
     */
    public static function get_anonymized_field_values(int $userid): array {
        return [
            'username' => "DELETED-USER-{$userid}",
            'password' => AUTH_PASSWORD_NOT_CACHED,
            'idnumber' => '',
            'firstname' => 'DELETED',
            'lastname' => 'DELETED',
            'email' => "DELETED-USER-{$userid}@localhost",
            'phone1' => '',
            'phone2' => '',
            'institution' => '',
            'department' => '',
            'address' => '',
            'city' => '',
            'country' => '',
            'lastip' => '',
            'secret' => '',
            'picture' => 0,
            'description' => '',
            'imagealt' => '',
            'lastnamephonetic' => '',
            'firstnamephonetic' => '',
            'middlename' => '',
            'alternatename' => '',
            'moodlenetprofile' => '',
        ];
    }

    /**
     * Returns the name of this filter sub-plugin, e.g., 'suspend' for 'userdeleteaction_suspend'
     *
     * @return string The name of this filter sub-plugin
     */
    public static function get_plugin_name(): string {
        return 'anonymize';
    }

    /**
     * Returns a font-awesome icon CSS class string that is shown in the UI for
     * this action sub-plugin type.
     *
     * @return string A font-awesome icon CSS class string combination
     */
    public static function get_icon_class(): string {
        return 'fa-solid fa-user-secret';
    }

    /**
     * Returns an URL to additional documentation for this sub-plugin, if
     * available. When this URL is set, an additional button to open the linked
     * documentation will be shown in the sub-plugin instance settings form.
     *
     * @return \moodle_url|null URL to the sub-plugin specific documentation, or
     * null if no additional documentation is available
     */
    public static function get_help_url(): ?\moodle_url {
        return new \moodle_url("https://moodleuserlifecycle.gandrass.de/actions/anonymize/");
    }

    /**
     * Executes this action for a given user deletion process
     *
     * @param process $process The user deletion process to execute this action for
     * @return bool True if the action was executed successfully, false otherwise
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function execute(process $process): bool {
        global $DB;

        // We purposfully do not call user_update_user() here to circumvent any checks that might
        // prevent storing the anonymized values inside the user record. The side effects of
        // user_update_user() are replayed manually below instead. Writing directly into the user
        // table without calling user_update_user() is desired for this use case. The set of
        // anonymized columns is guarded by a unit test that fails as soon as the core user table
        // gains a column that is not classified in this class.
        $success = $DB->update_record(
            'user',
            ['id' => $process->userid, 'timemodified' => time()] + self::get_anonymized_field_values($process->userid)
        );
        if (!$success) {
            return false;
        }

        // Terminate all sessions to ensure that no stale copy of the user record survives.
        \core\session\manager::destroy_user_sessions($process->userid);

        // Notify observers (e.g., global search, external user sync) so they can drop stale PII.
        \core\event\user_updated::create_from_userid($process->userid)->trigger();

        return true;
    }

    /**
     * Returns an array of descriptors for every setting this filter sub-plugin
     * defines and exposes.
     *
     * @return instance_setting_descriptor[] An array of setting descriptors
     */
    public static function instance_setting_descriptors(): array {
        return [];
    }
}
