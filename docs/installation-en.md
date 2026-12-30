# phpDVDProfiler · Installation

[Italiano](installation-it.md) · [Download packages](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.4.3)

| Starting point | What to do |
|---|---|
| Web hosting | See [Remote hosting](#remote-hosting). |
| First installation on Windows | Download [phpDVDProfiler-1.4.3.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-1.4.3.zip) and follow [WAMP](#wamp). |
| Already running 1.4.2 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-1.4.2-to-1.4.3.zip) and follow [Upgrade](#upgrade). |
| Already running 1.4.1 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.2/phpDVDProfiler-1.4.1-to-1.4.2.zip) and follow [Upgrade](#upgrade). |
| Already running 1.4.0 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.1/phpDVDProfiler-1.4.0-to-1.4.1.zip) and follow [Upgrade](#upgrade). |
| Already running 1.3.4 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.0/phpDVDProfiler-1.3.4-to-1.4.0.zip) and follow [Upgrade](#upgrade). |
| Already running 1.3.3 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.0/phpDVDProfiler-1.3.3-to-1.4.0.zip) and follow [Upgrade](#upgrade). |
| Already running 1.3.3 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.4/phpDVDProfiler-1.3.3-to-1.3.4.zip) and follow [Upgrade](#upgrade). |
| Already running 1.3.2 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.3/phpDVDProfiler-1.3.2-to-1.3.3.zip) and follow [Upgrade](#upgrade). |
| Already running 1.3.1 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.2/phpDVDProfiler-1.3.1-to-1.3.2.zip) and follow [Upgrade](#upgrade). |
| Already running 1.3.0 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.1/phpDVDProfiler-1.3.0-to-1.3.1.zip) and follow [Upgrade](#upgrade). |
| Already running 1.2.0 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.0/phpDVDProfiler-1.2.0-to-1.3.0.zip) and follow [Upgrade](#upgrade). |
| Already running 1.1.0 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.0/phpDVDProfiler-1.1.0-to-1.3.0.zip) and follow [Upgrade](#upgrade). |
| Already running 1.0.1 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.0/phpDVDProfiler-1.0.1-to-1.3.0.zip) and follow [Upgrade](#upgrade). |
| Already running 1.0.0 | Download the [update ZIP](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.0/phpDVDProfiler-1.0.0-to-1.3.0.zip) and follow [Upgrade](#upgrade). |
| Release candidate or earlier version | See [Earlier versions](#earlier-versions). |
| Try the catalogue with synthetic data | See [Test kits](#test-kits). |

## Remote hosting

**Skip installation for a working site.** Back up files and database outside the web root before updating. Use the update for your installed version and preserve configuration, lock and images. Never reimport `schema.sql` on an existing site.

### Prepare the host

1. Enable HTTPS and temporarily restrict site access in the hosting panel. Check PHP 8.2 or newer and the extensions listed under [WAMP](#wamp). The server must execute PHP files.
2. Create an **empty** MySQL or MariaDB database with InnoDB and `utf8mb4_unicode_520_ci`. Assign a dedicated user privileges on this database only, including creating tables and temporary tables. Use the exact host, port and full names assigned by the provider.
3. Download the [full package](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-1.4.3.zip). Upload the application by SFTP or file manager to a new directory such as `public_html/film/`. Ensure `index.php` is directly inside `film/`. Avoid the demo kits.
4. Choose **one** method below. Neither requires SSH on the server.

### Method A · Remote wizard

1. Temporarily grant PHP write access to the site directory. Visit `https://your-domain.example/film/install.php?remote=1&lang=en` using your domain and path.
2. In your hosting file manager create `film/installer/authorize.txt` beside `setup.php`. Paste only the code displayed in your own browser and save as plain text. Never accept a code from someone else.
3. Select **Verify file** in the same browser. The code expires 15 minutes after generation. Reload and replace the file contents with the new code if needed. Removing the file revokes access.
4. Check requirements. Enter the database details provided by the host, create the administrator with a separate password, choose language and title and confirm. The installer creates the tables and configuration. Behind a proxy, PHP must recognize HTTPS through server configuration. Otherwise use manual setup.
5. Check that `installer/authorize.txt` was removed and delete it if necessary. Keep `.install.lock` and `localsiteconfig.php`. Restore minimum permissions. If interrupted, inspect the lock and tables before retrying.

### Method B · Manual setup

1. Select the new database in phpMyAdmin. **Stop if it contains tables or views.** Import `schema.sql` from the package on your computer once. This script drops matching tables. Verify 20 tables with prefix `DVDPROFILER_`.
2. Create `localsiteconfig.php` beside `index.php` using this template. Replace the angle-bracket values and port. Web updates remain disabled until you configure the administrator.

```php
<?php
if (!defined('IN_SCRIPT')) exit;
$dbhost = '<DB_HOST>';
$dbport = 3306;
$dbname = '<DB_NAME>';
$dbuser = '<DB_USER>';
$dbpasswd = '<DB_PASSWORD>';
$table_prefix = 'DVDPROFILER_';
$locale = 'en';
$force_formlogin = 1;
$update_login = '<ADMIN_USER>';
$update_pass = '<ADMIN_PASSWORD_HASH>';
define('DVD_HASHED_UPDATE_PASSWORD', true);
$allowupdate = false;
```

3. Use an administrator hash from a local WAMP setup or run the following command with PHP CLI on your computer. Enter a new administrator password when the command waits for input. Input may be visible on screen. Copy only the hash into `$update_pass` inside single quotes. Set your administrator name and change `$allowupdate` to `true`. Protect this file. In PHP single-quoted strings use `\\` for a backslash and `\'` for an apostrophe.

```sh
php -r 'echo password_hash(rtrim(fgets(STDIN), chr(13).chr(10)), PASSWORD_DEFAULT), PHP_EOL;'
```

### Final checks

Follow [First import](#first-import) over HTTPS. Upload covers to `images/` and thumbnails to `images/thumbnails/`, preserving filenames and case. Protect configuration and logs, keep XML and backups outside the web root and check private data visibility from an external connection. Verify that installation is locked before opening the site to visitors.

## WAMP

**Before you start**, run Apache and MySQL or MariaDB in Wampserver. Use a browser on the same PC without a proxy. Enable PHP 8.2 or newer with `mysqli`, `mbstring`, `intl`, `gd`, `xml`, `xmlreader`, sessions and file uploads.

1. **Extract the ZIP** into `D:\wamp64\www` or your WAMP `www` directory. Check for `www\phpdvdprofiler-1.4.3\install.php` without an extra nested directory.
2. **Create an empty database** in phpMyAdmin. Give a dedicated user privileges on that database only, including creating tables and temporary tables. Use InnoDB and `utf8mb4_unicode_520_ci`. The installer creates the tables. **Do not run `schema.sql`.**
3. **Open the [local installer](http://localhost/phpdvdprofiler-1.4.3/install.php?lang=en)**. Adjust the URL if you renamed the directory. Check requirements and enter the host, actual port, database name and dedicated database credentials.
4. **Create the administrator account** for updates. Use ASCII letters, digits, dots, underscores or hyphens and a separate 12–72 byte password.
5. **Choose the title and language**. The logo is optional. Verify the target database and confirm. The installer creates 20 tables, `localsiteconfig.php` and `.install.lock`. Restrict write access to the site directory again.

## First import

1. Export your DVD Profiler collection as an uncompressed XML file.
2. Choose **Import XML** or **Menu → Administration → Update collection → From this device → Browse…**.
3. Select the file, check its name and size and sign in as administrator. Leave full update and removal of missing profiles disabled during testing.
4. Wait for the import summary after the transfer finishes. Choose **Reload catalogue**, check the total and open a film. If processing stops, read **Import details** before retrying.

## Upgrade

Back up the site and database first. For older installations, apply the matching updates in order until you reach 1.4.2.

**From 1.4.2 or any of its test patches**, extract the 1.4.2 to 1.4.3 update ZIP beside `index.php`, preserving folders. Refresh the browser. No database changes or XML reimport are required.

**From 1.4.1 or any of its temporary patches**, apply the 1.4.1 to 1.4.2 update ZIP and refresh your browser. No XML reimport is needed.

**From 1.4.0 or any of its temporary patches**, apply the 1.4.0 to 1.4.1 update ZIP and refresh your browser. No XML reimport is needed.

**From 1.3.4 or any of its temporary patches**, apply the 1.3.4 to 1.4.0 update ZIP and refresh your browser. No XML reimport is needed.

**From 1.3.3 or any of its temporary patches**, apply the 1.3.3 to 1.4.0 update ZIP and refresh your browser. No XML reimport is needed.

**From 1.3.3 or any of its temporary patches**, apply the 1.3.3 to 1.3.4 update ZIP and refresh your browser. No XML reimport is needed.

**From 1.3.2 or any of its temporary patches**, apply the 1.3.2 to 1.3.3 update ZIP and refresh your browser. No XML reimport is needed.

**From 1.3.1 or TV Test 1–6**, use the 1.3.1 to 1.3.2 update ZIP. Upgrade older versions to 1.3.1 first. The first TV link may require ALTER on the table ending in `dvd_tmdb_movies`. To roll back, restore both files and database from backup.

**From 1.3.0 or 1.3.1-test1 through test6**, apply the 1.3.0 to 1.3.1 update. For older versions, upgrade to 1.3.0 first using the matching package above. The update from 1.3.0 preserves `siteconfig.php`.

For temporary patches v1–v28 use the update from 1.2.0. Keep all `headshots/` subfolders and TMDB tables. See [Photo manager](tmdb.md) for WAMP, HTTPS and optional configuration.

**From 1.0.0, 1.0.1, 1.1.0 or 1.2.0 choose only the ZIP matching your installed version.** Keep the existing database. Skip the installer, SQL script and XML reimport.

1. Pause site access and back up the application and database outside the web root.
2. Extract the update ZIP beside `index.php`. Compare local changes to `siteconfig.php` before replacing it. Keep `localsiteconfig.php` and `.install.lock`.
3. Only when upgrading from 1.0.0, remove `TestFonts.php`, `showcolors.php` and `Colours.txt` if present.
4. Restore access, press **Ctrl+F5** and verify the version, administrator access and private data visibility.

In Administration → Privacy, choose Everyone for Purchase date only if you want to publish exact dates. Prices remain private. For logo and icon uploads in Appearance, grant PHP write access to `images/` and `gfx/formats/`. Preserve these directories during upgrades.

## Earlier versions

- **RC9** — Apply the [1.0.0 update](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0) first, then follow [Upgrade](#upgrade).
- **RC8** — First upgrade to [RC9](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0-rc.9), then follow the path above.

<details>
<summary>RC7 and older releases</summary>

**Upgrading from RC7** — Use the full package. The experimental upgrade script is excluded. No schema change or reimport is required from RC7.

1. Stop Apache. Back up the entire installation and database outside the web root. Move the old tree outside the web root. An overlay would leave retired pages reachable.
2. Place the complete new application in a clean folder at the original path. With an existing database, skip the installer and schema.sql.
3. Restore your private localsiteconfig.php, installation lock, covers, thumbnails, portraits, custom logo and locally managed data. Merge custom configuration into current defaults. Check file permissions. Do not copy old PHP pages or bundled assets back.
4. Restart Apache and hard-refresh. Check the home page, a saved film link, filters, privacy, viewing history and admin access. Verify that gallery.php is absent. To roll back, stop Apache and switch back to the saved directory. Restore the database if its data changed.

For older installations, follow the [RC7 guide](https://github.com/superciuk65/phpDVDProfiler/blob/legacy-final/docs/installation-en.md) first.

</details>

## Security and troubleshooting

Use exact IP addresses in `$local_lan` or end a network prefix with a dot or colon. Requests with forwarding headers lose local privileges. Behind a proxy, keep its address outside trusted ranges and verify privacy from an external client. Use HTTPS and keep XML exports, logs and backups outside the web root. Prefer the device picker for XML imports.

Protect `localsiteconfig.php` because it contains the database password. Restrict access to the installer and private files.

<details>
<summary>Blocked installation or interrupted XML import</summary>

Existing configuration files, a lock or visible tables or views block installation. Table creation is not transactional. If interrupted, retain the lock and inspect the database. Use a new folder and another empty database for a fresh attempt. The installer never drops tables or runs migrations.

Provide an uncompressed XML file with a nonempty `Collection` root and `DVD` children. DTDs are rejected. PHP removes the temporary upload at request end. **Server file** uses existing settings including directory precedence. Device imports neither replace an existing collection.xml nor protect it from web access.

Enable PHP sessions, XMLReader and `file_uploads` in the web server PHP configuration. Use a writable temporary directory outside the web root. The application limit is 256 MiB. For example, for a 40 MiB export set `upload_max_filesize = 64M` and `post_max_size = 70M`, then restart Apache. Lower server limits may apply. Configure private update credentials and use HTTPS beyond localhost. The optional upload.php module is unnecessary.

</details>

<details>
<summary>Administrator access and logs</summary>

Set `$allowupdate = false;` in localsiteconfig.php to disable built-in web imports, privacy changes and importer resets. CLI imports remain available. Configure a nonempty administrator name and password. Use the current SmartUpdater, which submits credentials by POST. Never put passwords in URLs. Optional upload plug-ins have their own authentication.

Configure PHP error logging outside the document root. Check for an existing ERROR_LOG in the application folder and move it to private storage. This update leaves old logs untouched. Web database failures report a numeric code in the PHP log. Web SQL debugging records counts only. Keep CLI debug output private.

</details>

<details>
<summary>Language, title and logo</summary>

Paths start beside `index.php` on WAMP and inside `app/` for the test kits.

Choose **Languages → Italiano**.

To use Italian for new visitors, add `$locale = 'it';` to `localsiteconfig.php` before starting the server or Docker kit. Visitors can change languages when `$allowlocale` is enabled. Reload the modern catalogue after changing language. The header retains the phpDVDProfiler name. Set the title in `localsiteconfig.php` with `$sitetitle = 'My films';` and optionally add a language-specific title such as `$sitetitle_translation['it'] = 'I miei film';`.

### Modern catalogue logo

Copy a trusted image into `images/` (create the directory if needed). Before starting the kit, add the following line to `localsiteconfig.php`.

```php
$sitelogo = 'images/logo.svg';
```

Supported formats include SVG, PNG, JPEG and WebP. Use a relative path with letters, digits, spaces, hyphens or underscores. The image retains its proportions within 37 × 37 pixels (32 × 32 on small screens). Choose artwork that works on both light and dark backgrounds. Set `$sitelogo = '';` to restore the original icon. It also appears if the file is absent or the browser cannot display it.

</details>

## Test kits

Use only synthetic data in isolation. Choose one kit. WAMP users can skip this section.

- [phpDVDProfiler-Docker-1.4.3.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-Docker-1.4.3.zip) — Docker Compose v2. PHP and MariaDB run in containers. Stopping the database erases the demo data.
- [phpDVDProfiler-Manuale-1.4.3.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-Manuale-1.4.3.zip) — Bash, PHP 8.2 CLI and MariaDB 10.11 on a dedicated local test machine. Data persists after shutdown.

Compare the ZIP digest with SHA256SUMS.txt using `sha256sum` (Linux), `shasum -a 256` (macOS) or `Get-FileHash` (PowerShell) followed by the filename. Extract into a new directory and open a terminal there. Keep port 8123 free.

<details>
<summary>Docker Compose</summary>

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

</details>

<details>
<summary>Manual installation with Bash</summary>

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

</details>

<details>
<summary>Verify and stop the kits</summary>

1. Expect three imported profiles. The warning for year 20245 is intentional. The second year stays blank and the third profile imports normally.
2. Open the [catalogue](http://127.0.0.1:8123/) with JavaScript enabled. Check the three titles and open a film.
3. **Manual only.** Press Ctrl+C. From app in the same shell, run the commands below. The second year should now be 2024. The collection should still contain three profiles.

```bash
cp ../valid.xml collection.xml
php index.php action=update
php -S 127.0.0.1:8123
```

Press Ctrl+C to stop. For Docker, run `docker compose down` in the kit directory to remove the demo containers. For manual installation, run `unset DVD_SECRET` and retain the test database for subsequent checks.

</details>

## Reference

<details>
<summary>Command-line maintenance</summary>

Both checktables.php and maintenance/checktables.php should return HTTP 403 in a browser. Cineteca and XML import remain available. From the site directory, use WAMP's PHP CLI with the test database configuration. Use the full path to php.exe if needed.

- `php maintenance/check_credits.php` checks truncated roles.
- `php maintenance/checkruntimes.php runtimeslack=2` checks box set runtimes with a tolerance in minutes.
- `php maintenance/no_coo.php collection=owned` lists missing countries of origin. Omit the filter for all collections.
- `php maintenance/wrong_srp.php` checks retail price currencies.
- `php maintenance/checktables.php` generates an HTML statistics report. Optional table=NAME selects a configured catalogue table. Store reports outside www.

Root CLI paths still work. Review scheduled writes. CleanCommon.php removes unused cast and crew records. ForceDatabaseUpgrade.php sets the schema version to 0.0 and requires a subsequent update. Both require explicit `--apply`. Skip these commands during installation. Back up the database and stop imports before using either tool.

</details>

<details>
<summary>Optional Apache compression</summary>

On Apache with mod_deflate, you can reduce transfer size by adding
`AddOutputFilterByType DEFLATE application/json` to the site configuration
if the server or proxy does not already compress JSON. First check whether
compression is appropriate for all JSON responses on this site. In the
browser Network panel, inspect the `?catalogo` request and compare the
transferred bytes with the response size. With gzip enabled you should see
`Content-Encoding: gzip`. Compression is optional.

</details>

phpDVDProfiler introduces a new responsive interface and targets current PHP versions while aiming to preserve the original features. Loan management and classic skins have been retired. PHP 8.2 is the minimum. Checks include PHP 8.2 and 8.4. See the [settings inventory](legacy-settings.md).

[Migrations and optional indexes](../migrations/README.md) · [Changelog](../CHANGELOG.md)
