# Google Preferred Sources (Joomla! Content Plugin)

[Українською](README.uk.md)

[![Release](https://img.shields.io/github/v/release/bshumylo/Joomla-Google-Preferred-Sources)](https://github.com/bshumylo/Joomla-Google-Preferred-Sources/releases/latest)
![Joomla](https://img.shields.io/badge/Joomla-5.x%20|%206.x-blue)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green)](LICENSE)

A native Joomla! 5 / 6 content plugin that adds the official **Google "Preferred sources"** badge to your articles. The badge links readers to the [Google source preferences tool](https://www.google.com/preferences/source) with your domain preselected, so they can mark your site as a preferred source in Google Search (Top Stories, AI Mode, AI Overviews).

Reference: [Google Search Central — Preferred sources](https://developers.google.com/search/docs/appearance/preferred-sources)

## Features

- Official Google badge images bundled for 17 languages (light and dark styles, retina `@2x` variants), selected automatically to match the page language with an English fallback.
- Automatic light/dark badge that follows the visitor's colour scheme (`prefers-color-scheme`), or a forced light/dark style.
- Automatic placement per article: after the title, before the text, or after the text — plus per-article manual placement with the `{preferredsource}` shortcode.
- Customisable width (80–676 px), alignment (left / centre / right), outer margin, extra CSS class, and target domain.
- Optionally shown in category blog, featured and archive listings.
- No external dependencies, no remote requests at runtime — pure native Joomla plugin (DI service provider, `SubscriberInterface` events, overridable layout).
- Ships with `en-GB` and `uk-UA` translations.

## Requirements

- Joomla! 5.x or 6.x
- PHP 8.1 or newer

## Installation

1. Download the latest `plg_content_preferredsources-x.y.z.zip` from the [Releases](../../releases) page.
2. In the Joomla administrator go to **System → Install → Extensions** and upload the zip.
3. Go to **System → Manage → Plugins**, find **Content - Google Preferred Sources**, enable it and configure it.

## Updates

Joomla offers new versions in **System → Update → Extensions** through the update server ([`update.xml`](https://github.com/bshumylo/Joomla-Google-Preferred-Sources/blob/main/update.xml)). Release notes are available with the changelog button next to the version number in **System → Manage → Extensions** ([`changelog.xml`](https://github.com/bshumylo/Joomla-Google-Preferred-Sources/blob/main/changelog.xml)).

## Configuration

All options live in the plugin settings (**System → Manage → Plugins → Content - Google Preferred Sources**):

| Option | Default | Description |
| --- | --- | --- |
| Site domain | *(empty)* | Domain preselected in the Google tool. Empty = current site domain. |
| Automatic position | After the article text | `After title`, `Before text`, `After text`, or shortcode-only. |
| Show in blog and featured listings | No | Also render the badge for items in category blog / featured / archive views. |
| Badge language | Automatic | Match the page language, or pin one of the 17 available languages. |
| Badge style | Automatic | Follows the visitor's dark/light mode, or forced light / dark artwork. |
| Badge width (px) | 240 | Display width, 80–676 px (native size is 338 px). |
| Outer margin | *(empty)* | CSS margin around the badge, e.g. `24px 0`. |
| Alignment | Left | Left, centre or right. |
| Open in a new tab | Yes | Adds `target="_blank" rel="noopener noreferrer"`. |
| Additional CSS class | *(empty)* | Extra class(es) on the badge wrapper. |

### Shortcode

Editors can place the badge anywhere inside an article text:

```
{preferredsource}
{preferredsource width=200 align=center style=dark lang=uk margin="24px 0"}
```

Supported attributes: `width` (or `size`), `align` (`left|center|right`), `style` (`auto|light|dark`), `lang` (badge language code), `margin` (CSS margin, quote values with spaces). When a shortcode is present in an article, the automatic placement is skipped for that article to avoid duplicates.

### Template override

The badge markup can be overridden per template by copying `tmpl/default.php` to:

```
templates/<your-template>/html/plg_content_preferredsources/default.php
```

## Notes on eligibility

Only domain-level and subdomain-level sites appear in Google's source preferences tool. Check that your site is listed by entering it in the [tool's search box](https://www.google.com/preferences/source). Displaying the badge does not by itself guarantee inclusion — see Google's documentation.

## Trademark and asset notice

The badge images in `media/badges/` are provided by Google for the purpose of promoting the "Preferred sources" feature and are the property of Google LLC. They are **not** covered by this project's GPL license. "Google" and the Google logo are trademarks of Google LLC. This project is not affiliated with or endorsed by Google.

## Development

- `tests/standalone_logic_test.php` — dependency-free logic tests: `php tests/standalone_logic_test.php`
- `tests/docker/` — a Docker Compose stand (Joomla + MariaDB) for a live end-to-end check; see `tests/docker/README.md`.
- `bash build/build.sh` (or `build/build.ps1` on Windows) builds the installable zip into `dist/`.

Releases are automated: when a new `<version>` reaches `main` (with `update.xml` and `changelog.xml` bumped too), CI creates the `vX.Y.Z` tag and a GitHub release with the zip. Pushing a matching `vX.Y.Z` tag works as well.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Author

**Bohdan Shumylo** — [github.com/bshumylo](https://github.com/bshumylo)

## License

GNU General Public License v2.0 or later — see [LICENSE](LICENSE).

© 2026 Bohdan Shumylo
