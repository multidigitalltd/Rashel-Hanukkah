# Changelog

All notable changes to this project are listed here. Versions follow [Semantic Versioning](https://semver.org/); the theme version lives in `rashel-hanukkah/style.css` and `RSH_VERSION` and the two are bumped together.

## 3.4.1: 2026-11-30

### Fixed

- Leads reached the client's CRM hook empty. The webhook sent JSON, which that hook does not read. Leads are now sent as ordinary form fields by default, the way an HTML form posts them; JSON remains a choice in the dashboard for a receiver that asks for it.

## 3.4.0: 2026-11-30

### Added

- A fixed campaign name for payment links: when buyer-source tracking is on and the visitor's link named no campaign, payment links send the name set in the dashboard as `utm_campaign`. A campaign from the ad's link wins.
- The lead webhook sends `utm_source`, `utm_medium` and `utm_campaign` as separate fields beside the one-line `utm`, which is what a CRM maps.

### Changed

- A webhook address no longer needs a signing key typed in: saving an address without one generates a key. Every delivery is still signed; a receiver that does not check signatures ignores the header.

## 3.3.2: 2026-11-29

### Changed

- The courses section has the site's cream background (`#f6e5c0`) instead of white, at the client's request.

## 3.3.1: 2026-11-29

### Fixed

- On phones and tablets the deadline band ("כל הקורסים במחיר של דמי חנוכה") is centred: the line, the countdown and the button were aligned to one side once they stacked.

## 3.3.0: 2026-11-29

### Added

- The client's six questions and answers, in their wording and order, and the section title "את שואלת, אנחנו עונות". They show until the office saves its own list in the dashboard.

## 3.2.2: 2026-11-29

### Removed

- The optional extra field for the buyer's source (`ReturnData`, a custom field): not needed. Tracking is one switch that sends Cardcom its utm parameters.

## 3.2.1: 2026-11-29

### Changed

- Buyer-source tracking now speaks Cardcom's own parameters, as documented in their article on passing parameters to an "Ishurit Zahav" page: a dashboard switch makes every payment link carry `utm_source`, `utm_medium`, `utm_campaign`, `utm_content` and `utm_term`, which Cardcom hands on to its success page and webhook. The one-line source can still go into one more field, such as `ReturnData` or `custom_field_01`.

## 3.2.0: 2026-11-29

### Added

- Tracking where each buyer came from. Payment happens on Cardcom's page, so the landing page can add the visitor's source to every payment link, in the field Cardcom keeps with the transaction. The field's name is a dashboard setting; empty switches it off. The source is "source / medium / campaign" from the ad's link (`utm_*`, kept for the browser session), otherwise the referring site, otherwise `direct`.

## 3.1.0: 2026-11-29

### Fixed

- Course prices. The numbers taken from the design were the list prices, and the page showed them as the sale prices with a doubled list price beside them. The sale price is now half of each (finger food: 240 instead of 480), and the old number is the crossed-out list price. A site that was already installed is corrected once: only courses the installer created and nobody repriced are touched.

### Added

- A questions and answers section before the consultation form, edited in a new dashboard tab (add, edit, remove, reorder). Native `<details>`, FAQPage structured data, and no section at all when there are no questions.

### Removed

- The dashboard's log tab, by the owner's decision. The record itself is still written, as the standard requires (15.1.4, 15.2.3).

### Changed

- No script measures layout at start-up any more (the work gallery's button and the rotating questions' progress dots did), which keeps the phone's blocking time well inside the budget.

## 3.0.2: 2026-11-29

### Changed

- The plugin installs on PHP 8.2, which the client's server runs (exception 5, approved by the owner). The compatibility check and the end-to-end suite in CI now cover 8.2 as well as 8.3.

## 3.0.1: 2026-11-29

### Changed

- The client's site runs the Astra theme. Add-ons of Elementor (any plugin with "elementor" in its folder name) and of Astra (`astra-…`, such as Astra Pro) are now kept out of the landing page by default, alongside Elementor itself and accessibility toolbars. The administrator's saved choice still wins.

## 3.0.0: 2026-11-29

The project is now a plugin: the landing page is one page inside the client's existing WordPress site instead of a theme that takes the whole site.

### Changed

- Delivered as the plugin `rashel-hanukkah` (main file `rashel-hanukkah.php`). The theme files are gone.
- The landing page is an ordinary page of the site, chosen in the dashboard. Activation creates it as a draft at `/hanukkah/`; nothing is visible to visitors until it is published.
- The page renders as a whole document of its own (its logo, footer, privacy notice and accessibility toolbar), without the site's theme, without Elementor and without any plugin ticked under "isolation from the site" in the dashboard. Accessibility plugins are ticked by default so the page shows one toolbar.
- Everything the plugin does on the front end happens on the landing page only: styles, scripts, security headers, meta tags.
- The legal links point to the site's existing pages, chosen in the dashboard (privacy, terms, accessibility). The plugin creates no pages of its own.

### Removed

- Cloudflare Turnstile, by the owner's decision (exception 4). The form keeps its honeypot, per-address rate limit and nonce.
- Site-wide behaviour that belongs to the host site: disabling XML-RPC, hiding the users endpoint, redirecting author archives, trimming image sizes, the `rsh-card` image size, the footer menu location.
- Templates for inner pages and 404, and their styles.

### Upgrading from the theme

Install the plugin on the target site and activate it. Settings, copy, courses and leads live in the database under the same names, so a site that ran the theme keeps them; switch that site to another theme before activating the plugin.

## 2.1.1: 2026-11-26

### Changed

- On a phone the opening questions and the photo collage share the first screen: the questions on top, the photos in the lower 43% with the discount badge fully inside.
- The photos are now part of the first screen on a phone, so the page was made lighter to keep LCP inside the budget: smaller copies of the opening and benefits photos through `srcset`, the landing page's scripts and styles each served as one bundled file, the Oscar and Barlev fonts converted to WOFF2 and Afek subset to Hebrew, basic Latin and punctuation, a smaller logo file, video posters loaded when the videos come near the viewport, the collage's second photos requested two seconds after load, and no layout measuring at start-up in the testimonial carousel.
- The end-to-end site compresses pages, as every production server does.

## 2.1.0: 2026-11-26

### Added

- A "graduates' work" photo grid under the testimonials, shown once photos are chosen in the dashboard. Nine photos at a time (six on a phone) with a "show more" button; every photo is visible without JavaScript.
- A "photos and galleries" tab in the dashboard: replace any photo or video of the page from the media library, return to the bundled file, and manage the work gallery and the testimonial screenshots (add, reorder, remove). Every ID is checked on the server and changes are written to the audit log.

## 2.0.0: 2026-11-25

The landing page rebuilt from design handoff v11. The dashboard, the lead store and the security model are unchanged.

### Changed

- New page: rotating opening questions with a photo mosaic, announcement over a full-bleed photo with falling confetti, benefits with the coupon code, course cards with a colour per course, urgency band, photo strip, Rashel's section, testimonial carousel, consultation form with floating labels, sticky bottom bar.
- New palette (mauve, beige, yellow and six course colours) and the Oscar heading font.
- The form's success panel shows the star and one title.

### Added

- A syllabus per course (field in the course editor), shown in a native modal dialog. An upgrade routine fills the syllabus of courses created by the 1.0.0 installer.
- A coupon code setting (default `H50`); an empty value removes the coupon from the page.
- A pause button for the rotating questions.
- `content-visibility: auto` on the long sections below the fold, to keep the first layout short on phones.

### Removed

- The pinned opening, the arch gallery, the consultation ticket and their images.

## 1.0.0: 2026-11-23

First release.

### Added

- The Hanukkah landing page, rebuilt from the approved design handoff: scroll-pinned opening questions with the photo constellation, announcement with the lit heading and countdown, ticker strips, arch gallery, course menu with category tabs, Rashel's section with the drawn signature, quote, two videos and the testimonial wall, urgency band, consultation ticket and lead form, sticky bottom bar.
- Courses as their own post type (name, category, tag, description, sale and original price, Cardcom link, photo), seeded with the eleven courses of the design.
- Dashboard "ראשל חנוכה": settings, every sentence of the page, connections, and an audit log.
- Leads mini CRM: every submission stored first, status and notes, consent record, campaign source, own capability, audited CSV export with formula defusing, retention with automatic deletion, email notification and signed webhook, both retried.
- Cloudflare Turnstile on the form, verified on the server, with the secret sealed at rest.
- First-visit privacy notice, mandatory legal pages created on activation, footer legal links and the Multi Digital credit.
- Accessibility toolbar, skip link, reduced-motion and no-JavaScript paths.
- Tooling: PHPCS (WordPress-Extra, WordPress-Docs, PHPCompatibilityWP), PHPStan level 8, PHPUnit, Playwright with axe-core, Lighthouse budget, secret scan and Semgrep in CI.
