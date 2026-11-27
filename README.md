# Sell Courses for Moodle™

Sell face-to-face and blended training from your Moodle™ site. Learners and companies pick a date, book seats in one checkout, pay by card or invoice, and are enrolled automatically. Version 2.0 adds company invoicing, Xero, quotes, waitlists, promo codes and a booking widget for your website.

This repository holds two plugins. Each folder is laid out where it installs in Moodle™.

| Plugin | Folder | Release | What it does |
|---|---|---|---|
| `local_sellcourses` | `local/sellcourses` | 2.0.0 | The shop: catalogue, cart, checkout, orders, tax invoices, company portal, quotes, waitlists, Xero sync, reports and admin |
| `enrol_sellcourses` | `enrol/sellcourses` | 2.0.0 | Enrolment method that enrols named attendees into the courses they booked |

Install `local_sellcourses` first, then `enrol_sellcourses`. See each plugin's README and CHANGELOG.

## No AI inside

Neither plugin calls an AI service. The only outside service is Xero, and only if you connect it.

## Supported

Moodle™ 4.5 LTS to 5.3, PHP 8.1+. Tested on 4.5.9, 5.2.5 and 5.3.1 with PostgreSQL.

## Documentation and support

- **Docs:** [docs/README.md](docs/README.md), in the same 11 chapters as the full tutorial video. A visual version is in [docs/index.html](docs/index.html).
- **Issues:** [GitHub Issues](https://github.com/lmshostingservices/moodle-local_sellcourses/issues).
- **Marketplace listing copy and screenshots:** [docs/marketplace-listing.md](docs/marketplace-listing.md) and [docs/marketplace](docs/marketplace).
- **Release notes:** [docs/release-notes-2.0.0.md](docs/release-notes-2.0.0.md).

## Licence

GNU GPL v3 or later. LMS Labs by LMS Hosting Services.

Moodle™ is a registered trademark of Moodle Pty Ltd. Xero is a trademark of Xero Limited.
