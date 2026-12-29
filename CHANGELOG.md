# Changelog

## [v2.0.3] - 2026-12-29

- The Setup page moved from admin/setup.php to admin/options.php. Some web servers block any file called setup.php as a security rule, so the Setup link gave a page-not-found error there. Bookmarks to the old address still work where the server allows it.

## [v2.0.2] - 2026-12-07

- No changes for sites. Form fields that took raw input (prices, emails, attendee names, the Xero sign-in code) now use plain-text input with spaces trimmed. Moodle plugin CI now also tests Moodle 5.3. Released so the store build matches the tagged commit; 2.0.1 was never on the store.

## [v2.0.1] - 2026-12-04

- Passes Moodle plugin CI style gates: stylelint and phpcs warnings fixed in the admin Xero page, the forms and styles.css.
- Added Behat acceptance tests for booking and a test data generator.
- Fixed: the travel rate setting's default (1.20) failed Moodle's own validation on install, which broke every CI run. It is now 1.2, the same value.

## [v2.0.0] - 2026-11-27

Phases 2, 3 and 4.

- Pricing groups with percentage or fixed prices per course.
- Purchase order required and format rules per account.
- Invoice timing per account: each booking, monthly consolidated, or after the training. Invoice now for staff.
- Credit notes and voids on cancellation.
- Two-way Xero sync (contacts, invoices, payments, credit notes), with granular OAuth scopes, a sync log and recovery from deleted contacts and repeated sends.
- Company portal with bookings, invoices, people and quotes tabs, and seat transfers to another date.
- Waitlists with held offers.
- Course prerequisites and validity (expiry) reminders.
- Quotes for private training: requests, day rates, per-person and minimum charges, travel, held dates, and acceptance straight into a booking.
- Promo codes and last-minute pricing.
- Brands with their own catalogue, logo, colour and invoice details.
- CSV import with a dry run for customers, courses and dates.
- Reports with monthly, quarterly, 12-month and financial-year views and CSV export.
- Public JSON feed and an embeddable website widget.
- Privacy provider covers waitlists, seat moves, quotes and the Xero connection.

## [v1.0.0] - 2026-11-26

First release.

- Training calendar, product pages and cart.
- Shared session capacity across products, with seat holds and locking.
- Checkout for individuals, companies and staff bookings on a customer's behalf.
- Card (Moodle payment subsystem), invoice, external and complimentary payments.
- Tax invoices with GST, payment terms and purchase order numbers.
- Name, substitute or invite attendees after booking; automatic enrolment.
- Versioned student and company terms with acceptance records.
- Admin dashboard, sessions, attendee lists, products, venues, orders, customers and documents.
- Scheduled tasks for expiring unpaid holds and reminding bookers about unnamed seats.
- Privacy API provider. Tested on Moodle 4.5, 5.2 and 5.3.
