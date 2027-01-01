# Site Porter for Moodle

Moves a whole Moodle site to another server, and keeps encrypted backups of it: code, added plugins, database, files and configuration.

> **Alpha version.** Try it on a copy before relying on it, and try to restore your backups.

## What it does

- **Transfer.** Makes a package: one or more archives and an installer. Put them in the empty web space of the new server, open the installer with the browser, give it the password and the access data of the new database. Choose between a *test copy* (no emails, scheduled work off) and *replacing* the old site. The address is changed everywhere in the contents.
- **Backups.** Every backup is the whole site and restores itself in the same way. Daily, on chosen days of the week, on a day of the month, or for example on the second and fourth Tuesday. The old ones are deleted by number or by age.
- **Destinations.** This server (with download), FTP and FTPS, SFTP, Amazon S3 and compatible services, Google Drive, Dropbox, OneDrive. Three attempts, and a copy stays here if one does not arrive.
- **Log and emails.** What was done and what went wrong. Emails always, only with errors (the default) or never; to the administrators, to other addresses too, or only to those. They leave with the email settings of the site.
- **Encryption.** Database, uploaded files and configuration are encrypted with a password of yours (AES-256-GCM, key from PBKDF2 with 600,000 rounds). The code of the site is not. **Nobody can recover that password**: without it a backup is useless.
- Made for ordinary hostings: no command line, no root, short steps that are resumed if the server cuts them, little memory.
- English and Italian.

## Requirements

- Moodle from 4.0 to 5.3. Tested on 4.0.5 (PHP 7.4 and 8.0) and 5.3 (PHP 8.4).
- PHP extensions mysqli, openssl, zlib, mbstring, curl; also zip on the new server.

Moodle 4.0 has been out of support for years: there Site Porter is useful to move or save a site as it is.

## Installation

1. Download `tool_siteporter.zip` from the [releases](https://github.com/UncleDan/moodle-tool_siteporter/releases).
2. Site administration → Plugins → Install plugins, and choose the file. Or unpack it in `admin/tool/siteporter` (from Moodle 5.1 `public/admin/tool/siteporter`).
3. Site administration → Server → Site Porter.

Only site administrators can open it. The cron of Moodle must work: without it a package goes on only while its page is open.

## Moodle 5.1 and later

These versions publish only the folder `public`. If the domain of the new server already points to a folder with that name the installer uses it. Otherwise it tries links, then rewrite rules, **and checks with the browser that the private files cannot be read**. If the hosting allows none of them it stops and says what to ask for.

## Limits

- Only MySQL and MariaDB, and the new server needs the same kind.
- The server needs free space about as large as the site while it prepares a package, also when the backup goes elsewhere.
- The new server needs a PHP version suitable for that site: Site Porter moves a site as it is, it does not upgrade it.
- The installer works on empty web spaces and empty databases. It does not overwrite a site.
- The old `.htaccess` at the root is not carried over: its rules often belong to the old server.
- Google Drive, Dropbox and OneDrive need an application registered by you. In this version they have been tested only against simulated answers, **not against the real services**.
- Moodle's own file storage only, not alternative ones such as S3.
- Settings of `config.php` that depend on the server (sessions, caches, paths) are listed at the end, not copied.

## Development

The engine in `classes/engine` knows nothing about Moodle, and is shared with [wp-siteporter](https://github.com/UncleDan/wp-siteporter). `classes/site.php` and `installer/moodle.php` hold all that concerns Moodle. Tests: `vendor/bin/phpunit --testsuite tool_siteporter_testsuite`.

## Licence and name

Site Porter is free software: [GNU GPL, version 3 or later](LICENSE). You can use it, study it, change it and share it, for any purpose, under the terms of that licence; who distributes a changed version must do so under the same licence, keeping the copyright notices.

**The name is not part of the licence.** The name "Site Porter" and its logo, if any, belong to Daniele Lolli (UncleDan). Ask for written consent before using them in the name, or in the promotion, of a commercial product or service, or of a changed version. Saying truthfully that something uses, contains or derives from Site Porter needs no consent. To ask, open an issue.

[phpseclib](https://phpseclib.com) and [constant_time_encoding](https://github.com/paragonie/constant_time_encoding) (both MIT) travel in `lib/`.
