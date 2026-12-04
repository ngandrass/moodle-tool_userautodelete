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
 * @package     userdeleteaction_mail
 * @category    string
 * @copyright   2026 Niels Gandraß <niels@gandrass.de>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore
defined('MOODLE_INTERNAL') || die(); // @codeCoverageIgnore

$string['error_customrecipient_invalid'] = 'The custom recipient email address is not valid.';
$string['error_customrecipient_required'] = 'A recipient email address is required when the recipient type is set to "Custom address".';
$string['error_unknown_variables'] = 'The following variable references are unknown and cannot be resolved: {$a}. Fix or remove them before saving.';
$string['pluginname'] = 'Send Mail';
$string['privacy:metadata'] = 'This plugin does not store any personal data.';
$string['setting_customrecipient'] = 'Custom recipient address';
$string['setting_customrecipient_help'] = 'The email address to deliver the message to. Only used when the recipient type is set to "Custom address". Variable placeholders are not supported in this field.';
$string['setting_message'] = 'Message';
$string['setting_message_help'] = 'The body of the email that will be sent to the user. You can use all available formatting options as well as the variables listed below.

<strong>Available variables:</strong>

<ul>
<li><code>{{user.id}}</code> – User\'s numeric ID</li>
<li><code>{{user.username}}</code> – Username</li>
<li><code>{{user.firstname}}</code> – First name</li>
<li><code>{{user.lastname}}</code> – Last name</li>
<li><code>{{user.email}}</code> – Email address</li>
<li><code>{{user.idnumber}}</code> – User\'s ID number</li>
<li><code>{{user.institution}}</code> – Institution</li>
<li><code>{{user.timecreated}}</code> – Account creation date and time</li>
<li><code>{{user.lastaccess}}</code> – Last access date and time</li>
<li><code>{{user.lastaccessrelative}}</code> – Relative time since last access</li>
<li><code>{{user.lastip}}</code> – Last IP address</li>
<li><code>{{user.city}}</code> – City</li>
<li><code>{{user.country}}</code> – Country code</li>
</ul>
<hr>
<ul>
<li><code>{{site.name}}</code> – Site full name</li>
<li><code>{{site.shortname}}</code> – Site short name</li>
<li><code>{{site.supportemail}}</code> – Site support email address</li>
</ul>
<hr>
<ul>
<li><code>{{urls.home}}</code> – Site base URL</li>
<li><code>{{urls.login}}</code> – Login page URL</li>
<li><code>{{urls.profile}}</code> – Target user profile URL</li>
<li><code>{{urls.support}}</code> – Contact site support URL</li>
</ul>';
$string['setting_recipient'] = 'Recipient';
$string['setting_recipient_admins'] = 'Site administrators';
$string['setting_recipient_custom'] = 'Custom address';
$string['setting_recipient_help'] = 'Controls who receives the email.';
$string['setting_recipient_user'] = 'User';
$string['setting_subject'] = 'Subject';
$string['setting_subject_help'] = 'Subject of the email that will be sent to the user. You can use all available formatting options as well as the variables listed below.

<strong>Available variables:</strong>

<ul>
<li><code>{{user.id}}</code> – User\'s numeric ID</li>
<li><code>{{user.username}}</code> – Username</li>
<li><code>{{user.firstname}}</code> – First name</li>
<li><code>{{user.lastname}}</code> – Last name</li>
<li><code>{{user.email}}</code> – Email address</li>
<li><code>{{user.idnumber}}</code> – User\'s ID number</li>
<li><code>{{user.institution}}</code> – Institution</li>
<li><code>{{user.timecreated}}</code> – Account creation date and time</li>
<li><code>{{user.lastaccess}}</code> – Last access date and time</li>
<li><code>{{user.lastaccessrelative}}</code> – Relative time since last access</li>
<li><code>{{user.lastip}}</code> – Last IP address</li>
<li><code>{{user.city}}</code> – City</li>
<li><code>{{user.country}}</code> – Country code</li>
</ul>
<hr>
<ul>
<li><code>{{site.name}}</code> – Site full name</li>
<li><code>{{site.shortname}}</code> – Site short name</li>
<li><code>{{site.supportemail}}</code> – Site support email address</li>
</ul>
<hr>
<ul>
<li><code>{{urls.home}}</code> – Site base URL</li>
<li><code>{{urls.login}}</code> – Login page URL</li>
<li><code>{{urls.profile}}</code> – Target user profile URL</li>
<li><code>{{urls.support}}</code> – Contact site support URL</li>
</ul>';
$string['subject_or_message_empty'] = 'The email subject and message must not be empty.';
