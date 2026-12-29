@oermod @oermod_opencast @javascript
Feature: Released videos cannot be deleted in the Opencast block
  In order to keep released open educational resources available
  As a teacher
  I need to be prevented from deleting released videos

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And I setup the default settigns for opencast plugins
    And the following config values are set as admin:
      | config            | value                                                         | plugin        |
      | apiurl_1          | http://testapi:8080                                           | tool_opencast |
      | apiusername_1     | admin                                                         | tool_opencast |
      | apipassword_1     | opencast                                                      | tool_opencast |
      | ocinstances       | [{"id":1,"name":"Default","isvisible":true,"isdefault":true}] | tool_opencast |
      | enabledmodplugins | opencast                                                      | local_oer     |
    And I setup the opencast test api
    And I setup block plugin
    And the following Opencast responses for OER exist:
      | method | file                         |
      | get    | api_events_byseries_series_1 |

  @accessibility
  Scenario: Only the released video cannot be deleted
    Given the following "oermod_opencast > released videos" exist:
      | course | video               |
      | C1     | abcd-abcd-abcd-abcd |
    When I am on the "Course 1" "oermod_opencast > Fixture" page logged in as "teacher1"
    Then "OER" "button" should exist in the "abcd-abcd-abcd-abcd" "table_row"
    And "Delete an event in Opencast" "link" should not exist in the "abcd-abcd-abcd-abcd" "table_row"
    And "input[type='checkbox']" "css_element" should not exist in the "abcd-abcd-abcd-abcd" "table_row"
    And "Delete an event in Opencast" "link" should exist in the "abcd-abcd-abcd-abce" "table_row"
    And "input[type='checkbox']" "css_element" should exist in the "abcd-abcd-abcd-abce" "table_row"
    And "OER" "button" should not exist in the "abcd-abcd-abcd-abce" "table_row"
    And the page should meet accessibility standards

  Scenario: The reason is explained
    Given the following "oermod_opencast > released videos" exist:
      | course | video               |
      | C1     | abcd-abcd-abcd-abcd |
    And I am on the "Course 1" "oermod_opencast > Fixture" page logged in as "teacher1"
    And I should not see "This video has been published as an Open Educational Resource (OER)."
    When I click on "OER" "button" in the "abcd-abcd-abcd-abcd" "table_row"
    Then I should see "This video has been published as an Open Educational Resource (OER)."

  Scenario: All videos can be deleted when nothing is released
    When I am on the "Course 1" "oermod_opencast > Fixture" page logged in as "teacher1"
    Then "Delete an event in Opencast" "link" should exist in the "abcd-abcd-abcd-abcd" "table_row"
    And "OER" "button" should not exist

  Scenario: Videos released in another course are not affected
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 2 | C2        |
    And the following "oermod_opencast > released videos" exist:
      | course | video               |
      | C2     | abcd-abcd-abcd-abcd |
    When I am on the "Course 1" "oermod_opencast > Fixture" page logged in as "teacher1"
    Then "Delete an event in Opencast" "link" should exist in the "abcd-abcd-abcd-abcd" "table_row"

  Scenario: The overview page of the Opencast block is modified
    Given the following "oermod_opencast > released videos" exist:
      | course | video               |
      | C1     | abcd-abcd-abcd-abcd |
    And the following config values are set as admin:
      | limituploadjobs_1             | 0                                                                             | block_opencast |
      | enable_opencast_studio_link_1 | 1                                                                             | block_opencast |
      | roles_1                       | [{"rolename":"[COURSEID]_Instructor","actions":"write,read","permanent":1}] | block_opencast |
    And I log in as "admin"
    And I am on "Course 1" course homepage with editing mode on
    And I add the "Opencast Videos" block
    When I click on "Go to overview..." "link"
    Then "OER" "button" should exist in the "Test video" "table_row"
    And "Delete an event in Opencast" "link" should not exist in the "Test video" "table_row"
    And "a[href*='upload.acl'][href*='_Instructor']" "css_element" should exist
