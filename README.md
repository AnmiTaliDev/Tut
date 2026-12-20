# Тут

Invitation-only business card website written in PHP.

## Dependencies

- PHP 8.1 or newer
- PHP extensions: `pdo_sqlite`, `gd` (with JPEG support), `mbstring`
- A web server with PHP support (Apache, nginx with PHP-FPM) or the PHP built-in server

## Setup

Point the document root at `public/`. The directories `data/` and `public/uploads/` must be writable by the PHP process.

For a local run:

```
php -S 127.0.0.1:8080 -t public
```

Open `/install.php` in a browser and create the administrator account. The installer creates the database in `data/tut.sqlite` and refuses to run again once a user exists.

Site name, tagline, limits and the source code link are set in `src/config.php`. The link in `source_url` is shown in the page footer and should point to the published source of the running version, as required by the AGPL.

Board settings (welcome message, registration switch, invitation quota and lifetime, page size) are changed in the admin panel.

## Administration

Roles are member, moderator and administrator.

- Moderators: view users, ban and unban members, lock cards, remove photos, read the action log.
- Administrators: everything above, plus roles, passwords, invitation quotas, user deletion, invitation management and settings.

## License

GNU Affero General Public License, version 3 only. See `LICENSE`.
