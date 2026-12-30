# CUBE CMS

CUBE CMS is a self-hosted, open-source content management system written in plain **PHP** with **MySQL/MariaDB**. You define the content types, the fields and the markup. CUBE takes care of editing, permissions, approvals, versions and caching.

There are no themes, and you need neither Composer nor Node.js to run it.

![Editing an article in the CUBE CMS backend, with title, URL, rich text and paragraphs](_dev/readme/backend.png)

[Features](#features) · [Requirements](#requirements) · [Installation](#installation) · [Templates](#templates) · [API](#api) · [Updating](#updating) · [Development](#development) · [Security](#security) · [License](#license)

## Features

**Content**

- Your own content types and media folders, each with its own fields and form layout
- Field types for text (plain or rich text), numbers, dates, selections, coordinates, files, thumbnails, links and relations
- Pages built from reusable paragraphs
- Thumbnails with crop, focus point and watermark
- An action field that fetches data from an external service into the form

**Editorial work**

- Workflows that define which status changes are allowed and which need approval
- Approval processes with several steps and reviewers
- Check-out: edit a working copy while the published version stays online
- Version history with comparison and restore, trash, scheduled publishing

**Websites**

- Templates in plain PHP and HTML, with a small set of functions
- Lists with filters across relations, sorting and paging
- Page cache, with separate cache times for parts of a page

**Administration**

- Several separate sites (clients) in one installation
- Roles with permissions per content type, media folder and template folder
- Two-factor authentication, optional or mandatory
- Rules: your own PHP functions that change values on saving
- JSON API with signed tokens
- Backend in German, English and French

## Requirements

| | |
|---|---|
| PHP | 8.1 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json` and `session` |
| Recommended | `gd` or `imagick` for thumbnails, `curl` for the action field, `zlib` |
| Database | MariaDB 10.3 or newer, or MySQL 5.7.7 or newer |
| Web server | Apache 2.4 with `mod_rewrite` and `AllowOverride All` |

IIS and nginx need extra setup. On IIS, the included `web.config` files protect the folders, but you have to add the URL rewriting for `/admin/` yourself. On nginx, you add both; the `LIESMICH.txt` in the package lists the rules to start from. Test the protection on your own server.

## Installation

1. Download the package `cube-<version>-<date>.zip` from the [latest release](https://github.com/mrcubus/cube-cms/releases/latest). The "Source code" archives also contain development files.
2. Upload the contents of the folder in the package to your web server, **including hidden files**. The `.htaccess` files protect folders such as `templates/` and `rules/`.
3. Give the web server write access to `media/`, `cache/` and `templates/`, and during the installation to `admin/include/` and `install/` if possible.
4. Create an empty database.
5. Open `https://www.example.com/install/` and follow the steps.
6. Delete the `install/` folder.

The installer creates two accounts: a super administrator, who manages clients, and an administrator, who builds the first site. Log in at `/admin/`.

Use HTTPS, and enter SMTP details if you want CUBE to send invitations and password links.

## Templates

A template is PHP code that you edit in the backend. This one prints an article:

```php
<h1><?php cbData(['field' => 'title']); ?></h1>
<time><?php cbData(['field' => 'onlinedate', 'format' => 'd.m.Y']); ?></time>
<?php cbData(['field' => 'text', 'htmlentities' => false]); ?>
```

A list uses a query, which defines the content types to read from:

```php
<?php cbTemplate(['template' => 'article_list', 'query' => 'articles', 'sort' => 'onlinedate', 'order' => 'desc', 'max' => 10]); ?>
```

The template `article_list` repeats everything between the two markers:

```php
<ul>
<!-- CUBECMS: loop start -->
    <li><?php cbData(['field' => 'title']); ?></li>
<!-- CUBECMS: loop end -->
</ul>
```

| Function | Purpose |
|---|---|
| `cbData()` | Prints a field, escaped by default and formatted on request |
| `cbRaw()` | Returns the unescaped values of an entry as an array or JSON |
| `cbTemplate()` | Includes another template, once or as a list |
| `cbList()` | Returns details about the current list, such as the position or the number of hits |

Pages are requested as `index.php?client=1&id=101` or `index.php?client=1&url=my-article`. Short URLs are up to you, using rewrite rules of your web server.

> [!WARNING]
> Templates and rules are PHP code and run with all rights of PHP on the server. Only let people you trust edit them.

## API

Other programs can read, create, change and delete entries through `/admin/api/v2/post.php`. Requests are authorised with a JWT (RS256), and the permissions of the user in the token apply.

```bash
curl -H "Authorization: Bearer $TOKEN" "https://www.example.com/admin/api/v2/post.php?cid=3"
```

Lists can be paged, sorted and filtered, and files can be uploaded. Changes to content types that use check-out are not possible through the API.

## Updating

1. Back up the database and all files.
2. Read the notes on the new version in the [releases](https://github.com/mrcubus/cube-cms/releases) and in the `LIESMICH.txt` of the package (in German).
3. Save `admin/include/config.php`, delete the `admin/` folder on the server, upload the new files and put `config.php` back. Keep the contents of `media/`, `templates/` and `rules/`. Do not upload `install/`.
4. Open `/admin/`. If the database has to change, log in as super administrator and run the update shown there. Until then, the website shows a maintenance page.

## Development

| Folder | Contents |
|---|---|
| `index.php` | Entry point of the website |
| `admin/src/` | Classes, namespace `Cube\` |
| `admin/tpl/` | Views of the backend |
| `admin/function/` | Functions with the prefix `cb` |
| `admin/frontend/` | Functions for templates |
| `admin/migrations/` | Database changes |
| `install/` | Installer |
| `_dev/` | Tests and release script |

Comments in the code are in German. The tests need PHP and a local MariaDB, by default with the user `root` without a password on `127.0.0.1` (other access: `CUBE_TEST_DB_HOST`, `CUBE_TEST_DB_USER`, `CUBE_TEST_DB_PASSWORD`). They use a temporary folder and their own databases, which are deleted afterwards:

```bash
php _dev/tests/run.php              # all tests
php _dev/tests/run.php website -v   # a single test with details
```

The package is built with PowerShell on Windows: `powershell -ExecutionPolicy Bypass -File _dev\build-release.ps1`

## Security

Please report vulnerabilities privately, as described in [SECURITY.md](SECURITY.md).

## License

Copyright (C) Daniel Smolcic

CUBE CMS is free software under the [GNU Affero General Public License, version 3](LICENSE) (AGPL-3.0-only), with an
[additional permission for templates, rules and content](LICENSE-EXCEPTION.md). It comes without any warranty.

- You may use, change, sell and share it, also commercially.
- If you share a modified version or offer it to users over a network, you must make its source code available under the same license.
- Your own templates, rules, designs and content remain yours. You do not have to publish them.

Software by other authors that is included is listed in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
