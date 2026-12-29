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
 * Open Educational Resources Plugin
 *
 * @package    oermod_opencast
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2017-2022 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace oermod_opencast;

use local_oer\modules\element;
use local_oer\modules\elements;

/**
 * Test module_test
 *
 * The functions write_to_source and set_element_to_release are only wrapper functions.
 * The functionality is tested in api_helper_test. The functions are part of the interface
 * a subplugin of local_oer has to implement. But for better code readability API functions
 * have been separated from the module class in this subplugin.
 *
 * @covers \oermod_opencast\module
 */
final class module_test extends \advanced_testcase {
    /**
     * Test set up.
     *
     * @return void
     */
    public function setUp(): void {
        parent::setUp();
        require_once(__DIR__ . '/helper/testcourse.php');
        $this->resetAfterTest(true);
        $this->setAdminUser();
    }

    /**
     * Tear down static caches.
     *
     * @return void
     */
    public function tearDown(): void {
        \oermod_opencast\api_helper::reset_api();
        $testcourse = new \oermod_opencast\testcourse();
        $testcourse->reset_json_response();
        parent::tearDown();
    }

    /**
     * Test send_missing_videos function.
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_load_elements(): void {
        set_config('addpeopleandroles', 1, 'oermod_opencast');

        $testcourse = new \oermod_opencast\testcourse();
        $course = $testcourse->generate_testcourse_with_opencast_series($this->getDataGenerator());

        $testcourse->set_json_response_for_testapi('api_events_byseries_series_1.json', 'get');
        $testcourse->set_testapi();

        $identifier1 = $testcourse->generate_opencast_identifier('abcd-abcd-abcd-abcd');
        $identifier2 = $testcourse->generate_opencast_identifier('abcd-abcd-abcd-abce');

        $module = new module();
        $elements = $module->load_elements($course->id);
        $this->assertCount(2, $elements);
        $this->assertEquals(elements::class, get_class($elements));

        $element1 = $elements->current();
        $elements->next();
        $element2 = $elements->current();

        $this->assertEquals(element::class, get_class($element1));
        $this->assertEquals($identifier1, $element1->get_identifier());
        $this->assertEquals('https://test-opencast.de/paella/ui/watch.html?id=1234-1234-1234-1234-1234', $element1->get_source());
        $info1 = $element1->get_information();
        $this->assertCount(3, $info1, 'Series, Origin and Duration are set.');
        foreach ($info1 as $info) {
            $found = false;
            if ($info->get_area() == 'Duration') {
                $found = true;
                $this->assertEquals('10s', $info->get_name());
                $this->assertEquals('10000', $info->get_raw_data());
            }
        }
        $this->assertTrue($found);

        $this->assertEquals(element::class, get_class($element2));
        $this->assertEquals($identifier2, $element2->get_identifier());
        $this->assertEquals('https://test-opencast.de/play/abcd-abcd-abcd-abce', $element2->get_source());
        $info2 = $element2->get_information();
        $this->assertCount(3, $info2, 'Series, Origin and Duration are set.');

        $testcourse->reset_json_response();
        api_helper::reset_api();
        $testcourse->set_json_response_for_testapi('api_events_byseries_series_1_empty.json', 'get');
        $testcourse->set_testapi();
        $elements = $module->load_elements($course->id);
        $this->assertEmpty($elements);
        $this->assertEquals(elements::class, get_class($elements));
    }

    /**
     * Test writable_fields function.
     *
     * @return void
     */
    public function test_writable_fields(): void {
        $module = new module();
        $fields = $module->writable_fields();
        $this->assertCount(1, $fields);
        $this->assertCount(2, $fields[0]);
        $this->assertEquals('license', $fields[0][0]);
        $this->assertEquals('moodle', $fields[0][1]);
    }

    /**
     * Test supported_licences function
     *
     * @return void
     * @throws \dml_exception
     */
    public function test_supported_licences(): void {
        global $DB;
        $licences = $DB->get_records('license', ['enabled' => 1], '', 'shortname');
        $module = new module();
        $supported = $module->supported_licences();
        foreach ($supported as $licence) {
            $this->assertArrayHasKey($licence, $licences);
        }
        $this->assertCount(count($licences), $supported);
    }

    /**
     * Test supported_roles function
     *
     * @return void
     */
    public function test_supported_roles(): void {
        $module = new module();
        $roles = $module->supported_roles();
        $this->assertCount(3, $roles);

        $this->assertCount(4, $roles[0]);
        $this->assertEquals(module::ROLES[2], $roles[0][0]);
        $this->assertEquals('rightsholder', $roles[0][1]);
        $this->assertEquals('oermod_opencast', $roles[0][2]);
        $this->assertEquals(module::ROLE_REQUIRED, $roles[0][3]);

        $this->assertCount(3, $roles[1]);
        $this->assertEquals(module::ROLES[0], $roles[1][0]);
        $this->assertEquals('presenter', $roles[1][1]);
        $this->assertEquals('oermod_opencast', $roles[1][2]);

        $this->assertCount(3, $roles[2]);
        $this->assertEquals(module::ROLES[1], $roles[2][0]);
        $this->assertEquals('contributor', $roles[2][1]);
        $this->assertEquals('oermod_opencast', $roles[2][2]);
    }

    /**
     * Load the elements of a course with one video.
     *
     * @param array $values Values of the video that differ from the default
     * @return elements
     */
    private function load_video(array $values): elements {
        $eventsapi = $this->createMock(\OpencastApi\Rest\OcEventsApi::class);
        $video = (object) ($values + [
            'identifier' => 'abcd',
            'title' => 'Video',
            'license' => 'CC-BY',
            'processing_state' => 'SUCCEEDED',
            'series' => '',
            'presenter' => ['Ada Lovelace'],
            'contributor' => ['Grace Hopper'],
            'rightsholder' => 'University',
            'publications' => [(object) ['url' => 'https://example.com/play/abcd', 'media' => []]],
        ]);
        $eventsapi->method('getBySeries')->willReturn(['code' => 200, 'reason' => 'OK', 'body' => [$video]]);
        $testcourse = new testcourse();
        $course = $testcourse->generate_testcourse_with_opencast_series($this->getDataGenerator());
        $testcourse->set_events_api($eventsapi);
        return (new module())->load_elements($course->id);
    }

    /**
     * Test that only videos that can be watched are loaded.
     *
     * @return void
     */
    public function test_load_elements_not_ready(): void {
        $this->assertCount(1, $this->load_video([]));
        $this->assertCount(0, $this->load_video(['processing_state' => 'RUNNING']));
        $this->assertCount(0, $this->load_video(['publications' => []]));
    }

    /**
     * Test the licence and the people of a video.
     *
     * @return void
     */
    public function test_load_elements_values(): void {
        set_config('addpeopleandroles', 1, 'oermod_opencast');
        $element = $this->load_video([])->current();
        $this->assertSame('Video', $element->get_title());
        $this->assertSame('cc-4.0', $element->get_license());
        $this->assertSame(element::OERTYPE_EXTERNAL, $element->get_type());
        $people = [];
        foreach ($element->get_people() as $person) {
            $people[$person->role] = $person->fullname;
        }
        $this->assertSame(
            ['Presenter' => 'Ada Lovelace', 'Contributor' => 'Grace Hopper', 'Rightsholder' => 'University'],
            $people
        );

        set_config('addpeopleandroles', 0, 'oermod_opencast');
        $element = $this->load_video(['license' => 'custom'])->current();
        $this->assertSame([], $element->get_people());
        $this->assertSame('unknown', $element->get_license());
    }

    /**
     * Durations of the media files in milliseconds and the expected text.
     *
     * @return array
     */
    public static function duration_provider(): array {
        return [
            'Not set' => [[], null],
            'Zero' => [[0], null],
            'Not a number' => [['abc'], null],
            'Seconds' => [[59999], '59s'],
            'Exactly one minute' => [[60000], '1min'],
            'Minutes and seconds, longest file is used' => [[1000, 125000, 'abc', 3000], '2min 5s'],
            'More than one hour' => [[3661000], '61min 1s'],
        ];
    }

    /**
     * Test the duration of a video.
     *
     * @dataProvider duration_provider
     * @param array $durations
     * @param string|null $expected
     * @return void
     */
    public function test_load_elements_duration(array $durations, ?string $expected): void {
        $media = array_map(static fn($duration): \stdClass => (object) ['duration' => $duration], $durations);
        $media[] = new \stdClass();
        $elements = $this->load_video(['publications' => [(object) ['url' => 'https://example.com/play', 'media' => $media]]]);
        $result = null;
        foreach ($elements->current()->get_information() as $information) {
            if ($information->get_metadatafield() == 'duration') {
                $result = $information->get_name();
            }
        }
        $this->assertSame($expected, $result);
    }

    /**
     * Test that the wrapper functions use the values of the element.
     *
     * @return void
     */
    public function test_wrapper_functions(): void {
        $element = $this->load_video([])->current();
        $eventsapi = $this->createMock(\OpencastApi\Rest\OcEventsApi::class);
        $eventsapi->expects($this->once())->method('updateMetadata')
            ->with('abcd', api_helper::METADATATYPE, '[{"id":"license","value":"CC-BY"}]')
            ->willReturn(['code' => 403]);
        $eventsapi->expects($this->once())->method('getAcl')
            ->with('abcd')
            ->willReturn(['code' => 404, 'reason' => 'Not Found']);
        (new testcourse())->set_events_api($eventsapi);
        $module = new module();
        $module->write_to_source($element);
        $this->assertFalse($module->set_element_to_release($element));
    }
}
