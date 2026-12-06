# Local development and first installation

## Requirements

- PHP 8.1+, with `pdo_mysql`, `curl`, `mbstring`, `session`, `openssl`, and `fileinfo`.
  Add GD for avatar resizing.
- Composer to install backend dependencies.
- A running MySQL 8+ server. The supplied MySQL schema is not a SQLite schema.
- Bash, `lsof`, `curl`, `ps`, `grep`, `sed`, and standard Unix utilities.
  Use macOS/Linux, or a matching WSL2 environment on Windows.
- Xcode only if building the iOS client; not required for the website.

The scripts do not install PHP, MySQL, Composer, or Xcode. They do not start the
MySQL daemon. Make sure MySQL is running and you have credentials permitted to
create a database and tables. A pre-created EMPTY database also works if your
account has the necessary privileges for the installer statements.

## Recommended: terminal installer

From the root of a newly downloaded project:

```sh
php scripts/install.php
```

This is a CLI-only command, not a webpage. It prompts for:

1. MySQL host, port, database name, username, and password.
2. Unused API, website and admin ports (defaults 8085, 8086 and 8087).
3. An administrator handle, email, and password chosen by you (no fixed password).
4. Whether to include synthetic community posts and comments.

If needed, it offers `composer install` inside `irvkit-server`. It creates an
empty database, imports `irvkit-server/database/schema.sql`, creates your admin,
optionally runs `database/demo.php`, generates a random JWT secret, and writes
`irvkit-server/.env` with owner-only file permissions. It does not save an
`admin_credentials.txt` or print your administrator password.

You do NOT need to copy `.env.example`, manually import SQL, or edit iOS's API
constant when using this flow. Demo content contains made-up authors and no data
from the maintainer's database. Demo author passwords are random and undisclosed.
Use your chosen administrator credentials or register your own account.

For safety, setup refuses an existing API `.env` or a non-empty database. It never
resets an installed database or replaces an existing administrator. If an external
failure leaves partially initialized tables, inspect the new installation database
before retrying; use another empty database rather than deleting real data.

The empty schema includes the current Social posts/comments/reposts tables and
existing core tables. Example/unfinished module migrations remain examples; a
successful installation does not enable features marked Coming soon.

## Start / stop / restart

```sh
bash scripts/dev.sh start
bash scripts/dev.sh status
bash scripts/dev.sh restart
bash scripts/dev.sh stop
```

Open the URL printed by the script. By default, web is <http://127.0.0.1:8086>
and API is <http://127.0.0.1:8085/api/v1>. The installer saves your chosen ports in
`.run/dev.env`; explicit environment variables override those choices:

```sh
API_PORT=9085 WEB_PORT=9086 ADMIN_PORT=9087 bash scripts/dev.sh restart
```

`stop` and `status` inspect saved server PIDs and do not need the previous ports.
Changing ports requires `restart`, as does changing API environment configuration.
An already-running PHP process does not inherit newly exported environment values.
Normal HTML/CSS edits do not require restart. MySQL must remain running.

PHP's API connection values `API_BASE` and `API_BASE_URL` are exported by `dev.sh`.
Web and iOS clients do not connect directly to MySQL. Database credentials belong
only in the API `.env`, which must never be committed.

The API, website and admin UI are all started/stopped by `dev.sh`.
Default ports are 8085, 8086 and 8087 respectively. The installer asks for all
three and saves them in `.run/dev.env`. Existing installations without
`ADMIN_PORT` use 8087; choose a free port when running multiple checkouts:

```sh
ADMIN_PORT=8879 bash scripts/dev.sh restart --local
```

API and website keep their saved ports. The new admin port is remembered too.
All three ports must differ and be free. If you previously started admin manually,
stop that terminal with Ctrl+C before using the same port in this script.
The script does not stop unrelated processes occupying a port.

Startup prints the website and `/login.php` admin addresses. Sign into admin
with the administrator email/password chosen during installation. The admin
receives the selected API address automatically and never connects to MySQL.
`status`, `stop` and `restart` cover all three services; admin logs are in
`logs/admin.log`. There is no browser installer. These are development servers.
For isolated testing use a new checkout, a new database, three unused ports,
and a private browser window (cookies are not isolated by port).

## Test registration/login

Open `/register`, use a new email, enter a matching password of at least 8
characters, check the agreement, and submit. The existing flow redirects to
`/login`. Sign in with the same credentials, verify the profile is accessible,
then sign out. An incorrect password should be rejected, not return
`Upstream not reachable`. Third-party sign-in remains Coming soon.

## Physical phone and iOS

For a physical phone, use one command to detect the computer's LAN IPv4 address,
listen on the LAN, and generate the iOS development address:

```sh
bash scripts/dev.sh restart --lan
```

Connect both devices to the same network and allow local PHP traffic through the
computer firewall. The command prints the phone website and API addresses.
Build/run again in Xcode after this command: address settings are embedded at build
time and do not change inside an already-installed app.

To switch back to simulator/local-only access:

```sh
bash scripts/dev.sh restart --local
```

The selected mode and ports are remembered in `.run/dev.env` (not committed).
Later `start`/`restart` uses that mode. LAN mode re-detects the IP on every start,
so switching Wi-Fi does not leave a stale address in the saved file. You can edit
`API_PORT`, `WEB_PORT`, and `LAN_MODE` in this one local settings file; use 0 for
local-only and 1 for phone/LAN. Run `restart` after editing, then rebuild the app.
No Swift code changes are required. Explicit environment variables override saved
ports. If automatic address detection is unsuitable (for example with a VPN), pin
an address for that invocation:

```sh
CLIENT_HOST=192.168.1.20 bash scripts/dev.sh restart --lan
```

The selected ports use the saved local settings unless overridden. The phone can
open `http://192.168.1.20:8086` with default ports. The script generates
`clients/irvkit-app-ios/Config/Development.local.xcconfig` using the advertised IP
and API port. Open `clients/irvkit-app-ios/Irvkit.xcodeproj`, select the shared `Irvkit` scheme and Debug configuration,
set your own signing team for a physical device, and build/run. Rebuild after
changing IP/port. Grant local-network permission if requested. The project, app target, shared scheme, and home-screen display name are `Irvkit`.
After the rename, close the old Xcode window and open `Irvkit.xcodeproj`.
Bundle Identifiers and `AppConfig.tokenService` retain their previous values to
preserve application identity and keychain compatibility; their legacy spelling
is intentional. Set your own app identity and signing separately for a new
distribution, rather than globally replacing identifiers.

`127.0.0.1` on a real phone refers to the phone itself; `0.0.0.0` is a listening
address, not a destination. The simulator can use loopback. HTTP permission is
limited to the Debug Info.plist. Configure production HTTPS and signing separately
before distributing a Release build. Guest Wi-Fi isolation can prevent LAN access.

Generate only the iOS development address without starting the services:

```sh
bash scripts/dev.sh config --lan
```

## Manual alternative (skip the installer entirely)

1. Run `composer install` inside `irvkit-server`.
2. Create an empty MySQL database, then import `irvkit-server/database/schema.sql`.
3. Copy `irvkit-server/.env.example` to `.env`, fill your own `DB_DSN`, `DB_USER`,
   `DB_PASS`, and a random `JWT_SECRET` (`php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`).
4. Run `bash scripts/dev.sh start` and register an account through the website.

Manual setup does not create an administrator automatically. Do not run the
installer over your manually initialized, non-empty database. `seed.sql` deliberately
contains no shared administrator password. The recommended installer handles these
steps for you and is the normal first-download path.

## Troubleshooting

- Missing prerequisites: install the named PHP extension, Composer, or MySQL; rerun setup.
- Non-empty database / existing `.env`: this is an installation guard. Use `dev.sh`
  for normal use, or a different fresh directory/database for a rehearsal.
- `Upstream not reachable`: start/restart with `dev.sh`; check both service statuses
  and `logs/api.log` / `logs/web.log`. Starting the website alone is insufficient.
- HTTP 500/database error: check MySQL, credentials, and schema import.
- Duplicate email: use another email; this is expected validation.
- Port occupied: choose unused ports. Startup reports conflicts rather than silently
  moving an endpoint. Use `restart` when changing a running configuration.
- GET `/api/v1/me` returns 401 without a login: expected, but not a full auth test.

## Preparing a source release

Only the maintainer runs `export-clean.php`. See [RELEASING.md](RELEASING.md).
Downloading users run `install.php` followed by `dev.sh`, not the export script.

## Check the iOS build without device signing

```sh
xcodebuild -project clients/irvkit-app-ios/Irvkit.xcodeproj -scheme Irvkit -configuration Debug -destination 'generic/platform=iOS' CODE_SIGNING_ALLOWED=NO build
```

The shared `Irvkit` scheme also includes `IrvkitTests` and `IrvkitUITests`.
Their imports, test host and target references use the renamed app module.
This command checks compilation; it does not install the app on a phone or verify
App Store distribution signing.

## A login error followed by a stuck spinner on a phone

First run `bash scripts/dev.sh restart --lan`, open the printed website URL in
phone Safari, then rebuild/run the app in Xcode. Grant local network permission
in iPhone Settings for Irvkit. An installed build pointing to `127.0.0.1` cannot
reach a server running on the Mac. If Safari cannot reach the printed URL, check
Wi-Fi, firewall and client isolation before changing login code.

The login screen keeps a failed request's message below the button and blocks
repeat submissions while a request is active. Loading HUDs are dismissed by their
own operation ID, including when queued behind another message, so a completed
request cannot leave its spinner queued indefinitely. These presentation controls
do not change credential verification, token storage, or server authentication.

## App icon assets

Irvkit uses the approved IK mark for iPhone/iPad, including default, dark and tinted
appearances and the 1024px App Store master. Source assets and all exported sizes
are documented in [branding notes](../docs/branding/README.md). On macOS, regenerate
with `swift scripts/generate-ios-icons.swift`. Users installing the project do not
need to run this command: the generated asset catalog is included in the source.
Rebuild/run in Xcode to replace the installed phone icon.

### The website opens in phone Safari but the app cannot connect

The website port and API port are separate. First open the printed API address
with `/me` appended (for example `http://192.168.1.20:8085/api/v1/me`) in phone
Safari. A JSON authentication error without a token is expected and proves that
the API port is reachable; the website alone only checks its own port.

Rebuild/run after `restart --lan`; the installed app does not read the Mac's current
configuration dynamically. In a Debug build, expand Connection details under the
login error and compare its actual embedded URL with the terminal output.

Check Local Network access in iPhone Settings for the installed app identity.
Safari and native URLSession requests have different local-network privacy rules,
so a successful Safari request does not prove that the app has access. If access
is already enabled, check any per-app wireless-data restrictions, VPN/network
filters, and whether the embedded API address is current. A networking error is
not an invalid-password response; do not change database or authentication rules
to hide it. OS permissions cannot be silently enabled by application code.

The login screen uses the website IK logo and slate/light palette. Failed sign-in
requests show one persistent inline error rather than a second duplicate toast.
Local-server errors include targeted guidance and an Open Settings action.

Apple reference: https://developer.apple.com/documentation/technotes/tn3179-understanding-local-network-privacy

## Menu and sign out

The menu button is in the leading (upper-left) navigation position, matching the
left drawer. The drawer's Sign out button calls the existing `AppSession.signOut()`
to clear local session/keychain state and returns to the login screen. This is the
same local sign-out behavior already used in the settings view; it does not delete
the account or change server authentication rules. Login uses the IK brand without
extra welcome headings.

The optional `MenuSignOutTests` UI integration test creates a temporary account,
checks menu placement, signs out and relaunches to verify persistence is cleared.
It skips unless the test runner is explicitly given `IRVKIT_UI_TEST_API_URL`.
Run it only against a local test server, preferably an isolated database.

## Authentication page presentation

Login, registration and password reset share `IrvkitAuthStyle` for the website's
light background, slate text/buttons, white cards and outlined inputs. The two
secondary forms use standard navigation titles rather than duplicate large headings.
Registration's legal agreement uses a checkbox and naturally wrapping text links.
Google/Apple/GitHub registration buttons are disabled and marked Coming soon;
they do not open the unimplemented provider URLs. Email registration validation,
submission, legal sheets and password-reset requests are unchanged.


## Website SEO

Set `SITE_URL` in the web PHP process environment to the public website origin
(for example `https://irvkit.com` for the official site). The web client does not
load this value from `.env` automatically. Other deployments should use their own
domain. Set this explicitly behind a reverse proxy so canonical links keep HTTPS.
Without it, URLs use the request host and protocol; loopback hosts are marked
`noindex` and disallowed by robots.txt.

`/robots.txt` and `/sitemap.xml` are served through the web front controller.
Configure production Apache/Nginx to forward missing files to `public/index.php`,
as with `/download` and `/services`. The sitemap contains only the four public
marketing pages. Account and community pages use `noindex`; authentication and
API behavior is unchanged. The old `/seo/sitemap.xml.php` endpoint remains valid.

After deployment, check canonical URLs and share image URLs on the public domain,
then submit `/sitemap.xml` in Google Search Console. Search Console verification
and sitemap submission require access to the website owner's account.
