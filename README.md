# phpDVDProfiler

phpDVDProfiler gives the original project a new, responsive web interface for browsing DVD, Blu-ray and 4K collections managed with Invelos DVD Profiler. The modernization targets current PHP releases and aims to preserve the original features and configuration wherever practical. Loan management and classic skins have been retired. See the [feature checklist](docs/interface-parity.md) and [settings inventory](docs/legacy-settings.md) for exceptions and remaining work.

The installer requires PHP 8.2 or newer. The test suite runs on PHP 8.2, with additional checks on PHP 8.4. Verify newer PHP versions on a separate installation before upgrading.

## Getting Started

**1.4.3** uses a single catalogue at `index.php`. The [legacy-final snapshot](https://github.com/superciuk65/phpDVDProfiler/tree/legacy-final) preserves the last dual-interface version, RC7. See the [settings inventory](docs/legacy-settings.md) for historical options.

[Installation in English](docs/installation-en.md) · [Installazione in italiano](docs/installation-it.md) · [Changelog](CHANGELOG.md) · [Published releases](https://github.com/superciuk65/phpDVDProfiler/releases)

**New in 1.4.3** — The catalogue uses a smaller download and prepares statistics on first use. Film dialogs keep their height while loading and transitions respect reduced motion. [Update from 1.4.2](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-1.4.2-to-1.4.3.zip) without reimporting your collection.

**Introduced in 1.4.2** — Browse redesigned menus and statistics, grouped preferences and privacy controls, and a compact XML import report.

**Introduced in 1.4.1** — Choose one of four accent colours in Preferences. Administrators can open Diagnostics and Photo Manager from Privacy.

**Introduced in 1.4.0** — Install the catalogue on your Home Screen, return to a filmography without losing your place and load more results faster. Preferences now include an optional alphabet bar and an option to resume browsing. See the [catalogue guide](docs/cineteca.md).

**Introduced in 1.3.4** — Find multiple editions in the catalogue and switch between them in film details. Photo Manager controls are grouped by task.

**Introduced in 1.3.3** — Scan new or changed profiles, match TV seasons automatically and prioritize missing portraits for cast and crew with five or more appearances. Name searches now summarize why portraits were left unsaved.

**Introduced in 1.3.2** — Link movies, series and seasons by TMDB ID or URL. Review portrait suggestions and save an ID even when no photo is available. See the [photo manager guide](docs/tmdb.md).

**Introduced in 1.3.1** — Browse missing portraits by number of appearances, resume interrupted scans and exclude box sets with owned children.

**Introduced in 1.3.0** — The optional [photo manager](docs/tmdb.md) checks portrait coverage, imports images from TMDB or your device, distinguishes namesakes and links unmatched movies by ID. Flip enlarged covers and see all formats in a combo edition. Existing collections need no reimport.

**Catalogue** — Browse a compact table, choose its columns and group titles by month. Administrators can customise the header, upload [format icons](gfx/formats/README.md) and make purchase dates public independently of prices. Dates stay private by default.

**Remote hosting** — Follow the [English instructions](docs/installation-en.md#remote-hosting) or [guida italiana](docs/installation-it.md#hosting-remoto). The [full ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-1.4.3.zip) supports local and remote installation. The remote wizard requires HTTPS and a temporary file created through the hosting panel. Existing sites should skip setup.

Use a clean application directory to upgrade from RC7. Extracting over an old tree leaves retired PHP pages accessible. Preserve private configuration and user artwork as described in the installation guide.

For older releases, see [the original installation guide](phpdvdprofiler-install.txt).

## Catalogue filters

Choose Owned or All next to the catalogue heading to switch lists. All includes only visible collections. Switching lists reloads the catalogue and clears temporary search criteria.

Use the × inside the search box to clear the text and keep the active filters. Open **Filters** to combine criteria. General search matches title, original title and primary director. Titles searches either title and accepts a leading `^` for prefix matches. Use Edition for descriptions such as Steelbook. Actor search includes character names. Credits searches all crew roles.

Format selects an exact edition such as Blu-ray + DVD. Media type finds editions containing a particular disc type. Edition locality, country of origin and classification are separate criteria. Cover size is available in Preferences. Purchase place, tags and locks follow the configured visibility settings. When purchase places are restricted, the filter is disabled and the server omits supplier names. With the default `$displayplace = 1`, use localhost on the server or a trusted network configured in `$local_lan`. A matching disc inside a box set brings up its container.

## AI-assisted development

The current modernization of phpDVDProfiler uses a collaborative approach often called *vibe coding*. The maintainer describes the desired behavior, tests changes locally and decides what to merge. AI tools help analyze the existing code, implement features, write and run tests, and update the documentation.

## Authors

* **FredLooks and contributors** - *Initial work* - [FredLooks](http://www.invelos.com/UserProfile.aspx?Alias=FredLooks)
* **Thomas Fintzel** - *Gallery code for the covers*
* **Julien Mudry** - *Compatibility with PHP 7.2*
* **Gavin-John Noonan** - *Suport of 4K UHD media types and numerous fixes* - [Gavin-John Noonan](https://github.com/gjnoonan)

## License

No idea what the original license was (couldn't find it in the code). At least the gallery code from Thomas Fintzel allows any modification / redistribution / etc. as long as the copyright is there. As for my own modifications and contributions, do whatever you like with them.

### Other editions in your collection

In the catalogue filters, select **Editions owned → 2+** to find possible matches. Open **Other editions in your collection** in a profile to compare formats and follow a link to another edition. Box sets stay grouped in the catalogue. Open the film inside the box to compare it with standalone releases.

Only visible, owned profiles in the current shelf are compared. The comparison checks the production year and a matching title or original title. Conflicting original titles or directors rule out a match. If only one profile has the Television genre, both must have the same displayed title and the same known director. Missing credits can make results uncertain. No profiles are merged or changed, and no external service is contacted.
