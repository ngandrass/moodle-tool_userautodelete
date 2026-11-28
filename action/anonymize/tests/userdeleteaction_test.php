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
 * Unit tests for the userdeleteaction_anonymize sub-plugin
 *
 * @package   userdeleteaction_anonymize
 * @copyright 2026 Niels Gandraß <niels@gandrass.de>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace userdeleteaction_anonymize;

// phpcs:ignore
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../../tests/userdeleteaction_testcase.php');


/**
 * Unit tests for the userdeleteaction_anonymize sub-plugin
 */
final class userdeleteaction_test extends \tool_userautodelete\userdeleteaction_testcase {
    /**
     * Returns the short plugin name of the action sub-plugin under test.
     */
    protected function get_plugin_name(): string {
        return 'anonymize';
    }

    /**
     * Returns the expected font-awesome icon CSS class string for the action
     * sub-plugin under test, e.g. 'fa-solid fa-gear'.
     */
    protected function get_expected_icon_class(): string {
        return 'fa-solid fa-user-secret';
    }

    /**
     * Tests that execute() replaces all PII fields with anonymized placeholder
     * values and returns true.
     *
     * @covers \userdeleteaction_anonymize\userdeleteaction
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_execute(): void {
        global $DB;

        $this->resetAfterTest();

        // Create a user that carries identifiable data in every anonymized field.
        $user = $this->getDataGenerator()->create_user([
            'idnumber' => 'ID-12345',
            'firstname' => 'John',
            'lastname' => 'Doe',
            'middlename' => 'Michael',
            'alternatename' => 'Johnny',
            'firstnamephonetic' => 'Jon',
            'lastnamephonetic' => 'Doh',
            'email' => 'john.doe@example.com',
            'phone1' => '+1234567890',
            'phone2' => '+9876543210',
            'institution' => 'My Corp',
            'department' => 'Engineering',
            'address' => '1 Main Street',
            'city' => 'Berlin',
            'country' => 'DE',
            'lastip' => '192.168.1.1',
            'secret' => 'mysecret',
            'description' => 'Personal bio text',
            'imagealt' => 'Profile image alt text',
        ]);

        $step = $this->create_step();
        $action = $this->create_action($step);
        $process = $this->create_process((int) $user->id, $step);

        // Execute and assert it signals success.
        $result = $action->execute($process);
        $this->assertTrue($result, 'anonymize action execute() must return true on success');

        // Reload the user record and verify every PII field has been anonymized.
        $anonymized = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
        $columns = $DB->get_columns('user', false);
        foreach (userdeleteaction::get_anonymized_field_values((int) $user->id) as $field => $expected) {
            if (!array_key_exists($field, $columns)) {
                continue;
            }
            $this->assertEquals($expected, $anonymized->{$field}, "User field '{$field}' must be anonymized");
        }
    }

    /**
     * Tests that every column of the core user table is either anonymized or
     * explicitly retained. This guards against new personal data columns being
     * added by future Moodle releases that would otherwise survive anonymization.
     *
     * @covers \userdeleteaction_anonymize\userdeleteaction
     *
     * @return void
     * @throws \dml_exception
     */
    public function test_all_user_columns_are_classified(): void {
        global $DB;

        $anonymized = array_keys(userdeleteaction::get_anonymized_field_values(1));
        $retained = userdeleteaction::RETAINED_USER_FIELDS;

        $this->assertEmpty(
            array_intersect($anonymized, $retained),
            'User fields must not be both anonymized and retained'
        );

        $unclassified = array_diff(array_keys($DB->get_columns('user', false)), $anonymized, $retained);
        $this->assertEmpty(
            $unclassified,
            'New core user column(s) "' . implode('", "', $unclassified) . '" must either be anonymized or ' .
            'explicitly retained by the anonymize action'
        );
    }

    /**
     * Tests that execute() triggers a user_updated event for the anonymized
     * user, both for active and already deleted users.
     *
     * @covers \userdeleteaction_anonymize\userdeleteaction
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_execute_triggers_user_updated_event(): void {
        $this->resetAfterTest();

        $activeuser = $this->getDataGenerator()->create_user();
        $deleteduser = $this->getDataGenerator()->create_user();
        delete_user($deleteduser);

        $step = $this->create_step();
        $action = $this->create_action($step);

        foreach ([$activeuser, $deleteduser] as $user) {
            $process = $this->create_process((int) $user->id, $step);

            $sink = $this->redirectEvents();
            $this->assertTrue($action->execute($process), 'anonymize action execute() must return true on success');
            $events = array_values(array_filter(
                $sink->get_events(),
                fn($event) => $event instanceof \core\event\user_updated
            ));
            $sink->close();

            $this->assertCount(1, $events, 'Exactly one user_updated event must be triggered');
            $this->assertEquals($user->id, $events[0]->objectid, 'Event objectid must match the anonymized user');
            $this->assertEquals($user->id, $events[0]->relateduserid, 'Event relateduserid must match the anonymized user');
        }
    }

    /**
     * Tests that a default instance (no required settings) is considered valid.
     *
     * @covers \userdeleteaction_anonymize\userdeleteaction
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_default_instance_is_valid(): void {
        $this->resetAfterTest();

        $step = $this->create_step();
        $action = $this->create_action($step);

        $this->assertTrue($action->is_valid(), 'anonymize action without settings must be valid by default');
    }

    /**
     * Tests that get_instance_details() returns an empty string (no settings).
     *
     * @covers \userdeleteaction_anonymize\userdeleteaction
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_get_instance_details_returns_empty_string(): void {
        $this->resetAfterTest();

        $step = $this->create_step();
        $action = $this->create_action($step);

        $this->assertSame('', $action->get_instance_details(), 'anonymize action get_instance_details() must return empty string');
    }
}
