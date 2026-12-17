# Classic interface replacement checklist

Baseline: `test` at `f146c42f0963` (RC2 plus package naming updates).

**Decision: keep both entry points.** Cineteca covers everyday browsing. Replacing
`index.php` today would break the modern import path and existing film links.
Keep the classic entry available until the routes below have replacements and
the owner has decided which optional features to retain.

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
| A1 | Server XML and browser file imports | Partial | `cineteca/menu.js` sendUpdate → `catalogue-update.php` → `admin/catalogue-update.php:59` → `index.php:199–316` → `import/incupdate.php`. Extract the shared update handler before redirecting the root. Keep authentication, CSRF, complete and incremental modes and the report. |
| A2 | Upload validation and rollback | Verified | The HTTP and importer tests cover multipart upload, invalid input, unchanged server XML, a five-digit year and rollback on a truncated file. Repeat after A1. |
| A3 | Optional upload plug-in | Partial | `admin/classic-menu.php` and `admin/catalogue-menu.php` check for `upload.php`, absent from this checkout. `cineteca/menu.js:228–273` fetches the classic form and posts to `index.php`. Test with a supported plug-in before retiring this route. |
| A4 | Permanent film links and RSS | Partial | `rss.php:657–690` emits `index.php?action=show&mediaid=…` and `index.php?lastmedia=…`. Modern `?film=` is JSON. The browser uses `?shelf=owned&profile=…` for direct links to visible profiles, including child discs. RSS still uses legacy routes. Test both feed link forms and browser Back. |
| A5 | Installer handoff | Code only | `installer/form.php:70–71` links to Cineteca and `#import`. Verify first launch, cancelled import and retry under a subdirectory. |
| A6 | Optional menu dependencies | Partial | `cineteca.php:23–27` checks readability of `ws.php` and `gallery.php`. Removing those files can suppress modern functions. Replace file checks with explicit availability rules while preserving privacy and rear-gallery settings. |
| A7 | Maintenance tools | Review | `tests/import/run.sh` checks HTTP denial and explicit CLI write confirmation. Keep these operational tools separate from public browsing. The proposed admin privacy panel in `TODO` is a new feature. |

## Catalogue and search

Classic references: `index.php:471–634`, search controls around line 919,
search dispatch around line 1296 and menu around line 1656. Modern references:
`cineteca.php` shelf conditions, credits and catalogue endpoints,
`cineteca/app.js` searchCredits and render, and `cineteca/menu.php`.

| ID | Capability | Status | Evidence and next check |
|---|---|---|---|
| C1 | Owned, wishlist, all and hidden shelves | Verified | Tests move one profile to wishlist, compare credit matches by shelf, hide wishlist and reject invalid and hidden selections. |
| C2 | Ordered, loaned and custom collections | Partial | Ordered and loaned exist in the menu. The modern list map has five fixed keys. Test a custom collection and the auxiliary collection exclusion setting against the classic collection selector. Check the initial view when Owned is hidden. |
| C3 | Title, original title and edition description | Code only | Dedicated Titles supports a leading caret. General search also matches the primary director. Compare accents, punctuation and literal wildcard characters with classic SQL matching. |
| C4 | Actor, character, director and crew | Verified | Tests exercise actor aliases, repeated roles, a character name, actor plus crew, combined director search and literal percent and underscore. |
| C5 | Genre, audio and subtitles | Verified | Synthetic catalogue JSON contains both genres, the audio language and subtitle language. Check translated dropdowns and combined UI selection separately. |
| C6 | Locality, origin, classification, media type | Partial | The catalogue builds edition, multiple countries and classification. Exact format and component media are separate selectors. Compare combo discs, custom formats and identical ratings in different systems. Modern media splitting can include more combo editions than the classic switch. |
| C7 | Purchase place, tags and locks | Verified | Tests check presence and omission in JSON, local and remote controls, and a synthetic supplier. Restricted purchase place is disabled. Verify tag display separately from tag search. |
| C8 | Clear text and retain focus | Verified | Chromium cleared a nonempty query and returned focus to the input. Verify combined filter persistence after routing changes. |
| C9 | Sort order and columns | Partial | Cineteca sorts titles, years, runtime, collection numbers, release and private purchase dates, classification, film score, genre, director and wishlist priority. Classic multi-score ordering, loan details and configurable columns remain separate. |
| C10 | Navigation and state | Partial | Classic alphabet links, separators, pages and last selection differ from the modern grid/list and batches of 48. Shelf links reload the page. Test returning from details, long lists, reload and browser history. |
| C11 | Box sets and totals | Partial | `render` promotes matching children to visible parents. `summary` separates CountAs, cards, sets and profiles. Test nested sets, shared children, standalone sets weighted 2 or 3, zero-weight parents, hidden children and duplicate runtime. |
| C12 | Random chooser | Partial | Title and edition now share the catalogue predicate. `Chooser.php` also offers box relationships, video flags, extras and viewing criteria. Decide which include/exclude controls to port. |

## Film details, artwork and lending

| ID | Capability | Status | Evidence and next check |
|---|---|---|---|
| F1 | Film and edition metadata | Partial | Compare `index.php:3013–3084` with `cineteca.php:159–234` and `cineteca/app.js` sections/openFilm. The modal shows title, year, primary genre, duration, format, first origin, rating and number. Check original title, edition description, other origins, release date, regions and identifiers individually. |
| F2 | Overview, reviews, discs and extras | Code only | The modal renders formatted overview, review categories, video, audio, subtitles, extras and disc sides. Test supported emphasis, unsafe markup, zero reviews, multiple sides and missing tracks. |
| F3 | Studios, media companies and external film links | Missing | Classic studio/company blocks and MyLinks/IMDb handling in `index.php` have no equivalent in the detail payload. Verify URL safety before exposing links. |
| F4 | Notes, Easter eggs and per-film tags | Partial | Tags and Easter eggs are available. Private plain-text notes are available. Compare classic blocks near lines 2677, 3169 and 3403. Respect separate display policies. Search permission alone must never expose private notes. |
| F5 | Financial and storage details | Partial | Purchase place and private price are available. Classic detail includes guarded purchase and SRP data and location/slot handling. Location and slot are individually restricted in the privacy panel. Verify both HTML and JSON for remote visitors. |
| F6 | Cast and crew identity | Verified | Filmography tests distinguish equal numeric IDs across cast and crew, homonyms, repeated roles and hidden titles. |
| F7 | People and related films | Code only | `cineteca/app.js` filmography and sections link credits, parents and children. Check headshots, aliases, voice and uncredited flags, custom roles, dividers and return focus. |
| F8 | Cover lookup | Verified | Regression tests cover mixed case, missing, legacy, remote and separate rear paths. This checks resolution, not external image availability. |
| F9 | Galleries and zoom | Partial | `gallery.php:144–158` offers expansion and detail links. Modern gallery uses filtered outer cards and zoom, with badges on fronts. Test opening a child from a gallery, rear-only art and return to the same position. |
| F10 | Loan details and requests | Partial | A loaned shelf exists. Classic borrower, due date and optional `BorrowADVD.php` email request have no matching modal workflow. `handleloans.php` is separate. Decide whether to retain requests. Use a mail stub for tests. |

## Statistics, preferences and links

| ID | Capability | Status | Evidence and next check |
|---|---|---|---|
| S1 | Collection statistics | Partial | Compare `statistics/statistics.php` with summary, cinemaStats, peopleStats and technicalStats in `cineteca/app.js`. Compare durations, year, genres, origins, media, languages, technical breakdowns and ranking drill-downs using the same denominator. |
| S2 | Additional classic reports | Partial | Purchases covers spending, list prices and the most expensive profiles per currency. No equivalent found for studio and media-company rankings or the full set of TV/voice exclusions. Check permissions and multi-currency rules before implementing financial reports. |
| S3 | Viewing history | Partial | `cineteca/menu.js` watched offers viewer, year, total, unique titles, duration and dated rows. `ws.php` also offers months, recent/most/best/worst panels and sorting. Classic statistics tests do not establish modal parity. Check empty history and ignored viewers. |
| S4 | Language selection | Partial | Ten locales pass catalogue header and label checks. Compare switching, cookie persistence, disabled locale selection and fallback strings in both menus. |
| S5 | Cover size in Preferences | Verified | Chromium changed the Italian Copertine setting to large and retained it after reload at all three widths. |
| S6 | Other preferences | Partial | Compare `userpref.php:132–152` with `cineteca/menu.js:30–59`. Modern preferences provide view, size, sort and theme. Review actor ordering, configurable columns, title description, sticky sets and image popups. |
| S7 | Skins, frames and mobile view | Review | Decide whether to retain skin-specific content or settings from `processskin.php`, frame widths and `smallshow.php`. Verify responsive equivalents and legacy links before removal. |
| S8 | External menu links | Code only | Cineteca links to Invelos Software and the phpDVDProfiler repository. The classic menu retains release dates. No external availability check was made. |

## Film detail follow-up (working tree)

The table above records the RC2 baseline. F1 now includes original title, description, origins, release date, regions and UPC/EAN. F3 now includes studios and media companies. External film links remain open. The detail endpoint loads the extra fields after checking shelf visibility. A synthetic regression checks studio order, date, regions and leading zeroes. A Chromium fixture checked the four disclosure controls and returning from a filmography at 390, 768 and 1280 CSS pixels. F10 remains a separate privacy decision.

## Reproduction and release gates

1. Enable `$AllowChooser` on an isolated test catalogue containing at least one visible film. Leave general search blank. Enter an unmatched value in **Titles**, verify zero cards and open the random chooser. Verify no selection is returned. Repeat with Edition and a single matching child.
2. Before changing the default entry point, cover A1–A6 with route tests. Preserve request methods, authorization, subdirectory paths and RSS compatibility. Keep an explicit fallback route and rehearse rollback without changing the database.
3. Before retiring classic pages, resolve missing and partial rows or document an explicit owner decision. Compare identical fixtures on both interfaces, then test Windows WAMP and Safari on iPad, keyboard navigation, long catalogues and direct links. Keep CLI tools and feeds independently testable.

## Evidence for this baseline

- Ran the [import regression suite](../tests/import/run.sh) with synthetic data on Linux, PHP 8.4 and MariaDB in disposable test storage. All 23 checks passed. The local harness used existing containers and a working-tree snapshot. See the [test instructions](../tests/import/README.md).
- Ran a separate Chromium smoke check at 390, 768 and 1280 CSS pixels with PHP-rendered Italian HTML, local scripts and synthetic JSON supplied by the test harness. Checked horizontal overflow, search clearing and focus, cover-size persistence and the chooser mismatch. This was a browser fixture test, not a live device session.
- The remaining comparisons are source inspections. No real collection, production server or email delivery was involved. See [catalogue notes](cineteca.md) and [statistics notes](statistics.md).
