# Classic interface replacement checklist

See the [classic settings index](legacy-settings.md) for individual options and historical lookup instructions.

## Source review after 1.3.4

Compared the working catalogue including Performance Test 1 with `legacy-final` (667c822). These findings cover selected browsing controls. They are proposals, not new settings.

| Control | Classic source | Current behaviour | Suggested acceptance test |
| --- | --- | --- | --- |
| Alphabet navigation | `includes/classic.php`, `$lettermeaning` | `cineteca/app.js` supports a title prefix with `^` and progressive loading. Version 1.4.0 adds an optional alphabet bar using the DVD Profiler sort initial. | Test accented letters, digits and articles. Preserve filters, box sets and the existing title order. |
| Collection number ranges | `includes/classic.php`, `$colnorange` | Number sorting is available. Period headings currently group purchase and release dates. | Check both directions across a page boundary and include profiles without a number. |
| Initial shelf | `includes/classic.php`, `$DefaultCollection` | `index.php` starts on Owned when available, otherwise All. | Explicit links take priority. A hidden or unknown default must never widen access. |
| Review sorting | `includes/classic.php`, `DeriveSort($reviewsort, $order)` | `index.php` offers the film score when permitted. Classic multi-score ordering is absent. | Check ties, unrated titles and private scores before exposing extra sort keys. |
| Random choice | `Chooser.php` | `choose()` in `cineteca/menu.js` uses text and catalogue filters. Classic tri-state disc and box criteria are absent. | If requested, test include, exclude and ignore separately for containers and child profiles. |

Loans remain out of scope. Use the historical tag for reference only.

## 1.0.0-rc.8

Cineteca is the only catalogue. Existing classic film links resolve through the same visibility checks as other bookmarks. The former pages and their dedicated assets are absent from clean installations. See [legacy-final](https://github.com/superciuk65/phpDVDProfiler/tree/legacy-final) for the RC7 implementation. The review below records historical behaviour and outstanding differences, not current installation instructions.

## Historical review through RC7

Baseline: `test` at `f146c42f0963` (RC2 plus package naming updates).

Cover requests via index.php now use includes/cover-request.php for image and GimmeAFrontThumb. Keep this module when removing classic pages. The modern catalogue continues to use includes/covers.php.

**After RC5.** The site root and `index.php` serve Cineteca directly.
`cineteca.php` is a compatibility entry for saved URLs. The temporary
`includes/classic.php` handler supports legacy pages.
`import/status.php` handles UpdateStatus, HealthCheck and info via index.php.
The CLI and legacy update form use `index.php` → `import/entry.php` → `import/run.php`. Direct HTTP access to the handler returns 404. Keep it until the
remaining classic routes have been migrated. Earlier file and line references
below refer to the layout before this move.

Use `index.php?classic=1` for one classic visit, or set `$classic_homepage = true;`
in localsiteconfig.php to restore the classic homepage. Explicit catalogue URLs
such as `index.php?shelf=owned` still work with this setting.

## RC6 readiness review at 096abf9

Keep the classic handler until these dependencies have replacements.

- Collections (C2). Custom types and TABS groups are listed dynamically for visible profiles. The homepage falls back to All when Owned is hidden. Explicit hidden shelf requests remain inaccessible.
- Random selection (C12). Compare Chooser.php with choose() in cineteca/menu.js. The latter uses catalogue text and select filters. Box relationships, video options, extras and viewer-specific inclusion and exclusion require separate coverage. Respect viewing privacy.
- Compatibility (A4). Standalone film links now open All. Embedded requests, explicit classic links and remaining special actions still depend on includes/classic.php.
- Preferences (C9, S6, S7). List metadata and secondary ordering are configurable. Classic score combinations and skin settings remain separate. Lending remains retired.

Regression run at 096abf9 covered 39 checks each on PHP 8.2 and 8.4 with MariaDB. Chromium fixture checks covered company navigation, profile links, statistics and sorting at 390, 768 and 1280 CSS pixels. Windows WAMP and physical iPad Safari remain unverified for this revision.

## How to read this inventory

Each row describes one observable capability. **Verified** means the specific
check described below passed. **Partial** means the scope differs or the
integration still depends on classic code. **Missing** means no equivalent was
found in the modern UI. **Review** flags an optional legacy behavior for an
explicit keep or retire decision. **Code only** marks an implementation that
still needs a behavioral test. No row authorizes removal.

Use the same visible shelf, configuration and synthetic XML on both sides.
Match profile IDs and field values before comparing totals. Record a test and
the revision when changing a status. Line numbers refer to the baseline.

## Routing and administration

| ID | Capability | Status | Evidence and next check |
|---|---|---|---|
| A1 | Server XML and browser file imports | Verified | `catalogue-update.php` → `admin/catalogue-update.php` → `import/run.php` → `import/incupdate.php`. The modern endpoint authenticates and validates CSRF before running the shared importer. Server import and device rollback tests run without includes/classic.php. The same isolation check covers CLI import and web login enforcement. |
| A2 | Upload validation and rollback | Verified | The HTTP and importer tests cover multipart upload, invalid input, unchanged server XML, a five-digit year and rollback on a truncated file. Repeat after A1. |
| A3 | Optional upload plug-in | Partial | Cineteca uses `catalogue-update.php` with the upload header. Synthetic form and multipart tests pass without index.php. Check an actual third-party plug-in before retiring the classic route. |
| A4 | Permanent film links and RSS | Partial | RSS now uses Cineteca shelf and profile links. Both classic link formats remain optional. Chromium verified both bookmark formats and Back with a synthetic film. |
| A5 | Installer handoff | Code only | `installer/form.php:70–71` links to Cineteca and `#import`. Verify first launch, cancelled import and retry under a subdirectory. |
| A6 | Optional menu dependencies | Verified | Cineteca uses handlewatched and direct private access for history, and catalogueGallery, getimages and BackGallery for galleries. Tests exercise menus, viewing data and cover paths without either classic file. Keep both files for classic users until retirement. |
| A7 | Maintenance tools | Review | `tests/import/run.sh` checks HTTP denial and explicit CLI write confirmation. Keep these operational tools separate from public browsing. The proposed admin privacy panel in `TODO` is a new feature. |

## Catalogue and search

Classic references: `index.php:471–634`, search controls around line 919,
search dispatch around line 1296 and menu around line 1656. Modern references:
`cineteca.php` shelf conditions, credits and catalogue endpoints,
`cineteca/app.js` searchCredits and render, and `cineteca/menu.php`.

| ID | Capability | Status | Evidence and next check |
|---|---|---|---|
| C1 | Owned, wishlist, all and hidden shelves | Verified | Tests move one profile to wishlist, compare credit matches by shelf, hide wishlist and reject invalid and hidden selections. |
| C2 | Ordered and custom collections | Verified | Owned, ordered, wishlist and all are supported. See the RC6 review above for confirmed differences. |
| C3 | Title, original title and edition description | Code only | Dedicated Titles supports a leading caret. General search also matches the primary director. Compare accents, punctuation and literal wildcard characters with classic SQL matching. |
| C4 | Actor, character, director and crew | Verified | Tests exercise actor aliases, repeated roles, a character name, actor plus crew, combined director search and literal percent and underscore. |
| C5 | Genre, audio and subtitles | Verified | Synthetic catalogue JSON contains both genres, the audio language and subtitle language. Check translated dropdowns and combined UI selection separately. |
| C6 | Locality, origin, classification, media type | Partial | The catalogue builds edition, multiple countries and classification. Exact format and component media are separate selectors. Compare combo discs, custom formats and identical ratings in different systems. Modern media splitting can include more combo editions than the classic switch. |
| C7 | Purchase place, tags and locks | Verified | Tests check presence and omission in JSON, local and remote controls, and a synthetic supplier. Restricted purchase place is disabled. Verify tag display separately from tag search. |
| C8 | Clear text and retain focus | Verified | Chromium cleared a nonempty query and returned focus to the input. Verify combined filter persistence after routing changes. |
| C9 | Sort order and columns | Partial | Cineteca sorts titles, years, runtime, collection numbers, release and private purchase dates, classification, film score, genre, director and wishlist priority. List fields are selectable and a secondary sort breaks ties. Classic multi-score ordering remains separate. |
| C10 | Navigation and state | Partial | Classic alphabet links, separators, pages and last selection differ from the modern grid/list and batches of 48. Shelf links reload the page. Test returning from details, long lists, reload and browser history. |
| C11 | Box sets and totals | Partial | `render` promotes matching children to visible parents. `summary` separates CountAs, cards, sets and profiles. Test nested sets, shared children, standalone sets weighted 2 or 3, zero-weight parents, hidden children and duplicate runtime. |
| C12 | Random chooser | Partial | Title and edition now share the catalogue predicate. `Chooser.php` also offers box relationships, video flags, extras and viewing criteria. Decide which include/exclude controls to port. |

## Film details, artwork and lending

| ID | Capability | Status | Evidence and next check |
|---|---|---|---|
| F1 | Film and edition metadata | Partial | app.js sections and openFilm show original title, edition description, genres, origins, locality, release date, classification, regions, UPC/EAN and collection number. Tests verify the release year, regions A/B and UPC. Check rendering with long or missing fields. |
| F2 | Overview, reviews, discs and extras | Code only | The modal renders formatted overview, review categories, video, audio, subtitles, extras and disc sides. Test supported emphasis, unsafe markup, zero reviews, multiple sides and missing tracks. |
| F3 | Studios and distributors | Verified | cineteca.php returns ordered studios and distributors separately. app.js renders both. The synthetic detail test checks two studios and one distributor. Chromium checks cover opening each role, returning to the current film and selecting another film. |
| F3a | External film links | Verified | Imported HTTP(S) links and IMDb/Wikipedia fallbacks. Tests reject local files, scripts and URL credentials. Browser tests check IMDb note tags and fallback links. |
| F4 | Notes, Easter eggs and per-film tags | Partial | Tags and Easter eggs are available. Private plain-text notes are available. Compare classic blocks near lines 2677, 3169 and 3403. Respect separate display policies. Search permission alone must never expose private notes. |
| F5 | Financial and storage details | Verified | Private purchase date, paid and list prices use the existing privacy controls. Tests cover private versus public detail responses, notes, location and slot. Gift attribution remains private. |
| F6 | Cast and crew identity | Verified | Filmography tests distinguish equal numeric IDs across cast and crew, homonyms, repeated roles and hidden titles. |
| F7 | People and related films | Partial | Parent and child buttons, credited names, voice and uncredited labels and custom roles exist. Synthetic portrait tests cover separate cast and crew paths. Check dividers, alias presentation and focus after returning. |
| F8 | Cover lookup | Verified | Regression tests cover mixed case, missing, legacy, remote and separate rear paths. This checks resolution, not external image availability. |
| F9 | Galleries and zoom | Partial | `gallery.php:144–158` offers expansion and detail links. Modern gallery uses filtered outer cards and zoom, with badges on fronts. Test opening a child from a gallery, rear-only art and return to the same position. |
| F10 | Loan management | Retired | Owner decision. Request, reminder, classic shelf and loan RSS endpoints return 410. No loan shelf in Cineteca. Preserve imported data. |

### RC4 Gallery v1 audit evidence

Targeted runs used PHP 8.2 and 8.4 with isolated MariaDB databases and three
synthetic profiles from tests/import/invalid.xml. The HTTP comparison found
Studio Alpha, Studio Beta and Distributor in classic statistics and the modern
film JSON. The technical response included PAL, 1.85, DTS, 5.1 Surround,
two discs and regions A/B. The real browser layout and WAMP were not tested.

For a reproducible runtime comparison, give the two children 90 and 120 minutes
and Count As 1 each. Give their parent 210 minutes and Count As 0. With the
default empty runtimespecialcondition, classic Statistics rendered 7:00.
Running the summary expressions from cineteca/app.js under Node on the catalogue
JSON returned 210 minutes and two counted titles. Keep the modern exclusion of
parents with visible children. Count As controls title totals independently.
Check hidden children and sets without child profiles before retiring classic
statistics.

## Statistics, preferences and links

| ID | Capability | Status | Evidence and next check |
|---|---|---|---|
| S1 | Collection statistics | Partial | Summary uses the selected shelf, Count As, cards, sets and profiles. Cinema includes years, durations, origins and genres. Technical includes formats, languages, subtitles, codecs, channels, regions, video, aspect, colour and discs. Compare track counts versus profile counts and THX totals. |
| S2 | Additional reports | Partial | Studio and distributor rankings, TV and voice exclusions and runtime top tens are available. Purchases includes per-currency totals. Classic purchase-period graphs remain separate. |
| S3 | Viewing history | Partial | Viewer, year, month, date and title order, most watched, best and worst ratings. Chromium tests use synthetic events. Verify with a real WAMP deployment before retiring the classic page. |
| S4 | Language selection | Partial | Ten locales pass catalogue header and label checks. Compare switching, cookie persistence, disabled locale selection and fallback strings in both menus. |
| S5 | Cover size in Preferences | Verified | Chromium changed the Italian Copertine setting to large and retained it after reload at all three widths. |
| S6 | Other preferences | Partial | Compare `userpref.php:132–152` with `cineteca/menu.js:30–59`. Modern preferences provide view, size, sort and theme. Review actor ordering, configurable columns, title description, sticky sets and image popups. |
| S7 | Skins, frames and mobile view | Review | Decide whether to retain skin-specific content or settings from `processskin.php`, frame widths and `smallshow.php`. Verify responsive equivalents and legacy links before removal. |
| S8 | External menu links | Code only | Cineteca links to Invelos Software and the phpDVDProfiler repository. The classic menu retains release dates. No external availability check was made. |

## Film detail follow-up (working tree)

The table above records the RC2 baseline. F1 now includes original title, description, origins, release date, regions and UPC/EAN. F3 now includes studios and media companies. External film links remain open. The detail endpoint loads the extra fields after checking shelf visibility. A synthetic regression checks studio order, date, regions and leading zeroes. A Chromium fixture checked the four disclosure controls and returning from a filmography at 390, 768 and 1280 CSS pixels. F10 remains a separate privacy decision.

## Reproduction and release gates

1. Enable `$AllowChooser` on an isolated test catalogue containing at least one visible film. Leave general search blank. Enter an unmatched value in **Titles**, verify zero cards and open the random chooser. Verify no selection is returned. Repeat with Edition and a single matching child.
2. Before retiring the classic entry point, cover A1–A6 with route tests. Preserve request methods, authorization, subdirectory paths and RSS compatibility. Keep an explicit fallback route and rehearse rollback without changing the database.
3. Before retiring classic pages, resolve missing and partial rows or document an explicit owner decision. Compare identical fixtures on both interfaces, then test Windows WAMP and Safari on iPad, keyboard navigation, long catalogues and direct links. Keep CLI tools and feeds independently testable.

## Evidence for this baseline

- Ran the [import regression suite](../tests/import/run.sh) with synthetic data on Linux, PHP 8.4 and MariaDB in disposable test storage. All 23 checks passed. The local harness used existing containers and a working-tree snapshot. See the [test instructions](../tests/import/README.md).
- Ran a separate Chromium smoke check at 390, 768 and 1280 CSS pixels with PHP-rendered Italian HTML, local scripts and synthetic JSON supplied by the test harness. Checked horizontal overflow, search clearing and focus, cover-size persistence and the chooser mismatch. This was a browser fixture test, not a live device session.
- The remaining comparisons are source inspections. No real collection, production server or email delivery was involved. See [catalogue notes](cineteca.md) and [statistics notes](statistics.md).

## Legacy note requests

The legacy notes iframe uses index.php?action=notes&mediaid=ID. Keep includes/notes-request.php with index.php. Direct access to the module returns 404. Notes require direct private access and permission to display personal notes. Hidden and missing profiles both return 404 for authorized callers. The lookup covers standard collections, custom lists and permitted TABS groups. HTML notes run in a sandbox without scripts or external images. Cineteca continues to render plain text.

To verify, use a synthetic film in a standalone custom collection. Move it to an owned TABS group with $removetabbed enabled, then disable both tag search and display. Check that the previously visible note disappears. Repeat with the classic handler absent.
