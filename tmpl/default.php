<?php

/**
 * Badge layout. Override it in your template:
 * templates/<your-template>/html/plg_content_preferredsources/default.php
 *
 * Available: $displayData (link, domain, src, srcset, darkSrcset, width,
 * height, align, margin, newTab, cssClass). A non-empty darkSrcset means
 * style "auto": the dark badge is served via prefers-color-scheme.
 *
 * @package     PreferredSources
 * @subpackage  plg_content_preferredsources
 *
 * @copyright   (C) 2026 Bohdan Shumylo. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$class = 'plg-preferredsources plg-preferredsources--' . $displayData['align'];

if ($displayData['cssClass'] !== '') {
    $class .= ' ' . $displayData['cssClass'];
}

$style = 'text-align: ' . $displayData['align'] . ';';

if ($displayData['margin'] !== '') {
    $style .= ' margin: ' . $displayData['margin'] . ';';
}

$alt = Text::sprintf('PLG_CONTENT_PREFERREDSOURCES_BADGE_ALT', $displayData['domain']);
?>
<div class="<?php echo htmlspecialchars($class, ENT_QUOTES, 'UTF-8'); ?>"
     style="<?php echo htmlspecialchars($style, ENT_QUOTES, 'UTF-8'); ?>">
    <a href="<?php echo htmlspecialchars($displayData['link'], ENT_QUOTES, 'UTF-8'); ?>"
        <?php if ($displayData['newTab']) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>>
        <picture>
            <?php if ($displayData['darkSrcset'] !== '') : ?>
            <source srcset="<?php echo htmlspecialchars($displayData['darkSrcset'], ENT_QUOTES, 'UTF-8'); ?>"
                    media="(prefers-color-scheme: dark)">
            <?php endif; ?>
            <img src="<?php echo htmlspecialchars($displayData['src'], ENT_QUOTES, 'UTF-8'); ?>"
                 srcset="<?php echo htmlspecialchars($displayData['srcset'], ENT_QUOTES, 'UTF-8'); ?>"
                 alt="<?php echo htmlspecialchars($alt, ENT_QUOTES, 'UTF-8'); ?>"
                 width="<?php echo (int) $displayData['width']; ?>"
                 height="<?php echo (int) $displayData['height']; ?>"
                 loading="lazy"
                 decoding="async"
                 style="max-width: 100%; height: auto;">
        </picture>
    </a>
</div>
