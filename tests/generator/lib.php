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
 * OER subplugin for loading opencast videos
 *
 * Data generator for PHPUnit and Behat tests.
 *
 * @package    oermod_opencast
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2026 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_oer\identifier;
use local_oer\modules\element;
use tool_opencast\local\settings_api;

/**
 * Class oermod_opencast_generator
 */
class oermod_opencast_generator extends component_generator_base {
    /**
     * Create a released video.
     *
     * Only the last part of a release is created, the snapshot in local_oer. Opencast is not contacted.
     *
     * @param array $data Required: courseid and video (identifier of the video in Opencast). Optional: title
     * @return stdClass Record of local_oer_snapshot
     */
    public function create_released_video(array $data): stdClass {
        global $DB, $USER;
        $instance = settings_api::get_apiurl(settings_api::get_default_ocinstance()->id);
        $record = (object) [
            'courseid' => $data['courseid'],
            'identifier' => identifier::compose('opencast', $instance, 'video', 'identifier', $data['video']),
            'title' => $data['title'] ?? 'Test video',
            'context' => 1,
            'license' => 'cc-4.0',
            'language' => 'en',
            'resourcetype' => 1,
            'coursemetadata' => '[]',
            'releasehash' => hash('sha256', $data['video']),
            'releasenumber' => 1,
            'type' => element::OERTYPE_EXTERNAL,
            'usermodified' => $USER->id,
            'timecreated' => time(),
            'timemodified' => time(),
        ];
        $record->id = $DB->insert_record('local_oer_snapshot', $record);
        return $record;
    }
}
