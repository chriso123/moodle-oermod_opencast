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

/**
 * Test hook_callbacks_test
 *
 * @covers \oermod_opencast\hook_callbacks
 * @covers ::oermod_opencast_before_footer
 */
final class hook_callbacks_test extends \advanced_testcase {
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
     * Test inject_javascript_to_block_opencast function.
     *
     * This test creates a mock of the page_requirements_manager. This class tracks
     * all things a page require. Then we tell it that the oermod_opencast javascript
     * is expected.
     * So this test checks if the amd module is present in the page object.
     * As the page object properties are read-only, a reflection class is used and the
     * page_requirements_manager is replaced in page object with the mock.
     *
     * TODO: write also a behat test for this functionality.
     *
     * @return void
     * @throws ReflectionException
     * @throws dml_exception
     */
    public function test_inject_javascript_to_block_opencast(): void {
        global $PAGE, $COURSE;
        $testcourse = new \oermod_opencast\testcourse();
        $course = $testcourse->generate_testcourse_with_opencast_series($this->getDataGenerator());
        $COURSE = $course;
        $identifer = $testcourse->generate_opencast_identifier('abcd-abcd-abcd-abcd-abcd');
        $testcourse->insert_to_snapshot_table($course->id, $identifer);

        $PAGE->set_url('/blocks/opencast/index.php', ['courseid' => $course->id, 'ocinstance' => 1]);
        $PAGE->set_pagelayout('incourse');

        $mockrequires = $this->createMock(\page_requirements_manager::class);
        $mockrequires->expects($this->once())
            ->method('js_call_amd')
            ->with('oermod_opencast/preventdelete-lazy', 'init');

        $reflection = new \ReflectionClass($PAGE);
        $property = $reflection->getProperty('_requires');
        $originalrequires = $property->getValue($PAGE);
        $property->setValue($PAGE, $mockrequires);
        \oermod_opencast\hook_callbacks::inject_javascript_to_block_opencast();
        $property->setValue($PAGE, $originalrequires);
    }

    /**
     * Call a function and return the JavaScript modules added to the page.
     *
     * @param string $url
     * @param \stdClass $course
     * @param callable $callback
     * @return array
     */
    private function get_javascript_calls(string $url, \stdClass $course, callable $callback): array {
        global $PAGE, $COURSE;
        $COURSE = $course;
        $PAGE = new \moodle_page();
        $PAGE->set_course($course);
        $PAGE->set_url($url);
        $calls = [];
        $requires = $this->createMock(\page_requirements_manager::class);
        $requires->method('js_call_amd')->willReturnCallback(
            static function (string $module, ?string $function = null, array $params = []) use (&$calls): void {
                $calls[$module] = $params;
            }
        );
        $property = new \ReflectionProperty(\moodle_page::class, '_requires');
        $property->setAccessible(true);
        $property->setValue($PAGE, $requires);
        $callback();
        return $calls;
    }

    /**
     * Test that only released videos of the course are added.
     *
     * @return void
     */
    public function test_inject_javascript_data(): void {
        $testcourse = new testcourse();
        $course = $testcourse->generate_testcourse_with_opencast_series($this->getDataGenerator());
        $video = $testcourse->generate_opencast_identifier('abcd');
        $testcourse->insert_to_snapshot_table($course->id, $video);
        $testcourse->insert_to_snapshot_table($course->id, $testcourse->generate_identifier('file'));
        $testcourse->insert_to_snapshot_table($course->id + 1, $testcourse->generate_opencast_identifier('other'));

        $callback = [hook_callbacks::class, 'inject_javascript_to_block_opencast'];
        $expected = ['oermod_opencast/preventdelete-lazy' => ['released' => [
            'series' => ['1234-1234-1234-1234-1234'],
            'videos' => [$video => ['videoid' => 'abcd', 'title' => 'Unit test']],
        ]]];
        $this->assertSame($expected, $this->get_javascript_calls('/blocks/opencast/index.php', $course, $callback));
        $this->assertSame([], $this->get_javascript_calls('/course/view.php', $course, $callback));

        // Legacy callback for Moodle versions without hooks.
        require_once(__DIR__ . '/../lib.php');
        $callback = 'oermod_opencast_before_footer';
        $this->assertSame($expected, $this->get_javascript_calls('/blocks/opencast/index.php', $course, $callback));
    }

    /**
     * Test the access rules added to the link of opencast studio.
     *
     * @return void
     */
    public function test_extend_opencast_studio_url_parameters(): void {
        $course = $this->getDataGenerator()->create_course();
        set_config('enable_opencast_studio_link_1', 1, 'block_opencast');
        set_config('roles_1', json_encode([
            ['rolename' => 'ROLE_ADMIN', 'actions' => 'write,read'],
            ['rolename' => '[COURSEID]_Instructor', 'actions' => 'write,read'],
            ['rolename' => '[COURSEID]_Learner', 'actions' => 'read'],
        ]), 'block_opencast');
        $callback = [hook_callbacks::class, 'extend_opencast_studio_url_parameters'];
        $acl = ['ROLE_ADMIN' => ['read', 'write'], $course->id . '_Instructor' => ['read', 'write']];
        $expected = ['oermod_opencast/extend_opencast_studio-lazy' => [['upload.acl' => json_encode($acl)]]];
        $this->assertSame($expected, $this->get_javascript_calls('/blocks/opencast/index.php', $course, $callback));
        $this->assertSame($expected, $this->get_javascript_calls('/course/view.php', $course, $callback));
        $this->assertSame([], $this->get_javascript_calls('/course/edit.php', $course, $callback));

        set_config('enable_opencast_studio_link_1', 0, 'block_opencast');
        $this->assertSame([], $this->get_javascript_calls('/course/view.php', $course, $callback));
    }
}
