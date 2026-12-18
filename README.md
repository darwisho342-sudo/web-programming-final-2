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

Run the following and open http://127.0.0.1:8082/account.php. On an existing installation rerun schema.sql once to add the admins table. The schema preserves existing data.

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

## Seller and buyer workspace

Sign in as Maya to manage listings. Removing a course archives it so previous purchases and sales records remain valid. Moving a published course to draft hides it from new buyers. Revenue uses the price recorded at purchase.

Sign in as Sam and select a published course in Cart. Complete the simulated checkout, open Purchases and expand Materials. The catalog and full library will be connected when their pages are available.

For local administrator access, register your own account first. From the project root, grant the role using its registered email. Only grant this role to an account you control.

```powershell
$email = Read-Host 'Registered account email'
& "$xampp\php\php.exe" database/grant-admin.php $email
```

Refresh the dashboard. Admins can review published listings and archive them. A display name alone never grants access.

## Integration points for Ziad

Include src/session.php before any HTML. Use currentUser() for public pages and requireUser() for signed-in pages. Link to account.php for sign-in and seller.php for the dashboard. Put the following form on a published course page for eligible buyers.

```php
<form method="post" action="cart.php">
    <?= csrf() ?>
    <input type="hidden" name="course" value="<?= (int)$course['id'] ?>">
    <button name="action" value="add">Add to cart</button>
</form>
```

Keep private files outside public. Include src/access.php and call accessibleMaterial($id) before serving lesson content or downloads. Course owners and purchasers can access all items. Others can only access previews of published courses. Use library.php for the library link. Include csrf() inside every POST form.

## Run the integration tests

Use a separate PowerShell window from the normal server. These commands prepare an isolated database for the test suite, which adds new fictional accounts and purchases on each run. Use a fresh test database for the first run so the Java fixture has material IDs 1 and 2.

```powershell
$xampp = 'D:\xamp'
$env:COURSE_TEST_DB = '1'
(Get-Content database/schema.sql -Raw).Replace('course_commons_v2','course_commons_v2_test') | & "$xampp\mysql\bin\mysql.exe" --host=127.0.0.1 --user=root
& "$xampp\php\php.exe" database/seed.php
& "$xampp\php\php.exe" database/grant-admin.php maya@example.test
& "$xampp\php\php.exe" -S 127.0.0.1:8083 -t public
```

In another terminal at the project root, run `node tests/marketplace.mjs` with Node 20 or newer. Stop the test server with Ctrl+C and close its window when finished.
