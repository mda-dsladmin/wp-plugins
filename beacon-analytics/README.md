# Beacon Analytics

Self-hosted analytics and site-quality scanning that live entirely inside
this WordPress site. Built to replace Google Analytics and Google Tag
Manager on healthcare sites where visitor data must never reach a third
party.

One sentence for leadership: **Beacon shows us how our site is used and
whether our pages are healthy, and the data never leaves our own server.**

For the security team, read `docs/SECURITY-AND-PRIVACY.md` after this file.
It covers data flows, what is stored, what is never stored, and the HIPAA
reasoning in detail.

---

## Install

1. In wp-admin go to **Plugins → Add New → Upload Plugin**.
2. Upload the zip and activate it.
3. Go to **Beacon → Settings**, check **Enable tracking**, save.

On activation the plugin creates its own database tables, a site key, and a
secret hashing salt. Nothing is sent anywhere. Visits appear under
**Beacon → Dashboard** within a minute of the first tracked pageview.

Updating: upload the new zip over the old plugin. Database changes apply
automatically on the next page load. Data and settings are kept.

## The four screens

**Dashboard** - pageviews, unique visitors, visits, pageviews in the last
30 minutes, a daily chart, top pages, entry pages, exit pages, referrers,
countries and US states (if the location database is installed), devices,
browsers and operating systems with major versions, screen-size buckets,
and custom events. Date ranges from 24 hours to 90 days. A chart
style switcher renders the daily series as bars or a line, and the
breakdown cards (devices, browsers, countries) as pies with a labeled
legend. With location data installed, a US map shades each state by
pageviews (darker red = more traffic; state level only, matching the
privacy rules). All charts are self-drawn SVG using a colorblind-checked
palette in both light and dark mode; no chart service is ever called.
Buttons: Export CSV, Print report (use "Save as PDF" in the print dialog
to make the manager-ready PDF), and a light/dark toggle.

**Journeys** - recent anonymous visits. Click one to see its steps in
order: pages viewed, events fired, with timestamps. This is one visit by one
anonymous session. It is not possible to look up a person or follow a
visitor across days; the data model prevents it (see the security doc).
Funnels you define in Settings show here too, with how many visits
complete each step in order.

**Site Scan** - crawls your own published pages on demand or weekly and
reports problems in six categories: privacy leaks (anything on a page that
calls a domain you don't own), broken links, SEO, accessibility (a static
subset, not a full audit), content quality, and your own policy rules.
Findings land in a fix queue ranked by severity and then by how much
traffic the page gets. Each finding is tracked across scans: new, still
open, fixed, or reopened. Buttons: Scan now, Export CSV, Clear scan results.

**Settings** - everything below.

## Settings reference

**Enable tracking** - master switch. Off means the plugin prints nothing on
the front end.

**Do not count logged-in users** - on by default so your own team doesn't
inflate the numbers.

**Collector URL** - leave blank and events are collected and stored by this
site (the default and the recommended setup). Enter a URL only if a
separately hosted Beacon collector should receive events instead; this site
then stores nothing.

**Site key** - generated automatically. The collector only accepts events
carrying this key.

**Tags** - the first-party tag manager. One rule per line:

    trigger | value | event_name

    click    | .et_pb_blurb_content | blurb_click
    hover    | .cta                 | cta_hover
    submit   | form#appt            | appt_form_submit
    scroll   | 50                   | scroll_50
    timer    | 30                   | engaged_30s
    pageview | /research            | viewed_research

Triggers: `click` and `hover` and `submit` take a CSS selector, `scroll`
takes a percent, `timer` takes seconds, `pageview` takes a path prefix.
Hover fires after the pointer rests 300ms on a match, once per element per
page load. Click and hover events also record the element's visible label
(a button caption, a blurb title, an image's alt text). Labels are page
content, never visitor input: form fields are refused as label sources, and
anything shaped like an email or phone number is dropped. A rule cannot
contain a URL or a script; lines with `http` or `<` are thrown away. That
is the guardrail that makes this tag manager unable to leak data the way
GTM does. Developers can also fire events in code:
`window.beacon('event_name', 'optional label')`.

**Query keys to keep** - query strings are stripped from stored URLs by
default. List safe keys (like `sl, utm_source`) to keep just those, so a
redirect landing on `/?sl=breast` shows as its own page. Values are still
digit-masked.

**Do Not Track** - when a visitor sends DNT or GPC: count the visit with no
visitor hash (default), or store nothing at all.

**Keep raw events for (days)** - automatic daily deletion of events older
than this window. Default 90.

**Survey capture (opt-in)** - blank by default, meaning survey answers are
never recorded. Enter the CSS selector(s) of your survey or form wrappers,
comma-separated (like `#risk-form, .quiz-item`) and each answer is stored
as "Question → Answer" on the `survey_response` event, visible in journeys
and the events table. Radio scales, compare checkboxes, and dropdowns are
captured automatically. Number fields are STRICT by default: never
captured unless you list them in **Number field overrides**, one per line
as `#input-id | width`. The field is the number input's id with a leading
`#`; the width sets the range size (5 records "50–54", 10 records "50–59",
`none` records the exact number). Bucketing happens in the visitor's
browser, so with a width set the exact typed value never leaves their
device. Any field that reads as age always caps at "90+" regardless of
the override, per the HIPAA Safe Harbor rule. Free-text fields are never
read. This is the only place Beacon stores visitor input.

**Funnels** - one per line: `name | step > step > step`. A step is a path
prefix or `event:event_name`. Results show on the Journeys screen.

**Visitor locations** - optional. Click Download and the server fetches the
free DB-IP Lite database (a file, stored locally). Lookups then happen on
this server and only country and US state are stored. City is never stored,
matching the HIPAA Safe Harbor standard. No visitor data is ever sent to a
geolocation service. Refresh the file every few months. The dashboard
footer shows the required "IP Geolocation by DB-IP" credit.

**Site scan settings** - weekly schedule on/off, max pages per scan,
whether to check outbound links (server-side HEAD requests with no visitor
data; can be turned off entirely), extra first-party domains the privacy
check should not flag, the stale-page threshold, and policy rules
(`pattern | severity | message`, regex allowed in /slashes/, same no-URL
no-script guardrail).

**Delete analytics data** - a button that erases all analytics rows
immediately. **Delete on uninstall** - a checkbox controlling whether
everything is removed when the plugin is deleted.

## Exports

- **Analytics CSV** (Dashboard): every table for the chosen range in one
  file, for Excel or Sheets — including survey responses (when capture is
  on) and funnel results.
- **Findings CSV** (Site Scan): the full fix queue.
- **PDF**: Print report on the Dashboard, then "Save as PDF" in the print
  dialog. The print layout drops the admin chrome and buttons and always
  prints in light mode.

All exports contain the same aggregates the dashboard shows. No visitor
hashes, no session IDs, no IPs (none are stored to begin with).

## What Beacon deliberately does NOT do

These are design choices, not missing features.

- No cookies, no fingerprinting, no durable visitor IDs. A visitor cannot
  be followed across days.
- No precise device detail. Browser and OS versions are stored as MAJOR
  versions only ("Chrome 143", never a full build string) and screen width
  as one of five ranges (exact pixels never leave the visitor's browser).
  Precise combinations are how fingerprinting works; coarse ones are shared
  by thousands of people.
- No third-party requests from any visitor's browser, ever.
- No IP addresses stored. No query strings stored (unless allow-listed).
  No city-level location, no full referrer URLs, no form input values.
- The tag manager cannot load a pixel, a script, or a URL.
- The scanner never logs in, never renders JavaScript, and never stores a
  full page.

## Hosting notes

Scans and cleanups run through WP-Cron. Hosts that run a real cron job
against `wp-cron.php` (Flywheel does) finish a 200-page scan in about 15
minutes. Data lives in the site's own MySQL database in tables prefixed
`wp_beacon_`.

## Updates

The plugin updates itself like any other WordPress plugin, from GitHub
Releases (see "Updates from GitHub Releases" below).

## Email reports

Beacon can email a report on a schedule — weekly up to yearly, several
schedules at once (every 2 weeks AND every quarter, for example). Set it
up in Beacon > Settings > Email reports: recipients (blank = the site
admin email; comma-separate several addresses), what to include
(analytics, site scan findings, funnels, journeys), and the attachment format
(Excel, PDF, or CSV). The email body shows the key totals; the
attachment carries every table. Files are generated on this server with
no outside service. Reports hold the same de-identified aggregates as
the dashboard — no visitor hashes, session IDs, or IPs. A "Send test
report now" button on the settings screen checks the whole path
end to end.

## Study code capture (identifiable — opt in, off by default)

For consented research studies only. When a study asks participants to
enter an assigned ID (like C001) in a login form, the "Study code" setting
can name that ONE input field by id. The value the participant submits is
then recorded as a study_code event, and the Journeys screen shows which
code each session belongs to. Codes must be short plain codes (letters,
numbers, dash, underscore, max 32 characters); anything else is refused by
both the tracker and the collector, and no other form field becomes
readable.

This is the one feature that makes Beacon's data identifiable: a study ID
points to an enrolled person through the study's own ID list. Before
enabling it, the site owner must have documented participant authorization
(consent covering ID-linked web tracking) confirmed by their IRB or
privacy office, and hosting that is permitted to hold identifiable health
data (a BAA-covered server; use the Collector URL setting to send events
to one if this site's host does not qualify). With the setting blank —
the default — none of this code path runs and the plugin's fully
de-identified posture is unchanged.

## Visits (sessions), exports, and date ranges (v1.18.0)

A visit is the same daily visitor hash with no gap longer than 30 minutes,
stitched on the server (the GA rule). Journeys, entry/exit pages, funnels,
and time on page all build on this. The dashboard exports to CSV (one
sheet, as the format allows) and Excel (one tab per table, matching the
emailed reports). Reports include "Pageviews by entry link": pageviews per
day, split by the entry link each visit started on, for entry links with an
allow-listed query key (like /?sl=gyn). "All time" covers everything still
stored, which the retention setting bounds (7 to 730 days).

## Report tables added in v1.19.0

- Event totals: how many times each tag event fired (engaged_60s,
  scroll_75, print_preferences, video_click, ...) and in how many visits.
  Event details splits the same counts by label (which video, which
  button). Survey answers, study codes, and outbound clicks have their
  own tables, so they are left out here.
- Survey completion: for each page with recorded answers, the number of
  questions, visits to the page, and visits that answered at least one,
  at least half, and all of them, plus the percent of visits that
  answered all. Changing an answer does not count twice. The question
  count is the number of distinct questions anyone answered in the
  period, so early on it can be lower than the page's real item count.

## Updates from GitHub Releases (v1.20.0)

Settings > Updates holds the GitHub repo (default
mda-dsladmin/wp-plugins). Beacon looks at the repo's published Releases
for an attached .zip with "beacon-analytics" in its name and offers the
highest version as a normal WordPress update. Tags can be v1.20.0 or
beacon-analytics-v1.20.0; the version can also come from the asset name.
Other plugins' releases in the same repo are ignored. "Check for updates"
on the Plugins screen forces a fresh check and shows the reason if it
fails. A blank repo field uses the default, mda-dsladmin/wp-plugins.

## Service lines (v1.21.0)

A "service line" is the entry link a visit arrived on, such as /?sl=brst
(any entry page with an allow-listed query key). Beacon > Service Lines
compares them side by side: visits, average visit length, average pages,
percent on a phone, and percent that answered a survey. Pick one service
line to see which pages its visits reached (with average time on each),
what they clicked, and how they answered. Reports add five tabs with the
same numbers for every service line at once: summary, pages, average time
on page, clicks, and survey answers. Counts are visits, so repeat clicks
in one visit count once. Visits with no entry link are shown as
"organic" for comparison. Nothing new is collected; these tables
are built from data Beacon already stores.

Other changes: Excel tabs keep their header row frozen while scrolling;
PDF tables wider than 8 columns are split into parts; Settings > Report
tabs chooses which tabs appear in emailed reports and dashboard exports.

## Journeys by service line (v1.22.0)

- Excel and CSV exports now include every visit in the range (up to
  5,000) and all of their steps, with a Service line column on both
  Journeys tabs, so journeys can be filtered and aggregated by service line
  in the spreadsheet. PDF and PDF email reports keep the short version
  (200 visits, steps for the latest 50).
- Arriving on a different entry link (for example /?sl=gyn after
  /?sl=brst) now starts a new visit, the same rule Google Analytics uses
  for a new campaign.
- Service Lines screen: "View the <line> journeys" opens Journeys filtered
  to that service line. The Journeys "Entry query contains" filter treats
  key=value (sl=breast) as an exact match, so it no longer also matches
  sl=undiagnosed-breast.

## Spreadsheet hooks (v1.23.0)

- Visits that did not arrive on a service line link are labeled "organic".
- Excel/CSV "Journeys: steps" has one fact per column for filtering and
  pivot tables: Session, Service line, #, Time, Type, Page, Event, Label,
  Question, Answer, On page (s). PDFs keep the compact layout.
- Excel tabs open at 130% zoom with filter buttons on the header row.
- Scroll-depth and time-on-page milestones (tags using the scroll or timer
  trigger) are left out of the service-line click tables on screen and in
  reports. They still appear in journeys and Event totals.

## One Excel tab per service line (v1.24.0)

Excel exports and emailed Excel reports add a tab for each service line
("SL brst", "SL gyn", ... "SL organic"). Each tab stacks that line's
numbers: summary (visits, avg visit, avg pages, % phone, % answered),
pages reached with % of the line's visits and avg time on page, clicks,
survey answers, and the line's journey steps in the same columns as the
main Journeys tab. CSV and PDF leave these out (a CSV has one sheet; a PDF
would get very long). Turn them off in Settings > Report tabs ("One tab per
service line").

## Visitor numbers (v1.25.0)

Journeys has a Visitor column ("Visitor 3"): visits from the same browser
on the same day share a number. Click a number to see only that visitor's
visits. The Excel/CSV journey tabs carry the same column. Numbers are built
fresh for each view or report and never stored (they are not the visitor
code), and a new day means a new number. See docs/SECURITY-AND-PRIVACY.md.

## Tidier reports (v1.26.0)

Related small tables now share a tab and repeated tables are gone:
Overview (about, totals, page load), Technology (devices, browsers, OS,
screens), Locations (countries, US states), Events (totals and details),
Service lines compare (summary, pages, time on page, clicks, answers), and
Funnels (all on one tab). "Pageviews by day" is left out when "Pageviews
by entry link" exists, and the site-wide "Survey responses" is left out
when service lines exist, since those tabs already hold the same numbers.
The Journeys tabs have fixed names so Excel formulas and pivots that point
at them keep working; the visit count is on the Overview tab. CSV and PDF
show the combined tabs as separate tables.

## Service line names (v1.27.0)

Settings > Service line names maps link values to display names, one per
line: "breast | Breast". Values that share a name merge into one service
line (handy for test values like brst). Names apply everywhere service
lines appear (Service Lines screen, Journeys, every report tab) and to data
already recorded, since they are applied when reports are read. The
"Pageviews by entry link" tab now has one column per named service line,
and its leftover column is labeled "organic". Lines containing "http" or
"<" are ignored, like every other settings box.

## How to read this tab, and "Visits" everywhere (v1.28.0)

Every Excel report (emailed or exported from the dashboard) now has a
"How to read this" tab right after Overview. It explains, in plain words,
the key terms (pageview, visit, visitor, journey, service line, organic,
event, who is not counted, dates and times) and then every tab and column
that is actually in that report. Text that depends on settings (logged-in
exclusion, Do Not Track mode, retention days, visit timeout, study code) is
read live, so it always matches the site. Emailed PDFs print the same
definitions on their last pages. CSV stays plain data and has no
definitions. Switch the tab off in Settings > Report tabs.

Wording: "Sessions" is now "Visits" in report headers, the dashboard, and
the Journeys screen. The journey tab is now "Journeys: visits" (sheet name
"Journeys visits") and its ID column is "Visit ID". Pivot tables or
formulas that pointed at the old "Journeys sessions" sheet or "Session"
column need that one rename. Counts did not change.


## Report disclaimer (v1.28.1)

Every report carries a "Please note" line: first row of the Overview tab,
first row of "How to read this", under the title in the PDF, in CSV, and in
the email body. On staging, development, or local copies (WordPress
environment type, or hosts like *.flywheelstaging.com, staging./dev./test.
subdomains, .local) it says the numbers come from testing and are not
results. On live sites it says counts are estimates and run lower than real
traffic because some visitors are not counted on purpose. Developers can
force either wording with the beacon_is_staging filter.

## Hover notes on every tab (v1.29.0)

Excel reports now carry the definitions where they are needed: hover over
a header, block title, or special value (like "(direct)", "organic", or an
event name such as video_click) that has a small red triangle in its
corner, and a note explains it. The first cell of each tab also says what
the whole tab shows. The "How to read this" tab keeps only what every tab
shares: the "Please note" disclaimer and the key words (visit, visitor,
journey, service line, organic, who is not counted, dates). PDFs cannot
show hover notes, so they still print every tab's notes on their last
pages. CSV stays plain data. Notes are standard Excel notes, so they work
in Excel (Windows, Mac, web), Google Sheets, and LibreOffice, and they do
not change the table layout, filters, or pivots.
