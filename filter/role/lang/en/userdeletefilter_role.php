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
 * @package     userdeletefilter_role
 * @category    string
 * @copyright   2026 Niels Gandraß <niels@gandrass.de>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore
defined('MOODLE_INTERNAL') || die(); // @codeCoverageIgnore

$string['pluginname'] = 'Role';
$string['privacy:metadata'] = 'This plugin does not store any personal data.';
$string['setting_inverted'] = 'Inverted';
$string['setting_inverted_help'] = 'If this option is set to yes, only users that have <b>none of the above selected roles assigned in any context</b> will be targeted. If set to no, users that have <b>at least one of the above selected roles assigned in any context</b> will be targeted.';
$string['setting_roleids'] = 'Roles';
$string['setting_roleids_help'] = 'Select one or more roles. A user is affected by this filter if at least one of the selected roles is assigned to them. Role assignments are checked regardless of the context level of the assignments. This means, that filtering for manager users, both global as well as course-level manager users will be affected.';
