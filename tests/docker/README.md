# Docker live-test stand

Boots a disposable Joomla + MariaDB environment, installs the plugin from the
repository working tree and enables it.

## Requirements

- Docker Desktop (Windows/macOS) or Docker Engine + Compose (Linux)

## Run

Windows:

```
tests\docker\run-live-test.bat
```

Linux / macOS:

```
bash tests/docker/run-live-test.sh
```

When it prints `SUCCESS`:

- Site: <http://localhost:8080>
- Admin: <http://localhost:8080/administrator> — `admin` / `admin12345678`

Then create an article (Content → Articles → New), optionally put a
`{preferredsource}` shortcode in the text, publish it to the main menu or open
it directly, and verify the badge renders and links to
`https://google.com/preferences/source?q=<your-domain>`.

By default the stand runs `joomla:5` on port 8080. To test on Joomla 6 in
parallel, override via environment variables and a separate project name:

```
set JOOMLA_IMAGE=joomla:6
set JOOMLA_PORT=8081
docker compose -p preferredsources-j6 up -d
```

Note: `php cli/joomla.php extension:install --path=...` proved unreliable in
the official Joomla images (it fails with a generic error). If that happens,
install `dist/plg_content_preferredsources-<version>.zip` through the admin
UI (System → Install → Extensions) — that path is always reliable. After
enabling the plugin, clear `administrator/cache/autoload_psr4.php` (or
System → Clear Cache) so the namespace map is rebuilt.

## Teardown

```
docker compose -f tests/docker/docker-compose.yml down -v
```
