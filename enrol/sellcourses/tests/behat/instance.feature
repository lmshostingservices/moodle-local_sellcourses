@enrol @enrol_sellcourses
Feature: Sell Courses enrolment method in a course
  In order to see who joined a course through a booking
  As a teacher or manager
  I need the Sell Courses enrolment method on the course's enrolment methods page

  Scenario: An admin adds the Sell Courses enrolment method to a course
    Given the following "courses" exist:
      | fullname    | shortname |
      | Provide CPR | CPR       |
    And I log in as "admin"
    And I am on the "CPR" "enrolment methods" page
    When I select "Sell Courses" from the "Add method" singleselect
    And I press "Add method"
    Then I should see "Sell Courses" in the "generaltable" "table"
