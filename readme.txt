=== Celestial Night Sky ===
Contributors: celestialwebdevelopment
Tags: astronomy, moon, observing, sky, widget
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.10.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tonight's Sky widgets, page dashboards and administrator observing planners, with optional connection to CWD's astronomy service.

== Description ==

One plugin contains the compact sidebar, full-page dashboard, Personal planner, Club event workspace, Full Print and Checklist Print. No Pro add-on is required. Planner workspaces are page components with session settings above full-width results. Both handout table formats are preserved.

Without a service connection, Moon phase and illumination are calculated locally using the same model as Celestial Lunar Phase 2.3.1. Live recommendations, lunar event times and generated plans use Celestial Web Development's astronomy service. The API performs catalog selection and astronomical calculations; service entitlements, target counts and calculation limits depend on the installation's account. All display, form and print code is bundled locally.

Standard planners use the location saved by the administrator in WordPress settings and ignore submitted location overrides. Administrators can change those settings without re-registering coordinates or changing the API key. Private administrator workspaces may have editable location fields through an explicit CWD permission.

Observing-plan generation is restricted to WordPress administrators. Personal and Club forms require manage_options; logged-out visitors and ordinary logged-in users cannot generate agendas through the plugin. Public Enterprise planning is a future feature and is not enabled. The separate Celestial Lunar Phase plugin remains a separate product.

== External service and privacy ==

Provider: Celestial Web Development, https://celestialwebdevelopment.com/
Default endpoint: https://astroapi.cwdserver.com/api/v2/dashboard

No service request is made until an administrator selects "Connect to CWD's astronomy service" and saves settings. Disconnecting stops subsequent service requests. Local Moon-phase calculation does not send data externally.

Dashboard requests send the configured coordinates, timezone, location label, equipment, Bortle class, requested modules and target count. Planner submissions also send dates, start/end times and difficulty. Club submissions send the entered event title and club name to the gateway; those labels are not forwarded to the underlying agenda service. The installation key stays server-side and is sent as an Authorization header. The service also receives normal connection metadata such as the WordPress server IP address. No visitor email address, WordPress username or password is sent.

Service responses and capability status are cached in WordPress. The plugin does not save a personal/event plan history. Hosting, logging, security and cache tools can independently record or cache requests; exclude planner pages from all full-page/CDN caching. Print actions use bundled local code and do not request another astronomy calculation.

CWD manages service keys, allowances and support. Free dashboard service is available without a registered API key after an administrator enables the service. A CWD account, a website installation key, and the appropriate paid service plan are required for Personal or Club plan generation. Subscriptions purchase remote astronomical calculation and catalog services, rather than a license to execute the bundled PHP, JavaScript or print templates.

Service privacy notice: https://celestialwebdevelopment.com/celestial-night-sky-privacy/
Service terms: https://celestialwebdevelopment.com/celestial-night-sky-terms/

Product and current service plans: https://celestialwebdevelopment.com/celestial-night-sky/
Setup instructions: https://celestialwebdevelopment.com/celestial-night-sky-getting-started/
Create an account and manage website keys: https://clients.celestialwebdevelopment.com/?services=1
Service support: https://clients.celestialwebdevelopment.com/?support=1

Browser location is optional and starts only when the administrator clicks Use my current location and grants browser permission. Coordinates and the device timezone populate the settings form; the plugin does not use a reverse-geocoding service. Review and save the values before use. The browser or operating system may use its own location provider.

Distribution and future plugin updates are intended exclusively for WordPress.org. This candidate has not yet been approved or published there. It contains no custom updater.

== Installation ==

1. Before directory approval, install the provided celestial-night-sky-0.10.4.zip through Plugins > Add New > Upload Plugin. Back up first; choose to replace an existing unified installation. After WordPress.org approval and publication, install and update through WordPress using the approved directory listing.
2. Keep the existing settings and installation key. Open Settings > Celestial Night Sky and check the connection.
3. On a new installation, set the observing label, coordinates and timezone and explicitly enable the service connection if desired.
4. Use [celestial_night_sky] for a page dashboard or add Celestial: Tonight's Sky to the sidebar. An expanded page can use [celestial_night_sky max_targets="8"], within its service allowance.
5. Use [celestial_sky_planner] or [celestial_club_planner] on an administrator test page. Exclude the page from all full-page caches.
6. Personal generation needs Personal or Club service access. Club event generation needs Club access. The API retains authentication, quotas and input validation; it no longer binds keys to coordinates.
7. If replacing the older two-plugin pilot, deactivate the retired Celestial Night Sky Tonight and Celestial Sky Pro plugins before activating this unified plugin. Replace old shortcodes/widgets manually. Keep the separate Lunar Phase plugin if desired.

== Frequently Asked Questions ==

= Can visitors generate agendas? =
No. Both planner workspaces require administrator permission. Public Enterprise planning is not enabled.

= Can the site administrator change the observing location? =
Yes. Change the saved location, coordinates and timezone in plugin settings and save. Standard forms use those settings. No API coordinate registration or key rotation is needed with API 2.7.1.

= What remains controlled by the API key? =
Service tier, calculation allowances, target limits and explicit private-workspace permission. Coordinates are no longer a licensing restriction.

= Do print actions consume another calculation? =
No. They print an already returned plan using local templates. Club Full Print and Checklist Print preserve the original agenda formats.

== Changelog ==

= 0.10.4 =
* Restore the required Tested up to header using the WordPress 7.1 series reported by the installation used for testing.

= 0.10.3 =
* Link the published service privacy notice and terms from the WordPress setup screen and readme.
* Preserve explicit service consent, settings, keys and observing behavior.

= 0.10.2 =
* Prepare directory metadata, setup links and external-service disclosures for WordPress.org review.
* Clarify optional browser location and remote service subscription requirements.
* Preserve plugin settings, service access rules and observing displays.

= 0.10.1 =
* Add equipment checkboxes while retaining the saved equipment format.
* Add optional browser location and device timezone autofill.
* Explain Bortle classes and light-pollution estimates.

= 0.10.0 =
* Add a guided administrator setup page, account/support links and publishing instructions.
* Show verified API access, Personal/Club plan names, target limits and daily usage.
* Explain rejected keys and request limits; preserve saved keys when the field is blank.
* Preserve existing public displays, administrator planner access and print layouts.

= 0.9.7 =
* Add the CWD client portal link for self-service account and API-key management.
* Separate widget rendering from output for explicit output escaping.

= 0.9.4 =
* Improve Club output escaping, validate form inputs and document cache integration.
* Use page-first planner workspaces, collapsible settings and a best-time timeline.
* Preserve administrator-only access, location rules and print formats.

= 0.9.2 =
* Unified Personal and Club planner forms around the restored dark workspace.
* Initial and error states use the available width; generated results use the two-panel layout.
* Club-only title/name fields appear only for Club mode and switch locally without API requests.

= 0.9.1 =
* Standard observing locations are managed in WordPress settings without API coordinate registration.
* Retained administrator-only planner access and separate private workspace permission.
* Preserved Club, Personal, dashboard, sidebar and print appearance.

= 0.9.0 =
* Added Club event planning and restored the original Full Print and Checklist Print formats.

== Credits ==

Local lunar calculations adapt Sonia Keys' Meeus implementation, MIT license, revision bfbd9ac2c7f709c94f1dee190c633d24a723f628. See includes/LICENSE-MIT-meeus.txt. SunCalc provenance is recorded in includes/LICENSE-suncalc.txt. Both notices are bundled. Club presentation and print templates adapt CWD's original Night Sky Agenda frontend. No remote executable code or fonts are downloaded.
