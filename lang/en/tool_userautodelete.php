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
 * Plugin strings are defined here.
 *
 * @package     tool_userautodelete
 * @category    string
 * @copyright   2026 Niels Gandraß <niels@gandrass.de>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore
defined('MOODLE_INTERNAL') || die(); // @codeCoverageIgnore

$string['a'] = '{$a}';
$string['abort_process'] = 'Abort process';
$string['abort_process_warning'] = 'You are about to abort the active workflow process for <b>{$a}</b>. The user will be removed from the workflow. They may re-enter automatically on the next scheduled execution if they still match the first step\'s filters. Are you sure you want to continue?';
$string['aborted'] = 'Aborted';
$string['action'] = 'Action';
$string['action_is_invalid'] = 'This action is currently invalid and must be fixed before the workflow can be enabled.';
$string['actions'] = 'Actions';
$string['active_processes'] = '{$a} active process(es)';
$string['add_action'] = 'Add action';
$string['add_action_desc'] = 'Click on the action you want to add to the workflow step.';
$string['add_filter'] = 'Add filter';
$string['add_filter_desc'] = 'Click on the filter you want to add to the workflow step.';
$string['add_step'] = 'Add step';
$string['affected_users'] = 'Affected users';
$string['back_to_overview'] = 'Back to overview';
$string['back_to_settings'] = 'Back to settings';
$string['back_to_workflow'] = 'Back to workflow';
$string['can_not_activate_invalid_workflow'] = 'This workflow contains invalid steps and can therefore not be enabled right now. Please fix the issues and try again.';
$string['can_not_dryrun_invalid_workflow'] = 'This workflow contains invalid steps. Therefore, we can not perform a dry run right now. Please fix the issue and try again.';
$string['can_not_edit_active_workflow'] = 'Active workflows must be disabled before they can be edited.';
$string['cannot_abort_inactive_process'] = 'Cannot abort a process that is not active.';
$string['cant_modify_instance_settings_of_active_workflow'] = 'Can not modify instance settings of an active workflow.';
$string['cant_modify_readonly_instance_settings'] = 'Can not modify instance settings in read-only mode.';
$string['create_default_workflow'] = 'Create new default workflow';
$string['create_default_workflow_desc'] = 'A pre-created workflow that first warns inactive users and only deletes them after a grace period.';
$string['create_empty_workflow'] = 'Create empty workflow';
$string['create_empty_workflow_desc'] = 'A new workflow without any steps, actions, or filters. This allows you to create a custom workflow from scratch.';
$string['create_new_workflow'] = 'Create new workflow';
$string['defaultworkflow_delete_step_desc'] = 'Deletes users that have been inactive for a long time.';
$string['defaultworkflow_delete_step_title'] = 'Delete inactive users';
$string['defaultworkflow_deletemail_message'] = '<p>Hello {{user.firstname}} {{user.lastname}},</p><p>your account on <a href="{{urls.home}}">{{site.name}}</a> has been deleted due to inactivity. This deletion happened in accordance with our data protection policy.</p><p>If you would like to use {{site.shortname}} again, please create a new account at <a href="{{urls.home}}">{{urls.home}}</a>.</p><p>Kind regards,<br>Your {{site.name}} team</p>';
$string['defaultworkflow_deletemail_subject'] = '{{site.shortname}}: Your account has been deleted';
$string['defaultworkflow_desc'] = 'Sends inactive users a warning email and deletes them after a grace period, if users did not return.';
$string['defaultworkflow_title'] = 'Default workflow';
$string['defaultworkflow_warning_step_desc'] = 'Sends a warning mail to inactive users. Users are selected by the given filter criteria.';
$string['defaultworkflow_warning_step_title'] = 'Warn inactive users';
$string['defaultworkflow_warningmail_message'] = '<p>Hello {{user.firstname}} {{user.lastname}},</p><p>your account on <a href="{{urls.home}}">{{site.name}}</a> has been inactive for the last three years. To keep your account, please <strong><a href="{{urls.login}}">log in now</a></strong>. Without a login, your account will be deleted in the next 30 days according to our data protection policy.</p><p>If you no longer need your account, you can ignore this message.</p><p>Kind regards,<br>Your {{site.name}} team</p><p>If you need help, please visit <a href="{{urls.support}}">{{urls.support}}</a>.</p>';
$string['defaultworkflow_warningmail_subject'] = '{{site.shortname}}: Please log in to keep your account!';
$string['delete_action'] = 'Delete action';
$string['delete_filter'] = 'Delete filter';
$string['delete_step'] = 'Delete step';
$string['delete_step_warning'] = 'You are about to delete a step. This will also delete all actions and filters that are part of it. Are you sure you want to continue?';
$string['delete_workflow'] = 'Delete workflow';
$string['delete_workflow_warning'] = '<p>You are about to <b>permanently delete a workflow</b>. This will remove all active users from this workflow and delete all associated steps, including their filters and actions. Are you sure that you want to continue?</p><p>Instead of deleting, you can simply disable an existing workflow on its workflow inspection page. This will stop users from being processed by this workflow without deleting the workflow definition and settings.</p>';
$string['deleted'] = 'Deleted';
$string['description'] = 'Description';
$string['disable_workflow'] = 'Disable workflow';
$string['disable_workflow_warning'] = '<p>You are about to disable the workflow listed below. No new users will be processed until the workflow is enabled again. This does not affect other active workflows. Disabling the workflow will also terminate all active user processes at their current state.</p><p>The workflow can be re-enabled at any point in the future, however, all applicable user will start from the first step again. Are you sure you want to disable this workflow now?</p>';
$string['dry_run'] = 'Dry-run';
$string['dry_run_explanation'] = '<p>Below you will find all users that would be ingested by this workflow upon execution. None of the users is actually ingested at this point, so you can safely inspect the list to verify that the workflow is configured correctly.</p><p>Please note, that a single user can only be part of a single workflow at any point in time. Therefore, only users that match the defined filter criteria of the first workflow step and are not yet part of any workflow are listed below.</p>';
$string['edit_action'] = 'Edit action';
$string['edit_filter'] = 'Edit filter';
$string['edit_step'] = 'Edit step';
$string['edit_workflow'] = 'Edit workflow';
$string['enable_workflow'] = 'Enable workflow';
$string['enable_workflow_warning'] = '<p>You are about to enable the workflow listed below. This will prevent any further changes to the workflow steps, actions, and filters until it is disabled again. The workflow can be disabled at any point in the future, however, all active user processes will be terminated at their current state when disabling a workflow.</p><p>Once a workflow is active, applicable users will be processed according to the workflow definition. Are you sure you want to enable this workflow now?</p>';
$string['filter'] = 'Filter';
$string['filter_is_invalid'] = 'This filter is invalid and must be fixed before the workflow can be enabled.';
$string['filter_log_entries'] = 'Filter log entries';
$string['filters'] = 'Filters';
$string['finished'] = 'Finished';
$string['id'] = 'ID';
$string['in_step_since'] = 'In step since';
$string['in_workflow_since'] = 'In workflow since';
$string['inactivity_warning'] = 'Inactivity warning';
$string['invalid_action'] = 'Invalid action.';
$string['invalid_initial_workflow_step'] = 'The given initial step does not belong to the target workflow.';
$string['invalid_target_workflow_step'] = 'The target step does not belong to the same workflow as the current step of the process.';
$string['last_check'] = 'Last check';
$string['log_event_process_abort_manual'] = 'Process aborted (manual)';
$string['log_event_process_abort_workflow_deactivated'] = 'Process aborted (workflow deactivated)';
$string['log_event_process_timeout'] = 'Process timed out';
$string['log_filter_all_steps'] = 'All steps';
$string['log_filter_all_workflows'] = 'All workflows';
$string['log_filter_apply'] = 'Apply filter';
$string['log_filter_reset'] = 'Reset';
$string['logs'] = 'Logs';
$string['manage_workflow'] = 'Manage workflow';
$string['manage_workflow_desc'] = 'This page displays a single user lifecycle workflow and allows you to edit it. Each workflow is composed of steps that each have filters and actions. The filters define a set of criteria for user selection and timing. The actions define what should happen to the user accounts that enter the given step.';
$string['manage_workflows'] = 'Manage workflows';
$string['manage_workflows_desc'] = 'All currently existing workflows are listed here.';
$string['need_help_check_docs'] = 'Need help? Check out the comprehensive <a href="https://moodleuserlifecycle.gandrass.de/" target="_blank">online documentation</a> for this plugin.';
$string['newworkflow_desc'] = 'This is a freshly created workflow';
$string['newworkflow_title'] = 'New workflow';
$string['next_check'] = 'Next check';
$string['next_check_never'] = 'Never (plugin disabled)';
$string['next_check_would'] = 'Would check';
$string['no_workflows_exist_yet_create_one'] = 'Currently no workflows exist yet. You can create a new workflow using the buttons below.';
$string['no_workflows_exist_yet_details'] = 'For beginners, it is suggested to create a new default workflow instead of an empty one. The default workflow targets users that have been inactive for a long time and sends them a warning email. If users do not log back in within a grace period, their accounts are deleted and anonymized (PII removal). If you wan\'t to define every step, filter, and action yourself, you can create an empty workflow instead.';
$string['open_online_help'] = 'Open online help';
$string['plugin_disabled_skipping_execution'] = 'Plugin is disabled globally, skipping execution.';
$string['pluginname'] = 'User Lifecycle Management';
$string['privacy:metadata:tool_userautodelete_process'] = 'Information about users that are part of a user lifecycle workflow.';
$string['privacy:metadata:tool_userautodelete_process:state'] = 'The current state of the user process.';
$string['privacy:metadata:tool_userautodelete_process:stepid'] = 'The ID of the workflow step the user is currently in.';
$string['privacy:metadata:tool_userautodelete_process:timecreated'] = 'The time the user entered the workflow.';
$string['privacy:metadata:tool_userautodelete_process:timemodified'] = 'The time the user process was last updated.';
$string['privacy:metadata:tool_userautodelete_process:userid'] = 'The ID of the user that is part of the workflow process.';
$string['privacy:metadata:tool_userautodelete_workflow'] = 'Information about who created and last modified user lifecycle workflows.';
$string['privacy:metadata:tool_userautodelete_workflow:createdby'] = 'The ID of the user who created the workflow.';
$string['privacy:metadata:tool_userautodelete_workflow:modifiedby'] = 'The ID of the user who last modified the workflow.';
$string['process'] = 'Process';
$string['process_already_terminated'] = 'The process has already been terminated and can not be processed any further.';
$string['process_unfinished_no_next_step'] = 'The process is not finished, but no next step could be found.';
$string['processes'] = 'Processes';
$string['recovered'] = 'Recovered';
$string['reltime_prefix_ago'] = '';
$string['reltime_prefix_in'] = 'in';
$string['reltime_suffix_ago'] = 'ago';
$string['reltime_suffix_in'] = '';
$string['required_setting_is_unset'] = 'At least one required setting is not set. Please make sure to fill in all required fields and try again.';
$string['selection_filters'] = 'Selection filters';
$string['setting_enable'] = 'Enable plugin';
$string['setting_enable_desc'] = 'Enables or disables the plugin globally. If this is disabled, no action will be performed, even if some workflows are activated.';
$string['setting_plugin_desc'] = '<p>This plugin manages the full lifecycle of Moodle user accounts using freely configurable, multi-step workflows.</p><p>Each workflow can consist of multiple steps with one or more filters (e.g. last access, authentication method, role assignment, ...) that determine which users are selected, and actions (e.g. send email, suspend, delete, ...) that are executed when a user enters a step. This allows building simple as well as sophisticated user lifecycle workflows, i.e., warn inactive users, suspend them after a grace period, and finally delete their accounts in a GDPR-compliant way. A built-in dry-run mode and action log let administrators safely preview and audit all automated activity. The default filters and actions can easily be extended by further subplugins.</p>';
$string['setting_task_execution_interval'] = 'Check interval';
$string['setting_task_execution_interval_button'] = 'Configure check interval';
$string['setting_task_execution_interval_desc'] = 'The check for inactive users is performed using a scheduled task that is executed via the Moodle cron. You can configure the interval at which it runs by clicking the following button.';
$string['state'] = 'State';
$string['step'] = 'Step';
$string['step_is_invalid'] = 'This step is invalid and must be fixed before the workflow can be enabled. Each step must have at least one filter and one action assigned. Please also make sure that all filters and actions are properly configured.';
$string['step_processes_none'] = 'No user processes found for this step.';
$string['steps'] = 'Steps';
$string['subplugin_class_not_found'] = 'The subplugin class {$a} could not be found.';
$string['subplugin_has_no_instance_settings'] = 'This subplugin does not have any instance-specific settings.';
$string['subplugin_not_found'] = 'The subplugin {$a} is not installed or not enabled.';
$string['subplugintype_userdeleteaction'] = 'User lifecycle action';
$string['subplugintype_userdeleteaction_plural'] = 'User lifecycle actions';
$string['subplugintype_userdeletefilter'] = 'User lifecycle filter';
$string['subplugintype_userdeletefilter_plural'] = 'User lifecycle filters';
$string['task_cleanup'] = 'Cleanup';
$string['task_executeworkflows'] = 'Execute workflows';
$string['title'] = 'Title';
$string['unnamed'] = 'Unnamed';
$string['user_already_in_workflow'] = 'The user is already part of an active workflow process.';
$string['user_processes'] = 'User processes';
$string['userdeleteaction_execution_failed'] = 'Execution of action {$a} failed.';
$string['users_to_delete'] = 'Users to delete';
$string['users_to_warn'] = 'Users to warn';
$string['view_action'] = 'View action';
$string['view_filter'] = 'View filter';
$string['view_user_processes'] = 'View user processes';
$string['warned'] = 'Warned';
$string['workflow'] = 'Workflow';
$string['workflow_inactive'] = 'The workflow is not active.';
$string['workflow_invalid'] = 'This workflow is invalid. Please fix all issues before enabling it.';
$string['workflow_not_empty'] = 'This workflow already contains steps and can therefore not be replaced by the default workflow.';
$string['workflow_stat_processes_in_steps'] = '{$a->active} active ({$a->finished} finished) process(es) in {$a->steps} step(s)';
$string['workflow_stat_processes_multiline'] = '{$a->active} active<br>{$a->finished} finished';
$string['workflow_title_required'] = 'A workflow title is required.';
$string['workflows'] = 'Workflows';
$string['workflows_plugin_disabled_warning'] = 'At least one workflow is active, but the plugin is <b>globally disabled</b>. Enable it in the <a href="{$a}">plugin settings</a> to allow workflow execution.';
