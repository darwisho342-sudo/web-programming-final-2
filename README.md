# Course Commons

[Student-to-student course marketplace](https://github.com/darwisho342-sudo/web-programming-final-2)

## Local setup

Start MySQL in XAMPP. Open PowerShell in the repository root. Adjust the XAMPP path if needed. This creates a separate course_commons_v2 database. The sample loader runs only before any accounts exist.

```powershell
$xampp = 'D:\xamp'
Get-Content database/schema.sql | & "$xampp\mysql\bin\mysql.exe" --host=127.0.0.1 --user=root
& "$xampp\php\php.exe" database/seed.php
```

The default local database login is root with an empty password. For a custom login use the corresponding MySQL client options and set DB_USER and DB_PASSWORD for PHP. Keep credentials out of Git.

This first milestone provides the database and sample data. Once public/index.php is added, run the following and open http://127.0.0.1:8082/.

```powershell
& "$xampp\php\php.exe" -S 127.0.0.1:8082 -t public
```

## Fictional accounts for local testing

| Name | Email | Password | Starting state |
| --- | --- | --- | --- |
| Maya Chen | maya@example.test | DemoMaya42! | Three published courses and one draft |
| Sam Lee | sam@example.test | DemoSam42! | Empty library |

Both accounts can buy and sell. Use these credentials only in a local demonstration.

## Development plan

| Stage | Omar (omar branch) | Ziad (zyad branch) |
| --- | --- | --- |
| Accounts and catalog | Database, sample data, registration, sign-in and sessions | Site layout, theme, catalog search, sorting, details and previews |
| Selling | Dashboard, listing editor, drafts, publishing, ownership checks | Material editor, lesson ordering, preview selection and file handling |
| Buying | Cart, simulated checkout, purchase records, access checks | Library, lesson viewer, completion tracking and filters |
| Improvements | Admin tools, seller sales summary and integration tests | Saved courses, star reviews, mobile and keyboard tests |

Each person tests their own work and reviews the other branch. Merge shared dependencies into main before starting dependent features. Keep individual commits focused on one working change.

For the demonstration, publish a Java course as Maya. As Sam, find it by search, open the preview, verify full content is locked and editing is forbidden, then purchase it. Sign out and back in to confirm library access persists.

[Ziad's first task](docs/ziad-catalog.md)
