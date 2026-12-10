<?php
declare(strict_types=1);

/**
 * "How to read this" definitions for exported and emailed reports.
 *
 * Every report gets one definitions table: key words first, then one entry
 * per tab that is actually in this report, with what each number counts.
 * Excel shows it as the tab right after Overview; the PDF prints it on the
 * last pages; CSV leaves it out so the file stays plain data.
 *
 * The wording is written for readers who never open Beacon (PIs, research
 * staff). Settings that change how things are counted (logged-in users,
 * Do Not Track, retention, visit timeout) are read live, so the text always
 * matches how this site is set up.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Section key for the definitions table. */
const BEACON_DEFS_KEY = 'definitions';

/**
 * Build the definitions section for the tabs in $sections.
 *
 * @param array $sections Final report sections (after combining tabs).
 * @param bool  $deep     Spreadsheet layout (true) or PDF layout (false).
 */
function beacon_report_definitions(array $sections, bool $deep = true): array
{
    $o       = beacon_settings();
    $minutes = (int) round(((int) apply_filters('beacon_session_timeout', 30 * MINUTE_IN_SECONDS)) / 60);
    $tz      = function_exists('wp_timezone_string') ? wp_timezone_string() : 'site';
    $keep    = (int) ($o['retention_days'] ?? 90);
    $study   = (string) ($o['study_field'] ?? '') !== '';

    $rows = [];
    $add  = static function (string $tab, string $item, string $text) use (&$rows): void {
        $rows[] = [$tab, $item, $text];
    };

    // The disclaimer leads the definitions too.
    $add(beacon_report_note_label(), __('About these numbers', 'beacon-analytics'), beacon_report_disclaimer());

    // ---- Key words: used on every tab. ----
    $kw = __('Key words', 'beacon-analytics');
    $add($kw, __('Pageview', 'beacon-analytics'),
        __('One page load. A refresh counts again, and so does going back to a page later in the same visit.', 'beacon-analytics'));
    $add($kw, __('Visit', 'beacon-analytics'), sprintf(
        /* translators: %d: minutes */
        __('One trip to the site. A visit ends after %d minutes with no activity, at midnight (site time), or when the person comes back on a different service line link. Older reports called this a "session."', 'beacon-analytics'),
        $minutes));
    $add($kw, __('Visitor', 'beacon-analytics'),
        __('One browser on one device, for one day. Beacon uses no cookies and no logins, so the same person counts again on a new day, in a second browser, on a second device, or after switching networks (like Wi-Fi to cell data). Rarely, two people on the same network with the same browser count as one.', 'beacon-analytics'));
    $add($kw, __('Visitor 1, Visitor 2...', 'beacon-analytics'),
        __('Labels for this report only, numbered by first appearance. They are not IDs and start over in every report. Visitor 1 in one report is not Visitor 1 in the next.', 'beacon-analytics'));
    $add($kw, __('Journey', 'beacon-analytics'),
        __('The step-by-step record of one visit: pages, clicks and survey answers, in order. There is one journey per visit.', 'beacon-analytics'));
    $add($kw, __('Service line', 'beacon-analytics'),
        __('The link a visit arrived on, like /?sl=breast. The whole visit belongs to the service line of its first page, even after the link leaves the address bar. Names come from Beacon > Settings > Service line names.', 'beacon-analytics'));
    $add($kw, __('organic', 'beacon-analytics'),
        __('Visits that did not arrive on a service line link (for example, someone who typed the address or came from a search).', 'beacon-analytics'));
    $add($kw, __('Event', 'beacon-analytics'),
        __('Something a visitor did besides loading a page: a tracked click, scrolling part of the way down, staying a set time, clicking into a video, or answering a survey question.', 'beacon-analytics'));

    $who = [];
    if (!empty($o['exclude_logged_in'])) {
        $who[] = __('People logged into WordPress (staff and editors) are not counted at all.', 'beacon-analytics');
    }
    $who[] = ($o['dnt_mode'] ?? 'anon') === 'drop'
        ? __('Browsers with Do Not Track turned on are not counted at all.', 'beacon-analytics')
        : __('Browsers with Do Not Track turned on count as pageviews only. They have no visitor, visit, journey or location.', 'beacon-analytics');
    $add($kw, __('Who is not counted', 'beacon-analytics'), implode(' ', $who));
    $add($kw, __('Dates and times', 'beacon-analytics'), sprintf(
        /* translators: 1: time zone, 2: days */
        __('All times use the site time zone (%1$s). Data older than %2$d days is deleted, so "All time" means everything still stored.', 'beacon-analytics'),
        $tz, $keep));
    $add($kw, __('Numbers look low?', 'beacon-analytics'), !empty($o['exclude_logged_in'])
        ? __('Testing from a logged-in browser is not counted, and repeat tests from one browser on the same day count as one visitor.', 'beacon-analytics')
        : __('Repeat tests from one browser on the same day count as one visitor.', 'beacon-analytics'));

    // Which tables are in this report (Overview holds Totals/Performance
    // as stacked blocks, so look inside it too).
    $present = array_column($sections, 'key');
    foreach ($sections as $s) {
        foreach ($s['blocks'] ?? [] as $b) {
            if ((string) $b['title'] === __('Performance', 'beacon-analytics')) {
                $present[] = 'performance';
            }
        }
    }

    // ---- One entry per tab in this report. ----
    $views = __('Views', 'beacon-analytics');
    foreach ($sections as $s) {
        $key = (string) ($s['key'] ?? '');
        $tab = (string) ($s['title'] ?? '');
        switch ($key) {
            case 'about':
                $add($tab, __('Tab', 'beacon-analytics'), __('Which site and dates this report covers, plus the totals.', 'beacon-analytics'));
                $add($tab, __('Pageviews', 'beacon-analytics'), __('All page loads in the period.', 'beacon-analytics'));
                $add($tab, __('Unique visitors', 'beacon-analytics'), __('Visitors, counted once per day. One person who comes on 3 different days counts as 3.', 'beacon-analytics'));
                $add($tab, __('Visits', 'beacon-analytics'), __('All visits in the period. Usually the same as or higher than Unique visitors, because one visitor can make more than one visit in a day.', 'beacon-analytics'));
                if (in_array('performance', $present, true)) {
                    $add($tab, __('Average page load (ms)', 'beacon-analytics'), __('How long pages took to load, on average. 1,000 ms = 1 second.', 'beacon-analytics'));
                }
                if (in_array('journey_sessions', $present, true)) {
                    $add($tab, __('Journeys tabs', 'beacon-analytics'), __('How many visits the Journeys tabs hold. This should match Visits; it can differ by one or two when a visit started just before the period began.', 'beacon-analytics'));
                }
                break;
            case 'series':
                $add($tab, $views, __('All page loads on that day. This is not the number of people. Days with no traffic show 0.', 'beacon-analytics'));
                break;
            case 'entry_links':
                $add($tab, __('Tab', 'beacon-analytics'), __('Page loads per day, split by the service line each visit started on. A page load counts toward the visit\'s service line even on later pages.', 'beacon-analytics'));
                $add($tab, __('Total views', 'beacon-analytics'), __('All page loads that day. It equals the other columns added together.', 'beacon-analytics'));
                $add($tab, __('organic column', 'beacon-analytics'), __('Page loads from visits that did not start on a service line link, plus Do Not Track page loads.', 'beacon-analytics'));
                break;
            case 'top_pages':
                $add($tab, $views, __('Page loads per page address, busiest first. Query text is removed except service line codes, so /?sl=breast and / are separate rows even though both are the home page. Lists up to 200 pages.', 'beacon-analytics'));
                break;
            case 'entries':
                $add($tab, __('Visits', 'beacon-analytics'), __('Visits that started on this page (the first page someone saw). Each visit has exactly one entry page.', 'beacon-analytics'));
                break;
            case 'exits':
                $add($tab, __('Visits', 'beacon-analytics'), __('Visits that ended on this page (the last page someone saw before leaving or going quiet).', 'beacon-analytics'));
                break;
            case 'referrers':
                $add($tab, $views, __('Page loads by the website the browser says the person came from.', 'beacon-analytics'));
                $add($tab, __('(direct)', 'beacon-analytics'), __('The browser did not say. This covers typed or bookmarked addresses, links opened from email, Teams or text messages, and browsers that hide this on purpose. It does not mean "the staging link."', 'beacon-analytics'));
                $add($tab, __('This site\'s own address', 'beacon-analytics'), __('The person clicked from one page to another on this site.', 'beacon-analytics'));
                $add($tab, __('.local addresses', 'beacon-analytics'), __('A copy of the site on a developer\'s computer (testing).', 'beacon-analytics'));
                break;
            case 'technology':
                $add($tab, __('Tab', 'beacon-analytics'), __('Device type, browser, operating system and screen size, counted in page loads (not people). Screen sizes are grouped into ranges; exact sizes are never stored.', 'beacon-analytics'));
                break;
            case 'exit_urls':
                $add($tab, __('Clicks', 'beacon-analytics'), __('Clicks on links that leave this site, by destination website and the link\'s text. Every click counts, so one person clicking twice counts as 2.', 'beacon-analytics'));
                break;
            case 'locations':
                $add($tab, __('Tab', 'beacon-analytics'), __('Page loads by country and US state, looked up on this server from the network address at the moment of the visit. The address itself is never stored, and nothing more exact than state is kept.', 'beacon-analytics'));
                break;
            case 'survey':
                $add($tab, __('Responses', 'beacon-analytics'), __('How many times each answer was chosen. Changing an answer counts again.', 'beacon-analytics'));
                break;
            case 'survey_completion':
                $add($tab, __('Questions', 'beacon-analytics'), __('Different questions anyone answered on this page in the period. A question nobody answered yet is not counted.', 'beacon-analytics'));
                $add($tab, __('Visits', 'beacon-analytics'), __('Visits that opened this page.', 'beacon-analytics'));
                $add($tab, __('1+ / Half+ / All', 'beacon-analytics'), __('Visits that answered at least one, at least half, or all of the questions. Changing an answer does not count twice.', 'beacon-analytics'));
                $add($tab, __('Done %', 'beacon-analytics'), __('All divided by Visits.', 'beacon-analytics'));
                break;
            case 'events':
                $add($tab, __('Tab', 'beacon-analytics'), __('Tracked actions, site wide. These are totals for everyone, not split by person or journey. Event names come from Beacon > Settings > Tags.', 'beacon-analytics'));
                $add($tab, __('Times', 'beacon-analytics'), __('How many times it happened in total.', 'beacon-analytics'));
                $add($tab, __('Visits', 'beacon-analytics'), __('How many visits it happened in at least once. Times can be higher than Visits when someone does it more than once.', 'beacon-analytics'));
                $add($tab, __('Label', 'beacon-analytics'), __('Which one: the button text, the video, or the scroll depth.', 'beacon-analytics'));
                $add($tab, __('Not here', 'beacon-analytics'), __('Survey answers and clicks to other websites have their own tabs.', 'beacon-analytics'));
                // One line per event name this site tracks, from its Tags.
                foreach (beacon_report_event_meanings() as $name => $meaning) {
                    $add($tab, $name, $meaning);
                }
                break;
            case 'sl_compare':
                $add($tab, __('Tab', 'beacon-analytics'), __('Service lines side by side. Every count here is VISITS: a visit that clicks the same thing twice counts once. "All" and "All visits" include organic.', 'beacon-analytics'));
                $add($tab, __('Avg visit (s)', 'beacon-analytics'), __('Average seconds from the first to the last activity in a visit. Time on the last page is not known, so it is not included.', 'beacon-analytics'));
                $add($tab, __('Avg pages', 'beacon-analytics'), __('Average page loads per visit.', 'beacon-analytics'));
                $add($tab, __('% phone', 'beacon-analytics'), __('Share of visits that started on a phone.', 'beacon-analytics'));
                $add($tab, __('% answered survey', 'beacon-analytics'), __('Share of visits that answered at least one survey question.', 'beacon-analytics'));
                $add($tab, __('Pages (visits)', 'beacon-analytics'), __('Visits that reached each page at least once.', 'beacon-analytics'));
                $add($tab, __('Avg time on page (s)', 'beacon-analytics'), __('Average seconds until the next page in the same visit. Blank when nobody went on to another page.', 'beacon-analytics'));
                $add($tab, __('Clicks (visits)', 'beacon-analytics'), __('Visits that made each click. Scrolling and time milestones are left out here.', 'beacon-analytics'));
                $add($tab, __('Survey answers (visits)', 'beacon-analytics'), __('Visits that chose each answer.', 'beacon-analytics'));
                break;
            case 'sl_sheets':
                // Many tabs share this key; explain them once.
                if (!in_array('sl_sheets', array_column($rows, 3), true)) {
                    $rows[] = [__('SL tabs (one per service line)', 'beacon-analytics'), __('Tab', 'beacon-analytics'),
                        __('Everything for one service line on one tab: its summary, pages reached (with % of its visits and time on page), clicks, survey answers, and its journey steps. Counts are visits, the same as on Service lines compare.', 'beacon-analytics'),
                        'sl_sheets'];
                }
                break;
            case 'funnels':
                $add($tab, __('Tab', 'beacon-analytics'), __('Steps set up in Beacon > Settings > Funnels, in order. A funnel shows how far visits got and where they dropped off.', 'beacon-analytics'));
                $add($tab, __('Visits reaching it', 'beacon-analytics'), __('Visits that reached this step after reaching every step before it, in that order. A page step matches any address that starts with it. A busy period uses the 1,500 most recent visits.', 'beacon-analytics'));
                break;
            case 'scan_counts':
            case 'scan_findings':
                $add($tab, __('Tab', 'beacon-analytics'), __('Problems the site scan found on the pages (like missing alt text or broken links), by how serious they are. This is about the site, not visitors.', 'beacon-analytics'));
                break;
            case 'journey_sessions':
                $add($tab, __('Tab', 'beacon-analytics'), __('One row per visit, newest first.', 'beacon-analytics'));
                $add($tab, __('Visit ID', 'beacon-analytics'), __('A short random code for the visit. Use it to find the same visit on Journeys: steps. It is not linked to a person.', 'beacon-analytics'));
                if ($study) {
                    $add($tab, __('Study code', 'beacon-analytics'), __('The study code the visitor typed in, when they did. Blank when none was entered.', 'beacon-analytics'));
                }
                $add($tab, __('Pages / Events', 'beacon-analytics'), __('Page loads and other actions in the visit.', 'beacon-analytics'));
                $add($tab, __('Length (s)', 'beacon-analytics'), __('Seconds from the first to the last activity. Time on the last page is not known, so a one-page visit shows 0.', 'beacon-analytics'));
                $add($tab, __('Entry query / Entry page', 'beacon-analytics'), __('The link the visit arrived on, split into the page and the service line code.', 'beacon-analytics'));
                break;
            case 'journey_steps':
                $add($tab, __('Tab', 'beacon-analytics'), $deep
                    ? __('Every step of every visit, one row per step, so it can be filtered and pivoted (for example, Service line by Answer).', 'beacon-analytics')
                    : __('The steps of recent visits, in order.', 'beacon-analytics'));
                $add($tab, __('#', 'beacon-analytics'), __('Step number within the visit.', 'beacon-analytics'));
                $add($tab, __('Type', 'beacon-analytics'), __('page = a page load. event = a tracked action. outbound = a click to another website.', 'beacon-analytics'));
                if ($deep) {
                    $add($tab, __('Event / Label', 'beacon-analytics'), __('Which action, and which button, video or depth.', 'beacon-analytics'));
                    $add($tab, __('Question / Answer', 'beacon-analytics'), __('Filled in for survey answers only.', 'beacon-analytics'));
                }
                $add($tab, __('On page (s)', 'beacon-analytics'), __('Seconds until the next page in the same visit. Blank on the last page, because Beacon cannot tell when someone closes a tab.', 'beacon-analytics'));
                break;
        }
    }

    // Drop the helper marker column used to dedupe the SL tabs entry.
    $rows = array_map(static fn($r) => array_slice($r, 0, 3), $rows);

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

