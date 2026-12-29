# Contributing

Thanks for helping with HAXiam. It wraps [haxcms-php](https://github.com/haxtheweb/haxcms-php) so many people can sign in with their institution's account and each get their own space.

New to HAX development? Start with the [developer onboarding guide](https://github.com/haxtheweb/issues/blob/master/CONTRIBUTING.md), which covers the whole ecosystem. This file covers this repository.

## Where to ask and report

- Bugs and ideas: the [unified issue queue](https://github.com/haxtheweb/issues/issues), not this repository.
- Questions: [Discord](https://discord.gg/aCGxmRHEJP).
- Security problems: never in a public issue. [Report it privately](https://github.com/haxtheweb/issues/security/advisories/new) or email hax@psu.edu; the full policy is the [HAX Security Policy](https://github.com/haxtheweb/issues/blob/master/SECURITY.md).
- Everyone taking part follows the [Code of Conduct](https://github.com/haxtheweb/.github/blob/main/CODE_OF_CONDUCT.md).

Changes to how HAXcms itself behaves (editing, sites, themes, its API) belong in haxcms-php. This repository holds sign-in, per-user spaces, publishing, and the installer and upgrader.

## Set up

You need git, [Composer](https://getcomposer.org/) and PHP 8.3 or newer with the mbstring, xml, curl, zip, gd and openssl extensions.

```bash
git clone https://github.com/haxtheweb/haxiam.git
cd haxiam
composer install
```

That is enough to run the tests. To run HAXiam itself, use a throwaway Ubuntu 24.04 or 26.04 machine and follow [Quick installation](README.md#quick-installation): the installer sets up Apache and PHP-FPM and changes the machine it runs on, so don't run it on your own computer.

## Test

```bash
bash testing/phpExtensionsTest.sh
php testing/azureOIDCTest.php
php testing/liberateSymlinksTest.php
```

Each ends with `ALL PASS`. If you changed the installer and have Docker, `bash testing/docker-test.sh` runs it in a throwaway container and checks that the result answers.

GitHub Actions runs:

- `php-versions`: a syntax check and those tests on PHP 8.3, 8.4, 8.5 and 8.6. A deprecation notice fails it.
- `installers`: the installer on Ubuntu 24.04 and 26.04.
- `nightly`: a full HAXiam with a mock identity provider in place of Azure, checking sign-in, site creation and that people can't reach each other's spaces. It runs on pull requests that touch sign-in, `system/` or the installer. Don't run `testing/nightly/boot.sh` on your own computer.

## Good to know

- The installer's flags and what it promises (such as never overwriting an existing install) are written down in `_contracts/installer_flag_surface.md`. Update it when you change them.
- A change existing installs need goes in a new script in `scripts/upgrade/system/`, named for the version.
- Never commit real tenant IDs, client secrets or anything from `_iamConfig/`.

## Opening a pull request

1. Fork the repository and branch from `master`.
2. Keep the change to one topic, with a title like `[HAXiam] What changed`.
3. In the description, say what changed and why, how you tested it, and link the issue it belongs to by full URL. Put `fixes` keywords and `@mentions` there, not in commit messages.
4. The first time you contribute, a bot asks you to sign the [Contributor License Agreement](https://github.com/haxtheweb/cla/blob/main/CLA.md) with a comment on the pull request.
5. Checks have to pass before review.
