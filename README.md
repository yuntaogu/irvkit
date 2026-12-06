# Irvkit

A shared PHP API, a PHP website, and a native iOS client.

## Screenshots

### Web community
![Irvkit web homepage](home.png)
![Irvkit web community](docs/screenshots/social.png)

### Administration

![Irvkit admin dashboard](docs/screenshots/admin_dashboard.png)

### Native iOS app

<p>
  <img src="docs/screenshots/IOS_Login.png" alt="Irvkit iOS sign in" width="240">
  <img src="docs/screenshots/IOS_Home.png" alt="Irvkit iOS home" width="240">
  <img src="docs/screenshots/IOS_Profile.png" alt="Irvkit iOS profile" width="240">
</p>

### Settings

<img src="docs/screenshots/setting.png" alt="Irvkit settings" width="360">

## First installation (terminal only)

Install PHP 8.1+, Composer, and MySQL 8+. Start MySQL first. The startup scripts
use Bash and Unix command-line tools (macOS/Linux; Windows users can use WSL2).
PHP needs `pdo_mysql`, `curl`, `mbstring`, `session`, `openssl`, and `fileinfo`;
GD is needed for avatar resizing.

From the project root:

```sh
php scripts/install.php
```

Follow the prompts for your MySQL connection, an empty database name, the API,
website and admin ports, and your own administrator account. If Composer dependencies are
missing, the installer offers to install them. It then creates the database,
imports the schema, optionally adds synthetic showcase content, generates a random
JWT secret, and writes your private `.env`. **No manual SQL import is required.**
The installer runs in the terminal, never in a browser. It will not overwrite an
existing API `.env` or import into a non-empty database.

Start the API, website and admin services:

```sh
bash scripts/dev.sh start
```

Open the printed website URL (default <http://127.0.0.1:8086>). Sign in using the
administrator credentials you chose, or register a new account.
The admin login URL is also printed (default http://127.0.0.1:8087/login.php);
use the administrator created during installation. The example
community authors have random undisclosed passwords, not shared demo logins.

```sh
bash scripts/dev.sh status
bash scripts/dev.sh restart
bash scripts/dev.sh stop
```

For iOS, open `clients/irvkit-app-ios/Irvkit.xcodeproj` and select the shared
`Irvkit` scheme. The app display name is Irvkit.
For a real phone, run `bash scripts/dev.sh restart --lan` first, then rebuild/run
the app. The script detects the computer's LAN IP; do not put `127.0.0.1` into a
phone's API address. Use `restart --local` to switch back to local/simulator mode.

For custom ports, iOS / real-phone access, manual setup, and troubleshooting:
[Development guide](scripts/DEVELOPMENT.md).

For the project owner only: [Exporting a clean source tree](scripts/RELEASING.md).
People downloading the project do not need to run the export script.

## License

MIT. See [LICENSE](LICENSE).
