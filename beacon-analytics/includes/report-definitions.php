<?php
declare(strict_types=1);

/**
 * Definitions for exported and emailed reports.
 *
 * Two layers:
 *  - Key words (visit, visitor, journey, organic, who is not counted...)
 *    and the "Please note" disclaimer, on the "How to read this" tab.
 *  - Per-tab notes: what each tab, column header and a few special values
 *    mean. In Excel these are hover notes (the small red triangle) on the
 *    cells themselves, so nobody has to switch tabs. The PDF cannot hover,
 *    so it prints them after the key words on its last pages. CSV has
 *    neither, so the file stays plain data.
 *
 * The wording is written for readers who never open Beacon (PIs, research
 * staff). Settings that change how things are counted (logged-in users,
 * Do Not Track, retention, visit timeout, study code, tags) are read live,
 * so the text always matches how this site is set up.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Section key for the definitions table. */
const BEACON_DEFS_KEY = 'definitions';

/**
 * Key words shared by every tab: [item => meaning].
 */
function beacon_report_key_words(): array
{
    $o       = beacon_settings();
    $minutes = (int) round(((int) apply_filters('beacon_session_timeout', 30 * MINUTE_IN_SECONDS)) / 60);
    $tz      = function_exists('wp_timezone_string') ? wp_timezone_string() : 'site';
    $keep    = (int) ($o['retention_days'] ?? 90);

    $who = [];
    if (!empty($o['exclude_logged_in'])) {
        $who[] = __('People logged into WordPress (staff and editors) are not counted at all.', 'beacon-analytics');
    }
    $who[] = ($o['dnt_mode'] ?? 'anon') === 'drop'
        ? __('Browsers with Do Not Track turned on are not counted at all.', 'beacon-analytics')
        : __('Browsers with Do Not Track turned on count as pageviews only. They have no visitor, visit, journey or location.', 'beacon-analytics');

    return [
        __('Pageview', 'beacon-analytics') =>
            __('One page load. A refresh counts again, and so does going back to a page later in the same visit.', 'beacon-analytics'),
        __('Visit', 'beacon-analytics') => sprintf(
            /* translators: %d: minutes */
            __('One trip to the site. A visit ends after %d minutes with no activity, at midnight (site time), or when the person comes back on a different service line link. Older reports called this a "session."', 'beacon-analytics'),
            $minutes),
        __('Visitor', 'beacon-analytics') =>
            __('One browser on one device, for one day. Beacon uses no cookies and no logins, so the same person counts again on a new day, in a second browser, on a second device, or after switching networks (like Wi-Fi to cell data). Rarely, two people on the same network with the same browser count as one.', 'beacon-analytics'),
        __('Visitor 1, Visitor 2...', 'beacon-analytics') =>
            __('Labels for this report only, numbered by first appearance. They are not IDs and start over in every report. Visitor 1 in one report is not Visitor 1 in the next.', 'beacon-analytics'),
        __('Journey', 'beacon-analytics') =>
            __('The step-by-step record of one visit: pages, clicks and survey answers, in order. There is one journey per visit.', 'beacon-analytics'),
        __('Service line', 'beacon-analytics') =>
            __('The link a visit arrived on, like /?sl=breast. The whole visit belongs to the service line of its first page, even after the link leaves the address bar. Names come from Beacon > Settings > Service line names.', 'beacon-analytics'),
        __('organic', 'beacon-analytics') =>
            __('Visits that did not arrive on a service line link (for example, someone who typed the address or came from a search).', 'beacon-analytics'),
        __('Event', 'beacon-analytics') =>
            __('Something a visitor did besides loading a page: a tracked click, scrolling part of the way down, staying a set time, clicking into a video, or answering a survey question.', 'beacon-analytics'),
        __('Who is not counted', 'beacon-analytics') => implode(' ', $who),
        __('Dates and times', 'beacon-analytics') => sprintf(
            /* translators: 1: time zone, 2: days */
            __('All times use the site time zone (%1$s). Data older than %2$d days is deleted, so "All time" means everything still stored.', 'beacon-analytics'),
            $tz, $keep),
        __('Numbers look low?', 'beacon-analytics') => !empty($o['exclude_logged_in'])
            ? __('Testing from a logged-in browser is not counted, and repeat tests from one browser on the same day count as one visitor.', 'beacon-analytics')
            : __('Repeat tests from one browser on the same day count as one visitor.', 'beacon-analytics'),
    ];
}

/**
 * Notes for one report section (tab): what the tab shows, and what its
 * column headers and a few special values mean.
 *
 * @return array{tab: string, cells: array<string,string>, other: string}
 *   tab   = what the whole tab shows (hover note on its first cell)
 *   cells = cell text => note (matched on header rows, block titles and
 *           the first column)
 *   other = note for any other header on this tab (the per-service-line
 *           columns, whose names vary)
 */
function beacon_report_notes(array $section): array
{
    $key   = (string) ($section['key'] ?? '');
    $study = (string) (beacon_settings()['study_field'] ?? '') !== '';
    $tab   = '';
    $other = '';
    $c     = [];

    // Header names shared by several tabs.
    $views_pl = __('Page loads (not people).', 'beacon-analytics');

    switch ($key) {
        case 'about':
            $tab = __('Which site and dates this report covers, plus the totals.', 'beacon-analytics');
            $c = [
                __('Pageviews', 'beacon-analytics')       => __('All page loads in the period.', 'beacon-analytics'),
                __('Unique visitors', 'beacon-analytics') => __('Visitors, counted once per day. One person who comes on 3 different days counts as 3.', 'beacon-analytics'),
                __('Visits', 'beacon-analytics')          => __('All visits in the period. Usually the same as or higher than Unique visitors, because one visitor can make more than one visit in a day.', 'beacon-analytics'),
                __('Average page load (ms)', 'beacon-analytics') => __('How long pages took to load, on average. 1,000 ms = 1 second.', 'beacon-analytics'),
                __('Journeys tabs', 'beacon-analytics')   => __('How many visits the Journeys tabs hold. This should match Visits; it can differ by one or two when a visit started just before the period began.', 'beacon-analytics'),
            ];
            break;
        case 'series':
            $tab = __('Page loads per day.', 'beacon-analytics');
            $c = [__('Views', 'beacon-analytics') => __('All page loads on that day. This is not the number of people. Days with no traffic show 0.', 'beacon-analytics')];
            break;
        case 'entry_links':
            $tab = __('Page loads per day, split by the service line each visit started on. A page load counts toward the visit\'s service line even on later pages.', 'beacon-analytics');
            $c = [
                __('Total views', 'beacon-analytics') => __('All page loads that day. It equals the other columns added together.', 'beacon-analytics'),
                beacon_organic_label()                => __('Page loads from visits that did not start on a service line link, plus Do Not Track page loads.', 'beacon-analytics'),
            ];
            $other = __('Page loads that day from visits that started on this service line.', 'beacon-analytics');
            break;
        case 'top_pages':
            $tab = __('Page loads per page address, busiest first. Lists up to 200 pages.', 'beacon-analytics');
            $c = [
                __('Path', 'beacon-analytics')  => __('The page address. Query text is removed except service line codes, so /?sl=breast and / are separate rows even though both are the home page.', 'beacon-analytics'),
                __('Views', 'beacon-analytics') => __('All page loads of this page. Refreshes and repeat visits count again.', 'beacon-analytics'),
            ];
            break;
        case 'entries':
            $tab = __('Where visits started.', 'beacon-analytics');
            $c = [__('Visits', 'beacon-analytics') => __('Visits that started on this page (the first page someone saw). Each visit has exactly one entry page.', 'beacon-analytics')];
            break;
        case 'exits':
            $tab = __('Where visits ended.', 'beacon-analytics');
            $c = [__('Visits', 'beacon-analytics') => __('Visits that ended on this page (the last page someone saw before leaving or going quiet).', 'beacon-analytics')];
            break;
        case 'referrers':
            $tab = __('Page loads by the website the browser says the person came from.', 'beacon-analytics');
            $own = (string) parse_url(home_url('/'), PHP_URL_HOST);
            $c = [
                __('Source', 'beacon-analytics') => __('The website the person came from. This site\'s own address means they clicked from one page to another here. A .local address is a copy of the site on a developer\'s computer (testing).', 'beacon-analytics'),
                __('Views', 'beacon-analytics')  => $views_pl,
                '(direct)' => __('The browser did not say where the person came from. This covers typed or bookmarked addresses, links opened from email, Teams or text messages, and browsers that hide this on purpose. It does not mean "the staging link."', 'beacon-analytics'),
            ];
            if ($own !== '') {
                $c[$own] = __('This site. The person clicked from one page to another here.', 'beacon-analytics');
            }
            break;
        case 'technology':
            $tab = __('Device type, browser, operating system and screen size, counted in page loads (not people).', 'beacon-analytics');
            $c = [
                __('Views', 'beacon-analytics') => $views_pl,
                __('Screen sizes', 'beacon-analytics') => __('Screen widths grouped into ranges. Exact sizes are never stored.', 'beacon-analytics'),
                __('Browsers', 'beacon-analytics') => __('Browser and its major version only (like Chrome 143).', 'beacon-analytics'),
            ];
            break;
        case 'exit_urls':
            $tab = __('Clicks on links that leave this site.', 'beacon-analytics');
            $c = [
                __('Destination', 'beacon-analytics') => __('The website the link goes to, and the link\'s text.', 'beacon-analytics'),
                __('Clicks', 'beacon-analytics')      => __('Every click counts, so one person clicking twice counts as 2.', 'beacon-analytics'),
            ];
            break;
        case 'locations':
            $tab = __('Page loads by country and US state, looked up on this server from the network address at the moment of the visit. The address itself is never stored, and nothing more exact than state is kept.', 'beacon-analytics');
            $c = [__('Views', 'beacon-analytics') => $views_pl];
            break;
        case 'survey':
            $tab = __('Survey answers, site wide.', 'beacon-analytics');
            $c = [__('Responses', 'beacon-analytics') => __('How many times each answer was chosen. Changing an answer counts again.', 'beacon-analytics')];
            break;
        case 'survey_completion':
            $tab = __('How far visits got through each page\'s survey questions.', 'beacon-analytics');
            $c = [
                __('Questions', 'beacon-analytics') => __('Different questions anyone answered on this page in the period. A question nobody answered yet is not counted.', 'beacon-analytics'),
                __('Visits', 'beacon-analytics')    => __('Visits that opened this page.', 'beacon-analytics'),
                __('1+', 'beacon-analytics')        => __('Visits that answered at least one question here.', 'beacon-analytics'),
                __('Half+', 'beacon-analytics')     => __('Visits that answered at least half of the questions. Changing an answer does not count twice.', 'beacon-analytics'),
                __('All', 'beacon-analytics')       => __('Visits that answered every question.', 'beacon-analytics'),
                __('Done %', 'beacon-analytics')    => __('All divided by Visits.', 'beacon-analytics'),
            ];
            break;
        case 'events':
            $tab = __('Tracked actions, site wide. These are totals for everyone, not split by person or journey. Survey answers and clicks to other websites have their own tabs.', 'beacon-analytics');
            $c = [
                __('Times', 'beacon-analytics')  => __('How many times it happened in total.', 'beacon-analytics'),
                __('Visits', 'beacon-analytics') => __('How many visits it happened in at least once. Times can be higher than Visits when someone does it more than once.', 'beacon-analytics'),
                __('Label', 'beacon-analytics')  => __('Which one: the button text, the video, or the scroll depth.', 'beacon-analytics'),
            ] + beacon_report_event_meanings();
            break;
        case 'sl_compare':
            $tab = __('Service lines side by side. Every count here is VISITS: a visit that clicks the same thing twice counts once. "All" and "All visits" include organic.', 'beacon-analytics');
            $c = beacon_report_sl_cells() + [
                __('All', 'beacon-analytics') => __('All visits, every service line plus organic.', 'beacon-analytics'),
                __('All visits', 'beacon-analytics') => __('Every visit in the period, service lines plus organic.', 'beacon-analytics'),
                __('Service lines: pages (visits)', 'beacon-analytics') => __('Visits that reached each page at least once.', 'beacon-analytics'),
                __('Service lines: avg time on page (s)', 'beacon-analytics') => __('Average seconds until the next page in the same visit. Blank when nobody went on to another page.', 'beacon-analytics'),
                __('Service lines: clicks (visits)', 'beacon-analytics') => __('Visits that made each click. Scrolling and time milestones are left out here.', 'beacon-analytics'),
                __('Service lines: survey answers (visits)', 'beacon-analytics') => __('Visits that chose each answer.', 'beacon-analytics'),
            ];
            $other = __('Visits from this service line. In the time table, average seconds instead.', 'beacon-analytics');
            break;
        case 'sl_sheets':
            $tab = __('Everything for one service line on one tab: its summary, pages reached, clicks, survey answers, and its journey steps. Counts are visits, the same as on Service lines compare.', 'beacon-analytics');
            $c = beacon_report_sl_cells() + beacon_report_step_cells() + [
                __('% of visits', 'beacon-analytics') => __('Share of this service line\'s visits.', 'beacon-analytics'),
                __('Avg time on page (s)', 'beacon-analytics') => __('Average seconds until the next page in the same visit. Blank when nobody went on to another page.', 'beacon-analytics'),
                __('Visits', 'beacon-analytics') => __('Visits from this service line (each visit counts once per row).', 'beacon-analytics'),
            ];
            break;
        case 'funnels':
            $tab = __('Steps set up in Beacon > Settings > Funnels, in order. A funnel shows how far visits got and where they dropped off.', 'beacon-analytics');
            $c = [
                __('Step', 'beacon-analytics') => __('A page (any address that starts with it) or an event, in order.', 'beacon-analytics'),
                __('Visits reaching it', 'beacon-analytics') => __('Visits that reached this step after reaching every step before it, in that order. A busy period uses the 1,500 most recent visits.', 'beacon-analytics'),
            ];
            break;
        case 'scan_counts':
        case 'scan_findings':
            $tab = __('Problems the site scan found on the pages (like missing alt text or broken links), by how serious they are. This is about the site, not visitors.', 'beacon-analytics');
            break;
        case 'journey_sessions':
            $tab = __('One row per visit, newest first.', 'beacon-analytics');
            $c = [
                __('Started', 'beacon-analytics')    => __('When the visit began (site time).', 'beacon-analytics'),
                __('Visit ID', 'beacon-analytics')   => __('A short random code for the visit. Use it to find the same visit on Journeys: steps. It is not linked to a person.', 'beacon-analytics'),
                __('Service line', 'beacon-analytics') => __('The service line the visit arrived on, or organic.', 'beacon-analytics'),
                __('Visitor', 'beacon-analytics')    => __('Visitor 1, Visitor 2... are labels for this report only. Same number = same browser, same day.', 'beacon-analytics'),
                __('Pages', 'beacon-analytics')      => __('Page loads in the visit.', 'beacon-analytics'),
                __('Events', 'beacon-analytics')     => __('Other actions in the visit (clicks, scrolling, answers).', 'beacon-analytics'),
                __('Length (s)', 'beacon-analytics') => __('Seconds from the first to the last activity. Time on the last page is not known, so a one-page visit shows 0.', 'beacon-analytics'),
                __('Entry query', 'beacon-analytics') => __('The service line code the visit arrived with, like ?sl=breast. Blank for organic.', 'beacon-analytics'),
                __('Entry page', 'beacon-analytics') => __('The first page of the visit.', 'beacon-analytics'),
            ];
            if ($study) {
                $c[__('Study code', 'beacon-analytics')] = __('The study code the visitor typed in, when they did. Blank when none was entered.', 'beacon-analytics');
            }
            break;
        case 'journey_steps':
            $tab = __('Every step of every visit, one row per step, so it can be filtered and pivoted (for example, Service line by Answer).', 'beacon-analytics');
            $c = beacon_report_step_cells();
            break;
    }
    return ['tab' => $tab, 'cells' => $c, 'other' => $other];
}

/** Notes for the service line summary headers (compare tab and SL tabs). */
function beacon_report_sl_cells(): array
{
    return [
        __('Service line', 'beacon-analytics')  => __('The link the visits arrived on. organic = no service line link.', 'beacon-analytics'),
        __('Visits', 'beacon-analytics')        => __('Visits from this service line.', 'beacon-analytics'),
        __('Avg visit (s)', 'beacon-analytics') => __('Average seconds from the first to the last activity in a visit. Time on the last page is not known, so it is not included.', 'beacon-analytics'),
        __('Avg pages', 'beacon-analytics')     => __('Average page loads per visit.', 'beacon-analytics'),
        __('% phone', 'beacon-analytics')       => __('Share of visits that started on a phone.', 'beacon-analytics'),
        __('% answered survey', 'beacon-analytics') => __('Share of visits that answered at least one survey question.', 'beacon-analytics'),
    ];
}

/** Notes for the journey steps headers (Journeys: steps and SL tabs). */
function beacon_report_step_cells(): array
{
    return [
        __('Visit ID', 'beacon-analytics')    => __('Matches the Visit ID on Journeys: visits. Not linked to a person.', 'beacon-analytics'),
        __('Service line', 'beacon-analytics') => __('The service line the visit arrived on, or organic.', 'beacon-analytics'),
        __('Visitor', 'beacon-analytics')     => __('Visitor 1, Visitor 2... are labels for this report only. Same number = same browser, same day.', 'beacon-analytics'),
        __('#', 'beacon-analytics')           => __('Step number within the visit.', 'beacon-analytics'),
        __('Time', 'beacon-analytics')        => __('When the step happened (site time).', 'beacon-analytics'),
        __('Type', 'beacon-analytics')        => __('page = a page load. event = a tracked action. outbound = a click to another website.', 'beacon-analytics'),
        __('Page', 'beacon-analytics')        => __('The page the step happened on.', 'beacon-analytics'),
        __('Event', 'beacon-analytics')       => __('Which action (blank for page loads).', 'beacon-analytics'),
        __('Label', 'beacon-analytics')       => __('Which button, video or depth.', 'beacon-analytics'),
        __('Question', 'beacon-analytics')    => __('Filled in for survey answers only.', 'beacon-analytics'),
        __('Answer', 'beacon-analytics')      => __('Filled in for survey answers only.', 'beacon-analytics'),
        __('On page (s)', 'beacon-analytics') => __('Seconds until the next page in the same visit. Blank on the last page, because Beacon cannot tell when someone closes a tab.', 'beacon-analytics'),
        __('Step', 'beacon-analytics')        => __('The page or action.', 'beacon-analytics'),
    ];
}

/**
 * Build the "How to read this" section.
 *
 * Excel ($deep): disclaimer + key words + a pointer to the hover notes.
 * PDF (!$deep): the same, then every tab's notes in print, since a PDF
 * cannot show hover notes.
 *
 * @param array $sections Final report sections (after combining tabs).
 */
function beacon_report_definitions(array $sections, bool $deep = true): array
{
    $rows   = [];
    $rows[] = [beacon_report_note_label(), __('About these numbers', 'beacon-analytics'), beacon_report_disclaimer()];
    $kw     = __('Key words', 'beacon-analytics');
    foreach (beacon_report_key_words() as $item => $text) {
        $rows[] = [$kw, $item, $text];
    }

    if ($deep) {
        $rows[] = [__('Column notes', 'beacon-analytics'), __('Red triangles', 'beacon-analytics'),
            __('On every other tab, hover over a header or name with a small red triangle in its corner to see what it means. In Excel for the web, hover or right-click > Show note.', 'beacon-analytics')];
    } else {
        $seen = [];
        foreach ($sections as $s) {
            $key = (string) ($s['key'] ?? '');
            if ($key === BEACON_DEFS_KEY || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $n   = beacon_report_notes($s);
            $tab = $key === 'sl_sheets' ? __('SL tabs (one per service line)', 'beacon-analytics') : (string) $s['title'];
            if ($n['tab'] !== '') {
                $rows[] = [$tab, __('This tab', 'beacon-analytics'), $n['tab']];
            }
            // Only notes for headers and values that appear in this table.
            $present = beacon_report_section_texts($s);
            foreach ($n['cells'] as $item => $text) {
                if (isset($present[(string) $item])) {
                    $rows[] = [$tab, (string) $item, $text];
                }
            }
        }
    }

    return [
        'key'     => BEACON_DEFS_KEY,
        'title'   => __('How to read this', 'beacon-analytics'),
        'headers' => [__('Tab', 'beacon-analytics'), __('Item', 'beacon-analytics'), __('What it means', 'beacon-analytics')],
        'rows'    => $rows,
        'widths'  => [26, 26, 110],
        'wrap'    => true,
    ];
}

/**
 * Texts a note can attach to in a section: headers, block titles, and
 * first-column values. Returned as a set (text => true).
 */
function beacon_report_section_texts(array $s): array
{
    $out = [];
    $tables = !empty($s['blocks']) ? $s['blocks'] : [$s];
    foreach ($tables as $t) {
        $out[(string) ($t['title'] ?? '')] = true;
        foreach ($t['headers'] ?? [] as $h) {
            $out[(string) $h] = true;
        }
        foreach ($t['rows'] ?? [] as $r) {
            $out[(string) (array_values($r)[0] ?? '')] = true;
        }
    }
    unset($out['']);
    return $out;
}

/**
 * Plain meaning of each event name set up in Settings > Tags, for the
 * Events entry: "scroll_50" => "Scrolled 50% of the way down a page."
 * The first rule for a name wins. Selectors are not shown (they mean
 * nothing to readers); the Label column says which item was clicked.
 *
 * @return array<string,string>
 */
function beacon_report_event_meanings(): array
{
    if (!function_exists('beacon_parse_tags')) {
        return [];
    }
    $out = [];
    foreach (beacon_parse_tags((string) (beacon_settings()['tags'] ?? '')) as $r) {
        $name = (string) $r['event'];
        if (isset($out[$name])) {
            continue;
        }
        switch ($r['trigger']) {
            case 'scroll':
                $out[$name] = sprintf(/* translators: %d: percent */ __('Scrolled %d%% of the way down a page.', 'beacon-analytics'), (int) $r['depth']);
                break;
            case 'timer':
                $out[$name] = sprintf(/* translators: %d: seconds */ __('Stayed on a page for %d seconds.', 'beacon-analytics'), (int) $r['seconds']);
                break;
            case 'iframeclick':
                $out[$name] = __('Clicked into an embedded video or frame. Beacon sees the click, not how long the video played.', 'beacon-analytics');
                break;
            case 'hover':
                $out[$name] = __('Rested the pointer on a tracked item (computers only; phones have no hover). Label shows which item.', 'beacon-analytics');
                break;
            case 'submit':
                $out[$name] = __('Sent a form. Beacon records that it was sent, never what was typed.', 'beacon-analytics');
                break;
            case 'pageview':
                $out[$name] = sprintf(/* translators: %s: path */ __('Opened a page whose address starts with %s.', 'beacon-analytics'), (string) $r['path']);
                break;
            default: // click
                $out[$name] = __('Clicked a tracked item. Label shows which one (the button or link text).', 'beacon-analytics');
        }
    }
    return $out;
}

/**
 * Is this a staging, development or local copy of a site? True when
 * WordPress says so (WP_ENVIRONMENT_TYPE) or the address looks like a test
 * host (flywheelstaging.com, staging./dev./test. subdomains, .local, .test,
 * localhost). Override with the 'beacon_is_staging' filter.
 */
function beacon_report_is_staging(): bool
{
    $env  = function_exists('wp_get_environment_type') ? wp_get_environment_type() : 'production';
    $host = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
    $test = in_array($env, ['staging', 'development', 'local'], true)
        || (bool) preg_match('/(^|\.)(staging|stage|dev|test|qa)\.|flywheelstaging\.com$|wpengine(powered)?\.com$|\.(local|test|localhost)$|^localhost$/', $host);
    return (bool) apply_filters('beacon_is_staging', $test);
}

/** Label for the disclaimer row. */
function beacon_report_note_label(): string
{
    return __('Please note', 'beacon-analytics');
}

/**
 * The disclaimer on every report: test-data wording on staging copies,
 * "estimates" wording on live sites.
 */
function beacon_report_disclaimer(): string
{
    return beacon_report_is_staging()
        ? __('These numbers come from testing on a staging (test) copy of the site. Use them to learn how the report works, not as results.', 'beacon-analytics')
        : __('Counts are estimates, not exact. Some visitors are not counted on purpose (see "Who is not counted" in How to read this), so totals run lower than real traffic.', 'beacon-analytics');
}

