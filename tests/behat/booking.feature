@local @local_sellcourses
Feature: Book training seats through Sell Courses
  In order to sell face-to-face training
  As a training provider
  I need visitors to see dates and book seats that come off one shared session

  Background:
    Given the following "courses" exist:
      | fullname        | shortname |
      | Provide CPR     | CPR       |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | booker   | Bianca    | Booker   | booker@example.com   |
      | buyer    | Cody      | Buyer    | buyer@example.com    |
    And the following "local_sellcourses > venues" exist:
      | name             | capacity |
      | Perth Training   | 20       |
    And the following "local_sellcourses > products" exist:
      | name         | price | course |
      | HLTAID009 CPR | 95    | CPR    |
      | HLTAID011 First Aid | 165 | CPR |
    And the following "local_sellcourses > sessions" exist:
      | name             | products                          | venue          | capacity | daysahead |
      | Combined session | HLTAID009 CPR, HLTAID011 First Aid | Perth Training | 5        | 14        |
    And the following "local_sellcourses > customers" exist:
      | name             | creditapproved | users |
      | Harbour Childcare | 1             | buyer |

  Scenario: A visitor sees the catalogue, the dates and the seats left
    When I visit "/local/sellcourses/index.php"
    Then I should see "HLTAID009 CPR"
    And I should see "HLTAID011 First Aid"
    And I follow "HLTAID009 CPR"
    And I should see "Perth Training"
    And I should see "5 of 5 left"

  Scenario: Staff book complimentary seats and both products share the session's seats
    Given I log in as "admin"
    And I visit "/local/sellcourses/index.php"
    And I follow "HLTAID009 CPR"
    And I set the field "Seats" to "2"
    And I press "Add to cart"
    And I visit "/local/sellcourses/cart.php"
    And I should see "Your cart"
    And I follow "Checkout"
    And I set the field "Complimentary (no charge)" to "1"
    And I set the field "att_0_0_firstname" to "Bianca"
    And I set the field "att_0_0_lastname" to "Booker"
    And I set the field "att_0_0_email" to "booker@example.com"
    When I press "Place booking"
    Then I should see "Order"
    And I should see "HLTAID009 CPR"
    And I visit "/local/sellcourses/index.php"
    And I follow "HLTAID011 First Aid"
    And I should see "3 of 5 left"

  Scenario: An approved company books on invoice
    Given I log in as "buyer"
    And I visit "/local/sellcourses/index.php"
    And I follow "HLTAID011 First Aid"
    And I press "Add to cart"
    And I visit "/local/sellcourses/checkout.php"
    And I set the field "Pay by invoice" to "1"
    When I press "Place booking"
    Then I should see "Invoice due"
    And I should see "View invoice"
    And I follow "View invoice"
    And I should see "Harbour Childcare"

  Scenario: Staff can open every Manage bookings page
    Given I log in as "admin"
    When I visit "/local/sellcourses/admin/index.php"
    Then I should see "Bookings dashboard"
    And I should see "Combined session"
    And I visit "/local/sellcourses/admin/products.php"
    And I should see "HLTAID009 CPR"
    And I visit "/local/sellcourses/admin/sessions.php"
    And I should see "Combined session"
    And I visit "/local/sellcourses/admin/venues.php"
    And I should see "Perth Training"
    And I visit "/local/sellcourses/admin/customers.php"
    And I should see "Harbour Childcare"
    And I visit "/local/sellcourses/admin/orders.php"
    And I visit "/local/sellcourses/admin/invoices.php"
    And I visit "/local/sellcourses/admin/reports.php"
    And I visit "/local/sellcourses/admin/options.php"
    And I visit "/local/sellcourses/admin/promos.php"
    And I visit "/local/sellcourses/admin/pricegroups.php"
    And I visit "/local/sellcourses/admin/quotes.php"
    And I visit "/local/sellcourses/admin/brands.php"
    And I visit "/local/sellcourses/admin/terms.php"
    And I visit "/local/sellcourses/admin/import.php"
    And I visit "/local/sellcourses/admin/widget.php"

  Scenario: A learner does not get the staff booking options
    Given I log in as "booker"
    When I visit "/local/sellcourses/index.php"
    Then I should not see "Manage bookings"
    And I follow "HLTAID009 CPR"
    And I press "Add to cart"
    And I visit "/local/sellcourses/checkout.php"
    And I should see "I am paying for myself"
    And I should not see "Complimentary (no charge)"
    And I should not see "An existing customer (staff booking)"
