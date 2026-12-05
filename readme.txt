=== TW Data Tools Job Listings ===
Contributors: twdatatools
Tags: greenhouse, lever, ashby, job aggregator, job feed
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show a company's open jobs from its Greenhouse, Lever or Ashby career page, or jobs by role or location. Shortcode or block. No account needed.

== Description ==

Do you post your jobs in Greenhouse, Lever or Ashby and run your website on WordPress? This plugin lists your current openings on any page, and each job links straight to your own posting. You can also show jobs from many employers by role or location.

TW Data Tools Job Listings pulls current openings from the TW Data Tools job-data API (free tier, no key needed) and shows them as a clean list on your site. The API indexes the public career pages that thousands of employers host on applicant tracking systems (ATS) such as Greenhouse, Lever and Ashby. Listings include jobs outside the US.

* Each job links directly to the employer's own posting, not to a job board in between.
* Shortcode: `[twdtjl_jobs company="aecom" limit="20"]`
* Filter by `company`, `role` or `location` (use one per list), plus `remote="true"`, `show_date="false"` and `columns="2"`.
* Gutenberg block "TW Data Tools Job Listings" (no build step needed).
* Results are cached (6 hours by default). If the service is unreachable, the last cached list is shown.
* Up to 20 jobs per list, no account and no API key required.
* Optional: if you need longer lists (for example, a company with more than 20 openings) or the `since="YYYY-MM-DD"` filter, enter an API key for a paid plan of the TW Data Tools job-data service under Settings > TW Data Tools Job Listings. A key allows lists of up to 1000 jobs. The plugin itself is fully free; any plan is a service you buy separately.
* Where to get an API key: https://career-index-api.printfilestudio.workers.dev/buy?plan=starter&src=wp (Starter plan, US$29/month; also linked on the plugin's settings screen).
* No links of its own are added to your pages. An optional "Powered by TW Data Tools" link can be switched on in the settings; it is off by default.

TW Data Tools Job Listings is not affiliated with Greenhouse, Lever, Ashby or any other applicant tracking system (ATS) vendor, or with the employers listed. Product names are trademarks of their respective owners.

== External services ==

This plugin loads job data from the TW Data Tools job-data API, a service run by the plugin author (TW Data Tools) at career-index-api.printfilestudio.workers.dev. The plugin cannot show job lists without it.

* Service: https://career-index-api.printfilestudio.workers.dev
* Website: https://open-career-index.printfilestudio.workers.dev
* Terms of use: https://open-career-index.printfilestudio.workers.dev/terms/
* Privacy policy: https://open-career-index.printfilestudio.workers.dev/privacy/

What is sent and when:

* When a page with the shortcode or block is rendered and the cache is empty or expired, your web server sends a request containing the filter you chose (company, role or location slug, remote flag, number of jobs, optional since date), the plugin version, your WordPress version (in the User-Agent header) and, only if you entered one, your API key (in the `X-API-Key` header).
* When you click "Test connection" on the settings page, your server requests the service's summary (`/v1/meta`) with the same headers.
* The request is made by your web server, so the service sees your server's IP address. Visitors' browsers do not contact the service and no visitor data is sent.
* The service keeps standard request logs (IP address, time, requested URL, user agent) for security and rate limiting, as described in its privacy policy.

The "Powered by" link, if you switch it on, points to the TW Data Tools website.

The settings screen also shows a link to the plan purchase page (https://career-index-api.printfilestudio.workers.dev/buy?plan=starter&src=wp). Your server does not contact it; it only opens if you click the link.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the zip from Plugins > Add New.
2. Activate the plugin.
3. Add `[twdtjl_jobs company="aecom"]` to a page, or insert the "TW Data Tools Job Listings" block.
4. Optional: go to Settings > TW Data Tools Job Listings to set the cache time, the default number of jobs, an API key and the credit link.

== Frequently Asked Questions ==

= Where do the jobs come from? =

From the TW Data Tools index of public employer career pages, such as job boards hosted on Greenhouse, Lever and Ashby. Links go to the employer's posting.

= My company is not listed. Can you add it? =

Post the address of your public careers page in this plugin's support forum. If it runs on a system the index supports (for example Greenhouse, Lever or Ashby), we will try to add it.

= What is a company slug? =

The lowercase name used in the index, for example `aecom`. Role and location slugs work the same way, for example `data-engineer` or `london`.

= Do I need an API key? =

No. Without a key you get up to 20 jobs per list. A key from a paid plan of the data service is only needed for longer lists (up to 1000 jobs) or the `since` filter.

= Where do I get an API key? =

Buy a Starter key (US$29/month) from the data service: https://career-index-api.printfilestudio.workers.dev/buy?plan=starter&src=wp . The same link is on the plugin's settings screen. Paste the key under Settings > TW Data Tools Job Listings. The plugin itself stays free.

= Can I filter by company and location together? =

Not in v0.1. Use one filter per list.

= What happens if the service is down? =

The plugin shows the last cached copy (kept up to 7 days). If there is none, visitors see a short "temporarily unavailable" note.

= Is a link to your site added to my pages? =

Only if you tick "Credit link" in the settings. It is off by default.

= Is this affiliated with an ATS vendor? =

No.

== Screenshots ==

1. A job list rendered by the shortcode.

== Changelog ==

= 0.1.3 =
* Settings screen and readme now say where to get an API key (link to the Starter plan page).
* Readme tags updated.

= 0.1.2 =
* Renamed plugin to TW Data Tools Job Listings; prefixed all names.

= 0.1.1 =
* Credit link is now opt-in (off by default).
* Plugin is fully free: removed unfinished import and export tools and the license gate; the optional API key is sent to the data service when entered.
* Added an External services section to the readme.
* Removed development override constant.

= 0.1.0 =
* First release: shortcode, block, caching, settings, connection test.

== Upgrade Notice ==

= 0.1.3 =
Adds a link to where an optional API key can be bought. No functional changes.

= 0.1.2 =
Plugin renamed; shortcode is now [twdtjl_jobs] and the block name changed.

= 0.1.1 =
The "Powered by" credit link is now off by default. Tools menu entry removed.
