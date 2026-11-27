# Moodle™ Marketplace listings: Sell Courses 2.0.0

Two listings, one per plugin. The long description uses the same chapters as the full tutorial video and the docs.

Links used in both listings:

- **Source code:** https://github.com/lmshostingservices/moodle-local_sellcourses
- **Issue tracker:** https://github.com/lmshostingservices/moodle-local_sellcourses/issues
- **Documentation:** https://lms-labs.com/docs/sell-courses
- **Website:** https://lms-labs.com

The source and tracker links work for reviewers only once the repository is public.

---

## 1. local_sellcourses

**Name:** Sell Courses for Moodle™

**Component:** local_sellcourses · **Release:** 2.0.0 (2026112700) · **Maturity:** Stable · **Supports:** Moodle™ 4.5 to 5.3

**Short description**

Sell face-to-face and blended training from Moodle™. Seats shared across courses, one checkout for people and companies, card or invoice payment, tax invoices, quotes, waitlists and Xero sync, with automatic enrolment.

**Long description**

*1. Welcome.* Sell Courses turns your Moodle™ site into a training shop. Learners and companies pick a date, book seats in one checkout, pay by card or invoice, and are enrolled automatically.

*2. Set up.* Works with Moodle™ 4.5 LTS to 5.3, PHP 8.1 or later, on PostgreSQL, MariaDB or MySQL. No Composer and no build step. Install both plugins. Go to Site administration > Plugins > Install plugins and upload local_sellcourses_v2.0.0.zip, then enrol_sellcourses_v2.0.0.zip. The enrolment plugin needs the shop plugin. Upgrade the database. Select Upgrade Moodle database now on the Notifications page. The enrolment method is turned on for you. Purge all caches. Site administration > Development > Purge caches > Purge all caches, so every browser picks up the plugin's styles. Add your business details. Site administration > Plugins > Local plugins > Sell Courses: payment account, currency, GST, invoice details, seat hold and reminders. Add venues, products, sessions and documents under Manage bookings, then share the Book training link. It is also added to the main menu. For card payments you need a Moodle™ payment account with at least one enabled payment gateway (Site administration > General > Payments).

*3. Products and sessions.* A product is what you sell, for example HLTAID011 Provide First Aid. It links to one or more Moodle™ courses. A session is a date, venue and number of seats. One session can offer several products at once, and every booking draws from the session's single seat count.

*4. Booking a course.* Learners choose a date from the catalogue, add seats and check out once, for themselves or for their company. New bookers get a Moodle™ account at checkout. Card payments go through Moodle™'s own payment gateways and hold seats for 15 minutes. Approved company accounts can pay by invoice. Attendees can be named now or later, substituted, or invited by link, and they are enrolled as soon as they are named.

*5. Prices and deals.* Three ways to change a price, and they never stack: promo codes in the cart, pricing groups for key accounts, and last-minute deals in the days before a session. Customers always get the better of their group price and any deal.

*6. After the booking.* After booking, people find everything under My bookings. They can move a seat to another date, join a waitlist for a full session, and download their tax invoice. When a seat frees up, the next person on the waitlist is offered it and the seat is held for them for a set time.

*7. Company accounts.* Company accounts can pay by invoice on their own terms, be invoiced per booking, monthly or after training, and require a purchase order number in a set format. Company admins and accounts contacts get a portal with bookings, invoices, people and quotes.

*8. Private training quotes.* For training at the customer's own site, customers request a quote. Staff price it from day rates, per-person rates, minimum charges and travel, hold a date and send it. Accepting the quote online creates the booking with no re-entry.

*9. Invoices and Xero.* Invoices are numbered Australian tax invoices with your ABN and GST. Choose per account when to invoice: at booking, once a month on the 1st, or after the training ends. Cancelling an invoiced booking issues a credit note, or voids an unpaid invoice. Xero. Create a Web app at developer.xero.com with the redirect URI https://&lt;your-moodle&gt;/local/sellcourses/admin/xero.php, paste the client ID and secret in the settings, then choose Connect to Xero under Manage bookings > Setup > Xero. Contacts, invoices, payments and credit notes sync every 15 minutes, and payments recorded in Xero mark invoices paid in Moodle™. Sync never sends an invoice twice.

*10. Running bookings.* The dashboard shows what needs attention: unpaid and overdue invoices, unnamed seats, waitlists and sessions that are nearly full. From there, manage attendees and attendance, orders, imports, reports, brands and the website widget. Website widget. Paste one script tag on any website to show upcoming dates, or read the public JSON feed. The feed lists only published courses and open dates, never personal data.

*11. Wrap-up.* Full Privacy API support, Moodle Design System styling and dark mode. No AI inside and no AI credits.

**Requirements:** Moodle™ 4.5 LTS to 5.3, PHP 8.1+, PostgreSQL, MariaDB or MySQL. The companion plugin enrol_sellcourses (same release). For card payments, a Moodle™ payment account with an enabled payment gateway.

**Outside services:** none by default. Xero is optional: if you connect it, customer names, billing emails, ABNs, invoice lines, order references and purchase order numbers are sent to your own Xero organisation. You need your own Xero account and a Web app from developer.xero.com.

**Privacy:** stores orders, seats and attendees, company accounts and their linked users, invitations, terms acceptances, waitlist places, seat moves and quote requests. Supports privacy export; deletion anonymises personal details and keeps financial records required by tax law.

**Screenshots** (in `docs/marketplace/local_sellcourses/`)

1. `01-catalogue.jpg`: the public training calendar
2. `02-product.jpg`: pick a date and seats
3. `05-checkout.jpg`: one checkout for people and companies
4. `06-dashboard.jpg`: the bookings dashboard
5. `07-company_portal.jpg`: the company portal
6. `08-xero.jpg`: Xero sync and log

---

## 2. enrol_sellcourses

**Name:** Sell Courses enrolment

**Component:** enrol_sellcourses · **Release:** 2.0.0 (2026112700) · **Maturity:** Stable · **Supports:** Moodle™ 4.5 to 5.3

**Short description**

The enrolment method for Sell Courses. Enrols named attendees into the courses they booked, and removes the enrolment when a seat is cancelled or moved.

**Long description**

Sell Courses adds this method to courses when needed, so there is nothing to add by hand. When a booker names an attendee, the attendee is enrolled into every course the product covers. Cancelling or substituting a seat removes the enrolment unless another booking still covers it. Set the default role under Site administration > Plugins > Enrolments > Sell Courses enrolment.

**Requirements:** local_sellcourses 2.0.0 (install both together). Moodle™ 4.5 LTS to 5.3.

**Privacy:** stores no personal data of its own. Enrolments are core Moodle™ data.

**Screenshots** (in `docs/marketplace/enrol_sellcourses/`)

1. `01-nominate.jpg`: naming an attendee enrols them
2. `02-attendees.jpg`: attendees on a session
3. `03-mybookings.jpg`: the learner's bookings

---

Moodle™ is a registered trademark of Moodle Pty Ltd. Xero is a trademark of Xero Limited.
