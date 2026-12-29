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
 * Test page for Behat. Shows a table of videos that is modified by the hook callback of this plugin.
 *
 * The hook callback only reacts to the url of the overview page of block_opencast, so the same url is set here.
 * Login and access checks are the same as in the overview page. The table is created with the renderer of the block.
 *
 * @package    oermod_opencast
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2026 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_opencast\local\massaction_helper;
use oermod_opencast\api_helper;
use tool_opencast\local\settings_api;

require_once(__DIR__ . '/../../../../../../../config.php');

defined('BEHAT_SITE_RUNNING') || die();

require_once($CFG->libdir . '/tablelib.php');

$courseid = required_param('id', PARAM_INT);
$url = new moodle_url('/blocks/opencast/index.php', ['courseid' => $courseid]);
$PAGE->set_url($url);
require_login($courseid, false);
require_capability('block/opencast:viewunpublishedvideos', context_course::instance($courseid));

$PAGE->set_title('Videos');
$PAGE->set_heading($COURSE->fullname);

$instance = settings_api::get_default_ocinstance()->id;
$renderer = $PAGE->get_renderer('block_opencast');
$massaction = new massaction_helper();
$headers = [
    $massaction->render_master_checkbox(),
    get_string('htitle', 'block_opencast'),
    get_string('hvisibility', 'block_opencast'),
    get_string('haction', 'block_opencast'),
];

echo $OUTPUT->header();
foreach ($DB->get_records('tool_opencast_series', ['courseid' => $courseid]) as $series) {
    $table = $renderer->create_videos_tables(
        'opencast-videos-table-' . $series->series,
        $headers,
        ['select', 'title', 'visibility', 'action'],
        $url
    );
    foreach (api_helper::load_videos($courseid) as $video) {
        $table->add_data([
            $massaction->render_item_checkbox($video),
            $video->identifier,
            $renderer->render_change_visibility_icon($instance, $courseid, $video->identifier, $renderer::VISIBLE),
            $renderer->render_delete_event_icon($instance, $courseid, $video->identifier),
        ]);
    }
    $table->finish_html();
}
echo $OUTPUT->footer();
