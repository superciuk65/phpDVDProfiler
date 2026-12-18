# phpDVDProfiler TEST | Installation (English)

[Italiano](installation-it.md) · [Changelog](../CHANGELOG.md)

Use a computer with a local browser. On an iPad, 127.0.0.1 points to the iPad itself. Keep this preview offline from public networks and use only synthetic data.

## Getting to 1.0.0-rc.7

**1.0.0-rc.7** adds HD banners, flags and a format display preference. No database migration is needed from RC6. A full reimport may be needed to restore automatic banners stored as disabled by older imports.

**Fresh installation** — extract `phpDVDProfiler-WAMP.zip` from the RC7 kit into www. Use an empty database and follow the local web installer instructions.

**Existing RC1–RC6 installation, including temporary patches** — stop Apache and back up your files and database outside www. Extract `phpDVDProfiler-RC6-to-RC7.zip` into the folder containing index.php, replacing RC6 in the filename with your installed version. Preserve subfolders. The update excludes siteconfig.php, localsiteconfig.php and schema.sql. Compare custom language files before replacing them. Do not rerun the installer. Restart Apache and refresh with Ctrl+F5.

Disable any scheduled handleloans.php reminder. Review My Links before sharing your catalogue. If you hid features by removing ws.php or gallery.php, set `$handlewatched = 2;` or `$catalogueGallery = false;` in localsiteconfig.php before upgrading.

**Check and restore** — verify the About version, film details, rankings and privacy settings. Check the classic interface via `index.php?classic=1`. To roll back, stop Apache, restore the complete previous directory and restart Apache. Restore the database only if you changed its contents.

Automated tests cover Linux with PHP 8.2 and 8.4 and MariaDB 10.11. RC7 still needs manual WAMP verification. The full MySQL suite and third-party upload plug-in remain unverified.

Open Administration → Privacy and save to apply notes and storage restrictions to classic details too. Until then, classic inline notes may be public.

For older versions follow the table through 0.9.0, then apply `phpDVDProfiler-RC1-to-RC7.zip`. Never run schema.sql on an existing database.

| From | To | Package |
|---|---|---|
| 0.4.0 | 0.5.0 | [phpDVDProfiler-statistics-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.5.0/phpDVDProfiler-statistics-aggiornamento.zip) |
| 0.5.0 | 0.6.0 | [phpDVDProfiler-admin-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.6.0/phpDVDProfiler-admin-aggiornamento.zip) |
| 0.6.0 | 0.7.0 | [phpDVDProfiler-maintenance-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.7.0/phpDVDProfiler-maintenance-aggiornamento.zip) |
| 0.7.0 | 0.8.0 | [phpDVDProfiler-covers-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.8.0/phpDVDProfiler-covers-aggiornamento.zip) |
| 0.8.0 | 0.9.0 | [phpDVDProfiler-sql-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.9.0/phpDVDProfiler-sql-aggiornamento.zip) |

## Local web installer for WAMP

The web kit supports new test installations on PHP 8.2 or later. Use a browser on the server computer without a proxy. The Docker and manual kits already have configuration files and use the separate instructions below.

1. Extract the new `phpdvdprofiler-test` folder into `D:\wamp64\www`. Never unpack over an existing site.
2. Create an empty database in phpMyAdmin and grant a dedicated user privileges on that database only, including table and temporary table creation. Use InnoDB with `utf8mb4_unicode_520_ci`. Do not run `schema.sql` manually.
3. Open `http://localhost/phpdvdprofiler-test/install.php?lang=en`. Check PHP requirements and write access. Enter the MySQL or MariaDB host, port, database name and credentials. The connection check creates no tables.
4. Choose an administrator name using ASCII letters, digits, dots, underscores or hyphens and a separate 12–72 byte password for collection updates. The installer stores a password hash for the administrator. The PHP configuration contains the database password, so restrict access and keep it private.
5. Choose the title and language. Optionally copy a trusted logo to the site and enter a relative path such as `images/logo.svg`. Verify the database before confirming creation of 20 tables with prefix `DVDPROFILER_`, `localsiteconfig.php` and `.install.lock`.
6. Open the catalogue or select **Import XML**. You can also import later from **Menu → Update**. Restrict write access to the site root after installation.

Existing configuration files, a lock or visible tables or views block installation. Table creation is not transactional. If interrupted, retain the lock and inspect the database. Use a new folder and another empty database for a fresh attempt. The installer never drops tables or runs migrations.

## WAMP upgrade from test-0.4.0

1. Stop Apache and back up the site folder outside www. Compare any custom index.php changes before overwriting it.
2. Extract phpDVDProfiler-statistics-aggiornamento.zip beside index.php. It contains index.php and statistics/. Keep the existing JPGraph configuration. No installer, database changes or reimport are needed.
3. Restart Apache. Check Cineteca, classic statistics (index.php?mediaid=Statistics&action=show) and viewing statistics (ws.php).
4. Archive only the old root statistics.php and nine original root gr_by*.php files outside www. Keep statistics/ and custom files. Prefix direct chart links with statistics/ and repeat the checks.
5. To revert, stop Apache, restore the saved site folder and restart Apache.

## WAMP upgrade from test-0.5.0

1. Stop Apache and back up the site outside www. Compare any custom edits to index.php, catalogue-update.php and cineteca/menu.php before replacing them.
2. Extract phpDVDProfiler-admin-aggiornamento.zip beside index.php. Preserve the admin/ and cineteca/ directories. No file removal, installer, database changes or reimport are required.
3. Restart Apache. With updates enabled, open the Cineteca XML form and check both device and server options. Verify that index.php?action=update prompts for authentication in a private session. Use only a test database and synthetic XML for import tests.
4. To revert, stop Apache, restore your backup and restart Apache.

## WAMP upgrade from test-0.6.0

Stop Apache and back up the site outside www. Review any local changes to the seven scripts listed below. Extract phpDVDProfiler-maintenance-aggiornamento.zip beside index.php and replace all seven root files. Copying maintenance/ alone leaves the old web scripts active. Restart Apache. No database changes or reimport required. To revert, restore the backup with Apache stopped. This restores previous web access too.

### CLI-only tools

Both checktables.php and maintenance/checktables.php should return HTTP 403 in a browser. Cineteca and XML import remain available. From the site directory, use WAMP's PHP CLI with the test database configuration. Use the full path to php.exe if needed.

- `php maintenance/check_credits.php` checks truncated roles.
- `php maintenance/checkruntimes.php runtimeslack=2` checks box set runtimes with a tolerance in minutes.
- `php maintenance/no_coo.php collection=owned` lists missing countries of origin. Omit the filter for all collections.
- `php maintenance/wrong_srp.php` checks retail price currencies.
- `php maintenance/checktables.php` generates an HTML statistics report. Optional table=NAME selects a configured catalogue table. Store reports outside www.

Root CLI paths still work. Review scheduled writes. CleanCommon.php removes unused cast and crew records. ForceDatabaseUpgrade.php sets the schema version to 0.0 and requires a subsequent update. Both require explicit `--apply`. Skip these commands during installation. Back up the database and stop imports before using either tool.

## WAMP upgrade from test-0.7.0

Stop Apache and back up the site outside www. Review any local edits to cineteca.php and includes/functions.php. Extract phpDVDProfiler-covers-aggiornamento.zip beside index.php, preserving folders. Check that includes/covers.php is present. Restart Apache. To revert, restore your backup with Apache stopped.

No reimport or imagecache/ cleanup is needed. The filename index lasts for one request. The classic resized image cache is unchanged.

Test a title with both front images. Lists prefer thumbnails. Cards and galleries prefer full covers. Try a .JPG extension and a missing image. When enabled, the rear gallery should match the detail view even if $img_webpathb differs from $img_webpathf.

## WAMP upgrade from test-0.8.0

Stop Apache and back up the site outside www. Review custom changes to cineteca.php and cineteca/menu.php. Extract phpDVDProfiler-sql-aggiornamento.zip beside index.php, preserving the cineteca/ folder. Restart Apache. Check actor names and aliases, rankings, menu counts and box-set links. To revert, restore both files with Apache stopped.

No reimport is needed. Never run schema.sql on an existing database. New installations include the index.

For the optional reverse box-set index, extract [phpDVDProfiler-boxset-index.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.9.0/phpDVDProfiler-boxset-index.zip) outside www. Back up the TEST database, stop imports and follow the reverse box-set section of README.md. Verify the database, table prefix and existing keys before applying add-boxset-child-index.sql once. Only use drop-boxset-child-index.sql to reverse that exact installation. DDL can lock tables and commits implicitly.

## Choose one kit

Extract the GitHub Actions artifact and select one kit, or download a kit from the [releases page](https://github.com/superciuk65/phpDVDProfiler/releases). The automatic source archives lack the demo configuration.

- **phpDVDProfiler-Docker-*.zip** — Docker Compose v2. PHP and MariaDB run in containers. Stopping the database erases the demo data.
- **phpDVDProfiler-Manuale-*.zip** — Bash, PHP 8.2 CLI and MariaDB 10.11 on a dedicated local test machine. Data persists after shutdown.

Compare the ZIP digest with SHA256SUMS.txt using `sha256sum` (Linux), `shasum -a 256` (macOS) or `Get-FileHash` (PowerShell) followed by the filename. Extract into a new directory and open a terminal there. Keep port 8123 free.

## A. Docker

Start Docker. The first build needs internet access to download images and packages. Generate a local secret once, using the command for your shell. Keep .env private.

**Linux / macOS (Bash + OpenSSL)**

```bash
printf 'DVD_SECRET=%s\n' "$(openssl rand -hex 24)" > .env
```

**Windows PowerShell**

```powershell
"DVD_SECRET=$([guid]::NewGuid().ToString('N'))" | Set-Content -Encoding ascii .env
```

From the folder containing compose.yaml, run

```sh
docker compose version
docker compose config -q
docker compose up --build
```

Wait for the automatic import and PHP server startup. Continue to the checks below. If startup fails, inspect `docker compose logs web` and `docker compose ps -a` in a second terminal. Keep database logs private because they can contain generated credentials.

## B. Manual installation

Check `php -v` and `php -m` for PHP CLI and the mysqli, intl, xml, mbstring and gd extensions. Start the local MariaDB service. Create an empty database named dvdtest and a dedicated user dvdtest with a random password and privileges limited to dvdtest.* over TCP at 127.0.0.1. If either name is already in use, stop and use a fresh test instance.

**Data loss risk.** schema.sql drops tables. First run the following check and proceed only if it returns no tables.

```bash
mariadb -h 127.0.0.1 -u dvdtest -p dvdtest -e 'SHOW TABLES'
```

In app/localsiteconfig.php replace `$dbhost='db';` with `$dbhost='127.0.0.1';`. Use the same disposable password at both prompts. Run each command only if the previous one succeeded.

```bash
mariadb -h 127.0.0.1 -u dvdtest -p dvdtest < schema.sql
cp invalid.xml app/collection.xml
cd app
read -rsp 'DVD_SECRET ' DVD_SECRET
echo
export DVD_SECRET
php index.php action=update
php -S 127.0.0.1:8123
```

## Verify and stop

1. Expect three imported profiles. The warning for year 20245 is intentional. The second year stays blank and the third profile imports normally.
2. Open the [classic interface](http://127.0.0.1:8123/index.php?classic=1) and [modern catalogue](http://127.0.0.1:8123/) with JavaScript enabled. Check the three titles and open a film detail page.
3. **Manual only.** Press Ctrl+C. From app in the same shell, run the commands below. The second year should now be 2024. The collection should still contain three profiles.

```bash
cp ../valid.xml collection.xml
php index.php action=update
php -S 127.0.0.1:8123
```

Press Ctrl+C to stop. For Docker, run `docker compose down` in the kit directory to remove the demo containers. For manual installation, run `unset DVD_SECRET` and retain the test database for subsequent checks.

## Classic interface language

Open **Languages → Italiano** or choose **Italian** in **User Preferences → Language Display Preference** and save. The browser stores your choice in a cookie. Select **Predefinito del sito** to restore the site default.

To use Italian for new visitors, add `$locale = 'it';` to `app/localsiteconfig.php` before starting the server or Docker kit. Visitors can change languages when `$allowlocale` is enabled. Reload the modern catalogue after changing language. The header retains the phpDVDProfiler name. Set the title in `app/localsiteconfig.php` with `$sitetitle = 'My films';` and optionally add a language-specific title such as `$sitetitle_translation['it'] = 'I miei film';`.

## Modern catalogue logo

Copy a trusted image into `app/images/` (create the directory if needed). Before starting the kit, add the following line to `app/localsiteconfig.php`.

```php
$sitelogo = 'images/logo.svg';
```

Supported formats include SVG, PNG, JPEG and WebP. Use a relative path with letters, digits, spaces, hyphens or underscores. The image retains its proportions within 37 × 37 pixels (32 × 32 on small screens). Choose artwork that works on both light and dark backgrounds. Set `$sitelogo = '';` to restore the original icon. It also appears if the file is absent or the browser cannot display it.

## Import from a device in the modern catalogue

With `$allowupdate` enabled, open **Menu → Administration → Update**. Choose **From this device → Browse…** or drop a single DVD Profiler XML export. Check the name and size, authenticate and confirm. Use an isolated test database and leave complete import and missing profile removal unchecked for testing. The progress bar measures transfer. Wait for the summary of processed, added, changed and removed profiles. Open **Import details** for the full log and select **Reload catalogue**. If the data was saved but final processing is incomplete, check the log before retrying.

Provide an uncompressed XML file with a nonempty `Collection` root and `DVD` children. DTDs are rejected. PHP removes the temporary upload at request end. **Server file** uses existing settings including directory precedence. Device imports neither replace an existing collection.xml nor protect it from web access.

Enable PHP sessions, XMLReader and `file_uploads` in the web server PHP configuration. Use a writable temporary directory outside the web root. The application limit is 256 MiB. For example, for a 40 MiB export set `upload_max_filesize = 64M` and `post_max_size = 70M`, then restart Apache. Lower server limits may apply. Configure private update credentials and use HTTPS beyond localhost. The optional upload.php module is unnecessary.

## Historical notes through 0.4.0

## Choosing a ZIP for test-0.4.0

- **[import.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.4.0/import.zip)** updates only the previous preview with `includes/` and `languages/` already installed. Follow the first upgrade procedure below.
- **[WAMP.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.4.0/WAMP.zip)** contains the complete site for a fresh installation. Follow the local web installer section. Users of test-0.2.0 and earlier can try this version in a separate directory with an empty database.
- Docker and manual kits are alternative test setups. GitHub source archives lack the installation kit layout.

The later upgrade sections document earlier intermediate builds. Skip them after applying `import.zip`.

## WAMP upgrade from the includes/ build

1. Check that `includes/` and `languages/` are present. Back up the site outside `www` and compare any local customizations. Wait for running imports to finish.
2. Stop Apache and extract the incremental ZIP beside `index.php`, preserving `import/`. If you disabled the optional image hook by removing `imagedata.php`, omit `import/imagedata.php` as well. Restart Apache.
3. Check the catalogue, update form and classic interface. Move only the old top-level copies of `incupdate.php` and `imagedata.php` outside `www`. Update direct references in local extensions. Restore the site backup to roll back.

The `import/` directory contains PHP code. Keep `collection.xml` at its configured location. No installation, database change or reimport is required.

## WAMP upgrade from the languages/ build

1. Check that `languages/it.php` and `languages/en.php` already exist. Back up the site outside `www`. Compare local customizations before replacing any files.
2. Stop Apache during the copy. Extract the incremental ZIP beside `index.php`, preserving `includes/`. Keep `siteconfig.php`, `localsiteconfig.php`, `.install.lock`, images and the database intact. Restart Apache. Skip installation and XML import.
3. Check the catalogue, statistics, language switching and the classic interface. Update direct references in local extensions. Move only the old top-level copies of `functions.php`, `globalinits.php`, `locale.php`, `monetary.php`, `php-8.1-strftime.php` and `version.php` outside `www`. Keep the copies under `includes/` and repeat the checks. Restore the backup to roll back.

## WAMP upgrade from the Technical details build

1. Back up the site outside `www`. Use the update kit in the directory containing `locale.php`. Copy `languages/` first, then `locale.php` and `MakeHTMLFromSkin.php`. Skip installation and XML import.
2. Keep `localsiteconfig.php`, `siteconfig.php`, `.install.lock`, images and custom files. Locale codes and `$language_override` paths remain unchanged. Compare any directly edited translations with the new files and transfer your changes before archiving the originals.
3. Check Italian and English in both the modern and classic interfaces. Move only the old top-level `lang_xx.php` files for de, dk, en, fi, fr, it, nl, no, ru and sv outside `www`. Keep the files in `languages/`. Restore the site backup to roll back.

## Direct homepage in RC6

Extract the entire patch beside index.php with Apache stopped. Keep includes/classic.php for legacy pages. Update SmartUpdater.js.php and import/status.php together. Use HTTPS for remote access. The bundled updater sends reset credentials by POST. Older clients using GET may expose them in access logs. Keep import/entry.php for CLI and older web imports. The command php index.php action=update is unchanged. The site root serves the catalogue directly. Existing cineteca.php bookmarks still work.

Open the installation folder to start Cineteca. Use `index.php?classic=1` for one classic visit. To restore the classic homepage, add `$classic_homepage = true;` inside the PHP block of `localsiteconfig.php`. Remove that line to switch back. Existing query links and POST requests keep their original handlers. Restart Apache after configuration changes to clear cached PHP files.
