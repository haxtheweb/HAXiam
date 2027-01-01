[![Project Status: Active – The project has reached a stable, usable state and is being actively developed.](https://www.repostatus.org/badges/latest/active.svg)](https://www.repostatus.org/#active)
[![PHP versions](https://github.com/haxtheweb/haxiam/actions/workflows/php-versions.yml/badge.svg?branch=master)](https://github.com/haxtheweb/haxiam/actions/workflows/php-versions.yml?query=branch%3Amaster)
[![License](https://img.shields.io/github/license/haxtheweb/haxiam)](https://github.com/haxtheweb/haxiam/blob/master/LICENSE)
[![Contributor Covenant](https://img.shields.io/badge/Contributor%20Covenant-2.1-4baaaa.svg)](https://github.com/haxtheweb/.github/blob/main/CODE_OF_CONDUCT.md)
[![Community Support](https://badgen.net/badge/support/community/cyan?icon=awesome)](https://github.com/haxtheweb/.github/blob/main/SUPPORT.md)
[![Discord](https://badgen.net/badge/icon/discord?icon=discord&label)](https://discord.gg/aCGxmRHEJP)
[![#HAXTheWeb](https://img.shields.io/badge/-HAXTheWeb-999999FF?style=flat&logo=data:image/svg%2bxml;base64,PHN2ZyBpZD0iZmVhMTExZTAtMjEwZC00Y2QwLWJhMWQtZGZmOTQyODc0Njg1IiBkYXRhLW5hbWU9IkxheWVyIDEiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyIgdmlld0JveD0iMCAwIDE4NC40IDEzNS45NyI+PGRlZnM+PHN0eWxlPi5lMWJjMjAyNS0xODAwLTRkYzItODc4NS1jNDZlZDEwM2Y0OTJ7ZmlsbDojMjMxZjIwO308L3N0eWxlPjwvZGVmcz48cGF0aCBjbGFzcz0iZTFiYzIwMjUtMTgwMC00ZGMyLTg3ODUtYzQ2ZWQxMDNmNDkyIiBkPSJNNzguMDcsODMuNDVWNTVIODYuMnY4LjEzaDE2LjI2djQuMDdoNC4wN1Y4My40NUg5OC40VjY3LjE5SDg2LjJWODMuNDVaIi8+PHBvbHlnb24gcG9pbnRzPSIxNTMuMTMgNjMuNyAxNTMuMTMgNTEuMzkgMTQwLjU0IDUxLjM5IDE0MC41NCAzOS4wOSAxMjcuOTUgMzkuMDkgMTI3Ljk1IDI2Ljc5IDEwMi43OCAyNi43OSAxMDIuNzggMzkuMDkgMTE1LjM2IDM5LjA5IDExNS4zNiA1MS4zOSAxMjcuOTUgNTEuMzkgMTI3Ljk1IDYzLjcgMTQwLjU0IDYzLjcgMTQwLjU0IDc2IDEyNy4zNiA3NiAxMjcuMzYgODguMyAxMTQuNzggODguMyAxMTQuNzggMTAwLjYxIDEwMi4xOSAxMDAuNjEgMTAyLjE5IDExMi45MSAxMjcuMzYgMTEyLjkxIDEyNy4zNiAxMDAuNjEgMTM5Ljk1IDEwMC42MSAxMzkuOTUgODguMyAxNTIuNTQgODguMyAxNTIuNTQgNzYgMTY1LjcyIDc2IDE2NS43MiA2My43IDE1My4xMyA2My43Ii8+PHBvbHlnb24gcG9pbnRzPSIzMy4xMyA2My43IDMzLjEzIDUxLjM5IDQ1LjcyIDUxLjM5IDQ1LjcyIDM5LjA5IDU4LjMxIDM5LjA5IDU4LjMxIDI2Ljc5IDgzLjQ4IDI2Ljc5IDgzLjQ4IDM5LjA5IDcwLjg5IDM5LjA5IDcwLjg5IDUxLjM5IDU4LjMxIDUxLjM5IDU4LjMxIDYzLjcgNDUuNzIgNjMuNyA0NS43MiA3NiA1OC44OSA3NiA1OC44OSA4OC4zIDcxLjQ4IDg4LjMgNzEuNDggMTAwLjYxIDg0LjA3IDEwMC42MSA4NC4wNyAxMTIuOTEgNTguODkgMTEyLjkxIDU4Ljg5IDEwMC42MSA0Ni4zMSAxMDAuNjEgNDYuMzEgODguMyAzMy43MiA4OC4zIDMzLjcyIDc2IDIwLjU0IDc2IDIwLjU0IDYzLjcgMzMuMTMgNjMuNyIvPjwvc3ZnPg==)](https://haxtheweb.org/)

# I AM..
The two most powerful words to follow that which represents you. Your image in the world. Your voice. Your ability to set your own agenda. Not who others say you are. Not who WE are, but who I am. We empower individuals to have their own voice, their own platform, be whoever they need to say they are in the world.

## Code
This is a packaging wrapper for HAXcms to to allow anyone to spawn their own microsite management platform. The intention is that HAXcms microsites can be published to the publishing directory. This directory can define multiple forms of publishing endpoint, all of which are static HAXcms microsites.

This is *not* container based and is instead closer to a WordPress / Drupal concept known as "multi-site" where all of the code is pegged to one code base.

### Advantages
- Easy to maintain, upgrade 1 package in 1 location, everything is upgraded to match
- Upgrade all sites at the same time
- Everything under one directory tree
- Single sign on documented for Azure AD / OpenIDConnect

### Disadvantages
- Scale (theoretically..) however this is mitigated by everything being static files with minimal PHP endpoints
- Security (technically write access to one is write access to all at server level, application manages access)
- Upgrading 1 site means upgrading all sites (some people want them to be locked in time for stability)

## Quick installation
```bash
sudo git clone https://github.com/haxtheweb/haxiam.git /var/www/iam
sudo bash /var/www/iam/scripts/install/haxiam-install.sh
```

## Installation
HAXiam installs on Ubuntu 26.04 and 24.04, with the PHP that ships with each (8.5 and 8.3). The installer above detects which one it is on; each release also has its own script:
```bash
sudo bash scripts/install/ubuntu26.04.sh
```

## Configuration
After installation make sure you review the files created in the _config/ directory. These files are commented heavily as to what they do. You can see the two main ones under `system/boilerplate/systemsetup` but let the system install so that you can modify them in the appropriate location.

## Organization-wide skeletons (shared templates)
HAXiam supports shared skeleton templates for all users through a centralized organization directory:

- Shared org templates: `_iamConfig/skeletons`
- User-private templates remain in each user's own config space

Skeleton resolution order is:

1. `users/<username>/_config/user/skeletons` (private user skeletons)
2. `users/<username>/_config/skeletons` (user instance skeletons)
3. `_iamConfig/skeletons` (organization-wide shared skeletons)
4. `cores/HAXcms-1.x.x/system/coreConfig/skeletons` (core defaults)

This preserves private user-created templates while allowing admins to publish templates to everyone.

### Version-control workflow for shared skeletons
Recommended pattern: manage `_iamConfig/skeletons` as its own Git repository (or a submodule) so teams can push/pull template updates without versioning sensitive `_iamConfig` files.

1. Create a repository for shared skeleton JSON files (example: `haxiam-skeletons`).
2. Clone it into `_iamConfig/skeletons` in your HAXiam deployment.
3. Add/update `*.json` skeleton files, commit, and push.
4. On each HAXiam deployment, run `git pull` in `_iamConfig/skeletons` to deploy template updates for all users.

If you prefer tracking this in the main HAXiam repository, update `.gitignore` carefully so only `_iamConfig/skeletons` is versioned and other `_iamConfig` files remain ignored.

## Plugins

Site owners turn plugins on in Site Settings › Plugins. What they can choose from, and any key a plugin needs, is set once for the whole instance, in `_iamConfig/iamConfig.php` or `/var/IAMCONFIG.php` (after `$HAXCMS` exists, so inside the `if`):

```php
if ($HAXCMS) {
  $HAXCMS->config->pluginOverrides = array(
    'sitePlugins' => array('log', 'nasa', 'youtube', 'forms'),
    'settings' => array(
      'youtube' => array('apiKey' => 'KEY'),
    ),
  );
}
```

- **`sitePlugins`** lists the plugins site owners are offered. Without it they are offered `log` and `nasa`. A site that already has another plugin on keeps it. `array('webhooks' => false)` instead offers everything but the ones named.
- **`settings`** sets a plugin's settings for everyone, by the names in the plugin's own settings form. They win over a site's own value, leave the site's form, and are never sent to a browser or written into anyone's space.
- **A plugin that needs a key is hidden until its key is here**, and turning it on is refused. Take the key away and the plugin stops and hides; put it back and it works again on the sites that had it on.
- YouTube, Vimeo, Flickr, Giphy and Unsplash keys in `_iamConfig/config.json` still give everyone those searches without a plugin. Once a key is set here and the plugin is offered, only sites that turn the plugin on have that search.
- The Workbench's own Plugins page stays hidden, because it is for the whole install.

An upgrade never changes your `_iamConfig/iamConfig.php`, so add this by hand. It needs a haxcms-php core with [haxtheweb/issues#3561](https://github.com/haxtheweb/issues/issues/3561).

## Login link on a site

A site's owner can show visitors a small "Log in" link (Site settings, SEO). On the open, private and vanity addresses it goes to `login.php` with the page in `return`, so people sign in on campus and come back to the page they were on. Someone who can edit the site lands on its editing address, anyone else on its public page. Only pages of sites on this HAXiam are accepted in `return`, never another address. There is nothing to set up.

## Mail

Plugins such as Forms can email a site's owner through one mail server for the instance:

```php
if ($HAXCMS) {
  $HAXCMS->config->mail = array(
    'host' => 'smtp.example.edu',
    'username' => 'hax',
    'password' => 'PASSWORD',
    'fromAddress' => 'hax@example.edu',
    'fromName' => 'HAX',
  );
}
```

`port` is 587 and `security` is `starttls` unless you set them. Links in the messages go to the editing address (`IAM_PROTOCOL`, `IAM_EMPOWERED` and `IAM_BASE_DOMAIN`). A setting that is not right turns mail off and is named in the PHP error log.

## Scheduled jobs

Some plugins do work on a schedule: Forms deletes answers older than a site keeps them, and Publish Scheduler publishes pages at the times their authors set. On HAXiam system cron starts that work for everyone. The installer sets it up. On a server that was installed before this, run it once:

```bash
sudo bash /var/www/iam/scripts/utilities/schedule-jobs.sh
```

It writes `/etc/cron.d/haxiam-schedules`, and leaves that file alone once it is there. Every five minutes the core looks at each person's space and opens only the ones with something due. Nothing a visitor or site owner does starts a job.

- What went wrong is in the system log: `journalctl -t haxiam-schedules`.
- To see one person's jobs: `sudo -u www-data php /var/www/iam/cores/HAXcms-1.x.x/system/backend/php/scripts/run-schedules.php --list --iamUser=<name>`.
- To stop them, delete the line that starts with `*/5` but keep the file, so an install does not write it again.
- Times are in the time zone PHP is set to on the command line (`date.timezone`).

It needs a haxcms-php core with [haxtheweb/issues#3581](https://github.com/haxtheweb/issues/issues/3581).

## Vanity domains
A "vanity domain" is a custom domain (e.g. `haxtheweb.org`) that serves a single site out of a HAXiam deployment, instead of being reached via `https://your-iam-domain/<user>/sites/<site>/`. `haxtheweb.org` itself is served this way and has always worked correctly because its vhost follows the pattern below.

### The correct pattern
When adding a new vanity domain, create an Apache vhost whose `DocumentRoot` points **directly at the site's real path** inside `users_sites` (never a separate shallow alias/symlink directory outside of it), and grant `AllowOverride All` on the shared `users_sites` root so the site's own `.htaccess` is honored. For example:
```apache
ServerAdmin webmaster@localhost
ServerName <vanity-domain>
DocumentRoot /var/www/oer/<iam-username>/sites/<site-machine-name>/
SetEnv HAXSITE_BASE_URL /
<Directory /var/www/oer/>
        Options Indexes FollowSymLinks
        Header set Access-Control-Allow-Origin "*"
        AllowOverride All
</Directory>
```
Key points:
- `DocumentRoot` is the real `users_sites/<user>/sites/<site>/` path, not a separate symlinked directory elsewhere on disk (e.g. under a different vhost's docroot). Apache's `<Directory>` matching happens against the canonicalized (symlink-resolved) path, so directives attached to a shallow alias won't apply to the real target.
- `SetEnv HAXSITE_BASE_URL /` tells HAXcms it's being served at the domain root instead of under `/<user>/sites/<site>/`, so the `<base>` tag and routing resolve correctly.
- `AllowOverride All` must be granted on the shared `users_sites` root (not just the leaf site directory), so the site's own `.htaccess` pretty-URL rewrite rules are honored for deep links (e.g. `/some-page`), not just the homepage.

### Generating a vhost stanza
Use `scripts/utilities/vanity-domain-vhost.sh` to print a ready-to-review vhost stanza following this pattern for any existing user/site:
```bash
bash scripts/utilities/vanity-domain-vhost.sh <iam-username> <site-machine-name> <vanity-domain> [ssl-cert-path] [ssl-key-path]
```
This only prints the suggested stanza to the console - it does not write any file or touch your live Apache configuration. Review the output, adjust SSL paths as needed, then add it to your own vhost file (e.g. `/etc/apache2/sites-available/<domain>.conf`) and enable/reload Apache yourself.

After enabling, verify both the homepage and a deep link resolve dynamically (e.g. `https://<domain>/` and `https://<domain>/some-page`).

## Browser cache headers

Built HAX modules (`build/es6/...`) are cached by browsers for 30 days, and the magic script (`build.js`) is revalidated on every load. The core's `.htaccess` sets both. `build.js` carries a build ID that makes a browser refetch the modules after a deploy (haxtheweb/issues#2961). Revalidation needs real validators from Apache: no faked `Last-Modified` and no stripped ETags. The core's lifetimes also need to reach the browser: a server-wide `Header set Cache-Control "max-age=..."` inside a `<FilesMatch>` block is applied after the core's `.htaccess` and replaces them, so it has to be `Header setifempty`. ELMS:LN-era tuning (`zzz_performance.conf`) did all three.

```bash
sudo bash scripts/utilities/check-cache-headers.sh                     # scan the config Apache loads
sudo bash scripts/utilities/check-cache-headers.sh --url https://<host>/cdn/core/   # also probe the live core
sudo bash scripts/utilities/check-cache-headers.sh --fix               # repair the offending lines, configtest, reload
```

`--fix` keeps a `.haxiam-bak` copy of each file it changes and restores them if `configtest` fails. The installer and upgrader run the scan as a report-only step.

### The `/cdn/core/` path

HAXiam serves the core from `/cdn/core/`, set in `_iamConfig/iamConfig.php` (`$HAXCMS->cdn`). The docroot's `cdn/` folder holds two links to the same core: `core` (used by HAXiam) and `1.x.x` (kept for published sites that name it). Browsers that visited while built files went out with no `Cache-Control` and a faked 2009 `Last-Modified` treat those copies as fresh for years under `/cdn/1.x.x/`. They never ask the server, so no header change reaches them, and `/cdn/core/` steps past them once. An install made before this change keeps `/cdn/1.x.x/` in its `_iamConfig/iamConfig.php` (installs never overwrite that file). To move it, run from the docroot's `cdn/` folder:

```bash
ln -sn ../../../iam/cores/HAXcms-1.x.x core     # same target as the 1.x.x link
curl -sI https://<host>/cdn/core/build.js        # expect 200, Cache-Control: public, max-age=0
sudo sed -i "s#'/cdn/1.x.x/'#'/cdn/core/'#" /var/www/iam/_iamConfig/iamConfig.php
```

Then reload PHP-FPM, and clear the anonymous page cache if it is on: cached pages still name `/cdn/1.x.x/`.

## Security

Recurring security audits of this repo start from `SECURITY-AUDIT.md` (read order, scope, commands, regression guards, reporting convention); the current audit state lives in `security_best_practices_report.md`. Report vulnerabilities privately per the HAX policy (see `haxcms-php/SECURITY.md`), never as public issues.
