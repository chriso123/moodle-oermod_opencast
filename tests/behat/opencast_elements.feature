@oermod @oermod_opencast @javascript
Feature: Opencast videos can be used as open educational resources
  In order to release videos
  As a teacher
  I need to see and edit the videos of my course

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
    And the following "local_oer > listed users" exist:
      | user     |
      | teacher1 |
    And the following Opencast responses for OER exist:
      | method | file                                 |
      | get    | api_events_byseries_series_1         |
      | put    | api_events_updatemetadata_success    |
      | post   | api_workflows_updatemetadata_success |

  Scenario: Only videos that have been processed are listed
    When I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    Then "[data-oerid*='abcd-abcd-abcd-abcd']" "css_element" should exist
    And "[data-oerid*='abcd-abcd-abcd-abce']" "css_element" should exist
    And "[data-oerid*='abcd-abcd-abcd-abcf']" "css_element" should not exist
    And "[data-oerid*='abcd-abcd-abcd-abcg']" "css_element" should not exist
    And I click on "Filter dropdown" "button"
    And "Origin: Opencast" "menuitem" should exist

  Scenario: Videos are not listed when the plugin is disabled
    Given the following config values are set as admin:
      | enabledmodplugins | resource | local_oer |
    When I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    Then I should see "No files were found in the course."

  Scenario: People are taken from Opencast
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "[data-oerid*='abcd-abcd-abcd-abcd']" "css_element"
    Then "Presenter: Unit Tester" "button" should exist
    And "Contributor: Contri Butor" "button" should exist
    And "Rightsholder: Rights Holder" "button" should exist

  Scenario: People are not taken from Opencast when it is disabled in the settings
    Given the following config values are set as admin:
      | addpeopleandroles | 0 | oermod_opencast |
    And I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "[data-oerid*='abcd-abcd-abcd-abcd']" "css_element"
    Then the field "Title" matches value "Test video"
    And "Presenter: Unit Tester" "button" should not exist

  Scenario: A rightsholder is required for the release
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "[data-oerid*='abcd-abcd-abcd-abce']" "css_element"
    And I set the field "Licence" to "Creative Commons - 4.0 International"
    And I click on "Add person" "link"
    And I set the following fields to these values:
      | Role       | Presenter |
      | First name | Ada       |
      | Last name  | Lovelace  |
    And I click on "Add person" "button" in the "Add person" "dialogue"
    And "Presenter: Ada Lovelace" "button" should exist
    And I set the field "Marked for release" to "1"
    And I click on "Save changes" "button" in the "Test video" "dialogue"
    Then I should see "A person with the role Rightsholder is required for releasing files"

  Scenario: The metadata of a video is stored
    Given I am on the "Course 1" "local_oer > main page" page logged in as "teacher1"
    When I click on "Edit" "link" in the "[data-oerid*='abcd-abcd-abcd-abcd']" "css_element"
    And I should see "will be stored back to the original source."
    And I set the following fields to these values:
      | Title   | Lecture recording                    |
      | Licence | Creative Commons - 4.0 International |
    And I click on "Save changes" "button" in the "Test video" "dialogue"
    Then I should see "Lecture recording" in the "[data-oerid*='abcd-abcd-abcd-abcd']" "css_element"
