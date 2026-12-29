# Security policy

## Supported versions

Security fixes are made for the [latest release](https://github.com/mrcubus/cube-cms/releases/latest) only. Please update before reporting a problem.

## Reporting a vulnerability

Please **do not open a public issue** and do not publish details before a fix is available.

Report the problem privately on GitHub: open the [Security tab](https://github.com/mrcubus/cube-cms/security) of this repository and choose **Report a vulnerability**. Only the maintainer can read the report. English and German are both fine.

Helpful details:

- the version of CUBE CMS, PHP, the database and the web server
- which account or permission is needed, if any
- the steps to reproduce the problem and what an attacker gains

Please test only on your own installation and leave passwords, keys and personal data out of the report.

CUBE CMS is maintained by one person, so there is no guaranteed response time. If you like, you will be named in the release notes once the problem is fixed.

## What is not a vulnerability

- Templates and rules are PHP code and run with all rights of PHP. Anyone who may edit templates or upload rules can therefore run code on the server. Being able to do so **without** that permission is a vulnerability.
- Templates decide what a website prints. If a template switches off escaping with `'htmlentities' => false`, it can print scripts stored in a field.
- Folders that are open because the web server ignores the `.htaccess` or `web.config` files. See the notes on web servers in the [README](README.md#requirements).

Problems in included software are best reported to its authors. The list is in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md). Please tell us as well if CUBE CMS is affected.
