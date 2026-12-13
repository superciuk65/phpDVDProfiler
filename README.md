# phpDVDProfiler

The phpDVDProfiler project allows you to display on the web your DVD collection maintained with Invelos's DVDProfiler software.

## Getting Started

**1.0.0-rc.1** updates documentation and tests only. Existing test-0.9.0 installations require no changes to application files or the database.

**[Download 1.0.0-rc.1](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0-rc.1)** · [Installation in English](docs/installation-en.md) · [Installazione in italiano](docs/installation-it.md) · [Changelog](CHANGELOG.md)

For a fresh local test, use [WAMP.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.0.0-rc.1/WAMP.zip) with an empty database. The web installer requires PHP 8.2 or later. The regression suite passed on PHP 8.2 and 8.4 with MariaDB 10.11 on Linux. PHP 8.5 passed syntax checks. MySQL and native Windows WAMP still need runtime verification.

Upgrading from test-0.8.0? Use [the two-file PHP update](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.9.0/phpDVDProfiler-sql-aggiornamento.zip). The database index is optional. For earlier builds follow the sequence in the installation guides. Never run `schema.sql` on an existing catalogue.

For older releases, see [the original installation guide](phpdvdprofiler-install.txt).

## AI-assisted development

The current modernization of phpDVDProfiler uses a collaborative approach often called *vibe coding*. The maintainer describes the desired behavior, tests changes locally and decides what to merge. AI tools help analyze the existing code, implement features, write and run tests, and update the documentation.

## Authors

* **FredLooks and contributors** - *Initial work* - [FredLooks](http://www.invelos.com/UserProfile.aspx?Alias=FredLooks)
* **Thomas Fintzel** - *Gallery code for the covers*
* **Julien Mudry** - *Compatibility with PHP 7.2*
* **Gavin-John Noonan** - *Suport of 4K UHD media types and numerous fixes* - [Gavin-John Noonan](https://github.com/gjnoonan)

## License

No idea what the original license was (couldn't find it in the code). At least the gallery code from Thomas Fintzel allows any modification / redistribution / etc. as long as the copyright is there. As for my own modifications and contributions, do whatever you like with them.
