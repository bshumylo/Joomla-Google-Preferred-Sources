# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-07-25

### Added

- Initial release for Joomla! 5 / 6.
- Official Google "Preferred sources" badge bundled for 17 languages (light/dark, 1x/2x).
- Automatic light/dark badge following the visitor's colour scheme (`prefers-color-scheme`), with forced light/dark options.
- Automatic badge placement: after title, before text, after text, or shortcode-only.
- `{preferredsource}` shortcode with `width`/`size`, `align`, `style`, `lang`, `margin` attributes.
- Automatic badge language matching the page language (with English fallback).
- Width, alignment, outer margin, style, domain, new-tab and CSS-class options.
- Optional rendering in category blog, featured and archive listings.
- Overridable layout (`tmpl/default.php`).
- `en-GB` and `uk-UA` translations.
- Standalone logic tests and a Docker live-test stand.
