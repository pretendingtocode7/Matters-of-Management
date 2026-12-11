# Matters of Management website

The custom code behind the Matters of Management WordPress site.

| Folder | What it is |
|---|---|
| `themes/matters-of-management` | Block theme: colours, fonts, header, footer and page templates. |
| `plugins/mom-core` | Plugin: speaking calendar, published works, partner network, contact form, settings, site setup, security defaults and the GitHub updater. |
| `tools` | `build_content.py` writes the starter page content; `check_versions.py` keeps version numbers in step. |

## Installing on a site

1. Copy `themes/matters-of-management` into `wp-content/themes/` and `plugins/mom-core` into `wp-content/plugins/`.
2. In wp-admin, activate the theme under **Appearance → Themes**, then the plugin under **Plugins**.
3. Activating the plugin creates the standard pages and sets the home page. **Settings → Matters of Management** shows what it did and holds the contact details and the AI assessment link.

Setup only adds pages. It never overwrites or deletes one that already exists.

## Editing the site

| To change | Go to |
|---|---|
| Text and layout on a page | **Pages**, then edit in the WordPress editor |
| Speaking calendar | **Speaking → Add speaking engagement**. Past dates move to "Past engagements" on their own |
| Books, articles and features | **Published works** |
| Partner network | **Partner network** |
| Articles | **Posts** (shown on the Insights page) |
| Menu, header and footer | **Appearance → Editor** |
| Email, phone, LinkedIn, AI assessment link | **Settings → Matters of Management** |

Dashed "To fill in" boxes on pages are notes for the site owner. Delete each one once it is dealt with.

## Security and updates

- **WordPress, plugins and themes** update automatically. The plugin switches on automatic updates for all of them. Add `define( 'MOM_DISABLE_AUTO_UPDATES', true );` to `wp-config.php` to manage updates by hand.
- **This theme and plugin** update from GitHub releases in this repository, through the normal **Dashboard → Updates** screen.
- **Checks on every change and every Monday**: GitHub Actions runs PHP syntax checks on PHP 8.1 and 8.3 plus the WordPress security sniffs (output escaping, input sanitizing, nonces, safe SQL, PHP compatibility). Dependabot keeps the workflow tools current.
- **Site hardening in the plugin**: XML-RPC off, no username listing for logged-out visitors, no theme or plugin file editing from wp-admin, security headers on every page.
- **No third-party libraries or external scripts.** Fonts are bundled with the theme. The contact form emails messages and stores nothing in the database.

Custom code is not covered by anyone else's security team. The checks above catch common mistakes automatically, but when WordPress announces a breaking or security-related change, the code here still needs a person (or Claude) to review it.

### Releasing a new version

1. Change the version number in three places to the same value: the header and `MOM_CORE_VERSION` in `plugins/mom-core/mom-core.php`, and the header of `themes/matters-of-management/style.css`.
2. Commit and push to `main`.
3. On GitHub, open **Actions → Release → Run workflow**. It builds `mom-core.zip` and `matters-of-management.zip` and publishes them as release `v<version>`. Pushing a tag such as `v1.0.1` does the same thing.
4. Sites pick the update up within six hours, or at once from **Dashboard → Updates → Check again**.

### If this repository is private

The live site needs permission to read releases. Create a fine-grained personal access token with read-only **Contents** access to this repository only, and add it to `wp-config.php` on the server:

```php
define( 'MOM_GITHUB_TOKEN', 'paste-token-here' );
```

Never commit the token. If the repository is renamed or moved, also set `define( 'MOM_GITHUB_REPO', 'owner/name' );` and update the `Update URI` lines in the plugin and theme headers.

## Third-party assets

Inter is licensed under the SIL Open Font License 1.1.

## AI readiness assessment

The assessment is its own plugin, `plugins/mom-ai-assessment/`, so it can be installed and updated on any WordPress site with or without the rest of this project. Add it to a page with `[ai_readiness_assessment]` (the site's AI assessment page uses the earlier name, `[mom_assessment]`, which still works). Its settings are under Settings → AI Readiness Assessment. The original questions, score summaries and next steps are in `assets/assessment-data.js`. They can be changed in wp-admin on the Wording tab of that settings screen; only the changed lines are saved (in the `mom_aia_wording` option) and plugin updates leave them alone.

It updates the same way as the theme and the core plugin: each release attaches `mom-ai-assessment.zip`, and the new version shows on Dashboard → Updates.

`python3 tools/build_assessment.py` builds the same assessment as one standalone HTML file in `dist/`, for sharing outside the site.

## Service pages

Each service has its own page at `/services/<slug>/`, a child of the Services page. The list of services is `SERVICES` in `tools/build_content.py` and the copy for each page is in `tools/service_details.py`. To add a service, add it to both, add its title to `mom_seed_pages()` in `plugins/mom-core/includes/setup.php`, and run `python3 tools/build_content.py`.
