# phpDVDProfiler | Installation (English)

[Italiano](installation-it.md) · [Changelog](../CHANGELOG.md)

Install locally first. Keep the installer and private files inaccessible from public networks.

phpDVDProfiler introduces a new responsive interface and targets current PHP versions while aiming to preserve the original features. Loan management and classic skins have been retired. PHP 8.2 is the minimum. Checks include PHP 8.2 and 8.4. See the [settings inventory](legacy-settings.md).

## 1.0.1 | Upgrading from 1.0.0

Back up the site and database outside the web root. Stop Apache and extract phpDVDProfiler-1.0.0-to-1.0.1.zip beside index.php. Merge any local changes to siteconfig.php first. Remove TestFonts.php, showcolors.php and Colours.txt from the site if present. Restart Apache. Skip the installer and reimport. From RC8, first upgrade to [RC9](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0-rc.9). From RC9, first apply the [1.0.0 update](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0).

Use exact IP addresses in `$local_lan` or end a network prefix with a dot or colon. Requests with forwarding headers lose local privileges. Behind a proxy, keep its address outside trusted ranges and verify privacy from an external client. Use HTTPS and keep XML exports, logs and backups outside the web root. Prefer the device picker for XML imports.

**Upgrading from RC7** — Use the full package. The experimental upgrade script is excluded. No schema change or reimport is required from RC7.

1. Stop Apache. Back up the entire installation and database outside the web root. Move the old tree outside the web root. An overlay would leave retired pages reachable.
2. Place the complete new application in a clean folder at the original path. With an existing database, skip the installer and schema.sql.
3. Restore your private localsiteconfig.php, installation lock, covers, thumbnails, portraits, custom logo and locally managed data. Merge custom configuration into current defaults. Check file permissions. Do not copy old PHP pages or bundled assets back.
4. Restart Apache and hard-refresh. Check the home page, a saved film link, filters, privacy, viewing history and admin access. Verify that gallery.php is absent. To roll back, stop Apache and switch back to the saved directory. Restore the database if its data changed.

For older installations, follow the [RC7 guide](https://github.com/superciuk65/phpDVDProfiler/blob/legacy-final/docs/installation-en.md) first.

## Local web installer for WAMP

The web kit supports new installations on PHP 8.2 or later. Use a browser on the server computer without a proxy. The Docker and manual kits already have configuration files and use the separate instructions below.

1. Extract the new `phpdvdprofiler-1.0.1` folder into `D:\wamp64\www`. Never unpack over an existing site.
2. Create an empty database in phpMyAdmin and grant a dedicated user privileges on that database only, including table and temporary table creation. Use InnoDB with `utf8mb4_unicode_520_ci`. Do not run `schema.sql` manually.
3. Open `http://localhost/phpdvdprofiler-1.0.1/install.php?lang=en`. Check PHP requirements and write access. Enter the MySQL or MariaDB host, port, database name and credentials. The connection check creates no tables.
4. Choose an administrator name using ASCII letters, digits, dots, underscores or hyphens and a separate 12–72 byte password for collection updates. The installer stores a password hash for the administrator. The PHP configuration contains the database password, so restrict access and keep it private.
5. Choose the title and language. Optionally copy a trusted logo to the site and enter a relative path such as `images/logo.svg`. Verify the database before confirming creation of 20 tables with prefix `DVDPROFILER_`, `localsiteconfig.php` and `.install.lock`.
6. Open the catalogue or select **Import XML**. You can also import later from **Menu → Update**. Restrict write access to the site root after installation.

Existing configuration files, a lock or visible tables or views block installation. Table creation is not transactional. If interrupted, retain the lock and inspect the database. Use a new folder and another empty database for a fresh attempt. The installer never drops tables or runs migrations.

## CLI-only tools

Both checktables.php and maintenance/checktables.php should return HTTP 403 in a browser. Cineteca and XML import remain available. From the site directory, use WAMP's PHP CLI with the test database configuration. Use the full path to php.exe if needed.

- `php maintenance/check_credits.php` checks truncated roles.
- `php maintenance/checkruntimes.php runtimeslack=2` checks box set runtimes with a tolerance in minutes.
- `php maintenance/no_coo.php collection=owned` lists missing countries of origin. Omit the filter for all collections.
- `php maintenance/wrong_srp.php` checks retail price currencies.
- `php maintenance/checktables.php` generates an HTML statistics report. Optional table=NAME selects a configured catalogue table. Store reports outside www.

Root CLI paths still work. Review scheduled writes. CleanCommon.php removes unused cast and crew records. ForceDatabaseUpgrade.php sets the schema version to 0.0 and requires a subsequent update. Both require explicit `--apply`. Skip these commands during installation. Back up the database and stop imports before using either tool.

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
2. Open the [catalogue](http://127.0.0.1:8123/) with JavaScript enabled. Check the three titles and open a film.
3. **Manual only.** Press Ctrl+C. From app in the same shell, run the commands below. The second year should now be 2024. The collection should still contain three profiles.

```bash
cp ../valid.xml collection.xml
php index.php action=update
php -S 127.0.0.1:8123
```

Press Ctrl+C to stop. For Docker, run `docker compose down` in the kit directory to remove the demo containers. For manual installation, run `unset DVD_SECRET` and retain the test database for subsequent checks.

## Catalogue language

Choose **Languages → Italiano**.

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

## Web administration and error logs

Set `$allowupdate = false;` in localsiteconfig.php to disable built-in web imports, privacy changes and importer resets. CLI imports remain available. Configure a nonempty administrator name and password. Use the current SmartUpdater, which submits credentials by POST. Never put passwords in URLs. Optional upload plug-ins have their own authentication.

Configure PHP error logging outside the document root. Check for an existing ERROR_LOG in the application folder and move it to private storage. This update leaves old logs untouched. Web database failures report a numeric code in the PHP log. Web SQL debugging records counts only. Keep CLI debug output private.

### Catalogue transfer

On Apache with mod_deflate, you can reduce transfer size by adding
`AddOutputFilterByType DEFLATE application/json` to the site configuration
if the server or proxy does not already compress JSON. First check whether
compression is appropriate for all JSON responses on this site. In the
browser Network panel, inspect the `?catalogo` request and compare the
transferred bytes with the response size. With gzip enabled you should see
`Content-Encoding: gzip`. Compression is optional.
