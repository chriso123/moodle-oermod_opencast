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
 * Steps definitions and page names for Behat.
 *
 * @package    oermod_opencast
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2026 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

use tool_opencast\local\api_testable;

/**
 * Steps definitions and page names for Behat.
 *
 * @package    oermod_opencast
 * @copyright  2026 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_oermod_opencast extends behat_base {
    /**
     * Convert page names to URLs for steps like 'When I am on the "[identifier]" "[page type]" page'.
     *
     * Recognised page names are:
     * | pagetype | name meaning | description                                    |
     * | Fixture  | Course name  | Test page that shows the output of this plugin |
     *
     * @param string $type identifies which type of page this is, e.g. 'Fixture'.
     * @param string $identifier identifies the particular page, e.g. 'Course 1'.
     * @return moodle_url the corresponding URL.
     * @throws Exception with a meaningful error message if the specified page cannot be found.
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        switch (strtolower($type)) {
            case 'fixture':
                return new moodle_url(
                    '/local/oer/modules/opencast/tests/behat/fixtures/videos.php',
                    ['id' => $this->get_course_id($identifier)]
                );
            default:
                throw new Exception("Unrecognised page type '{$type}'");
        }
    }

    /**
     * Add the responses of Opencast that are necessary for this plugin to the test api of tool_opencast.
     *
     * A custom step is necessary, because the step of block_opencast only loads the responses of the block.
     * The names of the files are listed in tests/fixtures/api_calls.
     *
     * @Given the following Opencast responses for OER exist:
     * @param \Behat\Gherkin\Node\TableNode $responses Table with the columns method and file
     */
    public function the_following_opencast_responses_exist(\Behat\Gherkin\Node\TableNode $responses): void {
        foreach ($responses->getHash() as $row) {
            $path = __DIR__ . '/../fixtures/api_calls/' . $row['method'] . '/' . $row['file'] . '.json';
            $call = json_decode(file_get_contents($path), false, 512, JSON_THROW_ON_ERROR);
            api_testable::add_json_response(
                $call->resource,
                $row['method'],
                (int) ($call->status ?? 200),
                empty($call->body) ? null : json_encode($call->body),
                empty($call->params) ? '' : json_encode($call->params),
                empty($call->headers) ? [] : json_encode($call->headers)
            );
        }
    }
}
