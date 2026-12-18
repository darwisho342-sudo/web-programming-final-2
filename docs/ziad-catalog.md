# First task for Ziad

After Omar merges the database setup into main, accept the GitHub invitation and clone the repository on your computer. Open the cloned folder in VS Code.

```powershell
git clone https://github.com/darwisho342-sudo/web-programming-final-2.git
Set-Location web-programming-final-2
git switch -c zyad
git config --local user.name kzyad3337-web
git config --local user.email "REPLACE_WITH_YOUR_OWN_VERIFIED_GITHUB_EMAIL"
```

Replace the email placeholder before running the last command. Sign in to GitHub with your own account.

## Paste this into Codex

I am Ziad, working on the zyad branch of Course Commons. Check the current branch and existing changes first. Read README.md, database/schema.sql, database/seed.php and src/database.php. Preserve all existing work. Help me implement and understand the first catalog milestone in PHP, HTML, CSS and vanilla JavaScript. Use the existing db() PDO connection. Use the README instructions for local setup on my own computer.

1. Build a responsive homepage and catalog at public/index.php with a reusable header, accessible light/dark toggle and course cards showing title, subject, seller and price. Use public/css/app.css for shared styles, public/css/catalog.css for cards and public/js/theme.js for theme persistence.
2. Implement server-side search by course title or category and sorting by newest or price in src/catalog.php. Use prepared statements, allowlisted sorting, escaped output and a clear empty state. Show only published courses.
3. Add public/course.php?id=... with public/css/course.css. Show title, description, price, seller and ordered materials. Only fetch content for preview items. Show locked lesson titles without exposing paid content in HTML or JavaScript. Return 404 for drafts and unknown IDs. Leave authentication, cart and checkout to Omar. Keep other files unchanged.
4. Run PHP syntax checks and test desktop and mobile. Verify three published cards, Java search, Design subject search, price ordering, no results, hidden draft, preview access and locked solutions. Show me the results and explain each change. Let me review and commit each working step myself. Do not commit or push for me.

## After reviewing and committing your work

Run git push -u origin zyad and open a pull request into main. Include the tests you ran.
