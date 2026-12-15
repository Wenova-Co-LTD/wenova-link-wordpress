# Wenova Link for WordPress

WordPress plugin that connects a site to [Wenova Link](https://wenovalink.com) and lets administrators send real SMS from **Settings → Wenova Link**.

- **Plugin slug:** `wenova-link`
- **Version:** 1.0.0
- **License:** GPL-2.0-or-later
- **Repository:** https://github.com/Wenova-Co-LTD/wenova-link-wordpress
- **Scope:** Single-site WordPress installs (Multisite / network activation is **not** certified in 1.0.0)

This repository contains only the WordPress plugin (API connector). The Wenova Link backend is separate.

## Features

- Save API Key / Token without echoing it back into HTML or JavaScript
- Configure the Sender ID approved for your Wenova Link account
- Send one real SMS at a time (Lao, Thai, English)
- Server-side HTTPS via `wp_remote_post()` to `https://apimicroservices.wenova.fun/sms/package`
- JSON body uses `header`, `phoneNumber`, `message`, `token`, and `usePackage: true`

## Requirements

- WordPress 6.0+ (tested on 7.2 in the project lab)
- PHP 7.4+
- A Wenova Link account with Token, approved Sender ID, and SMS package

## Install

```bash
./scripts/build.sh
```

Upload `dist/wenova-link.zip` via **Plugins → Add New → Upload Plugin**, then open **Settings → Wenova Link**.

**Do not symlink this repository into `wp-content/plugins`.**

## Tests

```bash
php tests/run.php
```

## Docs

- `docs/api.md` — API contract notes
- `docs/submission.md` — WordPress.org packaging steps
- `docs/security-review.md` — security notes (public summary)
- `.security-audit/` — detailed audit evidence (local only; not in ZIP)

## Submission readiness

See `.security-audit/08-pre-submission-closeout.md` for the current READY / NOT READY decision and remaining owner inputs (WordPress.org contributor username, Terms/Privacy URLs, live SMS confirmation).
