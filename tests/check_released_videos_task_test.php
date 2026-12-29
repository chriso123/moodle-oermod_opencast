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

use oermod_opencast\task\check_released_videos_task;

/**
 * Test check_released_videos_task
 *
 * @covers \oermod_opencast\task\check_released_videos_task
 */
final class check_released_videos_task_test extends \advanced_testcase {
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
        set_config('enabledmodplugins', 'folder,resource,opencast', 'local_oer');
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
     * Test get_name.
     *
     * @return void
     */
    public function test_get_name(): void {
        $task = new check_released_videos_task();
        $this->assertEquals(get_string('check_released_videos_task', 'oermod_opencast'), $task->get_name());
    }

    /**
     * Test inject_javascript_to_block_opencast function.
     *
     * The used functions are already tested in the other unit tests.
     * This runs through the task and checks if everything is called appropriately.
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_execute(): void {
        /*
         * When using postgres database, the messages get buffered because the whole test environment runs inside
         * a database transaction. So we use the following function to tell Moodle not to use a transaction but
         * to clean up by deleting the new database entries. This test will be a bit slower then.
         */
        $this->preventResetByRollback();

        $testcourse = new \oermod_opencast\testcourse();
        $course = $testcourse->generate_testcourse_with_opencast_series($this->getDataGenerator());
        $identifier = $testcourse->generate_opencast_identifier('abcd-abcd-abcd-abcd');
        $testcourse->insert_to_snapshot_table($course->id, $identifier);
        $identifier = $testcourse->generate_opencast_identifier('abcd-abcd-abcd-abce');
        $testcourse->insert_to_snapshot_table($course->id, $identifier);
        $testcourse->set_json_response_for_testapi('api_events_acl_success.json', 'get');
        $testcourse->set_json_response_for_testapi('api_events_updateacl_success.json', 'put');
        $testcourse->set_json_response_for_testapi('api_workflows_updatemetadata_success.json', 'post');
        $testcourse->set_json_response_for_testapi('api_events_metadata.json', 'get');
        $testcourse->set_json_response_for_testapi('api_events_metadata.json', 'put');
        $testcourse->set_testapi();

        $this->run_execute();

        $testcourse->reset_json_response();
        api_helper::reset_api();
        $testcourse->set_json_response_for_testapi('api_events_acl_fail.json', 'get');
        $testcourse->set_testapi();

        $this->run_execute();

        $testcourse->reset_json_response();
        api_helper::reset_api();
        $testcourse->set_json_response_for_testapi('api_events_acl_success_w_anon.json', 'get');
        $testcourse->set_testapi();

        $this->run_execute();

        $testcourse->reset_json_response();
        api_helper::reset_api();
        $testcourse->set_json_response_for_testapi('api_events_acl_success.json', 'get');
        $testcourse->set_json_response_for_testapi('api_events_updateacl_success.json', 'put');
        $testcourse->set_json_response_for_testapi('api_workflows_updatemetadata_fail.json', 'post');
        $testcourse->set_json_response_for_testapi('api_events_metadata.json', 'get');
        $testcourse->set_json_response_for_testapi('api_events_metadata.json', 'put');
        $testcourse->set_testapi();

        $this->run_execute();
    }

    /**
     * This function is used multiple times in the test_execute method.
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    private function run_execute(): void {
        $sink = $this->redirectEmails();
        $task = new check_released_videos_task();
        $task->execute();
        $messages = $sink->get_messages();
        $sink->close();
        $this->assertCount(1, $messages);
    }

    /**
     * Access rules and licence of a released video and the expected error in the message.
     *
     * @return array
     */
    public static function video_provider(): array {
        $anonymous = ['ROLE_ANONYMOUS', 'read', true];
        return [
            'Everything correct' => [[$anonymous, ['ROLE_ADMIN', 'write', true]], 'CC-BY', null],
            'Public domain' => [[$anonymous], 'CC0', null],
            'Write permission has been removed' => [[$anonymous, ['1_Instructor', 'write', false]], 'CC-BY', null],
            'Teacher can write' => [[$anonymous, ['1_Instructor', 'write', true]], 'CC-BY', 'message:tofixvideos_body'],
            'Not public' => [[['1_Learner', 'read', true]], 'CC-BY', 'message:tofixvideos_body'],
            'Public access is denied' => [[['ROLE_ANONYMOUS', 'read', false]], 'CC-BY', 'message:tofixvideos_body'],
            'Wrong licence' => [[$anonymous], 'ALLRIGHTS', 'message:wronglicencevideos_body'],
        ];
    }

    /**
     * Test which errors are found by the task.
     *
     * The setting contains an empty line, this must not match all roles.
     *
     * @dataProvider video_provider
     * @param array $rules
     * @param string $licence
     * @param string|null $error
     * @return void
     */
    public function test_execute_finds_errors(array $rules, string $licence, ?string $error): void {
        set_config('rolestoremovewrite', "{{courseid}}_Instructor\r\n", 'oermod_opencast');
        $eventsapi = $this->createMock(\OpencastApi\Rest\OcEventsApi::class);
        $eventsapi->method('getAcl')->willReturn([
            'code' => 200,
            'reason' => 'OK',
            'body' => array_map(
                static fn(array $rule): \stdClass => (object) array_combine(['role', 'action', 'allow'], $rule),
                $rules
            ),
        ]);
        $eventsapi->method('getMetadata')->willReturn([
            'code' => 200,
            'reason' => 'OK',
            'body' => [(object) ['id' => 'license', 'value' => $licence]],
        ]);
        $testcourse = new testcourse();
        $testcourse->insert_to_snapshot_table(5, $testcourse->generate_opencast_identifier('abcd'));
        $testcourse->set_events_api($eventsapi);

        $sink = $this->redirectMessages();
        (new check_released_videos_task())->execute();
        $messages = $sink->get_messages();
        $this->assertCount($error ? 1 : 0, $messages);
        if ($error) {
            // Every section of the message starts with a heading, the video has to be listed in the correct one only.
            foreach (explode('<h3>', $messages[0]->fullmessagehtml) as $section) {
                $expected = str_starts_with($section, get_string($error, 'oermod_opencast'));
                $this->assertSame($expected, str_contains($section, 'Unit test'), $section);
            }
        }
    }

    /**
     * Test that nothing is sent when there are no released videos.
     *
     * @return void
     */
    public function test_execute_without_videos(): void {
        $testcourse = new testcourse();
        $testcourse->insert_to_snapshot_table(5, $testcourse->generate_identifier('abcd'));
        $eventsapi = $this->createMock(\OpencastApi\Rest\OcEventsApi::class);
        $eventsapi->expects($this->never())->method('getAcl');
        $testcourse->set_events_api($eventsapi);
        $sink = $this->redirectMessages();
        (new check_released_videos_task())->execute();
        $this->assertCount(0, $sink->get_messages());
    }
}
