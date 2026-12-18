# Classic settings and migration guide

Use this index to find a feature by purpose, then search for its exact PHP name.
It covers the named options in `siteconfig.php` (including commented examples)
and `includes/globalinits.php`, plus selected routing, image and RSS options.
It does not enumerate every script-local variable, array key or browser preference.

This is a source review of the RC7 working tree. For feature tests see the
[replacement checklist](interface-parity.md). **Active** means a current code path
uses the setting. **Partial** means the feature exists but the classic controls
may differ. **Backend** identifies server or import behaviour independent of
the screen. **Review** means compatibility is unresolved, including options
that may only be historical comments. **Retired** records a deliberate omission.

## Where to look first

- **Missing menu item** — Random choice is disabled by default. The local override
  `$AllowChooser = true;` exposes it in `cineteca/menu.php`. Custom shelves instead
  come from imported data. Check `catalogueShelves()` in `index.php`.
- **Missing supplier or tags** — Check [Administration → Privacy](cineteca.md#privacy-settings)
  before editing files. The saved `CataloguePrivacyV1` database row overrides
  file defaults for supplier visibility, tag search and tag display. For these
  three options, 0 means public, 1 direct private access and 2 hidden.
  Purchase price, notes, location and slot have separate private or hidden choices.
  In `global.php`, direct private access requires a private request with a remote
  address and no Client-IP, X-Forwarded-For, Forwarded or X-Real-IP headers. Admin login alone
  does not grant it. Test public responses as well as visible controls.
- **Unexpected default** — `global.php` loads fallback values, then `siteconfig.php`,
  then the readable local override (normally `localsiteconfig.php`). Later code
  can change the result. Compare `userpref.php` and classic cookies with
  `cineteca/app.js` and browser storage under `cineteca.`. Use a fresh browser
  profile to test defaults without deleting personal preferences.

## Recover a feature after retirement

The RC6 commit below contains both interfaces. These read-only examples also
work after the classic files disappear from the current branch, provided the
commit is available locally.

```sh
git grep -n -F '$stickyboxsets' fafdd5f33dc094dc5669ab8e94a78300077cded7 -- '*.php'
git show fafdd5f33dc094dc5669ab8e94a78300077cded7:userpref.php
git show fafdd5f33dc094dc5669ab8e94a78300077cded7:includes/classic.php
```

The final dual-interface revision is [legacy-final](https://github.com/superciuk65/phpDVDProfiler/tree/legacy-final) (RC7, `667c822`). Substitute that tag for the RC6 hash above to inspect RC7. The tables below describe that historical interface. In RC8, `$classic_homepage` and `$rss_classic_links` are ignored, and frames, skins and JPGraph pages are retired.

Trace the default, preference and consuming
query or renderer. Reproduce the behaviour with synthetic profiles, port only
the useful behaviour and add a regression test. Update the row and checklist.
Git preserves tracked code only. Keep local overrides and database backups
private and separate from the repository.

## Browsing and preferences

| Settings | Status | Behaviour or migration check |
|---|---|---|
| `$sitetitle`, `$sitetitle_translation`, `$sitelogo` | Active | Site title, per-language titles and logo. See global.php and index.php. |
| `$locale`, `$allowlocale`, `$language_override` | Partial | Language and menu availability. Check overrides and classic preference cookies separately. |
| `$rss_classic_links` | Active | RSS defaults to modern links. Classic destinations require the old routes. See rss.php. |
| `$classic_homepage` | Active | Temporary classic landing page. Explicit shelf links still open Cineteca. |
| `$hideowned`, `$hideordered`, `$hidewishlist`, `$removetabbed` | Active | Hide standard shelves and omit tabbed custom groups. Custom names come from imported data. |
| `$CollectionsNotInOwned` | Backend | Exclude named collections from Owned when XML lacks IsPartOfOwnedCollection. Check membership after reimport. |
| `$DefaultCollection` | Partial | Classic initial collection. Cineteca starts on Owned when available, otherwise All. |
| `$AllowChooser` | Partial | Random choice is off by default. Enable in local configuration. Compare advanced criteria with Chooser.php. |
| `$lettermeaning`, `$colnorange`, `$TitlesPerPage`, `$allowtitlesperpage`, `$amt_on_either_side` | Review | Alphabet jumps, collection number groups, pagination and navigation range. Modern results load in batches. |
| `$firstcol`, `$secondcol`, `$thirdcol`, `$allowsecondcol`, `$allowthirdcol` | Partial | List columns and permissions. Modern list fields are chosen in the browser. Check administrator restrictions separately. |
| `$defaultsorttype`, `$allowdefaultsorttype`, `$SecondarySortFollowPrimary` | Partial | Initial order and tie direction. Modern secondary sort does not establish compatibility with classic defaults. |
| `$titleorig`, `$titledesc`, `$allowtitledesc` | Review | Original title and edition text preferences. Test titles with both values. |
| `$stickyboxsets`, `$allowstickyboxsets`, `$expandboxsets` | Partial | Modern sets open from the parent card. Check sticky grouping and initial expansion separately. |
| `$actorsort`, `$allowactorsort`, `$colornames`, `$colorfirst`, `$colormiddle`, `$colorlast`, `$ActorWindowSettings` | Review | Actor order, name colours and person window behaviour. |
| `$Highlight`, `$Highlight_Last_N_Days`, `$Highlight_Last_X_PurchaseDates` | Review | Recent additions and purchase-date highlighting. Exclude loan styles from any port. |
| `$AllowFlagging`, `$genrefmt`, `$ExposeRatingDetails` | Review | Picker flags, genre formatting and rating details. |

## Privacy, history and access

| Settings | Status | Behaviour or migration check |
|---|---|---|
| `$local_lan` | Active | Local network rules feed private checks. See the stricter direct access test below. |
| `$handleadult`, `$searchlocks`, `$displaySRP` | Active | Adult visibility, lock search and suggested retail price. Check each separately from purchase price. |
| `$displayplace`, `$searchtags`, `$displaytags` | Active | Purchase supplier, tag search and tag display. Saved privacy choices can supersede file settings. |
| `$PrivateNotes`, `$AlwaysRemoveFromNotes` | Partial | Modern notes use saved privacy controls and strip configured strings. Do not rely on the old notes switch alone. |
| `$DisplayNotesAsHTML`, `$AllowHTMLInOverview` | Review | HTML in notes and overview. Preserve safe formatting without allowing arbitrary markup. |
| `$handlewatched` | Active | Viewing history availability. Test both empty and populated histories. |
| `$wssortorder`, `$maxthumbs`, `$lastlist`, `$mostlist`, `$bestlist`, `$worstlist` | Review | History ordering, thumbnail limit and latest, most watched, best and worst lists. Compare ws.php. |
| `$HideNames`, `$RefuseBots` | Review | Name masking and bot restrictions. Check actual responses before relying on them. |
| `$displayloaned`, `$hideloaned`, `$borrowers`, `$AddWatchedEventWhenReturned` | Retired | Loan display, borrowers and automatic events on return. Lending was explicitly dropped. |

## Artwork and film details

| Settings | Status | Behaviour or migration check |
|---|---|---|
| `$getimages`, `$catalogueGallery`, `$BackGallery` | Active | Gallery access requires image support. Back gallery has a separate switch. |
| `$AddHDLogos`, `$MediaTypes` | Active | HD artwork uses existing non-DVD banner files. DVD stays unmarked. |
| `$AddBannerOnThumbnails` | Backend | At import, 0 follows XML per side, 1 forces both on, 2 forces both off. Test with a changed synthetic profile. |
| `$AddFormatIcons` | Review | Classic format icons are separate from HD banners. |
| `$img_physpath`, `$img_webpath`, `$img_webpathf`, `$img_webpathb`, `$imagecachedir`, `$try_prev3_images`, `$ImageUserURL`, `$NoBackImageNotFound` | Partial | Local cover lookup and older naming conventions. Check alternative URLs, cache and missing backs separately. |
| `$thumbnails`, `$createthumbs`, `$thumbqual`, `$thumbwidth`, `$maxthumbwidth` | Partial | Thumbnail lookup and generation. Compare grid, list and enlarged artwork before changing dimensions. |
| `$rows`, `$cols`, `$imagewidth`, `$constantratio`, `$gallery_bgpic`, `$popupimages`, `$allowpopupimages` | Review | Classic gallery dimensions, aspect ratio, background and popup preferences. Modern layout is responsive. |
| `$headcast`, `$headcrew`, `$castsubs`, `$crewsubs` | Active | Cast and crew photo directories and substitutions used for person details. |
| `$maxheadshotwidth`, `$maxheadshotwidthccw`, `$ApplyDividerContinuations`, `$IMDBNumFromSlot` | Review | Portrait sizing, credit dividers and external IDs derived from slots. |
| `$reviewgraph`, `$displayreviewsEQ0` | Active | Review categories and zero scores. Film sorting requires F in the category string. |
| `$reviewsort`, `$SeparateReviews` | Partial | Check multi-category ordering and separate scores against modern film sorting. |
| `$expandcast`, `$expandcrew`, `$expanddividers`, `$expandepg`, `$expandnotes`, `$expandoverview` | Review | Initially expanded sections and dividers. |
| `$EPGTagname`, `$img_epgpath`, `$img_episode`, `$epg_RemoveLocale`, `$episode_replacements`, `$pcre_episode_replacements` | Review | Episode guide lookup, paths, locale and replacement rules. |
| `$UseIframeForEPGs`, `$UseIframeForNotes`, `$IframeHeight` | Review | Embedded guides and notes. Assess safe rendering before restoring any inline frames. |

## Statistics

| Settings | Status | Behaviour or migration check |
|---|---|---|
| `$usejpgraph`, `$jpgraphlocation`, `$GDFontPathOverride`, `$jpgrace` | Review | Classic graph library, fonts and plot margins. Compare information shown before considering library support. |
| `$localemin`, `$placesmin`, `$genremax`, `$TopX` | Review | Country and supplier grouping, genres and ranking limits. |
| `$MaxX`, `$IgnoreCount0Profiles` | Backend | Stored statistics limits and zero CountAs exclusion. Do not infer the catalogue total from a ranking. |
| `$displaymonth`, `$displaycurrency`, `$currencypriority`, `$onlycurrencypriority` | Review | Monthly and currency graph visibility and conversion priorities. Check public and private results. |
| `$monthspecialcondition`, `$monthspecialprecondition`, `$currencyspecialcondition`, `$placespecialcondition` | Review | Monthly purchases, currency and supplier SQL customizations. Keep raw SQL outside browser settings. |
| `$runtimespecialcondition`, `$shortestspecialcondition`, `$productionyearspecialcondition`, `$srpspecialcondition` | Review | Runtime, production year and retail price SQL restrictions. |
| `$audiospecialcondition`, `$genrespecialcondition`, `$localespecialcondition`, `$originspecialcondition`, `$regionspecialcondition` | Review | Audio, genre, distribution, origin and region SQL restrictions. |

## Administration and maintenance

| Settings | Status | Behaviour or migration check |
|---|---|---|
| `$localsiteconfig`, `$dbtype`, `$dbhost`, `$dbuser`, `$dbpasswd`, `$dbname`, `$dbport`, `$table_prefix` | Backend | Local configuration path and database connection. Preserve names only, never actual credentials. |
| `$update_login`, `$update_pass`, `$force_formlogin`, `$allowupdate` | Partial | Administrator credentials, login mode and update menu. Hiding a menu entry does not secure an endpoint. |
| `$xmldir`, `$xmlfile`, `$watched`, `$FixBadXML`, `$WorkAroundLibxmlBug` | Backend | Server XML path, watched event label and XML workaround options. Compare server and browser imports. |
| `$force_cleanup`, `$showbadboxsetnames`, `$CullDupsFromWatched`, `$LeaveMissing`, `$RemoveChecked` | Backend | Cleanup, box set reporting, duplicate events and missing profile handling. Test only with disposable data. |
| `$db_fast_update`, `$usetemptable`, `$TryToFiddleIndices`, `$TryToChangeMemoryAndTimeLimits`, `$all_in_one_go`, `$CustomPostUpdate` | Review | Update performance, temporary tables, indexes, resource limits and post-update hook. Verify each import route. |
| `$SubmitOldStyle`, `$displayfreq`, `$UpdateStatusFrequency`, `$UpdateMillisecondPauseBetweenPosts`, `$UpdateMillisecondSettlingTime` | Review | Legacy update submission, progress output, polling and timing. Compare SmartUpdater.js.php with the modern uploader. |
| `$forceimageupdate`, `$DontBreakOnBadPNGGDRoutines` | Review | Image refresh and PNG compatibility. |
| `$forumuser`, `$collectionurl`, `$MY_EMAIL_ADDRESS` | Review | External profile identity, public collection URL and mail address. Never copy real values into documentation. |
| `$debugon`, `$debugSQL`, `$debugskin`, `$debugimageuploads`, `$UpdateDebug`, `$DebugFilename`, `$ProfileStatistics`, `$ShowSQLInPicker`, `$ReportOnMemory`, `$pscommand` | Review | Diagnostics and profiling. Avoid exposing logs, SQL or local paths. |

## Classic presentation

| Settings | Status | Behaviour or migration check |
|---|---|---|
| `$InitialRightFrame`, `$StatisticsOnFrameInit`, `$ULHSTitle`, `$widthgt800`, `$widthle800`, `$allowwidths` | Review | Startup frames, header and width controls. Recover useful landing choices independently of frames. |
| `$skinloc`, `$skinfile`, `$allowskins`, `$ClassColor`, `$AllowProfileLabelsToWrap`, `$plwrapb`, `$plwrapf`, `$endbody` | Review | Skins, palette, label wrapping and body customization. Avoid importing executable templates. |
| `$mobileshow`, `$playsounds` | Review | Mobile page and sounds. |
