# phpDVDProfiler changelog

This file tracks the modernization work since commit `58e8e5c`. See [CHANGES](https://github.com/superciuk65/phpDVDProfiler/blob/58e8e5c/CHANGES) for earlier releases.

## 1.4.3

- Share field names across profiles in the initial catalogue download while retaining compatibility with existing clients.
- Build statistics on first use and reuse normalized titles and director names in catalogue searches.
- Reserve space for classic scrollbars so opening a dialog keeps catalogue tiles in place.
- Animate film, filmography, menu and cover zoom dialogs, menu pages and Statistics while respecting reduced motion.
- Keep the film dialog at a stable height while details load.

## 1.4.2

- Use sans-serif headings for actor, director and crew filmographies.

- Match the collection heading to the sans-serif statistics typography.

- Refresh statistics typography and navigation. Fix viewing history sorting in the Menu test patches.

- Compact the collection import report and localize “Update collection” and “Technical details” in all ten languages.

- Add colour-coded category icons to the main menu and Preferences.

- Group privacy settings under labelled, colour-coded icons.

- Group catalogue preferences and show labelled colour swatches.

- Restore menu scroll position and keyboard focus on return. Align navigation chevrons and statistics headings.

- Use sans-serif menu headings and a centred SVG back button.

## 1.4.1

- Added four browser-local accent colours in Preferences, with sky blue as the default in light and dark modes.
- Add matching Diagnostics and Photo Manager buttons under Privacy. Include an administrator-only installation and collection report with an optional GitHub release check.

## 1.4.0

- Enable the optional alphabet bar in Preferences to filter by the DVD Profiler sort initial, including matching films inside box sets.

- Append only the next page of catalogue results and reuse monthly counts in grid, list and table views.

- Optionally restore catalogue searches, filters and scroll position per shelf on this device.

- Return from a linked film to the previous details or filmography with the list position preserved.

- Preview the Home Screen icon in Appearance and generate it from the site logo when saving.

- Install the catalogue as an app on iPad, iPhone and other devices. It has its own icon, uses the configured site name, opens without browser toolbars and includes a reload button.

## 1.3.4

- Allow TV movies to match across inconsistent Television genre tags when title, production year and director agree.
- Compare visible owned editions in film details and filter the catalogue for titles with multiple editions. Include individual films within box sets.
- Group Photo Manager controls by task and clarify the Italian outcome heading.

## 1.3.3

- Show a breakdown of unsaved portraits during priority and deep name searches. Separate unconfirmed candidates without photos from confirmed profiles without photos.

- Prioritize missing cast and crew portraits across all owned profiles with five or more appearances per person and group. Serialize pending name-search retries after temporary errors.
- Parse English and Italian season numbers written as words, complete editions and numbered disc suffixes for TV portrait searches.
- Recognize TV series and numbered seasons during portrait scans using title, air year and two independent credits. Keep saved TMDB links authoritative.
- Add an optional browser-local baseline for portrait scans. Scan new or changed owned movies after XML imports, with separate progress for full and incremental scans.
- Center the English TMDB notice directly below the linked logo in About, link its final word and revise the Italian development credit.

## 1.3.2

- Restore the original English TMDB attribution in all languages.
- Show people without portraits in manual TMDB searches. Check their credits, link an ID without downloading an image and recheck saved identities in later scans.
- Show available Latin names and expandable aliases in manual TMDB portrait search. Use the same display name when confirming a download.
- Prefer Latin spellings supplied by TMDB in portrait reviews and keep alternative spellings under Alias.
- Preview unique role suggestions with TMDB portraits, aliases and birth years in current and saved reviews. Confirm or dismiss a suggestion inline.
- Check the TMDB primary name in English alongside aliases for unique role matches. Allow up to 20 extra identity checks for an individual title while keeping the bulk limit at three.
- Link DVD Profiler profiles to TMDB movies, TV series or individual seasons by ID or URL. Use aggregate credits for TV portraits.

## 1.3.1

- Order shared review queue writes consistently across movie scans. Retry deadlocked queue upserts up to twice and include numeric database codes in optional private diagnostics.
- Resume portrait coverage or reopen its last result in the same tab. Use compact, uniform Missing buttons and show the Italian TMDB notice and birth-year ambiguity guidance.
- Open paginated missing portrait lists from localized coverage totals and thresholds. Search TMDB or upload a photo without editing DVD Profiler identities or credits.
- Show cumulative portrait coverage for people credited in at least 2, 5, 10 and 20 distinct owned profiles.
- Skip box sets with owned children in automatic movie scans and retries. Allow administrators to ignore and restore individual profiles across sessions.
- Reduce portrait coverage query costs and retry temporary failures with smaller batches. Show errors beside the affected group instead of suggesting a password change.
- Localize Photo Manager in all ten catalogue languages and retire outdated skin and loan highlighting examples from siteconfig.php.
- Show active time and estimated time remaining for photo scans. Distinguish cumulative request times from elapsed time.
- Resume unidentified movie scans after reopening Photo Manager, including pending downloads for films already identified.
- Add optional PHP log references for HTTP 500 errors during photo scans.

## 1.3.0

- Show format icons in movie details, including multiple formats for combo editions. Flip between enlarged front and back covers.
- Improve portrait lookup and credit searches across name order, Unicode spellings, birth years and credited aliases.
- Add an optional administrator photo manager with TMDB attribution, local upload, film-first scans, saved reviews and manual namesake assignments. Support explicitly trusted loopback virtual hosts on WAMP.
- Add “Stay signed in on this tab (up to 2 hours)” to the administrator login form. Administrators can reopen Privacy, Appearance and Photo Manager without re-entering their password. Access expires after 30 minutes of inactivity in settings or two hours after sign-in, whichever comes first. The tab stores a temporary token and no password.
- Add manual movie ID preview and confirmation, cast and crew coverage, per-profile photo replacement and expandable technical details. Protect shared originals and reject stale edits.
- Consolidate the 28 temporary 1.2.0 patches. Optional TMDB tables are created on demand. No XML reimport or core schema migration is required.

## 1.2.0

Tested on WAMP and remote hosting. Direct upgrades from 1.0.0, 1.0.1 and 1.1.0 keep the existing database and imported collection.

- Group date, place and price in Privacy. Refresh cached catalogue scripts and improve the layout of Preferences on narrow screens.

- Group the catalogue into month sections, with the number of titles, when sorting by purchase or release date. Purchase dates are private by default. Administrators can publish dates independently of prices.
- Add a compact table view next to grid and list: one row per title, sortable column headers, month sections and 200 rows per page. Choose the list and table fields under tabs in the preferences; the choice stays in the browser.
- Add an optional Format column to the table with the classic DVD, HD DVD, Blu-ray and 4K UHD icons. Upload sanitized SVGs through Appearance or install them manually. SVG icons placed in `gfx/formats/` (dvd, bluray, 4k; not in the repository) replace them.
- Change the header name and logo in a new Appearance section under Menu > Privacy, with the update credentials. Rename the Italian Riservatezza menu entry to Privacy. Uploaded PNG, JPEG or WebP logos are checked, re-encoded and scaled to 256 pixels, SVG logos are rebuilt without scripts or external references; `$sitebrand` sets the default name.

- Fall back to cast and crew photos without a birth year when no exact match exists.
- Preserve manually installed logos when replacing or resetting uploads.

## 1.1.0

Remote installation was tested on a remote server. Both 1.0.0 and 1.0.1 can upgrade directly without a database migration or XML reimport.

- Add opt-in remote setup over HTTPS with a 15-minute, browser-specific file check. Document manual installation on shared hosting.
- Separate fresh WAMP installation, XML import and upgrades from optional test kits in both installation guides.
- Set film titles to medium weight (500) in the gallery, list and film details.
- Open a director-only filmography from each director name in the film details and Credits.
## 1.0.1

- Restrict local-only catalogue data to direct connections. Reject forwarded requests and empty network entries for local access. Match complete IP addresses exactly.
- Remove the obsolete font and colour demos and their historical notes. Retain compatibility routes for saved links.
- Clarify PHP compatibility, the modern interface and the scope of feature preservation in the README and installation guides.

## 1.0.0

- Promote RC9 after successful WAMP and remote testing. Application behavior and database schema are unchanged.
- Use the RC9 update archive for an existing RC9 installation. No reimport is needed. The full WAMP archive includes the installer for a new database.
- See the release candidate entries below for the catalogue, import, administration and compatibility changes.

## 1.0.0-rc.9

No database migration or reimport is required from RC8. See the installation guides for backup and log handling.

- Import partial cast and crew records in both update modes. Missing or invalid birth years use the unknown-year value (0), and omitted optional fields use their empty defaults.
- Use the configured PHP log instead of creating ERROR_LOG in the web directory. Redact database failures and omit SQL text from web debug reports.
- Apply the web update switch and configured administrator checks to compatibility imports and status resets. Read Basic credentials from the server and keep request metadata separate from submitted fields.
- Run the XML import regression suite on both MariaDB 10.11 and MySQL 8.4 in GitHub Actions.
- Fit enlarged covers and their HD banners to the viewport without a gap or internal scrolling in film details and both galleries.

## 1.0.0-rc.8

The single-interface build passed a fresh WAMP installation test. Use the complete package in a clean directory. The experimental migration tool is excluded. No database migration is required from RC7.

- Retire the classic catalogue, frames, skin renderer, picker pages, JPGraph pages and Lightbox assets. Use a clean application directory when upgrading.
- Keep existing film bookmarks, including classic RSS URLs, and always generate current catalogue links. Retain the Cineteca alias, authenticated imports, cover and note endpoints and viewing signature images.
- Preserve the last dual-interface release under `legacy-final`. Classic startup and RSS switches no longer select a different interface.

## 1.0.0-rc.7

This candidate consolidates all five RC6 artwork patches. No schema migration is required. Older imports that recorded automatic banners as disabled may need a full reimport.

- Document classic settings, their migration status and how to recover previous behaviour in docs/legacy-settings.md.

- Show the media format after the genre on the metadata line in grid, list and cover galleries. A browser preference can hide it without affecting banners.
- Show flags for countries of origin, distribution country, audio and subtitles. Replace cover badges with side-specific HD banners and recognize both Auto and Automatic on import.
- Isolate legacy note requests from the classic page. Check profile visibility and note privacy, honor text and HTML preferences and sandbox embedded HTML.
- Serve existing cover and thumbnail links independently of the classic catalogue. Validate enlarged cover paths against the selected profile.
- Separate SmartUpdater progress, reset and version requests from the classic interface. Send reset credentials in the POST body and prevent caching of status responses.
- Route command-line and legacy web imports through import/entry.php without loading the classic catalogue. Keep existing commands and browser authentication.

## 1.0.0-rc.6

This candidate consolidates the five RC5 patches. No database migration or XML reimport is required from RC5.

- Open standalone legacy film bookmarks and old RSS links in the modern catalogue while preserving embedded classic navigation and explicit classic feed links.
- Customize list details and choose a secondary sort in browser preferences. Keep unavailable private fields out of both controls.
- Show populated custom DVD Profiler collections and permitted TABS groups in the catalogue menu. Default to All when Owned is hidden.
- Link studios and distributors in Edition to all visible profiles for that company on the active shelf, counting each profile once across both roles.
- Restore Profile Contributors and Invelos Profile Links in My Links using the full DVD Profiler profile ID.

- Serve Cineteca directly from index.php without a homepage redirect. Keep existing cineteca.php bookmarks working and isolate classic routes in includes/classic.php.
- Point new film links, RSS items and installer links to index.php. Keep classic updates, CLI imports and the optional classic homepage available during migration.

## 1.0.0-rc.5

This candidate consolidates the five RC4 test patches. No database migration or XML reimport is required from RC4.

### Catalogue and administration

- Open Cineteca by default on plain homepage visits. Keep classic links, POST requests and the optional classic homepage.
- Route RSS items to the matching Cineteca shelf and film, with an optional classic fallback. Respect visibility rules, hide private purchase dates in descriptions and pubDate, and omit missing release dates.
- Run XML imports independently of the classic front controller. Both interfaces use the same import runner after authentication.
- Route optional upload forms and submissions through catalogue-update.php with CSRF validation. Plug-ins retain their own authentication.

### Statistics and film details

- Add interactive studio and distributor rankings, TV and voice exclusions, and longest and shortest runtime lists.
- Filter viewing history by month and order it by title, recency, frequency or review score.
- Show private purchase dates and list prices when permitted. Add HTTP(S) My Links, IMDb and Wikipedia to film details.

### Upgrade notes

- Viewing statistics and galleries no longer depend on ws.php and gallery.php. Private history requires a direct private connection. If these files were removed to hide features, set `$handlewatched = 2;` or `$catalogueGallery = false;` in localsiteconfig.php before upgrading.
- Review imported URLs before sharing the catalogue. Anyone who can view the profile can see its My Links.
- Loan requests, reminders, feeds and the loan shelf are retired. Imported data is preserved. Disable scheduled handleloans.php jobs.

## 1.0.0-rc.4 — 2026-12-17

- Consolidated all ten RC3 patches. No database migration or reimport is required.
- Added a localized About panel with build version, project credits, AI disclosure and links to the upstream repository, current project and downloads.
- Added separate release and private purchase year filters, bidirectional sorting for dates, runtime, collection number, director, genre, classification, film score and wishlist priority. Preserved existing browser sort preferences.
- Added private Purchases statistics with spending, averages, optional list prices and the ten highest paid profiles per currency.
- Replaced plus signs with magnifying glass icons on both cover controls.
- Placed compact front and back cover buttons side by side while retaining full accessible labels.
- Added direct film links and a copy button with manual selection fallback. Replaced wide focus outlines on filmography and cover controls with underlines.
- Added plain-text film notes, per-disc location and slot, with independent private or hidden settings. Preserved previous four-field privacy preferences and restricted direct access to classic notes.
- Added local flags beside country names in Cinema statistics. Unknown countries retain their text labels.
- Updated the Italian administration menu label and replaced the release calendar with the phpDVDProfiler GitHub repository alongside Invelos Software.
- Added administrator privacy controls for purchase place, price and tag visibility in both catalogues. Settings survive imports and can be reset to configuration defaults. Added translations for all ten languages.
- Added film tags and expandable disc Easter eggs to Cineteca. Private tag searches and display require a direct private connection.

## 1.0.0-rc.3 — 2026-12-17

- Consolidated the six temporary RC2 patches into one release. No database changes or XML reimport are required.
- Styled Reset filters as a right-aligned button that shares the last filter row when space permits.
- Added purchase place and purchase price to Edition. Purchase place follows the site visibility setting. Positive prices for non-gifts require a direct private connection.
- Separated edition descriptions from title and director searches. Applied title and edition filters to random picks.
- Fixed the collapse icon under legacy CSS encodings and removed duplicate translated genres while keeping the primary genre first.
- Restored filmography portraits from rankings and visible profiles when the selected credit has no picture.
- Set film titles in a regular-weight local sans-serif typeface across cards, lists and cover galleries.
- Grouped edition information, technical details, cast and crew in expandable sections. Added original title, edition description, release date, UPC/EAN, regions, studios and distributors to film details.
- Added the classic interface replacement checklist and updated both installation guides.

## 1.0.0-rc.2 — 2026-12-17

- Fixed classic audio and subtitle search labels for untranslated languages (PR #36).

- Kept cover size in Preferences only, added a localized title placeholder and updated the Italian Credits and Copertine labels. The purchase place filter now indicates restricted access when disabled.
- Added direct Owned and All links to the catalogue heading. Removed the title field placeholder and updated the Italian labels to Posseduti and Tag.
- Added the classic catalogue filters to Cineteca, including role and crew searches, edition locality, country of origin, ratings, media type and permission-controlled fields.
- Added a search clear button that preserves filters and returns focus to the search field.

- Fixed viewing statistics on MySQL 8.4 with ONLY_FULL_GROUP_BY enabled. Rating ties now use the most recent viewing date.
- Expanded regression coverage for monthly statistics and rankings, added a MySQL 8.4 Compose configuration and removed deprecated PHP 8.5 response header access from HTTP tests.

## 1.0.0-rc.1 — 2026-12-13

- Updated the README and both installation guides with the release candidate downloads and ordered upgrade steps from test-0.4.0.
- Expanded installer tests for local requests, confirmation, passwords, language selection and locking. Updated HTTP test helpers to use the PHP 8.4 response header API when available.

## 0.9.0-test — 2026-12-13

- Optimized actor searches in owned and all shelves. Retained correlated searches for ordered, wishlist and loaned profiles. Count distinct profiles before joining ranking names and fetch shelf counts in one query.
- Added a reverse box-set index on (child,id) for new installations and optional add/drop scripts for existing databases. No reimport required.

## 0.8.0-test — 2026-12-13

- Shared cover lookup in `includes/covers.php`. Cache case-insensitive directory lookups in memory for one request to avoid repeated scans when covers are missing.
- Cineteca now uses the configured rear URL in the back gallery, handles mixed-case filenames and honors optional legacy IDs in the catalogue. Lists retain thumbnails and cards prefer full images.

## 0.7.0-test — 2026-12-13

- Moved seven standalone database tools into `maintenance/` and retained their root CLI entry points. HTTP requests now return 403 before database initialization.
- Require explicit `--apply` for orphan cleanup and schema version invalidation. Restrict command arguments and table selection. Added access, diagnostic and write checks on disposable data.

## 0.6.0-test — 2026-12-13

- Grouped the classic and Cineteca administration menus, XML form and catalogue update handler in `admin/`. Preserved the existing update URLs and authentication flow.
- Added HTTP checks for both menus, the classic login form and direct requests to internal modules.

## 0.5.0-test — 2026-12-13

- Moved classic statistics and nine chart scripts into `statistics/`. Update direct chart URLs to use this prefix. The classic menu and `ws.php` remain unchanged.
- Ignore missing and malformed production years when building the JPGraph year range to avoid PHP 8 arithmetic errors. Skip this chart if no valid years remain.

## 0.4.0-test — 2026-12-13

- Group the XML importer, optional image metadata hook and device upload validation under `import/`. Preserve public update URLs, configured XML paths, authentication and transaction boundaries.

- Move six shared PHP files into `includes/` and resolve their paths relative to the application files. Keep public URLs and local configuration locations unchanged. Update installer fixtures, kit checks and WAMP upgrade notes.

- Move the ten bundled translations from top-level `lang_xx.php` files to `languages/xx.php`. Update catalogue and classic locale loading, the command-line skin generator and installation checks. Preserve locale codes and language overrides.

- Add on-demand technical charts with local language flags, profile-based counts and clickable lists for media, video, audio, subtitles, regions and disc counts.

- Add People rankings for six credit categories with Top 10, 25, 50 and 100 options and role-specific filmographies.

- Add interactive Cinema statistics for production years, countries of origin, all genres and runtime bands, with clickable year and runtime records.

- Show the DVD Profiler CountAs total separately from catalogue cards, box sets and profiles. Add a format chart and profile percentages to catalogue statistics.

- Replace the long catalogue XML import output with confirmed profile counts, visible warnings and an expandable log. Distinguish failures before saving from incomplete post-processing.

## 0.3.0-test — 2026-12-13

Local preview. These changes are included in the test-0.4.0 GitHub prerelease.

- Add a local Italian and English web installer for empty databases, including requirement checks, non-destructive schema creation, hashed update passwords and an optional first XML import.
- Keep existing update passwords compatible with both catalogue and classic update flows.

- Import a local XML export through the catalogue update dialog with file selection, drag and drop, transfer progress, session CSRF protection and XML validation. Keep server-side imports available and leave the configured XML untouched.

- Show catalogue format badges on front gallery covers to distinguish editions with identical artwork.

- Add flags to the language picker and keep both cover galleries in sync with catalogue sorting and box-set grouping.

- Bring the classic menu categories into a responsive catalogue dialog with language selection, display preferences, galleries, viewing history, filtered random selection and administration forms.
- Scope catalogue requests to the selected visible DVD list and remove classic page links from details and statistics.

- Prefer original covers on catalogue cards and thumbnails in list view.
- Group visible box-set contents under their containers, including in search results.
- Render basic emphasis and line breaks safely in catalogue descriptions.
- Add an Administration menu to the modern catalogue using existing actions.

- Show zero watched titles and zero runtime without PHP warnings when no viewing events match the statistics query.

- Support a local SVG, PNG, JPEG or WebP logo in the modern catalogue, with automatic fallback to the built-in icon.

- Show the phpDVDProfiler name and configured collection title in the modern catalogue. Follow the active language across the catalogue, filters, film details and statistics in all ten supported languages.

- Add Italian to the classic language menu and user preferences, including localized dates, currency separators and import messages. The site default is unchanged.

- Build Docker and manual test kits with both installation guides, the changelog and SHA-256 checksums. Verify the extracted kits in GitHub Actions before uploading them as temporary artifacts.

## test-0.1.0 — 2026-12-13

First test build from [c39d33e](https://github.com/superciuk65/phpDVDProfiler/commit/c39d33e192ffaa55af96e9cbf5c3765ab6ea660a). Use a disposable database. The installation schema drops existing tables.

### XML imports and data integrity

- [#1](https://github.com/superciuk65/phpDVDProfiler/pull/1) Warn and continue when ProductionYear is invalid, including five-digit values. Keep the previous year on updates and leave it blank for new profiles. Added synthetic XML examples.
- [#3](https://github.com/superciuk65/phpDVDProfiler/pull/3) Require InnoDB for all 20 application tables. Check the schema before importing and wrap collection updates in a database transaction so failed imports can roll back. Added a migration for existing installations. File operations and post-commit hooks remain outside the transaction.
- [#4](https://github.com/superciuk65/phpDVDProfiler/pull/4) Adopt utf8mb4 across database connections, storage, XML imports, pages and feeds. Added a conversion script for existing databases.
- [#6](https://github.com/superciuk65/phpDVDProfiler/pull/6) Reject duplicate profile IDs, unexpected collection elements and profile count mismatches before removing missing titles. Apply validation to the Unicode reader. Preserve standalone DVD imports and skip missing-title removal when resuming from a legacy offset.
- [#11](https://github.com/superciuk65/phpDVDProfiler/pull/11) Index boxparent lookups for box sets. Added scripts to create and remove the index on existing installations.
- [#12](https://github.com/superciuk65/phpDVDProfiler/pull/12) Check for leftover records and incoming box-set links in one query before cleaning up a new profile ID. Skip redundant deletes when no references exist. Preserve cleanup for existing profiles and orphaned data.

### Catalogue and statistics

- [#2](https://github.com/superciuk65/phpDVDProfiler/pull/2) Handle incomplete statistics and zero denominators on modern PHP, including missing country, genre and aspect ratio data.
- [#5](https://github.com/superciuk65/phpDVDProfiler/pull/5) Add Cineteca, an optional Italian catalogue with local filtering, sorting, saved preferences, on-demand film details and box-set navigation. Keep the classic interface available for administration.
- [#6](https://github.com/superciuk65/phpDVDProfiler/pull/6) Honor hideowned across the catalogue, direct detail requests and related profiles.
- [#7](https://github.com/superciuk65/phpDVDProfiler/pull/7) Browse visible cast and crew filmographies from film details. Group roles by title, preserve catalogue filters and improve missing-cover icons.
- [#8](https://github.com/superciuk65/phpDVDProfiler/pull/8) Combine cast, director, secondary genre, audio and subtitle filters with year and format. Match partial credited names using the database collation and treat search terms literally.
- [#9](https://github.com/superciuk65/phpDVDProfiler/pull/9) Add interactive charts, runtime totals and averages, and cast and director rankings across visible profiles. Count each person once per profile and distinguish people with identical names by ID. Exclude missing or zero runtimes and box sets with visible children from runtime metrics.

### Tests and distribution

- #6 and #7 added disposable Docker regression tests and GitHub Actions coverage for initial and incremental imports, malformed input, rollback, catalogue visibility and legacy table conversion. Fixed the test runner's handling of negative IDs.
- [#10](https://github.com/superciuk65/phpDVDProfiler/pull/10) Run PHP lint and XML import checks on the test branch and incoming pull requests.
- #11 and #12 added regression checks for index migration and reversal, orphaned credits and tags, stale parent links and rollback on retry.
- Published Docker and manual test kits with Italian setup instructions, synthetic XML files and SHA-256 checksums. The Docker kit uses a temporary database and binds the web server to localhost.

### Upgrade notes and limitations

Use schema.sql only for a fresh database. For existing collections, work on a verified backup clone and follow [the migration guide](https://github.com/superciuk65/phpDVDProfiler/blob/c39d33e/migrations/README.md). Schema changes commit independently of the import transaction.

The demo import and HTTP navigation were checked with PHP 8.2 and MariaDB 10.11. A clean Docker kit startup remains unverified because the build host ran out of disk space. Physical iPad testing is pending.
