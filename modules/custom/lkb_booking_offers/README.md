# Booking offers

Editorial display for Drupal 11 and the existing `lkb11` theme. This module does
not calculate discounts or change Bandwise quotations.

## Editor workflow

Create a **Booking offer** at `/node/add/booking_offer`. New entries are drafts.
Before publishing, obtain approval for the benefit, eligible events/packages,
exclusions and combination policy. Key eligibility appears on both listings. The single Offer terms field includes
combination policy and conditions and stays visible on full offer cards. Put
material restrictions in key eligibility too.

Promote from/until are inclusive calendar dates in **Europe/London**. Blank
boundaries are open ended. Event date fields are editorial reference values and
do not control publication. Include their human-readable summary, weekdays and
any performance-time criteria in key eligibility. Dates are validated in the
editor form. Lower display priorities appear first, with node ID breaking ties.

The homepage and `/offers` use two displays of one View and the same publication
filter. No active offers means no homepage panel; `/offers` retains its neutral
message and `/contact` CTA. The module adds Booking offers links to the existing
`main` and `menu-mmenu` menus. Menu links are content, not config exports.

## Installation / deployment

Deploy the module, exported booking-offers configuration and the `lkb11` page
Twig change together. Enable the module using the project's normal Drush context:

```
ddev exec drush en lkb_booking_offers -y
ddev exec drush cr
```

For production use the equivalent production Drush commands. Installation creates
the content model, view modes, shared View, homepage block and navigation links.
It disables (and retains) the old `lkb11_blackfriday` block when present. It creates
no offer nodes. Follow the project's usual configuration deployment process after
enabling the module; do not blindly export unrelated active configuration drift.

The targeted export helper is:

```
ddev exec drush php:script scripts/maintenance/lkb-offers-config.php
```

This exports only offer-related configuration and the disabled legacy block,
and merges the module into the committed extension list. It also ensures menu
links exist once. Existing legacy-block content remains a site content dependency,
as it was before this feature.

## Cache and scheduling

Scheduler is installed on this site, but calendar visibility is evaluated directly
by the shared View filter rather than changing publication status via cron. This
keeps editorial publication status independent of the public promotion window.
Published future/expired canonical offer URLs are denied to anonymous visitors.
Administrators can still inspect those nodes.

The homepage, offers listing and offer canonical routes bypass Drupal page caches;
the offers View and block are also uncached. This intentionally trades full-page
cache performance on those routes for exact date transitions without cron or a
new scheduling dependency. Other site routes retain their existing caching. If
traffic requires full-page caching, replace this with tested transition-aware
invalidation before enabling it. Existing external CDN caches must honour the
private/no-cache response headers.

The offers page reuses the existing wallpaper block and theme styling. Its video
is hidden for reduced-motion preferences, revealing the site's existing still
wallpaper. The homepage's existing video behaviour remains unchanged.

## Verification

```
ddev exec drush php:script scripts/maintenance/lkb-offers-check.php
```

Run only against this local DDEV project. The check creates clearly marked test
offers and deletes them in `finally`. It checks London summer/winter boundaries,
inclusive/open dates, default draft status, active/future/expired/draft filtering,
canonical access, shared order, rendered eligibility/terms, hidden publication
metadata, anonymous HTTP expiry without cache rebuild and both empty states.

Responsive CSS uses wrapping intrinsic grid columns with no fixed card heights.
Desktop/mobile visual QA remains outstanding because the browser preview service
was unavailable during implementation. Also verify reduced-motion appearance in a browser before production deployment.

## Local concept review

The simplified LKB concept copy can be reproduced locally with:

```
ddev exec drush php:script scripts/maintenance/lkb-offers-local-review.php
ddev exec drush php:script scripts/maintenance/lkb-offers-config.php
ddev exec drush cr
```

This explicitly invoked recipe is restricted to DDEV. It updates the four named
offers, retains existing publication status, and creates the separate winter DJ
benefit when missing. It is never called during module installation. Winter DJ
eligibility is January–February 2027, Monday–Wednesday, with the winter discount.
The local review copy omits editorial review notes and price examples. Existing
LKB concert photographs provide the full-card imagery; homepage teasers retain
short eligibility summaries and the shared offers CTA.

Existing installations should run `drush updatedb` before configuration import.
Update 10001 moves combination policies into Offer terms and hides the legacy
field from the editor form, preserving existing revisions.

Homepage cards use explicit two-line marketing benefits (`SAVE` / `10%`,
`DJ FOR` / `£100`). This display-only split never determines pricing. A Drupal
behaviour equalizes date, title, benefit and eligibility areas across the current
collection after fonts load and whenever the grid width changes. Equal grid rows
and stretching wrappers keep cards equal across wrapped/mobile rows without
clipping long terms. The heading and introduction stay on one line on wider
screens and wrap on narrow phones. The homepage footer contains only the CTA.
