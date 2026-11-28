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
 * Tests for the workflow class
 *
 * @package   tool_userautodelete
 * @copyright 2026 Niels Gandraß <niels@gandrass.de>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_userautodelete;

use tool_userautodelete\local\type\db_table;
use tool_userautodelete\local\type\log_event;
use tool_userautodelete\local\type\process_state;
use tool_userautodelete\local\type\sort_move_direction;

/**
 * Tests for the workflow class
 */
final class workflow_test extends \advanced_testcase {
    /**
     * This method is called before each test.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        logger::disable();
    }

    /**
     * Returns the plugin-specific test data generator.
     *
     * @return \tool_userautodelete_generator
     */
    private function get_userautodelete_generator(): \tool_userautodelete_generator {
        /** @var \tool_userautodelete_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('tool_userautodelete');
        return $generator;
    }

    /**
     * Tests creation, retrieval and deletion of a workflow.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_workflow_create_retrieve_delete(): void {
        global $DB;

        $this->resetAfterTest();

        // Create new workflow and ensure that properties match.
        $workflow = workflow::create('Test Workflow', 'Description');
        $step = step::create(workflow: $workflow, title: 'Step 1', description: '');
        $this->assertInstanceOf(workflow::class, $workflow, 'Created object is not a workflow');
        $this->assertSame('Test Workflow', $workflow->title, 'Stored workflow title is incorrect');
        $this->assertSame('Description', $workflow->description, 'Stored workflow description is incorrect');

        // Reload workflow from DB and ensure that properties match.
        $reloaded = workflow::get_by_id($workflow->id);
        $this->assertEquals($workflow, $reloaded, 'Reloaded workflow does not equal original workflow');
        $this->assertSame($workflow->id, $reloaded->id, 'Workflow ID mismatch after reload');

        // Delete workflow and ensure that it was deleted properly.
        $beforedelete = workflow::get_workflow_count();
        $workflow->delete();
        $this->assertSame($beforedelete - 1, workflow::get_workflow_count(), 'Workflow count did not decrease after delete');
        $this->assertFalse(
            $DB->record_exists(db_table::WORKFLOW_STEP->value, ['id' => $step->id]),
            'Step record still exists after parent workflow deletion'
        );

        $this->expectException(\dml_exception::class);
        workflow::get_by_id($workflow->id);
    }

    /**
     * Tests workflow creation requirements.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_workflow_create_validation(): void {
        $this->resetAfterTest();

        $this->expectException(\moodle_exception::class);
        workflow::create('', 'Description');
    }

    /**
     * Tests that a workflow with an invalid step is considered invalid.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_workflow_validation_fails_for_invalid_step(): void {
        $this->resetAfterTest();

        $workflow = workflow::create('Workflow', 'Description');
        step::create(workflow: $workflow, title: 'Invalid step', description: '');

        $this->assertFalse(
            $workflow->is_valid(),
            'Workflow should be invalid when one of its steps has no filters/actions'
        );
    }

    /**
     * Tests workflow::get_step_count().
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_workflow_get_step_count(): void {
        $this->resetAfterTest();

        $workflow = workflow::create('Workflow', 'Description');
        $this->assertSame(0, $workflow->get_step_count(), 'New workflow should not have any steps');

        step::create(workflow: $workflow, title: 'Step 1', description: '');
        $this->assertSame(1, $workflow->get_step_count(), 'Workflow step count should be 1 after first step creation');

        step::create(workflow: $workflow, title: 'Step 2', description: '');
        $this->assertSame(2, $workflow->get_step_count(), 'Workflow step count should be 2 after second step creation');
    }

    /**
     * Tests that empty descriptions are stored as null.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_workflow_create_empty_description_normalized_to_null(): void {
        $this->resetAfterTest();

        $workflow = workflow::create('Workflow', '');
        $this->assertNull($workflow->description, 'Empty description should be persisted as null');
    }

    /**
     * Tests that that creating multiple workflows results in correct sort order.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_creating_multiple_workflows(): void {
        $this->resetAfterTest();

        $workflow1 = workflow::create('Workflow 1', '');
        $workflow2 = workflow::create('Workflow 2', '');
        $workflow3 = workflow::create('Workflow 3', '');

        $this->assertSame(1, $workflow1->sort, 'First workflow sort should be 1');
        $this->assertSame(2, $workflow2->sort, 'Second workflow sort should be 2');
        $this->assertSame(3, $workflow3->sort, 'Third workflow sort should be 3');

        $this->assertSame(
            [$workflow1->id, $workflow2->id, $workflow3->id],
            array_map(fn(workflow $workflow): int => $workflow->id, workflow::get_all()),
            'Unexpected initial workflow order',
        );
        $this->assertSame(3, workflow::get_workflow_count(), 'Workflow count mismatch');
    }

    /**
     * Tests that moving workflows up and down results in correct sort order.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_sorting_workflows(): void {
        $this->resetAfterTest();

        // Prepare workflows to sort.
        $workflow1 = workflow::create('Workflow 1', '');
        $workflow2 = workflow::create('Workflow 2', '');
        $workflow3 = workflow::create('Workflow 3', '');

        // Ensure initial sort order.
        $this->assertSame(
            [$workflow1->id, $workflow2->id, $workflow3->id],
            array_map(fn(workflow $workflow): int => $workflow->id, workflow::get_all()),
            'Unexpected initial workflow order',
        );

        // Move second workflow to the beginning.
        $workflow2->move(sort_move_direction::UP);
        $this->assertSame(1, $workflow2->sort, 'Workflow 2 should now be first');
        $this->assertSame(
            [$workflow2->id, $workflow1->id, $workflow3->id],
            array_map(fn(workflow $workflow): int => $workflow->id, workflow::get_all()),
            'Workflow order is incorrect after moving workflow 2 up',
        );

        // Move second workflow back down.
        $workflow2 = workflow::get_by_id($workflow2->id);
        $workflow2->move(sort_move_direction::DOWN);
        $this->assertSame(2, $workflow2->sort, 'Workflow 2 should now be second again');
        $this->assertSame(
            [$workflow1->id, $workflow2->id, $workflow3->id],
            array_map(fn(workflow $workflow): int => $workflow->id, workflow::get_all()),
            'Workflow order is incorrect after moving workflow 2 down',
        );

        // Ensure that we can not sort beyond boundaries.
        $workflow1 = workflow::get_by_id($workflow1->id);
        $workflow1->move(sort_move_direction::UP);
        $workflow3 = workflow::get_by_id($workflow3->id);
        $workflow3->move(sort_move_direction::DOWN);
        $this->assertSame(
            [$workflow1->id, $workflow2->id, $workflow3->id],
            array_map(fn(workflow $workflow): int => $workflow->id, workflow::get_all()),
            'Workflow order changed after boundary move attempts',
        );
    }

    /**
     * Tests title/description mutators and workflow touch behavior.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_updating_workflow_metadata_and_touch(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare workflow instance.
        $workflow = workflow::create('Workflow', 'Initial description');
        step::create(workflow: $workflow, title: 'Step 1', description: '');
        step::create(workflow: $workflow, title: 'Step 2', description: '');

        // Prime step cache and change modification user.
        $this->assertCount(2, $workflow->steps, 'Expected two cached steps before touch fixture');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Update props and ensure that they got updated within the existing object.
        $workflow->set_title('Updated workflow');
        $workflow->set_description('Updated description');
        $this->assertSame('Updated workflow', $workflow->title, 'Workflow title was not updated on object');
        $this->assertSame('Updated description', $workflow->description, 'Workflow description was not updated on object');

        // Insert one more step directly to keep cached steps stale until touch().
        $DB->insert_record(db_table::WORKFLOW_STEP->value, [
            'workflowid' => $workflow->id,
            'sort' => 3,
            'title' => 'Step 3',
            'description' => null,
        ]);
        $this->assertCount(2, $workflow->steps, 'Step cache should still be stale before touch');

        $beforetouch = $workflow->timemodified;
        sleep(1); // Sleep a second to ensure that timemodified will have changed.
        $workflow->touch();

        // Assert that the workflow metadata was updated.
        $this->assertSame((int) $user->id, $workflow->modifiedby, 'Workflow modifiedby was not updated');
        $this->assertGreaterThanOrEqual($beforetouch, $workflow->timemodified, 'Workflow timemodified was not updated');
        $this->assertCount(3, $workflow->steps, 'Step cache should be refreshed after touch');
    }

    /**
     * Tests workflow validity checks and activation lifecycle.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_workflow_validity_and_activation(): void {
        $this->resetAfterTest();

        $workflow = workflow::create('Workflow', 'Description');
        $this->assertFalse($workflow->is_valid(), 'Workflow without steps should be invalid');

        $this->expectException(\moodle_exception::class);
        $workflow->activate();
    }

    /**
     * Tests activation and deactivation of a valid workflow.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_activate_deactivate_valid_workflow(): void {
        $this->resetAfterTest();

        $workflow = workflow::create('Workflow', 'Description');
        $step = step::create(workflow: $workflow, title: 'Step 1', description: '');
        userdeletefilter::create_instance($step, 'suspension');
        userdeleteaction::create_instance($step, 'suspend');

        $this->assertTrue($workflow->is_valid(), 'Workflow fixture should be valid before activation');
        $this->assertFalse($workflow->active, 'Workflow should be inactive by default');

        $workflow->activate();
        $this->assertTrue($workflow->active, 'Workflow should be active after activation');

        $workflow->deactivate();
        $this->assertFalse($workflow->active, 'Workflow should be inactive after deactivation');
    }

    /**
     * Tests that deactivating a workflow aborts all still active processes.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_deactivate_aborts_active_processes(): void {
        $this->resetAfterTest();

        // Prepare active multi-step workflow with two active processes.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_workflow('Workflow', 'Description', true);
        $steps = $workflow->steps;

        $user1 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user2 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $process1 = process::create((int) $user1->id, $workflow);
        $process2 = process::create((int) $user2->id, $workflow);

        $this->assertSame(process_state::ACTIVE, $process1->state, 'First fixture process should start active');
        $this->assertSame(process_state::ACTIVE, $process2->state, 'Second fixture process should start active');
        $this->assertCount(
            2,
            process::get_active_processes_for_step($steps[0]),
            'Expected two active processes before deactivation'
        );

        // Deactivate workflow and ensure all active processes are aborted.
        $workflow->deactivate();

        $this->assertFalse($workflow->active, 'Workflow should be inactive after deactivation');
        $this->assertSame(
            process_state::ABORTED,
            process::get_by_id($process1->id)->state,
            'First active process should be aborted during workflow deactivation'
        );
        $this->assertSame(
            process_state::ABORTED,
            process::get_by_id($process2->id)->state,
            'Second active process should be aborted during workflow deactivation'
        );
        $this->assertCount(
            0,
            process::get_active_processes_for_step($steps[0]),
            'No active processes should remain in the first step'
        );
        $this->assertCount(
            0,
            process::get_active_processes_for_step($steps[1]),
            'No active processes should remain in the final step'
        );
    }

    /**
     * Tests loading the default workflow into an empty workflow.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_load_default_workflow_on_empty_workflow(): void {
        $this->resetAfterTest();

        $workflow = workflow::create('Workflow', 'Description');
        $workflow->load_default_workflow();

        // Assert basic steps and sub-plugin counters.
        $steps = $workflow->steps;
        $this->assertCount(2, $steps, 'Default workflow should contain two steps');
        $this->assertCount(1, $steps[0]->filters, 'Warning step should contain one filter');
        $this->assertCount(1, $steps[0]->actions, 'Warning step should contain one action');
        $this->assertCount(2, $steps[1]->filters, 'Deletion step should contain two filters');
        $this->assertCount(3, $steps[1]->actions, 'Deletion step should contain three actions');

        // Assert that the title and descriptions are set accordingly.
        $this->assertSame(
            get_string('defaultworkflow_title', 'tool_userautodelete'),
            $workflow->title,
            'Default workflow title was not loaded'
        );
        $this->assertSame(
            get_string('defaultworkflow_desc', 'tool_userautodelete'),
            $workflow->description,
            'Default workflow description was not loaded'
        );

        // Assert that all required settings (including recipient) are populated so the workflow is valid.
        $this->assertTrue($workflow->is_valid(), 'Default workflow must be valid after loading');
    }

    /**
     * Tests that loading default workflow on non-empty workflow requires force.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_load_default_workflow_requires_force_on_non_empty(): void {
        $this->resetAfterTest();

        $workflow = workflow::create('Workflow', 'Description');
        step::create(workflow: $workflow, title: 'Existing step', description: '');

        try {
            $workflow->load_default_workflow();
            $this->fail('Expected moodle_exception when loading default workflow without force');
            // phpcs:ignore
        } catch (\moodle_exception $e) {
        }

        $workflow->load_default_workflow(true);
        $this->assertCount(2, $workflow->steps, 'Forced default workflow load should replace existing steps');
    }

    /**
     * Tests workflow::get_applicable_users_count().
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_get_applicable_users_count(): void {
        $this->resetAfterTest();

        // Prepare workflow fixture and matching/non-matching users.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_simple_suspend_workflow('Workflow', 'Description', false);

        $this->getDataGenerator()->create_user(['suspended' => 1]);
        $this->getDataGenerator()->create_user(['suspended' => 1]);
        $this->getDataGenerator()->create_user(['suspended' => 0]);

        // Add a suspended user already covered by another workflow process.
        $blockeduser = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $otherworkflow = $generator->create_multistep_suspend_workflow('Other workflow', 'Description', true);
        process::create((int) $blockeduser->id, $otherworkflow);

        // Assert that only users matching the first-step filter and without any process are counted.
        $this->assertSame(2, $workflow->get_applicable_users_count(), 'Applicable user count is incorrect');
    }

    /**
     * Tests that a user with an active process is not re-ingested even with mixed history.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_prevent_selection_of_users_with_active_processes_and_aborted_history(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare active workflow and one user that initially matches ingestion filters.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_workflow('Workflow', 'Description', true);
        $user = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Seed process history with one aborted and one active process for the same user.
        $abortedprocess = process::create((int) $user->id, $workflow);
        $abortedprocess->abort();
        $DB->set_field('user', 'suspended', 1, ['id' => $user->id]);
        process::create((int) $user->id, $workflow);

        // Keep the user in a state where they match ingestion but cannot transition.
        $DB->set_field('user', 'suspended', 1, ['id' => $user->id]);

        $this->assertSame(
            2,
            $DB->count_records(db_table::USER_PROCESS->value, ['userid' => (int) $user->id]),
            'Fixture should contain exactly one aborted and one active process before processing'
        );

        // Processing must not try to re-ingest the user and must not throw.
        try {
            $workflow->process();
        } catch (\Throwable $e) {
            $this->fail('Processing should not fail when user has active and aborted process history: ' . $e->getMessage());
        }

        $this->assertSame(
            2,
            $DB->count_records(db_table::USER_PROCESS->value, ['userid' => (int) $user->id]),
            'User with active process should not be re-ingested into the workflow'
        );

        $allprocesses = process::get_user_processes((int) $user->id, includefinished: true, includeaborted: true);
        $activecount = count(array_filter(
            $allprocesses,
            fn(process $process): bool => $process->state === process_state::ACTIVE
        ));
        $abortedcount = count(array_filter(
            $allprocesses,
            fn(process $process): bool => $process->state === process_state::ABORTED
        ));

        $this->assertSame(1, $activecount, 'Exactly one active process should remain after processing');
        $this->assertSame(1, $abortedcount, 'Exactly one aborted process should remain after processing');
    }

    /**
     * Tests that inactive workflows are ignored by workflow::process().
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_ignores_inactive_workflow(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare valid but inactive workflow with one matching user.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_simple_suspend_workflow('Workflow', 'Description', false);
        $user = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Processing an inactive workflow must be a no-op.
        $workflow->process();

        $this->assertSame(
            0,
            $DB->count_records(db_table::USER_PROCESS->value),
            'Inactive workflow should not create any processes'
        );
        $this->assertSame(
            1,
            (int) $DB->get_field('user', 'suspended', ['id' => $user->id]),
            'Inactive workflow should not execute step actions'
        );
    }

    /**
     * Tests that workflow::process() creates action logs for transitioned existing processes.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_logs_transitioned_existing_processes(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare active workflow and one existing process that will transition.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_delete_workflow('Workflow', 'Description', true);
        $user = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $process = process::create((int) $user->id, $workflow);
        $secondstep = $workflow->steps[1];

        $this->assertSame(0, $DB->count_records(db_table::ACTIONLOG->value), 'Unexpected pre-existing action log rows');

        // Process workflow and ensure existing process transitions.
        $workflow->process();
        $this->assertSame(process_state::FINISHED, process::get_by_id($process->id)->state, 'Fixture process should finish');

        // Assert that an action log entry was created for the transitioned process.
        $logs = $DB->get_records(db_table::ACTIONLOG->value, ['workflowid' => $workflow->id]);
        $this->assertCount(1, $logs, 'Expected one positive action log row for transitioned processes');

        $log = reset($logs);
        $this->assertSame($secondstep->id, (int) $log->stepid, 'Action log step ID mismatch for transitioned process');
        $this->assertSame(1, (int) $log->affectedusers, 'Transition log should report exactly one affected user');
        $this->assertSame(
            $secondstep->actions[0]::get_plugin_name(),
            $log->action,
            'Transition log action does not match second step action plugin name'
        );
    }

    /**
     * Tests that workflow::process() creates action logs for newly ingested users.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_logs_newly_ingested_users(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare active workflow and two users matching the initial-step filter.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_simple_suspend_workflow('Workflow', 'Description', true);
        $user1 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user2 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $firststep = $workflow->steps[0];

        $this->assertSame(0, $DB->count_records(db_table::ACTIONLOG->value), 'Unexpected pre-existing action log rows');

        // Process workflow and ingest both users into new processes.
        $workflow->process();

        $this->assertCount(
            1,
            process::get_user_processes((int) $user1->id, includefinished: true),
            'First matching user should have one process after ingestion'
        );
        $this->assertCount(
            1,
            process::get_user_processes((int) $user2->id, includefinished: true),
            'Second matching user should have one process after ingestion'
        );

        // Assert that one matching action log exists for user ingestion.
        $logs = $DB->get_records(db_table::ACTIONLOG->value, [
            'workflowid' => $workflow->id,
            'stepid' => $firststep->id,
        ]);

        $this->assertCount(1, $logs, 'Expected one action log row for newly ingested users');
        $log = reset($logs);
        $this->assertSame(2, (int) $log->affectedusers, 'Number of affacted users is incorrect');
        $this->assertSame(
            $firststep->actions[0]::get_plugin_name(),
            $log->action,
            'Ingestion log action does not match first-step action plugin name'
        );
    }

    /**
     * Tests that workflow::process() progresses existing processes and ingests new users.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_progresses_existing_processes_and_ingests_new_users(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare active multi-step workflow with final deletion step.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_delete_workflow('Workflow', 'Description', true);

        // Seed one existing process and one yet-to-be-ingested matching user.
        $existinguser = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $newuser = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $nonmatchinguser = $this->getDataGenerator()->create_user(['suspended' => 0]);

        $existingprocess = process::create((int) $existinguser->id, $workflow);

        // Process workflow and assert both transition and ingestion effects.
        $workflow->process();

        $existingreloaded = process::get_by_id($existingprocess->id);
        $this->assertSame(
            $workflow->steps[1]->id,
            $existingreloaded->stepid,
            'Existing process did not transition to the second step'
        );
        $this->assertSame(
            process_state::FINISHED,
            $existingreloaded->state,
            'Existing process should finish in the final step'
        );
        $this->assertSame(
            1,
            (int) $DB->get_field('user', 'deleted', ['id' => $existinguser->id]),
            'Final step should delete transitioned user'
        );
        $this->assertCount(
            1,
            process::get_user_processes((int) $existinguser->id, includefinished: true),
            'Transitioned user should not be re-ingested into the same workflow run'
        );

        $newprocesses = process::get_user_processes((int) $newuser->id, includefinished: true);
        $this->assertCount(1, $newprocesses, 'New applicable user should be ingested into the workflow');
        $newprocess = reset($newprocesses);
        $this->assertSame(
            $workflow->steps[0]->id,
            $newprocess->stepid,
            'Newly ingested user should start in first step'
        );
        $this->assertSame(
            process_state::ACTIVE,
            $newprocess->state,
            'Newly ingested user should remain active in first step'
        );
        $this->assertSame(
            0,
            (int) $DB->get_field('user', 'suspended', ['id' => $newuser->id]),
            'Initial step should unsuspend newly ingested user'
        );

        $this->assertEmpty(
            process::get_user_processes((int) $nonmatchinguser->id, includefinished: true),
            'Non-matching user should not be ingested into the workflow'
        );
    }

    /**
     * Tests that requesting a non-existing read-only property throws an exception.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_get_invalid_property_throws(): void {
        $this->resetAfterTest();

        $workflow = workflow::create('Workflow', 'Description');

        $this->expectException(\coding_exception::class);
        $unused = $workflow->nonexistingproperty;
    }

    /**
     * Tests that users with aborted processes can be ingested again.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_reingests_user_after_aborted_process(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare active multi-step workflow and one matching suspended user.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_workflow('Workflow', 'Description', true);
        $user = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Create and abort an initial process for the user.
        $abortedprocess = process::create((int) $user->id, $workflow);
        $abortedprocess->abort();
        $this->assertSame(process_state::ABORTED, $abortedprocess->state, 'Fixture process should be aborted');

        // Restore matching filter state so the user is applicable again.
        $DB->set_field('user', 'suspended', 1, ['id' => $user->id]);

        // Process workflow and ensure a new process is ingested.
        $workflow->process();

        $allprocesses = process::get_user_processes((int) $user->id, includefinished: true, includeaborted: true);
        $this->assertCount(2, $allprocesses, 'User should have historical aborted and newly ingested process records');

        $abortedcount = count(array_filter(
            $allprocesses,
            fn(process $process): bool => $process->state === process_state::ABORTED
        ));
        $this->assertSame(1, $abortedcount, 'Exactly one aborted process should remain');

        $activeprocesses = array_values(array_filter(
            $allprocesses,
            fn(process $process): bool => $process->state === process_state::ACTIVE
        ));
        $this->assertCount(1, $activeprocesses, 'Exactly one new active process should be created');
        $this->assertSame(
            $workflow->steps[0]->id,
            $activeprocesses[0]->stepid,
            'Newly ingested process should start in first workflow step'
        );

        // First-step action should have been executed for the newly ingested process.
        $this->assertSame(
            0,
            (int) $DB->get_field('user', 'suspended', ['id' => $user->id]),
            'Re-ingested user should be unsuspended by first-step action'
        );
    }

    /**
     * Tests that cleanup_processes() aborts only timed-out active processes.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_cleanup_processes_aborts_only_timed_out_active_processes(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare active workflow with two steps so first step has a timeout.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_workflow('Workflow', 'Description', true);
        $firststep = $workflow->steps[0];

        $timedoutuser = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $freshuser = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $finisheduser = $this->getDataGenerator()->create_user(['suspended' => 1]);

        $timedoutprocess = process::create((int) $timedoutuser->id, $workflow);
        $freshprocess = process::create((int) $freshuser->id, $workflow);
        $finishedprocess = process::create((int) $finisheduser->id, $workflow);

        // Make one process timed-out active, one fresh active, and one old but finished.
        $oldtimestamp = time() - $firststep->timeoutsec - 30;
        $DB->update_record(db_table::USER_PROCESS->value, [
            'id' => $timedoutprocess->id,
            'timemodified' => $oldtimestamp,
        ]);
        $DB->update_record(db_table::USER_PROCESS->value, [
            'id' => $finishedprocess->id,
            'state' => process_state::FINISHED->value,
            'timemodified' => $oldtimestamp,
        ]);

        $workflow->cleanup_processes();

        $this->assertSame(
            process_state::ABORTED,
            process::get_by_id($timedoutprocess->id)->state,
            'Timed-out active process should be aborted by cleanup'
        );
        $this->assertSame(
            process_state::ACTIVE,
            process::get_by_id($freshprocess->id)->state,
            'Fresh active process should remain active after cleanup'
        );
        $this->assertSame(
            process_state::FINISHED,
            process::get_by_id($finishedprocess->id)->state,
            'Finished process should not be changed by cleanup'
        );
    }

    /**
     * Tests that get_applicable_users_count() respects user_records_postfilter().
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_get_applicable_users_count_respects_postfilter(): void {
        require_once(__DIR__ . '/fixtures/filter_postfilterblock/userdeletefilter.php');

        $this->resetAfterTest();

        // Prepare inactive single-step workflow with a suspension SQL-filter.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_simple_suspend_workflow('Workflow', 'Description', false);
        $firststep = $workflow->steps[0];

        $user1 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user2 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user3 = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Add postfilterblock filter that blocks user3.
        userdeletefilter::create_instance($firststep, 'postfilterblock', ['blockeduserids' => (string) $user3->id]);

        // All three pass SQL, but only two survive the post-filter.
        $this->assertSame(2, $workflow->get_applicable_users_count(), 'Post-filter must reduce the applicable user count');
    }

    /**
     * Provides data for post-filter tests.
     *
     * @return array<string, array<bool>> Data sets for the test.
     */
    public static function provide_withsurvivors_flag(): array {
        return [
            "with survivors" => [true],
            "without survivors" => [false],
        ];
    }

    /**
     * Tests that workflow::process() applies user_records_postfilter() during user ingestion.
     *
     * @covers \tool_userautodelete\workflow
     * @dataProvider provide_withsurvivors_flag
     *
     * @param bool $withsurvivors If true, post-filter will be setup to allow some users to survive.
     * If false, all users will be rejected by the post-filter.
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_applies_postfilter_during_ingestion(bool $withsurvivors): void {
        require_once(__DIR__ . '/fixtures/filter_postfilterblock/userdeletefilter.php');

        $this->resetAfterTest();

        // Prepare active single-step workflow with a suspension SQL-filter.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_simple_suspend_workflow('Workflow', 'Description', true);
        $firststep = $workflow->steps[0];

        $user1 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user2 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user3 = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Add postfilterblock filter that blocks user3 from being ingested.
        userdeletefilter::create_instance($firststep, 'postfilterblock', [
            'blockeduserids' => $withsurvivors
                ? "{$user3->id}"
                : "{$user1->id},{$user2->id},{$user3->id}",
        ]);

        $workflow->process();

        // Single-step workflows finish processes immediately on creation, so includefinished is required.
        if ($withsurvivors) {
            $this->assertCount(
                1,
                process::get_user_processes((int) $user1->id, includefinished: true),
                'User 1 should be ingested into the workflow'
            );
            $this->assertCount(
                1,
                process::get_user_processes((int) $user2->id, includefinished: true),
                'User 2 should be ingested into the workflow'
            );
        } else {
            $this->assertEmpty(
                process::get_user_processes((int) $user1->id, includefinished: true),
                'User 1 must not be ingested because the post-filter blocks them'
            );
            $this->assertEmpty(
                process::get_user_processes((int) $user2->id, includefinished: true),
                'User 2 must not be ingested because the post-filter blocks them'
            );
        }
        $this->assertEmpty(
            process::get_user_processes((int) $user3->id, includefinished: true),
            'User 3 must not be ingested because the post-filter blocks them'
        );
    }

    /**
     * Tests that workflow::process() does not transition a user rejected by user_records_postfilter().
     *
     * @covers \tool_userautodelete\workflow
     * @dataProvider provide_withsurvivors_flag
     *
     * @param bool $withsurvivors If true, post-filter will be setup to allow some users to survive.
     * If false, all users will be rejected by the post-filter.
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_does_not_transition_user_rejected_by_postfilter(bool $withsurvivors): void {
        global $DB;
        require_once(__DIR__ . '/fixtures/filter_postfilterblock/userdeletefilter.php');

        $this->resetAfterTest();

        // Prepare active two-step workflow: step 1 unsuspends, step 2 deletes (filter: suspended = 0).
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_delete_workflow('Workflow', 'Description', true);

        // Create two suspended users and seed them into step 1 (the creation unsuspends them).
        $user1 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user2 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $process1 = process::create((int) $user1->id, $workflow);
        $process2 = process::create((int) $user2->id, $workflow);

        // Both users are now unsuspended (step-1 action) and active in step 1.
        $this->assertSame(process_state::ACTIVE, $process1->state, 'Fixture process 1 should be active in step 1');
        $this->assertSame(process_state::ACTIVE, $process2->state, 'Fixture process 2 should be active in step 1');

        // Attach post-filter to step 2 that blocks user2 from transitioning.
        userdeletefilter::create_instance($workflow->steps[1], 'postfilterblock', [
            'blockeduserids' => $withsurvivors
                ? "{$user2->id}"               // User 1 survives filter. User 1 is deleted.
                : "{$user1->id},{$user2->id}", // User 1 and user 2 are blocked by the filter. Nothing is deleted.
        ]);

        $workflow->process();

        if ($withsurvivors) {
            // User 2 was blocked by post-filter, user 1 survided. So user 1 should advance to the deletion step.
            $this->assertSame(
                1,
                (int) $DB->get_field('user', 'deleted', ['id' => $user1->id]),
                'User 1 must be deleted after transitioning through the final step'
            );
            $this->assertSame(
                process_state::FINISHED,
                process::get_by_id($process1->id)->state,
                'Process 1 must be finished after the final step'
            );
        } else {
            $this->assertSame(
                0,
                (int) $DB->get_field('user', 'deleted', ['id' => $user1->id]),
                'User 1 must not be deleted after transitioning through the final step'
            );
            $this->assertSame(
                process_state::ACTIVE,
                process::get_by_id($process1->id)->state,
                'Process 1 must remain active because the post-filter blocked the transition'
            );
            $this->assertSame(
                $workflow->steps[0]->id,
                process::get_by_id($process1->id)->stepid,
                'Process 1 must still be in step 1 after being rejected by the post-filter'
            );
        }

        // User 2 is always blocked by the post-filter so should stay in any case.
        $this->assertSame(
            0,
            (int) $DB->get_field('user', 'deleted', ['id' => $user2->id]),
            'User 2 must not be deleted because the post-filter blocked the transition'
        );
        $this->assertSame(
            process_state::ACTIVE,
            process::get_by_id($process2->id)->state,
            'Process 2 must remain active because the post-filter blocked the transition'
        );
        $this->assertSame(
            $workflow->steps[0]->id,
            process::get_by_id($process2->id)->stepid,
            'Process 2 must still be in step 1 after being rejected by the post-filter'
        );
    }

    /**
     * Tests that cleanup_processes() is a no-op when no process timed out.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_cleanup_processes_noop_without_timed_out_processes(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare active workflow and a fresh active process in first step.
        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_workflow('Workflow', 'Description', true);
        $user = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $process = process::create((int) $user->id, $workflow);

        $freshstatebefore = process::get_by_id($process->id)->state;
        $freshmodifiedbefore = (int) $DB->get_field(db_table::USER_PROCESS->value, 'timemodified', ['id' => $process->id]);

        $workflow->cleanup_processes();

        $freshreloaded = process::get_by_id($process->id);
        $freshmodifiedafter = (int) $DB->get_field(db_table::USER_PROCESS->value, 'timemodified', ['id' => $process->id]);

        $this->assertSame($freshstatebefore, $freshreloaded->state, 'Cleanup should not change state when nothing timed out');
        $this->assertSame(
            $freshmodifiedbefore,
            $freshmodifiedafter,
            'Cleanup should not update timemodified when no process timed out'
        );
    }

    /**
     * Tests that cleanup_processes() creates a PROCESS_TIMEOUT actionlog entry for each step with timed-out processes.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_cleanup_processes_logs_timeout_events(): void {
        global $DB;

        $this->resetAfterTest();

        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_workflow('Workflow', 'Description', true);
        $firststep = $workflow->steps[0];

        $user1 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user2 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user3 = $this->getDataGenerator()->create_user(['suspended' => 1]);

        $timedoutprocess1 = process::create((int) $user1->id, $workflow);
        $timedoutprocess2 = process::create((int) $user2->id, $workflow);
        process::create((int) $user3->id, $workflow);

        // Push two processes beyond the timeout threshold.
        $oldtimestamp = time() - $firststep->timeoutsec - 30;
        $DB->update_record(db_table::USER_PROCESS->value, ['id' => $timedoutprocess1->id, 'timemodified' => $oldtimestamp]);
        $DB->update_record(db_table::USER_PROCESS->value, ['id' => $timedoutprocess2->id, 'timemodified' => $oldtimestamp]);

        $this->assertSame(0, $DB->count_records(db_table::ACTIONLOG->value), 'No actionlog rows should exist before cleanup');

        $workflow->cleanup_processes();

        $logs = $DB->get_records(db_table::ACTIONLOG->value);
        $this->assertCount(1, $logs, 'Exactly one actionlog entry expected for the timed-out step');

        $log = reset($logs);
        $this->assertSame(log_event::PROCESS_TIMEOUT->value, $log->action, 'Log entry must use the PROCESS_TIMEOUT event name');
        $this->assertSame($workflow->id, (int) $log->workflowid, 'Log entry must reference the correct workflow');
        $this->assertSame($firststep->id, (int) $log->stepid, 'Log entry must reference the step that had timed-out processes');
        $this->assertSame(2, (int) $log->affectedusers, 'Log entry must count exactly the two timed-out processes');
    }

    /**
     * Tests that an action failure during ingestion does not abort remaining users and that
     * the action log counts only the users that were ingested successfully.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_ingestion_failure_does_not_abort_remaining_users(): void {
        global $DB;
        require_once(__DIR__ . '/fixtures/action_failforuser/userdeleteaction.php');

        $this->resetAfterTest();
        $this->preventResetByRollback();

        // Create three suspended users. User B (the middle one) will fail during ingestion.
        $usera = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $userb = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $userc = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Build a single-step workflow whose only action fails for user B.
        $workflow = workflow::create('Workflow', '');
        $firststep = step::create(workflow: $workflow, title: 'Step 1', description: '');
        userdeletefilter::create_instance($firststep, 'suspension', ['suspended' => true]);
        userdeleteaction::create_instance($firststep, 'failforuser', ['failuserids' => (string) $userb->id]);
        $workflow->activate();

        try {
            $workflow->process();
        } catch (\Throwable $e) {
            $this->fail("workflow->process() must not throw when a per-user action fails: {$e->getMessage()}");
        }

        // Users A and C must have been ingested despite B failing.
        $this->assertCount(
            1,
            process::get_user_processes((int) $usera->id, includefinished: true),
            'User A should have been ingested despite user B failing'
        );
        $this->assertEmpty(
            process::get_user_processes((int) $userb->id, includefinished: true),
            'User B must not have a process because its ingestion action failed'
        );
        $this->assertCount(
            1,
            process::get_user_processes((int) $userc->id, includefinished: true),
            'User C should have been ingested despite user B failing'
        );

        // Action log must reflect only the two successfully ingested users.
        $logs = $DB->get_records(db_table::ACTIONLOG->value);
        $this->assertCount(1, $logs, 'Exactly one action log entry expected for the ingestion step');
        $log = reset($logs);
        $this->assertSame(2, (int) $log->affectedusers, 'Action log must count only the two successfully ingested users');
        $this->assertSame($firststep->id, (int) $log->stepid, 'Action log entry must reference the ingestion step');
    }

    /**
     * Tests that when all ingestion actions fail no process records and no action log entries are created.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_ingestion_total_failure_creates_no_action_log(): void {
        global $DB;
        require_once(__DIR__ . '/fixtures/action_failforuser/userdeleteaction.php');

        $this->resetAfterTest();
        $this->preventResetByRollback();

        // Create two suspended users, both of which will fail during ingestion.
        $usera = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $userb = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Build a single-step workflow whose action fails for all applicable users.
        $workflow = workflow::create('Workflow', '');
        $firststep = step::create(workflow: $workflow, title: 'Step 1', description: '');
        userdeletefilter::create_instance($firststep, 'suspension', ['suspended' => true]);
        userdeleteaction::create_instance($firststep, 'failforuser', [
            'failuserids' => implode(',', [(int) $usera->id, (int) $userb->id]),
        ]);
        $workflow->activate();

        try {
            $workflow->process();
        } catch (\Throwable $e) {
            $this->fail("workflow->process() must not throw when all ingestion actions fail: {$e->getMessage()}");
        }

        $this->assertSame(
            0,
            $DB->count_records(db_table::USER_PROCESS->value),
            'No process records should exist when all ingestion actions fail'
        );
        $this->assertSame(
            0,
            $DB->count_records(db_table::ACTIONLOG->value),
            'No action log entries should be written when no users are successfully ingested'
        );
    }

    /**
     * Tests that an action failure during transition does not abort remaining processes and that
     * the action log counts only the processes that transitioned successfully.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_transition_failure_does_not_abort_remaining_processes(): void {
        global $DB;
        require_once(__DIR__ . '/fixtures/action_failforuser/userdeleteaction.php');

        $this->resetAfterTest();
        $this->preventResetByRollback();

        // Create three suspended users. User B will fail during transition.
        $usera = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $userb = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $userc = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Build a two-step workflow: step 1 unsuspends on ingestion; step 2 fails for user B on transition.
        $workflow = workflow::create('Workflow', '');
        $firststep = step::create(workflow: $workflow, title: 'Step 1', description: '');
        userdeletefilter::create_instance($firststep, 'suspension', ['suspended' => true]);
        userdeleteaction::create_instance($firststep, 'unsuspend');

        $secondstep = step::create(workflow: $workflow, title: 'Step 2', description: '');
        userdeletefilter::create_instance($secondstep, 'suspension', ['suspended' => false]);
        userdeleteaction::create_instance($secondstep, 'failforuser', ['failuserids' => (string) $userb->id]);

        $workflow->activate();

        // Pre-seed active processes in step 1. The unsuspend action runs, so all users become unsuspended.
        $processa = process::create((int) $usera->id, $workflow);
        $processb = process::create((int) $userb->id, $workflow);
        $processc = process::create((int) $userc->id, $workflow);

        try {
            $workflow->process();
        } catch (\Throwable $e) {
            $this->fail("workflow->process() must not throw when a per-process action fails: {$e->getMessage()}");
        }

        // A and C must have transitioned to the final step; B must remain in step 1.
        $reloadeda = process::get_by_id($processa->id);
        $this->assertSame($secondstep->id, $reloadeda->stepid, 'User A must have transitioned to step 2');
        $this->assertSame(process_state::FINISHED, $reloadeda->state, 'User A process must be finished after the final step');

        $reloadedb = process::get_by_id($processb->id);
        $this->assertSame($firststep->id, $reloadedb->stepid, 'User B must remain in step 1 after transition failure');
        $this->assertSame(process_state::ACTIVE, $reloadedb->state, 'User B process must still be active after transition failure');

        $reloadedc = process::get_by_id($processc->id);
        $this->assertSame($secondstep->id, $reloadedc->stepid, 'User C must have transitioned to step 2');
        $this->assertSame(process_state::FINISHED, $reloadedc->state, 'User C process must be finished after the final step');

        // Action log must count only the two successfully transitioned processes.
        $logs = $DB->get_records(db_table::ACTIONLOG->value);
        $this->assertCount(1, $logs, 'Exactly one action log entry expected for the transition step');
        $log = reset($logs);
        $this->assertSame(2, (int) $log->affectedusers, 'Action log must count only the two successfully transitioned processes');
        $this->assertSame($secondstep->id, (int) $log->stepid, 'Action log entry must reference the transition target step');
    }

    /**
     * Tests that when all transition actions fail no action log entries are created and
     * all processes remain in their original step.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_process_transition_total_failure_creates_no_action_log(): void {
        global $DB;
        require_once(__DIR__ . '/fixtures/action_failforuser/userdeleteaction.php');

        $this->resetAfterTest();
        $this->preventResetByRollback();

        // Create two suspended users, both of which will fail during transition.
        $usera = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $userb = $this->getDataGenerator()->create_user(['suspended' => 1]);

        // Build a two-step workflow where step 2's action fails for all pre-seeded users.
        $workflow = workflow::create('Workflow', '');
        $firststep = step::create(workflow: $workflow, title: 'Step 1', description: '');
        userdeletefilter::create_instance($firststep, 'suspension', ['suspended' => true]);
        userdeleteaction::create_instance($firststep, 'unsuspend');

        $secondstep = step::create(workflow: $workflow, title: 'Step 2', description: '');
        userdeletefilter::create_instance($secondstep, 'suspension', ['suspended' => false]);
        userdeleteaction::create_instance($secondstep, 'failforuser', [
            'failuserids' => implode(',', [(int) $usera->id, (int) $userb->id]),
        ]);

        $workflow->activate();

        // Pre-seed active processes in step 1 (unsuspend action runs for both users).
        $processa = process::create((int) $usera->id, $workflow);
        $processb = process::create((int) $userb->id, $workflow);

        try {
            $workflow->process();
        } catch (\Throwable $e) {
            $this->fail("workflow->process() must not throw when all transition actions fail: {$e->getMessage()}");
        }

        // Both processes must remain in step 1 unchanged.
        $this->assertSame(
            $firststep->id,
            process::get_by_id($processa->id)->stepid,
            'User A process must remain in step 1 after total transition failure'
        );
        $this->assertSame(
            $firststep->id,
            process::get_by_id($processb->id)->stepid,
            'User B process must remain in step 1 after total transition failure'
        );
        $this->assertSame(
            0,
            $DB->count_records(db_table::ACTIONLOG->value),
            'No action log entries should be written when no processes transition successfully'
        );
    }

    /**
     * Tests that deactivate() creates PROCESS_ABORT_WORKFLOW_DEACTIVATED actionlog entries per step.
     *
     * @covers \tool_userautodelete\workflow
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_deactivate_logs_workflow_deactivated_events(): void {
        global $DB;

        $this->resetAfterTest();

        $generator = $this->get_userautodelete_generator();
        $workflow = $generator->create_multistep_suspend_workflow('Workflow', 'Description', true);
        $firststep = $workflow->steps[0];

        $user1 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $user2 = $this->getDataGenerator()->create_user(['suspended' => 1]);
        process::create((int) $user1->id, $workflow);
        process::create((int) $user2->id, $workflow);

        $this->assertSame(0, $DB->count_records(db_table::ACTIONLOG->value), 'No actionlog rows should exist before deactivation');

        $workflow->deactivate();

        $logs = $DB->get_records(db_table::ACTIONLOG->value);
        $this->assertCount(1, $logs, 'Exactly one actionlog entry expected (one step had active processes)');

        $log = reset($logs);
        $this->assertSame(
            log_event::PROCESS_ABORT_WORKFLOW_DEACTIVATED->value,
            $log->action,
            'Log entry must use the PROCESS_ABORT_WORKFLOW_DEACTIVATED event name'
        );
        $this->assertSame($workflow->id, (int) $log->workflowid, 'Log entry must reference the correct workflow');
        $this->assertSame($firststep->id, (int) $log->stepid, 'Log entry must reference the step that had active processes');
        $this->assertSame(2, (int) $log->affectedusers, 'Log entry must count both aborted processes');
    }

    /**
     * Tests that cleanup_processes() does not abort processes that just missed
     * a delay-based transition by a few seconds, but still aborts processes
     * that exceed the step timeout including its grace period.
     *
     * @covers \tool_userautodelete\workflow
     * @covers \tool_userautodelete\step
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_cleanup_processes_respects_timeout_grace_period(): void {
        global $DB;

        $this->resetAfterTest();

        // Prepare active workflow with a delay filter in step 2.
        $delaysec = DAYSECS * 30;
        $workflow = $this->get_userautodelete_generator()->create_lastaccess_lifecycle_workflow(delaysec: $delaysec);
        $firststep = $workflow->steps[0];

        $lastaccess = time() - YEARSECS - DAYSECS;
        $delayeduser = $this->getDataGenerator()->create_user(['lastaccess' => $lastaccess]);
        $timedoutuser = $this->getDataGenerator()->create_user(['lastaccess' => $lastaccess]);
        $delayedprocess = process::create((int) $delayeduser->id, $workflow);
        $timedoutprocess = process::create((int) $timedoutuser->id, $workflow);

        // Process misses the transition by a few seconds and must stay in step 1.
        $DB->update_record(db_table::USER_PROCESS->value, [
            'id' => $delayedprocess->id,
            'timemodified' => time() - $delaysec + 5,
        ]);
        $workflow->process();
        $this->assertSame(
            $firststep->id,
            process::get_by_id($delayedprocess->id)->stepid,
            'Process must not transition before the delay has passed'
        );

        // Once the delay has passed, cleanup must not abort the process before the workflow had a chance to transition it.
        $DB->update_record(db_table::USER_PROCESS->value, [
            'id' => $delayedprocess->id,
            'timemodified' => time() - $delaysec - HOURSECS,
        ]);
        $workflow->cleanup_processes();
        $this->assertSame(
            process_state::ACTIVE,
            process::get_by_id($delayedprocess->id)->state,
            'Cleanup must not abort a process that is still within the timeout grace period'
        );

        // The next workflow run must transition and finish the process.
        $workflow->process();
        $this->assertSame(
            process_state::FINISHED,
            process::get_by_id($delayedprocess->id)->state,
            'Process must transition to the final step after the delay has passed'
        );

        // Processes exceeding the timeout including the grace period must still be aborted.
        $DB->update_record(db_table::USER_PROCESS->value, [
            'id' => $timedoutprocess->id,
            'timemodified' => time() - $firststep->timeoutsec - 30,
        ]);
        $workflow->cleanup_processes();
        $this->assertSame(
            process_state::ABORTED,
            process::get_by_id($timedoutprocess->id)->state,
            'Cleanup must abort processes that exceed the timeout including the grace period'
        );
    }
}
