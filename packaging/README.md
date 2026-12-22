# Test installation kits

On pull requests into test and pushes to test, GitHub Actions builds both kits from the checked-out commit. Download the test-kits artifact from the successful run within 14 days. The workflow has read-only repository access. Publishing a GitHub pre-release remains a separate decision.

To reproduce on Linux, use Bash, Git, zip, unzip, OpenSSL, curl, Docker Compose v2 and a free local port 8123. Run from the repository root with a new output directory.

```bash
bash packaging/build.sh dist
bash packaging/check.sh dist
```

The check starts the Docker kit, verifies both web entry points and checks the imported years. It then uses a new temporary MariaDB database and runs the manual kit with PHP CLI in the database container's network namespace. The manual check covers the initial and corrected imports. It does not exercise a native Windows installation.

## Temporary web patches

Build a new flat ZIP from an explicit list of tracked application files. The script stages copies with mode 0644 so a web server running as another user can read them. It leaves checkout permissions unchanged.

```bash
bash packaging/patch.sh ../example.zip index.php cineteca/menu.php cineteca/stile.css
```

Before publishing, extract over a disposable stable installation. Request the catalogue and its stylesheet as a separate web server account. Verify HTTP 200 and rendered content for both. Do not change permissions recursively or include local settings in a patch.
