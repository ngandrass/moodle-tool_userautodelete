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

$string['negative_thresholdsec'] = 'Der Schwellenwert muss größer als null sein.';
$string['pluginname'] = 'Letzter Zugriff';
$string['privacy:metadata'] = 'Dieses Plugin speichert keine personenbezogenen Daten.';
$string['setting_thresholdsec'] = 'Schwellenwert';
$string['setting_thresholdsec_help'] = 'Die Zeitspanne die Nutzer inaktiv sein müssen (kein Besuch der Seite / kein Login), bevor sie von diesem Filter berücksichtigt werden. Für alle Nutzer mit mindestens einem vorherigen Login überprüft dieser Filter das Datum des letzten Zugriffs. Für frisch erstellte Nutzer, die sich noch nie auf der Seite angemeldet haben, wird stattdessen das Registrierungsdatum überprüft.';
