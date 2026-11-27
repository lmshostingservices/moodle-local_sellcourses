# Sell Courses (local_sellcourses)

Sell face-to-face and blended training from your Moodle™ site. Learners and companies pick a date, book seats in one checkout, pay by card or invoice, and are enrolled automatically.

Sell Courses is built by LMS Labs (LMS Hosting Services) for registered training organisations and workplace trainers.

## What it does

- **Training calendar.** A public catalogue of products (for example HLTAID011 Provide First Aid) with the dates, venues and seats left for each one.
- **Shared capacity.** One session can offer several products at once (CPR, First Aid and Education and Care First Aid in the same room). Every booking draws from the session's single seat count, so a room is never overbooked.
- **One checkout for individuals and companies.** Book for yourself or for your company, add a purchase order number, and name attendees now or later.
- **Card, invoice, external and complimentary payments.** Card payments use Moodle's payment subsystem and any enabled gateway. Approved company accounts can pay by invoice with their own payment terms. Staff can record bank transfers or other payments, and book complimentary seats.
- **Tax invoices.** Numbered tax invoices with your ABN, GST, due dates and payment instructions.
- **Name attendees later.** Bookers can name each attendee, substitute someone, or send an invitation link. Attendees are enrolled as soon as they are named, and bookers are reminded about unnamed seats before training.
- **Versioned terms.** Student and company documents (handbook, privacy notice, booking terms) are accepted at checkout, and each acceptance records the exact version.
- **Admin dashboard.** Seats sold, room utilisation, revenue, unpaid and overdue invoices, upcoming sessions with per-product capacity, attendee lists and attendance marking.

### New in 2.0

- **Pricing groups.** Give partner accounts a percentage off or fixed prices per course. Customers always get the better of their group price and any last-minute deal; the two never stack.
- **Purchase order rules.** Require a PO for an account and check its format (for example `PO-#####`, where `#` is a digit, `A` a letter and `?` any character).
- **Invoice timing.** Invoice each booking, once a month (one consolidated invoice on the 1st for last month's bookings), or after the training ends. Staff can also invoice an account's waiting bookings straight away.
- **Credit notes.** Cancelling an invoiced booking issues a numbered credit note, or voids an unpaid invoice.
- **Two-way Xero sync.** Contacts, invoices, card payments and credit notes go to Xero; payments recorded in Xero mark invoices paid here. Sync never sends an invoice twice and re-creates contacts deleted in Xero.
- **Company portal.** Company admins see their bookings, invoices, people and quotes in one place, and can move a seat to another date.
- **Waitlists.** Join a full session; when a seat frees up the next person is offered it, and the seat is held for them for a set time.
- **Prerequisites and validity.** Require a course to be completed before booking another (for example HLTAID011 before HLTAID014), and remind people before a certificate expires.
- **Quotes for private training.** Customers request a quote; staff price it with day rates, per-person rates, minimum charges and travel, hold a date and send it. Accepting the quote creates the booking with no re-entry.
- **Promo codes.** Percentage or dollar discounts, limited by dates, uses, courses and minimum seats.
- **Last-minute pricing.** Discount seats automatically in the days before a session.
- **Brands.** Run more than one training brand from one site, each with its own catalogue, logo, colour and invoice details.
- **CSV import.** Bring in customers, courses and dates from a spreadsheet; every file is checked before anything changes.
- **Reports.** Revenue by month, top courses, seats and utilisation, by month, quarter, 12 months or Australian financial year, with CSV export.
- **Website widget.** Show upcoming dates on any website with one script tag, or read the JSON feed directly.

## Requirements

- Moodle 4.5 to 5.3 (tested on 4.5.9, 5.2.5 and 5.3.1).
- The companion enrolment plugin **enrol_sellcourses** (same release). Install both.
- For card payments: a payment account with at least one enabled payment gateway (Site administration > General > Payments).

## Installation

1. Install both plugins: `local/sellcourses` and `enrol/sellcourses` (Site administration > Plugins > Install plugins, or copy the folders and visit the notifications page).
2. The enrolment method is enabled automatically on install.
3. Go to Site administration > Plugins > Local plugins > Sell Courses > Settings. Choose the payment account, currency, GST settings and your business details for invoices.
4. Open **Manage bookings** to add venues, products (linked to one or more courses), sessions and documents.
5. Share the **Book training** link (it is also added to the primary navigation).

## Settings at a glance

| Setting | Default | What it does |
|---|---|---|
| Payment account | none | The Moodle payment account used for card payments. |
| Currency | AUD | Currency for prices and invoices. |
| Prices include GST / GST rate | Yes / 10% | How GST is shown and calculated. Products can be GST-free. |
| Seat hold | 15 minutes | How long unpaid card bookings hold seats. |
| Default payment terms | 14 days | Used for new company accounts. |
| Invoice prefix | INV- | Prefix for invoice numbers. |
| Public catalogue / guest checkout | On / On | Let visitors browse and book without logging in first. A Moodle account is created for new bookers. |
| Nomination reminder | 7 days | Remind bookers about unnamed seats this many days before training. |
| Invitation expiry | 14 days | How long an invitation link stays valid. |
| Waitlist offer | 24 hours | How long a freed seat is held for the person offered it. |
| Expiry reminders | 30, 14, 7 days | When to remind people before a certificate or validity period ends. |
| Travel rate / free distance | $1.20 per km / 50 km | Used to price travel on quotes. |
| Quote valid for | 30 days | How long a sent quote can be accepted. |
| Xero | Off | Two-way sync with one Xero organisation. See below. |
| Website feed / allowed sites | On / * | Turn the public JSON feed on or off and list the websites allowed to load it. |

## Connecting Xero

1. In the Xero developer portal (developer.xero.com), create a **Web app**. Set the redirect URI to `https://<your-moodle>/local/sellcourses/admin/xero.php`.
2. In Sell Courses settings, turn on Xero and paste the client ID and secret. Set the sales account code (default 200), the bank account code that payments go to, and the GST tax type (default OUTPUT; GST-free lines use EXEMPTOUTPUT).
3. Open **Manage bookings > Setup > Xero** and choose **Connect to Xero**. Sign in and pick the organisation.
4. Sync runs every 15 minutes, or choose **Sync now**. Only invoices issued after connecting are sent, unless you choose **Send earlier invoices**.

The plugin asks for Xero's granular scopes (`accounting.invoices accounting.payments accounting.contacts`), which apps created from 2 March 2026 must use. An older Xero app can change the Xero scopes setting to use `accounting.transactions` instead.

## Website widget

Open **Manage bookings > Setup > Website widget**, choose a brand, course and look, and copy the snippet it gives you into your website. The snippet loads `local/sellcourses/widget/widget.js` from your Moodle site, and its `data-brand` and `data-limit` attributes choose the brand and how many dates to show.

The widget reads `local/sellcourses/feed.php`, which is public (no login) and lists only published courses and open dates. Use the allowed sites setting to limit which websites may load it.

## Capabilities

`local/sellcourses:purchase` (authenticated users), `:bookforothers`, `:manageproducts`, `:managecustomers`, `:manageorders`, `:manageterms`, `:viewreports` (managers) and `:viewsessionlist` (teachers, course context). Company admins and accounts contacts see the company portal through their link to the customer account, not through a capability.

## Privacy

The plugin stores booking data needed to run training: orders, seats and the people named on them, company accounts and their linked users, invitations (name and email of the invitee), terms acceptances, waitlist places, seat moves and quote requests. It implements the Moodle Privacy API: data can be exported, and on deletion personal details are anonymised while financial records needed for tax law are kept.

It sends no data outside your Moodle site unless you connect Xero. When Xero is connected, customer names, billing emails, ABNs, invoice lines, order references and purchase order numbers are sent to your own Xero organisation. The website feed shows only course and date information, never personal data. Card payments are handled by Moodle's payment gateways, which have their own privacy providers. Emails and notifications are sent through Moodle's messaging.

## Support

- Issue tracker: https://github.com/lmshostingservices/moodle-local_sellcourses/issues
- Documentation: https://lms-labs.com/docs/sell-courses

## Licence

GNU GPL v3 or later. Copyright 2026 LMS Labs by LMS Hosting Services.

Moodle™ is a registered trademark of Moodle Pty Ltd.
