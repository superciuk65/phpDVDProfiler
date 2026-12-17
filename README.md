# phpDVDProfiler

The phpDVDProfiler project allows you to display on the web your DVD collection maintained with Invelos's DVDProfiler software.

## Getting Started

**1.0.0-rc.4** adds privacy controls, purchase statistics, direct film links, filters and sorting options.

**[Download 1.0.0-rc.4](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0-rc.4)** · [Installation in English](docs/installation-en.md) · [Installazione in italiano](docs/installation-it.md) · [Changelog](CHANGELOG.md)

For a fresh local test, use [phpDVDProfiler-WAMP.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.0.0-rc.4/phpDVDProfiler-WAMP.zip) with an empty database. The web installer requires PHP 8.2 or later.

Automated tests cover Linux with PHP 8.2 and 8.4 and MariaDB 10.11. The changes were tested manually on WAMP. The full suite on Windows and MySQL remains unverified.

**From RC3 with or without temporary patches** — back up files and database outside the web root. Extract [phpDVDProfiler-RC3-to-RC4.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.0.0-rc.4/phpDVDProfiler-RC3-to-RC4.zip) into the application directory, keeping paths. Refresh with Ctrl + F5 and check film details and filters. No database update or reimport is required.

Open Administration → Privacy and save to apply notes and storage restrictions to classic details too. Until then, classic inline notes may be public.

**From RC2 with or without temporary patches** — back up files and database outside the web root. Extract [phpDVDProfiler-RC2-to-RC4.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.0.0-rc.4/phpDVDProfiler-RC2-to-RC4.zip) into the application directory, keeping paths. Refresh with Ctrl + F5 and check film details and filters. No database update or reimport is required.

**From RC1, temporary filter patches or test-0.9.0** — back up files and database outside the web root. Extract [phpDVDProfiler-RC1-to-RC4.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.0.0-rc.4/phpDVDProfiler-RC1-to-RC4.zip) into the application directory, preserving paths. Replace the files, refresh with Ctrl + F5 and check filters and viewing statistics. Keep `ONLY_FULL_GROUP_BY` enabled. No schema change or reimport is required.

Upgrading from test-0.8.0? Use [the two-file PHP update](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.9.0/phpDVDProfiler-sql-aggiornamento.zip). Then apply phpDVDProfiler-RC1-to-RC4.zip. The database index is optional. For earlier builds follow the sequence in the installation guides. Never run `schema.sql` on an existing catalogue.

For older releases, see [the original installation guide](phpdvdprofiler-install.txt).

## Catalogue filters

Choose Owned or All next to the catalogue heading to switch lists. All includes only visible collections. Switching lists reloads the catalogue and clears temporary search criteria.

Use the × inside the search box to clear the text and keep the active filters. Open **Filters** to combine criteria. General search matches title, original title and primary director. Titles searches either title and accepts a leading `^` for prefix matches. Use Edition for descriptions such as Steelbook. Actor search includes character names. Credits searches all crew roles.

Format selects an exact edition such as Blu-ray + DVD. Media type finds editions containing a particular disc type. Edition locality, country of origin and classification are separate criteria. Cover size is available in Preferences. Purchase place, tags and locks follow the classic visibility settings. When purchase places are restricted, the filter is disabled and the server omits supplier names. With the default `$displayplace = 1`, use localhost on the server or a trusted network configured in `$local_lan`. A matching disc inside a box set brings up its container.

## AI-assisted development

The current modernization of phpDVDProfiler uses a collaborative approach often called *vibe coding*. The maintainer describes the desired behavior, tests changes locally and decides what to merge. AI tools help analyze the existing code, implement features, write and run tests, and update the documentation.

## Authors

* **FredLooks and contributors** - *Initial work* - [FredLooks](http://www.invelos.com/UserProfile.aspx?Alias=FredLooks)
* **Thomas Fintzel** - *Gallery code for the covers*
* **Julien Mudry** - *Compatibility with PHP 7.2*
* **Gavin-John Noonan** - *Suport of 4K UHD media types and numerous fixes* - [Gavin-John Noonan](https://github.com/gjnoonan)

## License

No idea what the original license was (couldn't find it in the code). At least the gallery code from Thomas Fintzel allows any modification / redistribution / etc. as long as the copyright is there. As for my own modifications and contributions, do whatever you like with them.
