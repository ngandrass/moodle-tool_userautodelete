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
 * @package     userdeletefilter_lastaccess
 * @category    string
 * @copyright   2026 Niels Gandraß <niels@gandrass.de>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore
defined('MOODLE_INTERNAL') || die(); // @codeCoverageIgnore

$string['negative_thresholdsec'] = 'The threshold must be greater than zero.';
$string['pluginname'] = 'Last access';
$string['privacy:metadata'] = 'This plugin does not store any personal data.';
$string['setting_thresholdsec'] = 'Threshold';
$string['setting_thresholdsec_help'] = 'The amount of time a user has to be inactive (no site visit / login) before it is considered by this filter. For any user with at least one previous login, this filter checks the last access date. For freshly created users that never logged into the site yet, the registration date will be checked instead.';
