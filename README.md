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

Run the following and open http://127.0.0.1:8082/account.php. On an existing XAMPP installation rerun the schema command above before opening the updated workspace. It adds the profile, account status, moderation, receipt, coupon and sign-in fields without clearing existing data. The conditional ALTER statements target MariaDB, tested on 10.11. Skip the seed command if your database already has users.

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

## Seller and buyer workspace

Sign in as Maya to manage listings. Removing a course archives it so previous purchases and sales records remain valid. Moving a published course to draft hides it from new buyers. Revenue uses the price recorded at purchase.

Sign in as Sam and select a published course in Cart. Complete the simulated checkout, open Purchases and expand Materials. The catalog and full library will be connected when their pages are available.

For local administrator access, register your own account first. From the project root, grant the role using its registered email. Only grant this role to an account you control.

```powershell
$email = Read-Host 'Registered account email'
& "$xampp\php\php.exe" database/grant-admin.php $email
```

Refresh the dashboard. Admins can review published listings and archive them. A display name alone never grants access.

## Workspace features

- **Profile** supports name, email, password and photo changes. To change the email or password, enter the current password. Sessions expire after 30 minutes of inactivity. Five failed sign-ins for an email and IP address trigger a temporary limit within a 15-minute window.
- **Dashboard** filters listings by title and status. Copy details starts a draft without copying lessons. Restoring a listing returns it to draft. An administrator must restore moderated listings.
- **Listing editor** keeps a recovery copy in this browser for each account and listing, including one new-course slot. Save draft or publish to update the database. Discard the backup on a shared device before leaving.
- **Sales reports** shows the last 14 days, 12 weeks or 12 months, including the current period. Download the selected period as CSV.
- **Admin** manages accounts, subjects, listings and percentage coupons and shows purchase records. Admins cannot suspend another administrator. Coupons apply across the marketplace until disabled.
- **Cart** applies one coupon per order and rounds the discounted price of each item to cents. Free orders still create enrollments. Open Purchases to print receipts. Earlier purchases have individual receipts because the previous database did not record order groups.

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
