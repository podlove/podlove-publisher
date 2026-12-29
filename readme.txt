=== Podlove Podcast Publisher ===
Contributors: eteubert
Donate link: https://opencollective.com/podlove
Tags: podlove, podcast, publishing, rss, audio
Tested up to: 7.2
Stable tag: 4.5.11
Requires at least: 5.7.0
Requires PHP: 8.0
License: MIT

The one and only next generation podcast publishing system. Seriously. It's magical and sparkles a lot.

== Description ==

We started the Podlove Podcast Publisher project in 2012 because existing solutions were stuck in the past, complex and unwieldy. The Publisher helps you save time, worry less and provides a cutting edge listening experience for your audience.

Official Site: [podlove.org/podlove-podcast-publisher](https://podlove.org/podlove-podcast-publisher)

### Getting Started Videos

Starting fresh with Podlove Publisher:

https://www.youtube.com/watch?v=2UZrmPAcyrs

Migrating an existing podcast to Podlove Publisher:

https://www.youtube.com/watch?v=s6jL6jk6hWk

### Compatible RSS Feeds

The Publisher makes it easy to create highly expressive, efficient and super compatible podcast feeds with fine grained control over client behavior (e.g. GUID control to replace faulty episodes and for clients to reload) supporting all important meta data.

### Multi-Format Publishing

The Publisher also makes multi-format publishing - embracing all modern and legacy audio and video codecs - a snap. By adopting simple file name conventions, the plugin allows the podcaster to provide individual feeds for certain use cases or audiences without adding work for the podcaster during the publishing process.

### Optimized Web Player

The Publisher also comes integrated with the Podlove Web Player plugin and fully supports its advanced options including multiple audio (MP4 AAC, MP3, Vorbis, Opus) and video (MP4 H.264, WebM, Theora) format support for web browsers. This Web Player is fully HTML5 compatible and is ready for all touch based clients too.


### Metadata Galore

* **Chapter Marks:** The Publisher also makes it easy to publish chapter information in the player to make access to structured episodes even easier. Full support for linking directly to any part of your podcast on the web with instant playback included.
* **Contributors:** Bring your team and guests front and center. Manage contributors, including their names, avatars and web urls.
* **Transcripts:** WebVTT transcripts can be imported and even connected to your contributors. They are referenced in the RSS feed so they can be displayed by podcast apps.
* **Seasons:** Does your podcast have seasons? We got you covered with a dedicated "Seasons" module.
* **Related Episodes:** Manage and display related episodes on your website.

### Auphonic Integration

Auphonic is your all-in-one audio post production webtool to achieve a professional quality result. We provide a first class integration module for ease of use and best automation experience.

### Flexible Templates

To round it all up, a flexible template system enables you to published Podcasts in a defined fashion and change the style at any time without having to touch your individual postings later on.

And this is just the beginning. We have a rich roadmap that will bring even more interesting features: integration with helpful services, much improved timeline metadata support (show notes) and much more.

= Further Reading =

* [Podlove Publisher](http://publisher.podlove.org/)
* [Podlove Project](http://podlove.org/)
* [Podlove Community](https://community.podlove.org/)
* [Documentation](http://docs.podlove.org/)
* [Bug Tracker](https://github.com/podlove/podlove-publisher/issues)
* [Donate](http://podlove.org/donations/)

Development of the plugin is an open process. The current version is available [on GitHub](https://github.com/podlove/podlove-publisher) Feel free to contribute and to fix errors or send improvements via GitHub.

Requires PHP 8.0+

== Frequently Asked Questions ==

### Is Podlove Podcast Publisher free?

Yes! The core features of Podlove Podcast Publisher are and always will be free.

### Are there Download Statistics?

Yes! Podcast Downloads can be tracked and analyzed. You can easily see how many people downloaded you podcast episodes, which clients they used, if they prefer to subscribe to the feed or listen on your website using the web player—and much more.

### Are there Privacy / GDPR considerations?

Podlove Publisher is GDPR compliant and provides prewritten text snippets for your privacy page. See https://docs.podlove.org/podlove-publisher/guides/dsgvo-gdpr.html

### Where can I host my podcast files?

Any storage where you have control over the file naming is compatible with Podlove Podcast Publisher. You can manage files using a simple FTP/sFTP or use services like Amazon S3.

### Where can I ask questions and get support?

Free support where questions are answered by the community is available in the [Podlove Community Forum](http://community.podlove.org/). There is a German community in the [Sendegate](https://sendegate.de/).

### How can I help the project?

The continued success of Open Source project relies on the community. There are many ways you can help:
Episode title in API now follows the same rules as in RSS feed. There's a new field 'title_clean' for accessing the specifically set plain episode title, but that might be null in some cases, so it's better to default the 'title' attribute to the usual rules.
- If you enjoy the plugin, please [leave a review](https://wordpress.org/support/plugin/podlove-podcasting-plugin-for-wordpress/reviews/#new-post).
- You can answer questions of other fellow podcasters in the [Podlove Community](https://community.podlove.org/).

### Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the Podlove Podcast Publisher plugin through the [Patchstack Vulnerability Disclosure  Program](https://patchstack.com/database/vdp/9e5fb42f-70ee-4afb-9e86-886900031833). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

---

This product includes GeoLite2 data created by MaxMind, available from http://www.maxmind.com.

== Installation ==

1. Download the Podlove Publisher Plugin to your desktop.
1. If downloaded as a zip archive, extract the Plugin folder to your desktop.
1. With your FTP program, upload the Plugin folder to the wp-content/plugins folder in your WordPress directory online.
1. Go to Plugins screen and find the newly uploaded Plugin in the list.
1. Click Activate Plugin to activate it.

== Screenshots ==
1. Custom episode post type separates media from your blog content.
2. Download analytics provide you with all the data you ever wanted.
3. The Publisher automatically checks the health of your media files.
4. The mighty template engine gives you full control over the episode presentation.
5. Includes the Podlove Subscribe Button, the easiest way for listeners to subscribe to your podcast.
6. Includes the Podlove Web Player. One more thing: you can manage and present all contributors easily.

== Changelog ==

= 4.5.12 =

**Fixed**

* Purge the template cache when a persistent object cache (such as Redis) is active, so feeds no longer show outdated content for up to 24 hours ([#1615](https://github.com/podlove/podlove-publisher/issues/1615)).

= 4.5.11 =

**Fixed**

* Fix sorting by affiliation on the Contributors screen.
* Open Auphonic authorization with a GET request to prevent a 403 error during sign-in.
* Keep background jobs running when a podcast or tracking import file expires or goes missing.
* Ignore empty rows when saving contributors.
* Avoid a PHP warning when a dashboard notice references a post the viewer cannot edit.
* Store the Apple Podcasts (iTunes) feed ID as `BIGINT`: current ten-digit IDs were capped at 2147483647, which produced wrong `atom:link rel="me"` and subscribe button links.
* REST API: report failed saves (`500`, code `podlove_not_saved`) instead of answering `ok` although nothing was written, and log the database error.
* Add missing episode columns (such as `soundbite_title`) on databases whose episode table still uses the legacy COMPACT row format: when adding a column fails with "Row size too large", migrations and "Try to repair" now convert the table to the DYNAMIC row format and try again ([#1420](https://github.com/podlove/podlove-publisher/issues/1420)).

**Security**

* Backport Twig security fixes so embedded blocks, macros and blocks inside macros respect the enclosing `autoescape` setting (CVE-2026-156285, CVE-2026-156286).
* Restrict Auphonic connection changes to administrators and protect OAuth callbacks and connection resets against forged requests.
* Prevent SQL injection and cross-site request forgery in contributor searches.
* Escape contributor names and other details to prevent cross-site scripting on the Contributors screen.
* Prevent stored cross-site scripting in dashboard notices and contributor filters on the Feeds page.
* Keep new tracking exports and import files private and remove them after use or expiry.
* Exclude known module API credentials from podcast exports.
* Protect contributor defaults and podcast team settings against unauthorized changes.
* Restrict test notification emails to authorized users who can access the selected episode.

= 4.5.10 =

* Use the browser’s built-in color picker in the Subscribe Button widget.
* Localize relative timestamps for completed jobs on the Tools screen.
* Reduce the SVG file sizes of the Episodes and Podlove icons in the WordPress admin menu.

**Fixed**

* Preserve spaces between transcript cues in the episode editor preview.

**Security**

* Restrict access to private contributor details and return Gravatar URLs in the v1 REST API.
* Prevent disclosure of protected episode chapters, Open Graph metadata, and podcast feed entries.
* Updated JavaScript dependencies to address known security vulnerabilities
* Backport the Twig template compiler fix for CVE-2026-46633.
* Use a patched Symfony YAML version to address CVE-2026-109413.

= 4.5.9 =

* Improve podcast & tracking exports: recover from interrupted requests, report failures and provide a persistent download button.

**Fixed**

* Fix transcript voice dropdowns failing when a contributor has no name, label unnamed contributors, and clarify the option to leave a voice unassigned ([#1608](https://github.com/podlove/podlove-publisher/issues/1608)).
* Prevent duplicate transcript cues and voice assignments during concurrent imports, skip unchanged automatic imports, and prevent duplicate voice assignments from multiplying transcript output.

**Security**

* Prevent unauthorized downloads of transcripts for unpublished, private, and password-protected episodes.

= 4.5.8 =

**Fixed**

* Preserve page and episode permalinks when Yoast or another plugin flushes rewrite rules after page routing ([#1606](https://github.com/podlove/podlove-publisher/issues/1606)).
* Prevent image cache 404 responses when the requested size equals or exceeds the source image dimensions ([#1607](https://github.com/podlove/podlove-publisher/issues/1607)).
* Restore Auphonic integration for Editors with a dedicated capability, keep PLUS account administration restricted to administrators, and show initialization errors instead of an endless loading spinner.

= 4.5.7 =

**Security**

* Authenticate Auphonic webhooks before logging a limited failure summary and escape saved log entries on the Support page.

**Fixed**

* Preserve WordPress translation data when loading the Vue admin components
* Make additional admin and public interface strings translatable.
* Prevent network podcast lists from being deleted when a single site is removed from a multisite network. Network-wide data is now only removed when the plugin itself is uninstalled from the network.
* Clean up every site when uninstalling the plugin from multisite, including via WP-CLI, and restore the original site context.
* Re-create the network podcast list table when it is missing and show the database error when a podcast list cannot be saved, instead of silently dropping the list.
* Add a media library button to the logo field of network podcast lists.

= 4.5.6 =

**Security**

* Prevent authenticated stored cross-site scripting through episode contributor comments.
* Harden all bundled Twig templates with context-appropriate output escaping and sanitized intentional HTML.

**Fixed**

* Restore contributor assignment for editors while keeping contributor creation and directory changes restricted to users with the contributor-management capability ([#1604](https://github.com/podlove/podlove-publisher/issues/1604)).

= 4.5.5 =

**Security**

* Prevent reflected cross-site scripting in the locally delivered Subscribe Button.

**Fixed**

* Restore Twig macro and block-style `set` rendering that broke in 4.5.4 due to incomplete dependency prefixing.
* Prevent failed Twig template renders from being cached.

= 4.5.4 =

**Security**

* Harden shownotes REST input handling against PHP object injection (CVE-2026-16099).
* Prevent unpublished episode metadata and media URLs from being disclosed through REST, player, and download routes.
* Prevent users from modifying episodes and episode-owned data belonging to other authors.
* Restrict podcast-wide settings and external-service operations to the appropriate capabilities.
* Require the contributor-management capability for contributor directory changes.
* Require POST requests, nonces, and appropriate capabilities for affected state-changing AJAX actions.
* Require the `manage_options` capability and nonce validation for Title Migration state changes and deactivation.
* Require the `update_plugins` capability and nonce validation before running database migrations.
* Prevent unsafe object deserialization in model properties and queued job data.
* Prevent stored cross-site scripting through shownotes metadata and bundled templates.
* Prevent stored cross-site scripting through custom episode GUIDs.
* Prevent stored cross-site scripting through episode titles in the analytics list.
* Prevent stored cross-site scripting through transcript cue content.
* Prevent stored cross-site scripting through podcast and episode titles in the network dashboard.
* Prevent stored cross-site scripting through social-service links and bundled contributor templates.
* Constrain image cache lock deletion to the lock directory.
* Update the Gravatar integration to use SHA-256 identifiers and serve avatars directly without Publisher Image Cache.
* Restrict the image cache to validated raster sources and reject data URIs, SVG files, ambiguous URLs, path traversal, and local paths outside approved directories.
* Update the form-data JavaScript dependency to fix CRLF injection.

**Changed and improved**

* Store analytics display preferences separately for each WordPress user.
* Replace the inline contributor placeholder with a bundled PNG.
* Replace internal model mass assignment with explicit field assignment; legacy model assignment helpers are deprecated.

**Fixed**

* Allow the image cache to safely fall back to local WordPress uploads after HTTP transport failures.
* Prevent a PHP warning when displaying contributors without a gender value.

**Maintenance**

* Update JavaScript dependencies.
* Reduce the size of the final release package.

**Compatibility note**

Episode and episode-metadata editing now follows WordPress post ownership and capability rules. Users editing episodes owned by someone else need the Editor role or equivalent `edit_others_posts` and `edit_published_posts` capabilities.

= 4.5.3 =

* security: sign image cache URLs, make unsigned legacy URLs cache-read-only, and add resource limits for image downloads and resizing.
* security: fix CSRF in contributors management UI (reported by Ryan Fabella)
* improve: fix some PHP warnings

= 4.5.2 =

* security: Fixed CVE-2026-13001, a remote code execution vulnerability in the image cache caused by unsafe handling of cached image file extensions.
* improve: warning tool that detects issues in database migrations is now less sensitive and does not report minor issues any more that have no consequences

= 4.5.1 =

* improve: The "Get from Asset" transcript import has improved UX.
    * It has a separate state when it is waiting for results, so it cannot accidentally be triggered multiple times.
    * It is faster, through HTTP request optimization.
    * Should errors occur, they are now shown inline. There also much more error handling internally.
    * If the asset is a WordPress upload, the file is now fetched via filesystem functions instead of http calls. This is a follow-up to this feature introduced in 4.5.0 for file validation.
* fix: Auphonic module is now aware of source and output timings in chapter marks. This is relevant if you use Automatic Cutting, which affects chapter timings. Re-running a production now also produces the expected results.
* fix: Contributor selection UI positioning (WP 7.0 regression)
* fix: image cache key issue when height or width were empty, resulting in faulty cache misses

= 4.5.0 =

* new: "Optimize HTML Content" in feed settings strips non-essential attributes from episode shownotes in the RSS feed
* new: show podcast guid in podcast settings
* new: use the show cover as episode image fallback before the podcast cover
* improve: episode contributor selection interface now uses whichever name is available, same logic as everywhere else (prefer public name, then real name, then nickname)
* improve: locally stored media files are now validated using filesystem functions instead of http calls
* improve: enable "WordPress File Upload" module by default, mirroring the onboarding flow
* improve: WordPress File Upload now shows the selected media file and warns when its filename does not match the episode file slug
* fix: transcription format "VTT" can now be found under "transcript" type, not just "caption"
* fix: uninstalling the plugin removes all database tables

Note: This release includes a database migration that adds a table column.

= 4.4.2 =

* fix: Related Episodes selector shows labels again (regression from 4.4.0)

= 4.4.1 =

* fix: Auphonic preset selector shows preset label again (regression from 4.4.0)

= 4.4.0 =

**Tracking & Analytics**

* new: add download tracking support for Matomo (see Expert Settings > Tracking)
* new: "Recent Downloads" chart can now be added to the WordPress dashboard
* improve: reorganize tracking settings page

**Auphonic**

* new: Auphonic module now supports providing an API key in addition to the OAuth flow
* new: Auphonic module now supports chapter images in the production
* new: when re-running a production in Auphonic, Publisher now detects new files and presents a "Re-upload to PLUS" button
* fix: switch Auphonic OAuth to the new `auth.podlove.org` service (OAuth in older Publisher versions will no longer work)

**Platform & Integrations**

* new: Codeberg support as contributor social service
* new: repair tool detects missing permission to alter tables, which prevents some database migrations from running successfully
* new: add some situational notices that PLUS exists

**Maintenance**

* update various JavaScript dependencies

= 4.3.5 =

* new: the "Repair" function in "Tools" now checks for missing database columns and adds missing ones

= 4.3.4 =

* change: enable the Publisher PLUS module by default for new and existing installs
* fix: prevent connection to PLUS service when module is deactivated
* fix: prevent feed proxy when PLUS module is deactivated
* fix: escape missing template id error in podlove-template shortcode
* fix: various PHP deprecation warnings and notices

= 4.3.3 =

* fix: allow selecting chapter images from the media library
* fix: prevent media files module from hanging on new episodes without an ID
* change: default new contributors to visible
* fix: treat inactive episode files as nonexistent in templates

= 4.3.2 =

* improve permission verification when deleting default and podcast contributions

= 4.3.1 =

* add "podcast:chapters" tag to RSS feed, which Apple Podcast now prefers for chapters information.
* change default database table character set to utf8mb4 for emoji support. For safety reasons, there is no automatic migration provided. If you prefer, you can update Publisher tables manually via SQL, but in most cases the episode table will be all you need: `ALTER TABLE wp_podlove_episode CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`

= 4.3.0 =

Reworked and extended the **Publisher PLUS** service. It now offers the "File Storage" feature to conveniently upload media files to PLUS instead of storing it in WordPress or other external locations.

To get started, navigate to "Podlove - Modules", find "Publisher PLUS" and activate it. This will add a new menu entry with further instructions.

There is a migration tool to copy existing media files to PLUS.

Give it a try if this kind of service interests you. And please do give feedback :)

**Other Changes**

- PLUS feature management moved: there is now a "Publisher PLUS" settings page for token management and feature toggles
- new: media file slug "freeze". As soon as the first media file validates, the
slug is marked as "frozen" so it cannot be edited accidently any more, by
automations or manual interaction. There is an edit button to consciously change
it, if necessary
- fixes "Activate for all existing Episodes" button in assets

= 4.2.7 =

- security: Improved handling of image files in the download cache to block malicious uploads.

Note: this should not affect normal image delivery, but please keep an eye out for any unexpected issues with cached images.

= 4.2.6 =

- fix: open redirection vulnerability

= 4.2.5 =

- fix: an episode that is assigned to a show can now be taken out of that show
- load more Auphonic productions to select from (50)

= 4.2.4 =

- fix: when upgrading YOAST SEO while the Publisher is active, permalinks do not break any more
- onboarding: show warning if application passwords are disabled
- include feeds in `GET podlove/v2/shows` result

= 4.2.3 =

- feat: add API route to list public feeds: `GET podlove/v2/feeds`
- security: remove unused code (which contained an XSS vulnerability)

= 4.2.2 =

Fix GUIDs for shows:

- generate a guid for all existing shows
- use the guid in the RSS feed, instead of the podcast guid
- new shows will get a new guid

= 4.2.1 =

- security: XSS vulnerability in podcast summary

= 4.2.0 =

This release introduces the all-new **Onboarding Assistant**, enabling you to
either setup a new podcast or move your existing podcast to Podlove with just
your RSS Feed URL.

This makes it much easier for potential podcasters to get started, as it makes
the initial setup process as simple and quick as possible, now only requiring
the podcaster to define what's really necessary about the podcast, without
needing to worry about technical details.

And for the first time, you can now move any of your existing podcasts to
Podlove Publisher. All you need is the RSS feed. Podlove Publisher finds all the
episode data and metadata like the audio file, title, description, chapters,
transcript and contributors and imports them automatically.

A huge Thank You goes to the [Prototype Fund](https://prototypefund.de/project/podlove-publisher-onboarding-import-assistant/)
for sponsoring the development of the Onboarding Assistant module.

**Other Changes**

- removes outdated "Migration Wizard"
- generate a guid for the podcast and use it in the RSS feed `podcast:guid` tag
- API changes:
  - episodes: allow filtering by `guid`
  - podcast: include the following fields in responses: guid, language, feeds
- fix: respect slashes in file slugs when urlencoding
- security: XSS vulnerability in feed name

= 4.1.25 =

* fix: Auphonic "Start Production" is working again

= 4.1.24 =

* security: XSS vulnerability in episode assets title
* feat: add API route to clear caches: `DELETE podlove/v2/tools/clear-caches`
* feat: add bluesky to social services

= 4.1.23 =

* new: Auphonic file uploads display their upload progress
* fix: image cache sometimes saved the resized files under a wrong filename
* fix: image cache is now more robust, redirecting to the original image url instead of failing when any processing step fails
* fix: oembed xml generation with escaping
* fix: various PHP warnings/notices when trying to access nonexistent array keys

= 4.1.22 =

* fix: empty vtt transcripts (when no voices were assigned to contributors)
* fix: error when unsetting a transcript voice assignment
* fix: PHP warning while using a deprecated podcast category

= 4.1.21 =

* fix: encode tracking urls and their redirected urls

= 4.1.20 =

* fix: when using the "Post Thumbnail" setting for episode images, the chosen
image is now immediately shown in the "Episode Description" box and it is sent
to Auphonic when saving a production.
* fix: Auphonic status polling now only gets called when appropriate, instead of on every page load
* fix: improve WordPress 6.7 compatibility (related to translation api)

= 4.1.19 =

* fix some templates by allowing `service.name` (but it's deprecated, so you should change your templates to use `service.title` instead)

= 4.1.18 =

* fix `episode.transcript` accessor

= 4.1.17 =

* fix some templates that broke with 4.1.16

= 4.1.16 =

* security: use Twig in Sandbox mode
* change: reenable recently disabled Twig Template filters "filter", "map" and "reduce"
* fix: plugin crash on setup when default WordPress roles do not exist

= 4.1.15 =

* security: disable unsafe Twig Template filters "filter", "map" and "reduce"

= 4.1.14 =

* security: add nonces to template actions
* security: use output escaping for episode slug

= 4.1.13 =

* add transcripts to import/export
* add confirmation button on modal to input episode image url
* fix: selecting an episode image updates the preview

= 4.1.12 =

* new: when selecting a file for Auphonic, its name is suggested to be used as episode slug
* fix: PHP deprecation warnings

= 4.1.11 =

* new: support `podcast:license` tag in RSS feed
* fix: imports correct chapter times from Auphonic (when using features that affect the episode duration)
* maintenance: update various javascript dependencies

= 4.1.10 =

* fix: bug introduced in latest patch that created duplicate database entries for media files

= 4.1.9 =

Various fixes regarding adjusted media file handling introduced in version 4.0.11:

- dashboard shows a grey bar again when the file is inactive
- RSS feed correctly skips items with inactive files again

= 4.1.8 =

* changes in an episode immediately affect the RSS feed

There are various caches in place to ensure efficient delivery of the RSS feed
to podcast clients. However it can be hard to guess how long it will take for a
change to appear in the feed and podcatchers. Now, any change to the episode
metadata or enabling/disabling an asset immediately clears the cache for that
feed item, resulting in the change to be visible in the RSS feed immediately.

* transcripts: contributors in voices selection are sorted alphabetically
* fix: episode license and explicit value are not emptied when saving the episode
* maintenance: fix various notices from WordPress Plugin Check tool
* maintenance: js dependency updates


= 4.1.7 =

* fix `itunes:explicit` RSS tag. It now contains the valid values "true" or "false".
* fix typo in API: `explicit` field was mistyped as `expicit`

= 4.1.6 =

* Shows Settings: sort Auphonic presets alphabetically

= 4.1.5 =

* Hotfix: Creating Auphonic productions works again

= 4.1.4 =

* Auphonic: reduce preset cache to 10 seconds so manual refreshing is not necessary (and remove broken refresh button on module page)
* Auphonic: select configured show preset when selecting a show
* Auphonic: fix status updates when opening an episode with an already running production
* performance: don't try to fetch file headers twice for unreachable URLs
* performance: faster saving of slug changes

= 4.1.3 =

* Shows selection in the episode was rewritten for the new frontend stack. It is now compatible with the Automatic Numbering module again.

= 4.1.2 =

* transcripts: include json link in RSS again when "Publisher Generated" is selected
* transcripts: polish timestamp rendering in preview (shorter, monospaced, right aligned, unselectable)
* chapters: fix "unknown" durations

= 4.1.1 =

* security: add nonces to tools actions

= 4.1.0 =

**Feature: Better control over transcripts in RSS feed**

There is a new feature under `Podlove > Podcast Feeds` called "Episode
Transcripts" to control how episode transcripts should be referenced in your RSS
feed. The default is "Publisher Generated vtt", which is nearly the same
behavior as before (In previous versions, three variants were referenced: vtt,
json and srt. The json and srt URLs still work but they are not referenced in
the RSS feed any more as they are not neccessary and removing them reduces feed
size). There is a dedicated "Do not include in feed" option, in case you do not
want the transcripts in your RSS feed.

Finally, you may prefer to host your transcript assets externally, just like
your audio files. If you have configured a transcript asset, you can now select
it in this setting. Then the RSS feed will reference this external file
directly.

**Auphonic improvements**

- add button to always access the import screen
- add button to delete a track
- show status in production selection
- rearrange / polish various some button and information positions

**Other**

- add: capability "podlove_manage_contributors" for contributors settings screens
- fix: sometimes missing voices in Podlove Web Player transcripts
- fix: sometimes an enabled asset is disabled a few moments later
- fix: show files as "not found" when they become unreachable
- transcripts: rename "delete" action to "clear"
- transcripts: show timestamps in editor preview
- upgrade heroicons (icon library) from v1 to v2

----

Changes for previous versions can be found in the [`changelog.txt`](https://github.com/podlove/podlove-publisher/blob/master/changelog.txt).

== Upgrade Notice ==

= 4.0.0 =

An all-new episode creation experience. Requires PHP 8.0 and above.
