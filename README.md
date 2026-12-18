# phpDVDProfiler

The phpDVDProfiler project allows you to display on the web your DVD collection maintained with Invelos's DVDProfiler software.

## Getting Started

**1.0.0-rc.7** adds HD banners, flags and a format display preference. No database migration is needed from RC6. A full reimport may be needed to restore automatic banners stored as disabled by older imports.

[Installation in English](docs/installation-en.md) · [Installazione in italiano](docs/installation-it.md) · [Changelog](CHANGELOG.md) · [Published releases](https://github.com/superciuk65/phpDVDProfiler/releases)

Use PHP 8.2 or later for the local web installer. Choose the WAMP archive for a fresh installation or the RC7 update matching your installed version. Manual WAMP verification of RC7 is pending.

Open Administration → Privacy and save to apply notes and storage restrictions to classic details too. Until then, classic inline notes may be public.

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
