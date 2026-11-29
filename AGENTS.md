# Nova Site - Project Instructions

## Project
- This is a PHP e-commerce website.
- Preserve the existing PHP, CSS, and project structure.
- Inspect existing code before making changes.
- Avoid unnecessary dependencies and rewrites.

## Development
- Explain what you intend to change before major modifications.
- Make focused changes and preserve existing functionality.
- Check PHP syntax after modifying PHP files using `php -l`.
- Run `php tests/run.php` after changing application behaviour; the suites use
  throwaway databases under `.backups/tests/` and never touch `data/shop.sqlite`.
- On this machine PHP lives at `D:\xampp\php\php.exe`.
- Report errors, incomplete work, and tests that could not be run.

## Database and Security
- The project uses SQLite.
- Never commit database files, customer records, credentials, or secrets.
- Do not expose passwords, session data, or private information.
- Do not silently change database schemas or delete stored data. Schema changes
  must be additive, versioned migrations in `inc/db.php` (`migrate_schema()`).
- No accounts are seeded. The first administrator is created at
  `admin/setup.php`, and its password must be changed from Admin → Account
  before public deployment.
- Uploaded product images live in `uploads/products/`; nothing in `uploads/`
  may ever be executable.

## Git and GitHub
- The GitHub repository is taimoorashraf-xo/nova-site.
- The default branch is main.
- Inspect git status before staging changes.
- Show the user the diff before committing.
- Never commit without explicit user approval.
- Never push to GitHub without explicit user approval.
- Never force-push, rewrite published history, or delete branches without approval.
- Never stage secrets, SQLite databases, or unrelated files.
- After changes, summarize modified files and provide the relevant Git commands.
