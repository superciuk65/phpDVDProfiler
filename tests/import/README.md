# ProductionYear regression

Use a disposable test database with strict SQL mode. These files contain three synthetic profiles.
Import valid.xml, then import invalid.xml incrementally. The second year changes from 2024 to 20245.
Expect a warning, three profiles and the previous year 2024 for TEST00000002.
On a fresh database import invalid.xml alone. Expect an empty year for that profile and 2023 for the final profile.
A complete rebuild may discard previous years. Do not run these tests against an existing collection.

## Automated check

Run from the repository root with Bash, Docker Compose v2, Git and OpenSSL. Use only a disposable Docker environment. The database lives in memory and no ports are published.

```bash
export DVD_TEST_ROOT="$(openssl rand -hex 24)"
docker compose -f tests/import/compose.yaml up --build --wait
bash tests/import/run.sh
docker compose -f tests/import/compose.yaml down
unset DVD_TEST_ROOT
```

The runner uses committed HEAD. It creates a separate random database and account, checks a first import with an invalid year and both incremental imports, changes the first year in a truncated file and verifies rollback. It removes its temporary database, account and source copy on exit. DVD_TEST_COMPOSE is reserved for an equivalent isolated test stack with db and web services.

The XML import regression workflow builds the disposable stack on pushes to test, main or codex/import-tests and on pull requests targeting test or main. It requires read access to repository contents only.

Regression cases include duplicate IDs, an unexpected collection child, rollback after an earlier profile changes, and hidden owned titles in both JSON endpoints. A second table prefix simulates MyISAM and latin1. The test verifies all 20 converted tables and compares the stored bytes of an accented title with a euro sign before and after migration. This does not cover databases whose contents were stored under the wrong character set.

## Integration process

Start feature/* and fix/* branches from the current test branch. Open pull requests against test. Check PHP syntax and the isolated XML regression suite before integration and verify the resulting test commit. Validate larger synthetic collections on test before proposing a release.

Promote a validated test revision through a separate pull request to main only after explicit approval. Merging code does not authorize deployment or database migration.

For a new profile, the incremental importer checks all cleanup tables and incoming box-parent references in one query. A match triggers normal cleanup. Existing profile updates and complete rebuilds keep their original paths. The test removes two synthetic profiles, adds orphan credits and a tag for one ID, and leaves a child pointing to the other. It verifies rollback on a truncated file and cleanup on retry.

The suite also starts a loopback PHP server on port 8124 in the disposable web container. It checks multipart XML uploads, invalid credentials, missing CSRF tokens, malformed and oversized files, rollback on duplicate IDs, preservation of collection.xml and switching back to the server source.

The installer check uses a second disposable database, a new site folder and a loopback PHP server on port 8125. It verifies preflight, CSRF, rejection of forwarded requests and populated databases, creation of all 20 tables, the installation lock, hashed admin authentication and first XML import.

## Database coverage

GitHub Actions runs the same suite independently on MariaDB 10.11 and MySQL 8.4 with PHP 8.2. The log records the server version and initial session SQL modes. Each job has a private Compose network, temporary database and random test credentials. A failure on one engine leaves the other job running.

## MySQL 8.4

Run from the repository root with Docker Compose v2. The suite uses the committed tree at `HEAD`. The database is temporary and uses the default MySQL SQL modes, including `ONLY_FULL_GROUP_BY`.

```bash
(
  set -e
  export DVD_TEST_ROOT="$(openssl rand -hex 24)"
  export DVD_TEST_COMPOSE=tests/import/compose.mysql.yaml
  trap 'docker compose -f "$DVD_TEST_COMPOSE" down' EXIT
  docker compose -f "$DVD_TEST_COMPOSE" up --build --wait
  bash tests/import/run.sh
)
```

The remote setup test uses a separate database and a loopback PHP server on port 8126. A test-only PHP prepend file simulates HTTPS server metadata outside the web root. The test checks HTTP rejection, session isolation, proof expiry and revocation, CSRF, successful installation and lockout. Real TLS termination and hosting permissions require a deployment check.
