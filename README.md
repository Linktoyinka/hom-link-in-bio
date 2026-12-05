# Link in Bio (House of Om)

Client work for House of Om (houseofom.com), built through Invade Marketing. Live at houseofom.com/links/.

A WordPress plugin that replaces a paid link-in-bio service with a page on the client's own website (houseofom.com/links/). The marketing team edits it themselves, without wp-admin access.

## What it does

- **The public page:** buttons, ticket cards, trainings, social icons and tabs, in selectable themes, with share pop-ups. Link previews (Open Graph images) are fetched by themselves.
- **A branded sign-in and dashboard** at /links-login/ and /links-dashboard/, for a custom "Link manager" role. Editors manage links there and never see wp-admin.
- **wp-admin pages** in standard WordPress style (Overview, Links, Settings), with a native editor.
- **Clean removal:** deactivating removes the pages and the role, and its users become Subscribers.
- **Speed:** PageSpeed mobile 100 with tracking on. Analytics load after the first tap or 3.5 seconds, whichever comes first.
- **Upgrades:** replacing the plugin by upload keeps all data and the role.

## Structure

- `hom-links.php`: bootstrap.
- `includes/setup.php`: pages, rewrite rules and the role.
- `includes/page.php`: the public page.
- `includes/dashboard.php`: the front-end dashboard for Link managers.
- `includes/admin.php`: the wp-admin screens.
- `includes/data.php`: storage and defaults.
- `includes/icons.php`: the SVG icon set.

Author: Invade Marketing. Developer: Abdullahi Afolabi.
