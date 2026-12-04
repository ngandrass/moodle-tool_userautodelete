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
 * Collection of workflow management operations
 *
 * @package     tool_userautodelete
 * @copyright   2026 Niels Gandraß <niels@gandrass.de>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use tool_userautodelete\form\workflow_delete_form;
use tool_userautodelete\form\workflow_disable_form;
use tool_userautodelete\form\workflow_enable_form;
use tool_userautodelete\local\type\sort_move_direction;
use tool_userautodelete\local\util\adminpage_util;
use tool_userautodelete\step;
use tool_userautodelete\workflow;

require_once(__DIR__ . '/../../../config.php');
require_once("{$CFG->libdir}/adminlib.php");

global $CFG, $DB, $OUTPUT, $PAGE, $SITE, $USER;

require_admin();

// Request parameters.
$workflowid = optional_param('id', null, PARAM_INT);
$action = optional_param('action', null, PARAM_ALPHA);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

// Setup page as sub-admin page of workflows overview.
// This does not use admin_externalpage_setup as we do not want these detail
// pages to be accessible via the default admin navigation tree since these
// always require valid parameters.
adminpage_util::admin_hidden_externalpage_setup(
    section: 'tool_userautodelete_workflow',
    title: get_string('manage_workflow', 'tool_userautodelete'),
    url: new moodle_url('/admin/tool/userautodelete/manageworkflow.php', ['id' => $workflowid, 'action' => $action]),
    parentsection: 'tool_userautodelete_workflows'
);

// Get requested workflow.
if ($action != 'add') {
    $workflow = workflow::get_by_id($workflowid);
}

// Handle actions.
$output = '';
if ($action == 'enable') {
    if (!$workflow->is_valid()) {
        throw new moodle_exception('can_not_activate_invalid_workflow', 'tool_userautodelete');
    }

    $enableform = new workflow_enable_form();
    if ($enableform->is_submitted()) {
        if (!$enableform->is_cancelled()) {
            $workflow->activate();
        }
    } else {
        $output = $enableform->render();
    }
} else if ($action == 'disable') {
    $disableform = new workflow_disable_form();
    if ($disableform->is_submitted()) {
        if (!$disableform->is_cancelled()) {
            $workflow->deactivate();
        }
    } else {
        $output = $disableform->render();
    }
} else if ($action == 'delete') {
    $deleteform = new workflow_delete_form();
    if ($deleteform->is_submitted()) {
        if (!$deleteform->is_cancelled()) {
            $workflow->delete();
        }
    } else {
        $output = $deleteform->render();
    }
} else if ($action == 'moveup') {
    require_sesskey();
    $workflow->move(sort_move_direction::UP);
} else if ($action == 'movedown') {
    require_sesskey();
    $workflow->move(sort_move_direction::DOWN);
} else if ($action == 'edit') {
    require_sesskey();
    $workflow->set_title(required_param('title', PARAM_TEXT));
    $workflow->set_description(required_param('description', PARAM_TEXT));
} else if ($action == 'addstep') {
    require_sesskey();
    if ($workflow->active) {
        throw new moodle_exception('can_not_edit_active_workflow', 'tool_userautodelete');
    }

    step::create($workflow);
} else if ($action == 'add') {
    require_sesskey();

    // Create new workflow with an empty step.
    $workflow = workflow::create(
        get_string('newworkflow_title', 'tool_userautodelete'),
        get_string('newworkflow_desc', 'tool_userautodelete')
    );

    // Populate workflow according to args.
    if (optional_param('loaddefault', 0, PARAM_BOOL)) {
        $workflow->load_default_workflow();
    } else {
        step::create($workflow);
    }

    // Redirect user into workflow editing mask.
    redirect(new moodle_url(
        '/admin/tool/userautodelete/workflow.php',
        ['id' => $workflow->id, 'action' => 'edit']
    ));
} else {
    throw new moodle_exception('invalid_action', 'tool_userautodelete');
}

// Handle redirects.
if (!$output) {
    if (!empty($returnurl)) {
        redirect(new moodle_url($returnurl));
    } else {
        redirect(new moodle_url('/admin/tool/userautodelete/workflow.php', ['id' => $workflowid]));
    }
}

// Output page if not redirected.
echo $OUTPUT->header();
echo $output;
echo $OUTPUT->footer();
