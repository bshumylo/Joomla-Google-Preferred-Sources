<?php

/**
 * @package     PreferredSources
 * @subpackage  plg_content_preferredsources
 *
 * @copyright   (C) 2026 Bohdan Shumylo. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace Bshumylo\Plugin\Content\Preferredsources\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\AfterDisplayEvent;
use Joomla\CMS\Event\Content\AfterTitleEvent;
use Joomla\CMS\Event\Content\BeforeDisplayEvent;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;

/**
 * Content plugin that renders the official Google "Preferred sources" badge
 * in com_content articles, either automatically (configurable position) or
 * via the {preferredsource} shortcode.
 *
 * @see https://developers.google.com/search/docs/appearance/preferred-sources
 *
 * @since 1.0.0
 */
final class Preferredsources extends CMSPlugin implements SubscriberInterface
{
    /**
     * Autoload the plugin language files.
     *
     * @var    boolean
     * @since  1.0.0
     */
    protected $autoloadLanguage = true;

    /**
     * Shortcode pattern: {preferredsource} with optional key=value attributes,
     * e.g. {preferredsource width=200 align=center style=dark lang=uk}
     *
     * @var    string
     * @since  1.0.0
     */
    private const SHORTCODE_REGEX = '/{preferredsource\b([^}]*)}/i';

    /**
     * Badge languages shipped by Google (folder names under media/badges).
     *
     * @var    string[]
     * @since  1.0.0
     */
    private const BADGE_LANGUAGES = [
        'da', 'de', 'en', 'es', 'et', 'fi', 'fr', 'hi', 'iw', 'ja',
        'ko', 'no', 'pt-br', 'ru', 'sv', 'tr', 'uk',
    ];

    /**
     * Returns the events this plugin subscribes to.
     *
     * @return  array<string, string>
     *
     * @since   1.0.0
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare'       => 'handleContentPrepare',
            'onContentAfterTitle'    => 'handleAfterTitle',
            'onContentBeforeDisplay' => 'handleBeforeDisplay',
            'onContentAfterDisplay'  => 'handleAfterDisplay',
        ];
    }

    /**
     * Replaces the {preferredsource} shortcode inside the article text.
     *
     * @param   ContentPrepareEvent  $event  The event instance.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function handleContentPrepare(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();

        if (!isset($item->text) || strpos($item->text, '{preferredsource') === false) {
            return;
        }

        // Outside the site HTML document (feeds, API, admin) just strip the shortcode.
        if (!$this->isSupportedContext($event->getContext()) || !$this->isHtmlSite()) {
            $item->text = (string) preg_replace(self::SHORTCODE_REGEX, '', $item->text);

            return;
        }

        // Mark the item so the automatic position skips it (avoids duplicates).
        $item->preferredSourcesShortcodeUsed = true;

        $item->text = (string) preg_replace_callback(
            self::SHORTCODE_REGEX,
            fn (array $matches): string => $this->renderBadge($this->parseShortcodeAttributes($matches[1])),
            $item->text
        );
    }

    /**
     * Renders the badge after the article title.
     *
     * @param   AfterTitleEvent  $event  The event instance.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function handleAfterTitle(AfterTitleEvent $event): void
    {
        if ($this->isAutoPosition('afterTitle', $event->getContext(), $event->getItem())) {
            $event->addResult($this->renderBadge());
        }
    }

    /**
     * Renders the badge before the article text.
     *
     * @param   BeforeDisplayEvent  $event  The event instance.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function handleBeforeDisplay(BeforeDisplayEvent $event): void
    {
        if ($this->isAutoPosition('beforeDisplay', $event->getContext(), $event->getItem())) {
            $event->addResult($this->renderBadge());
        }
    }

    /**
     * Renders the badge after the article text.
     *
     * @param   AfterDisplayEvent  $event  The event instance.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function handleAfterDisplay(AfterDisplayEvent $event): void
    {
        if ($this->isAutoPosition('afterDisplay', $event->getContext(), $event->getItem())) {
            $event->addResult($this->renderBadge());
        }
    }

    /**
     * Checks whether the badge must be auto-rendered at the given position.
     *
     * @param   string  $position  Position being rendered.
     * @param   string  $context   The content context.
     * @param   object  $item      The content item.
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    private function isAutoPosition(string $position, string $context, object $item): bool
    {
        if ($this->params->get('auto_position', 'afterDisplay') !== $position) {
            return false;
        }

        if (!$this->isSupportedContext($context) || !$this->isHtmlSite()) {
            return false;
        }

        // The editor placed the shortcode manually — do not duplicate.
        if (!empty($item->preferredSourcesShortcodeUsed)) {
            return false;
        }

        return true;
    }

    /**
     * Checks the content context against the plugin configuration.
     *
     * @param   string  $context  The content context, e.g. com_content.article.
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    private function isSupportedContext(string $context): bool
    {
        $article  = ['com_content.article'];
        $listings = ['com_content.category', 'com_content.featured', 'com_content.archive'];

        $allowed = (int) $this->params->get('show_in_listings', 0)
            ? array_merge($article, $listings)
            : $article;

        return \in_array($context, $allowed, true);
    }

    /**
     * Checks that we are rendering the site HTML document.
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    private function isHtmlSite(): bool
    {
        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return false;
        }

        return $app->getInput()->get('format', 'html', 'cmd') === 'html';
    }

    /**
     * Parses shortcode attributes like: width=200 align=center style=dark lang=uk
     *
     * @param   string  $attributeString  Raw attribute part of the shortcode.
     *
     * @return  array<string, string>
     *
     * @since   1.0.0
     */
    private function parseShortcodeAttributes(string $attributeString): array
    {
        $attributes = [];

        // Values may be quoted ("24px 0", allows spaces) or bare (200, dark, uk).
        if (preg_match_all('/(\w+)\s*=\s*(?:"([^"]*)"|([\w#.%-]+))/', $attributeString, $pairs, PREG_SET_ORDER)) {
            foreach ($pairs as $pair) {
                $value = ($pair[3] ?? '') !== '' ? $pair[3] : $pair[2];

                $attributes[strtolower($pair[1])] = strtolower(trim($value));
            }
        }

        return $attributes;
    }

    /**
     * Builds the badge HTML using the (overridable) plugin layout.
     *
     * @param   array<string, string>  $overrides  Optional shortcode attribute overrides.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function renderBadge(array $overrides = []): string
    {
        $displayData = $this->buildDisplayData($overrides);

        if ($displayData === null) {
            return '';
        }

        $path = PluginHelper::getLayoutPath('content', 'preferredsources', 'default');

        ob_start();
        include $path;

        return (string) ob_get_clean();
    }

    /**
     * Collects and sanitises everything the layout needs.
     *
     * @param   array<string, string>  $overrides  Optional shortcode attribute overrides.
     *
     * @return  array<string, mixed>|null  Null when the badge cannot be rendered.
     *
     * @since   1.0.0
     */
    private function buildDisplayData(array $overrides): ?array
    {
        // 1. Target domain: configured value or the current host.
        $domain = trim((string) $this->params->get('domain', ''));

        if ($domain === '') {
            $domain = (string) Uri::getInstance()->getHost();
        }

        // Keep only a safe hostname (strip scheme/path if the admin pasted a URL).
        $domain = (string) preg_replace('~^[a-z][a-z0-9+.-]*://~i', '', $domain);
        $domain = explode('/', $domain)[0];
        $domain = (string) preg_replace('/[^A-Za-z0-9.-]/', '', $domain);

        if ($domain === '') {
            return null;
        }

        // 2. Badge language.
        $language = strtolower((string) ($overrides['lang'] ?? $this->params->get('badge_language', 'auto')));

        if ($language === 'auto' || !\in_array($language, self::BADGE_LANGUAGES, true)) {
            $language = $this->resolveBadgeLanguage();
        }

        // 3. Style, width, alignment, margin (shortcode overrides win over params).
        $style = strtolower((string) ($overrides['style'] ?? $this->params->get('badge_style', 'auto')));

        if (!\in_array($style, ['auto', 'light', 'dark'], true)) {
            $style = 'auto';
        }

        $width = (int) ($overrides['width'] ?? $overrides['size'] ?? $this->params->get('badge_width', 240));
        $width = max(80, min(676, $width ?: 240));

        $align = (string) ($overrides['align'] ?? $this->params->get('badge_align', 'left'));

        if (!\in_array($align, ['left', 'center', 'right'], true)) {
            $align = 'left';
        }

        $margin = $this->sanitizeMargin((string) ($overrides['margin'] ?? $this->params->get('badge_margin', '')));

        $mediaBase = Uri::root(true) . '/media/plg_content_preferredsources/badges/' . $language . '/';

        // 'auto' renders the light badge and switches to dark via
        // <source media="(prefers-color-scheme: dark)"> in the layout.
        $variant = $style === 'dark' ? 'dark' : 'light';

        return [
            'link'       => 'https://google.com/preferences/source?q=' . urlencode($domain),
            'domain'     => $domain,
            'src'        => $mediaBase . 'badge_' . $variant . '.png',
            'srcset'     => $mediaBase . 'badge_' . $variant . '.png 1x, ' . $mediaBase . 'badge_' . $variant . '@2x.png 2x',
            'darkSrcset' => $style === 'auto'
                ? $mediaBase . 'badge_dark.png 1x, ' . $mediaBase . 'badge_dark@2x.png 2x'
                : '',
            'width'      => $width,
            // Native badge aspect ratio is 338x106.
            'height'     => (int) round($width * 106 / 338),
            'align'      => $align,
            'margin'     => $margin,
            'newTab'     => (bool) $this->params->get('open_new_tab', 1),
            'cssClass'   => trim((string) $this->params->get('css_class', '')),
        ];
    }

    /**
     * Allows only a plain CSS margin value (lengths, percentages, auto),
     * e.g. "24px 0", "1.5rem auto". Anything else becomes an empty string.
     *
     * @param   string  $margin  Raw margin value.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function sanitizeMargin(string $margin): string
    {
        $margin = trim($margin);

        if ($margin === '' || \strlen($margin) > 60) {
            return '';
        }

        return preg_match('/^-?[0-9a-z.%]+(\s+-?[0-9a-z.%]+){0,3}$/i', $margin) ? $margin : '';
    }

    /**
     * Maps the current document language to an available badge language.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    private function resolveBadgeLanguage(): string
    {
        $tag = strtolower($this->getApplication()->getLanguage()->getTag());

        // Full-tag matches first (pt-BR), then special cases, then the primary subtag.
        if (\in_array($tag, self::BADGE_LANGUAGES, true)) {
            return $tag;
        }

        $primary = explode('-', $tag)[0];

        $map = [
            'he' => 'iw',
            'nb' => 'no',
            'nn' => 'no',
            'pt' => 'pt-br',
        ];

        $primary = $map[$primary] ?? $primary;

        return \in_array($primary, self::BADGE_LANGUAGES, true) ? $primary : 'en';
    }
}
