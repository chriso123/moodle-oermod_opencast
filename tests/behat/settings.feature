@oermod @oermod_opencast
Feature: The Opencast subplugin can be configured
  In order to adapt the plugin to the Opencast server
  As an administrator
  I need to change the settings

  @javascript
  Scenario: The settings are stored
    Given I log in as "admin"
    And I visit "/admin/settings.php?section=oermodopencastsettings"
    When I set the following fields to these values:
      | Add people to OER element                | 0                     |
      | Roles from which write access is removed | {{courseid}}_Lecturer |
      | Email to notify on errors                | support@example.com   |
    And I press "Save changes"
    Then I should see "Changes saved"
    And the following fields match these values:
      | Add people to OER element                | 0                     |
      | Roles from which write access is removed | {{courseid}}_Lecturer |
      | Email to notify on errors                | support@example.com   |

  Scenario: The email address is validated
    Given I log in as "admin"
    And I visit "/admin/settings.php?section=oermodopencastsettings"
    When I set the field "Email to notify on errors" to "not an address"
    And I press "Save changes"
    Then I should see "Some settings were not changed due to an error."
