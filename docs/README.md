# Sell Courses for Moodle™: documentation

Version 2.0.0. The chapters match the full tutorial video. A visual version with every screen is in [index.html](index.html).

## 1. Welcome (video 0:00)

Sell Courses turns your Moodle™ site into a training shop. Learners and companies pick a date, book seats in one checkout, pay by card or invoice, and are enrolled automatically.
Never overbookOne session can offer several courses that share the same seats, so you never sell seat 21 in a 20-seat room.
Built for companiesCompany accounts, purchase orders, invoices on terms, a company portal and quotes for private training.
Finance that adds upAustralian tax invoices, monthly invoicing, credit notes and two-way Xero sync.
No AI inside. No AI credits. No ChatGPT.
Every price, seat count and invoice is worked out by fixed rules inside your own Moodle™. Nothing is sent to an AI service or to LMS Labs. The only outside service is Xero, and only if you connect it.
Two plugins
PluginWhat it addsFolder
local_sellcoursesThe shop: catalogue, cart, checkout, orders, invoices, company portal, quotes, Xero and adminlocal/sellcourses
enrol_sellcoursesThe enrolment method that enrols named attendees into the product's coursesenrol/sellcourses

![Book training](img/catalogue.jpg)  
*Book training.* The public training calendar. Each course shows its next dates, price and seats left.

## 2. Set up (video 0:46)

Works with Moodle™ 4.5 LTS to 5.3, PHP 8.1 or later, on PostgreSQL, MariaDB or MySQL. No Composer and no build step.
Install both plugins. Go to Site administration > Plugins > Install plugins and upload local_sellcourses_v2.0.0.zip, then enrol_sellcourses_v2.0.0.zip. The enrolment plugin needs the shop plugin.
Upgrade the database. Select Upgrade Moodle database now on the Notifications page. The enrolment method is turned on for you.
Purge all caches. Site administration > Development > Purge caches > Purge all caches, so every browser picks up the plugin's styles.
Add your business details. Site administration > Plugins > Local plugins > Sell Courses: payment account, currency, GST, invoice details, seat hold and reminders.
Add venues, products, sessions and documents under Manage bookings, then share the Book training link. It is also added to the main menu.
For card payments you need a Moodle™ payment account with at least one enabled payment gateway (Site administration > General > Payments).

![Setup](img/setup.jpg)  
*Setup.* Manage bookings > Setup: venues, brands, pricing groups, documents, Xero, import and the website widget in one place.

![Settings](img/settings.jpg)  
*Settings.* Site administration > Plugins > Local plugins > Sell Courses: payments, GST, invoice details, holds, reminders, quotes and Xero.

![Documents](img/terms.jpg)  
*Documents.* Versioned student and company documents. Each acceptance records the exact version.

## 3. Products and sessions (video 1:38)

A product is what you sell, for example HLTAID011 Provide First Aid. It links to one or more Moodle™ courses. A session is a date, venue and number of seats. One session can offer several products at once, and every booking draws from the session's single seat count.

![Products](img/products.jpg)  
*Products.* Products link to one or more Moodle courses, with price, GST and upcoming sessions.

![Edit a product](img/product_edit.jpg)  
*Edit a product.* Price, linked courses, prerequisites, validity and brand for one product.

![Sessions](img/sessions.jpg)  
*Sessions.* Upcoming sessions with shared capacity bars, so one room can offer several products.

![Edit a session](img/session_edit.jpg)  
*Edit a session.* Date, venue, seats, the products offered and any session price or last-minute deal.

## 4. Booking a course (video 2:16)

Learners choose a date from the catalogue, add seats and check out once, for themselves or for their company. New bookers get a Moodle™ account at checkout. Card payments go through Moodle™'s own payment gateways and hold seats for 15 minutes. Approved company accounts can pay by invoice. Attendees can be named now or later, substituted, or invited by link, and they are enrolled as soon as they are named.

![Product page](img/product.jpg)  
*Product page.* Pick a date, see seats left and the "nearly full" warning, and add seats to the cart.

![Checkout](img/checkout_company.jpg)  
*Checkout.* One checkout for yourself or your company, with purchase order number, terms and attendees.

![Order confirmed](img/order.jpg)  
*Order confirmed.* The order page: invoice due date, payment instructions and seats to name.

![Name an attendee](img/nominate.jpg)  
*Name an attendee.* Name attendees now or later, or email them a link to register themselves.

## 5. Prices and deals (video 3:25)

Three ways to change a price, and they never stack: promo codes in the cart, pricing groups for key accounts, and last-minute deals in the days before a session. Customers always get the better of their group price and any deal.

![Last-minute deal](img/last_minute.jpg)  
*Last-minute deal.* Seats are discounted automatically in the days before a session.

![Promo code in the cart](img/promo_cart.jpg)  
*Promo code in the cart.* A promo code applied in the cart, with the discount shown on each line.

![Pricing group price](img/group_price.jpg)  
*Pricing group price.* Key accounts see their group price. They always get the better of group price and deal, never both.

![Promo codes](img/promo_codes.jpg)  
*Promo codes.* Percentage or dollar codes, limited by dates, uses, courses and minimum seats.

![Pricing groups](img/pricing_groups.jpg)  
*Pricing groups.* Percentage off or fixed prices per course for partner accounts.

## 6. After the booking (video 3:58)

After booking, people find everything under My bookings. They can move a seat to another date, join a waitlist for a full session, and download their tax invoice. When a seat frees up, the next person on the waitlist is offered it and the seat is held for them for a set time.

![My bookings](img/mybookings.jpg)  
*My bookings.* Bookers see their orders, quotes and seats in one place.

![Change date](img/change_date.jpg)  
*Change date.* Move a seat to another date of the same course.

![Waitlist](img/waitlist.jpg)  
*Waitlist.* Join the waitlist for a full session. A freed seat is offered and held for the next person.

![Tax invoice](img/tax_invoice.jpg)  
*Tax invoice.* A numbered Australian tax invoice with ABN, GST, due date and payment instructions.

## 7. Company accounts (video 4:47)

Company accounts can pay by invoice on their own terms, be invoiced per booking, monthly or after training, and require a purchase order number in a set format. Company admins and accounts contacts get a portal with bookings, invoices, people and quotes.

![Company portal](img/company_portal.jpg)  
*Company portal.* Company admins see seats booked ahead, what they owe and open quotes.

![Company invoices](img/company_invoices.jpg)  
*Company invoices.* Every invoice for the company account, with its status.

![Purchase order rules](img/po_rule.jpg)  
*Purchase order rules.* An account can require a purchase order number in a set format.

![Customers](img/customers.jpg)  
*Customers.* Company accounts and individuals, with invoice approval and payment terms.

![Edit a customer](img/customer_edit.jpg)  
*Edit a customer.* Payment terms, invoice timing, pricing group, PO rules and linked people.

## 8. Private training quotes (video 5:11)

For training at the customer's own site, customers request a quote. Staff price it from day rates, per-person rates, minimum charges and travel, hold a date and send it. Accepting the quote online creates the booking with no re-entry.

![Request a quote](img/request_quote.jpg)  
*Request a quote.* Customers ask for private training at their own site.

![Price a quote](img/quote_editor.jpg)  
*Price a quote.* Day rates, per-person rates, minimum charges and travel, with a held date.

![Accept a quote](img/quote_accept.jpg)  
*Accept a quote.* The customer accepts online and the booking is created with no re-entry.

![Quotes](img/quotes.jpg)  
*Quotes.* Every quote request and quote by status.

## 9. Invoices and Xero (video 5:43)

Invoices are numbered Australian tax invoices with your ABN and GST. Choose per account when to invoice: at booking, once a month on the 1st, or after the training ends. Cancelling an invoiced booking issues a credit note, or voids an unpaid invoice.
Xero. Create a Web app at developer.xero.com with the redirect URI https://<your-moodle>/local/sellcourses/admin/xero.php, paste the client ID and secret in the settings, then choose Connect to Xero under Manage bookings > Setup > Xero. Contacts, invoices, payments and credit notes sync every 15 minutes, and payments recorded in Xero mark invoices paid in Moodle™. Sync never sends an invoice twice.

![Invoices](img/invoices.jpg)  
*Invoices.* All invoices, with filters for unpaid, overdue, paid and monthly.

![To invoice](img/to_invoice.jpg)  
*To invoice.* Bookings waiting for a monthly or after-training invoice. Staff can invoice them now.

![Monthly invoice](img/monthly_invoice.jpg)  
*Monthly invoice.* One consolidated tax invoice on the 1st for last month's bookings.

![Credit notes](img/credit_notes.jpg)  
*Credit notes.* Cancelling an invoiced booking issues a numbered credit note.

![Xero](img/xero.jpg)  
*Xero.* Two-way Xero sync for contacts, invoices, payments and credit notes, with a sync log.

## 10. Running bookings (video 6:28)

The dashboard shows what needs attention: unpaid and overdue invoices, unnamed seats, waitlists and sessions that are nearly full. From there, manage attendees and attendance, orders, imports, reports, brands and the website widget.
Website widget. Paste one script tag on any website to show upcoming dates, or read the public JSON feed. The feed lists only published courses and open dates, never personal data.

![Bookings dashboard](img/dashboard.jpg)  
*Bookings dashboard.* Seats sold, room use, revenue, unpaid invoices and what needs attention.

![Attendees](img/attendees.jpg)  
*Attendees.* The attendee list for a session, with attendance marking.

![Orders](img/orders.jpg)  
*Orders.* Every order with its status, payment and invoice.

![Waitlist](img/admin_waitlist.jpg)  
*Waitlist.* The people waiting for a session, in order.

![CSV import](img/import.jpg)  
*CSV import.* Import customers, courses and dates. Every file is checked before anything changes.

![Reports](img/reports.jpg)  
*Reports.* Revenue, top courses, seats and room use by month, quarter, 12 months or financial year, with CSV export.

![Website widget](img/widget.jpg)  
*Website widget.* Show upcoming dates on any website with one script tag.

![Brands](img/brands.jpg)  
*Brands.* Run more than one training brand, each with its own catalogue, logo, colour and invoice details.

![A brand catalogue](img/brand_catalogue.jpg)  
*A brand catalogue.* A second brand's own catalogue on the same site.

## 11. Wrap-up (video 7:23)

AreaWhat Sell Courses does
PrivacyFull Privacy API: export, and anonymised deletion that keeps the financial records tax law needs.
Outside servicesNone, unless you connect Xero. Then customer names, billing emails, ABNs, invoice lines and PO numbers go to your own Xero organisation.
Capabilitiespurchase, bookforothers, manageproducts, managecustomers, manageorders, manageterms, viewreports and viewsessionlist.
Tested onMoodle™ 4.5.9, 5.2.5 and 5.3.1.
Changelog
VersionDateWhat changed
2.0.027 Nov 2026Pricing groups, PO rules, invoice timing and monthly invoices, credit notes, Xero sync, company portal, waitlists, seat moves, prerequisites and validity reminders, quotes, promo codes, last-minute pricing, brands, CSV import, reports and the website widget.
1.0.026 Nov 2026First release: catalogue, shared capacity, checkout, card and invoice payments, tax invoices, naming attendees later, versioned terms and the admin dashboard.

![Dark mode](img/catalogue_dark.jpg)  
*Dark mode.* The catalogue in Moodle™ 5.3 dark mode.

---

Moodle™ is a registered trademark of Moodle Pty Ltd. Xero is a trademark of Xero Limited.
