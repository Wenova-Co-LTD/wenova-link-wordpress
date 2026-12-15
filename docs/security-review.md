# Wenova Link WordPress plugin — security review

Date: 2026-12-15  
Scope: this repository’s WordPress connector only  
**Out of scope:** Wenova Link backend / API server hardening (not reviewed here)

This document does **not** claim the plugin is 100% secure or that it will pass WordPress.org review.

## Confirmed findings

| ปัญหา | ระดับความรุนแรง | ไฟล์และบรรทัด | หลักฐาน/เงื่อนไข | วิธีแก้ | ผลทดสอบหลังแก้ |
| --- | --- | --- | --- | --- | --- |
| Dedupe ส่งซ้ำมี race (get then set transient) ทำให้ request id เดียวกันถูก claim พร้อมกันได้ | Medium | `includes/class-wenova-link-options.php` (เดิม ~168–179) | Static review: `get_transient` แล้วค่อย `set_transient` ไม่ atomic; impact = ส่ง SMS ซ้ำ/หักแพ็กเกจเมื่อ double-submit พร้อมกัน | เปลี่ยนเป็น `add_option()` atomic + ตรวจรูปแบบ request id | Offline: claim ครั้งที่ 2 ล้มเหลว. Runtime WP 7.2: `dedupe_atomic_ok` |
| ช่องข้อความ/เบอร์/Token รับ array/object แล้วถูกบังคับเป็น string ว่างโดยเงียบๆ | Low | `includes/class-wenova-link-validator.php`, `includes/class-wenova-link-handlers.php` | Static + unit: ส่ง array เข้า validator; impact = พฤติกรรมคลุมเครือ / ข้าม intent ของ blank-keep token | `require_string()` ปฏิเสธ non-string ก่อนประมวลผล | Unit: rejects array phone/message/token. Runtime: array message ไม่เรียก HTTP |
| ข้อความจาก API (`message` / `resultDesc`) ถูกนำไปใส่ notice โดยยังไม่ strip HTML | Low | `includes/class-wenova-link-api-response.php` | Static: sprintf API strings ลง notice; HTML ถูก `esc_html` ตอนแสดง แต่ควร strip ก่อนเก็บ | `sanitize_notice_text()` (strip tags, จำกัดความยาว) | Unit: `<script>` ถูกตัดจากข้อความผู้ใช้. Runtime: notice XSS stripped |
| `wp_json_encode()` ล้มเหลวอาจส่ง body ไม่ถูกต้อง | Low | `includes/class-wenova-link-api-client.php` | Static: ไม่ตรวจค่า `false` จาก encode | Fail closed — ไม่ยิง HTTP และแจ้ง transport error | Covered by code path; encode ของ payload ปกติผ่านอยู่แล้ว |
| Inline `onsubmit=confirm(...)` ในหน้า admin | Info/Low | `includes/class-wenova-link-admin.php` | Static: inline JS ใน markup | ย้ายไป `assets/js/admin.js` + `wp_localize_script` | Plugin UI ใช้ data-attribute + JS |
| บังคับตรวจ `REQUEST_METHOD === POST` และ unknown action | Info | `includes/class-wenova-link-handlers.php` | Defense in depth | เพิ่ม method check + default unknown action | Runtime: GET ไม่ mutate options |

## สิ่งที่ยืนยันว่าปลอดภัยในขอบเขตปลั๊กอิน (ไม่ใช่ finding)

| หัวข้อ | หลักฐาน |
| --- | --- |
| ไม่มี REST / AJAX / admin-post สาธารณะสำหรับส่ง SMS | Grep: ไม่มี `register_rest_route` / `wp_ajax_` / `admin-post`; runtime: `no_plugin_rest_routes` |
| Handler ตรวจ `manage_options` ฝั่งเซิร์ฟเวอร์ | `class-wenova-link-handlers.php`; runtime subscriber → blocked |
| CSRF: nonce แยกตาม action + `check_admin_referer` | save / remove / send; runtime bad/missing nonce → blocked |
| Token ไม่ถูก echo ใน HTML/JS | `value=""` เสมอ; localize ส่งแค่ configured bool; runtime `token_not_in_html` |
| Options `autoload` ปิด | `add_option(..., 'no')` + `force_no_autoload`; DB: `off` |
| Token ไม่โผล่ใน `/wp/v2/settings` | Runtime REST dump ไม่มี option name/token |
| Endpoint คงที่, HTTPS, `sslverify=true`, `redirection=0`, timeout 15s | `class-wenova-link-api-client.php` + unit mock assertions |
| ไม่เรียก API ตอน activate / เปิดหน้า settings / บันทึก key | ไม่มี HTTP ใน activate/render/save paths |
| HTTP 200 อย่างเดียว ≠ สำเร็จ | Unit: `{}` และ `success:true` ไม่มี `resultCode` → unconfirmed |
| ไม่มี secret ใน source/ZIP | Secret-pattern scan บน ZIP: ไม่พบ hardcoded credentials |
| Multisite: ใช้ `get_option` ต่อไซต์ (ไม่ใช่ `site_option`) | Key ไม่แชร์ข้าม site โดยดีไซน์ WP; uninstall ลบเฉพาะ blog ปัจจุบัน |

## ข้อสงสัย / ยังไม่ยืนยันในสภาพแวดล้อมนี้

| รายการ | เหตุผล |
| --- | --- |
| ความปลอดภัยของ Wenova backend / tenant isolation ที่ API | นอกขอบเขต repo นี้ — ปลั๊กอินเป็น HTTP client เท่านั้น |
| Race ภายใต้ object-cache ที่ไม่ consistent ข้าม PHP workers | แก้ด้วย `add_option` ระดับ DB แล้ว; ไม่ได้ทดสอบ load แบบหลายเครื่อง |
| PHPCS/WPCS full ruleset | ยังไม่ได้ติดตั้ง `wpcs` ในเครื่องนี้; ใช้ Plugin Check 2.2.0 แทน |
| Terms / Privacy URLs ใน `readme.txt` | ยังเป็น PENDING — ไม่ใช่ช่องโหว่โค้ด แต่บล็อกการยื่น |
| WordPress.org contributor username | ยังเป็น TBD |
| Live SMS กับ production token | ไม่ได้ยิง production โดยตั้งใจ |

## คำสั่งและผลที่รันจริง

```text
php -l   → ผ่านทุกไฟล์ PHP (PHP 8.6.0)
php tests/run.php → ผ่าน รวม security regressions
WordPress 7.2 + WP-CLI runtime checks:
  subscriber_blocked, bad_nonce_blocked, missing_nonce_blocked
  token_not_in_html, rest_settings_no_token, autoload_disabled
  dedupe_atomic_ok, api_not_called_on_bad_phone / incomplete / array message
  no_plugin_rest_routes
./scripts/build.sh → dist/wenova-link.zip (~0.02 MB)
wp plugin check wenova-link (packaged ZIP, Plugin Check 2.2.0) → Success: Checks complete. No errors found.
```

## ไฟล์ที่เปลี่ยนในรอบนี้

- `includes/class-wenova-link-options.php` — atomic dedupe, force autoload off
- `includes/class-wenova-link-validator.php` — require_string, sanitize_notice_text
- `includes/class-wenova-link-handlers.php` — POST-only, type checks, unknown action
- `includes/class-wenova-link-api-client.php` — JSON encode fail-closed
- `includes/class-wenova-link-api-response.php` — sanitize API-derived notice text
- `includes/class-wenova-link-admin.php` — request id hardening, remove inline confirm
- `assets/js/admin.js` — confirm + submit lock
- `tests/bootstrap.php`, `tests/run.php` — stubs + security regressions
- `docs/security-review.md` — รายงานนี้
- `dist/wenova-link.zip` — rebuild

## สถานะ ZIP สำหรับยื่น

| รายการ | สถานะ |
| --- | --- |
| Runtime security hardening ในแพ็กเกจ | พร้อมใช้งานทดสอบ |
| Plugin Check บน ZIP | ควรผ่านหลัง rebuild ล่าสุด |
| พร้อมยื่น WordPress.org | **ยังไม่พร้อม** — ขาด Contributors จริง, Terms/Privacy URL จริง, และหลักฐานส่ง SMS จริง |

Backend Wenova **ไม่ได้** รับการรับรองความปลอดภัยจากรีวิวนี้

## Operational note (environment)

During this review a WordPress `--force` plugin install against a **symlink** from `wp-content/plugins/wenova-link` into this repository deleted development files (including `.git`). Runtime plugin code with security fixes was retained from the package tree and missing repo scaffolding was restored. **Do not symlink this repo into WordPress plugins.** Always install from `dist/wenova-link.zip`.
