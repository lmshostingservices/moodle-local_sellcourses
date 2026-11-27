# Sell Courses 2.0.0 release notes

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


Both plugins are released together at 2.0.0 (2026112700). `enrol_sellcourses` has no functional changes.

Tested on Moodle™ 4.5.9, 5.2.5 and 5.3.1 (PostgreSQL). Xero was tested against a local stand-in of the Xero API, not a live Xero organisation.
