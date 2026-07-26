<?php

/**
 * Standalone logic tests — run without a Joomla installation:
 *   php tests/standalone_logic_test.php
 *
 * Stubs the minimal Joomla API surface, then exercises the plugin's
 * pure logic (language resolution, shortcode parsing, domain
 * sanitisation, width clamping, alignment validation) via Reflection.
 *
 * @copyright  (C) 2026 Bohdan Shumylo
 * @license    GPL-2.0-or-later
 */

// ---------------------------------------------------------------- stubs
namespace {
    define('_JEXEC', 1);
}

namespace Joomla\CMS\Plugin {
    class CMSPlugin
    {
        public $params;
        protected $app;

        public function __construct($config = [])
        {
            $this->params = new \Joomla\Registry\Registry($config['params'] ?? []);
        }

        public function setApplication($app): void
        {
            $this->app = $app;
        }

        public function getApplication()
        {
            return $this->app;
        }
    }

    class PluginHelper
    {
        public static function getLayoutPath($type, $name, $layout = 'default')
        {
            return \dirname(__DIR__) . '/tmpl/' . $layout . '.php';
        }
    }
}

namespace Joomla\Event {
    interface SubscriberInterface
    {
    }
}

namespace Joomla\Registry {
    class Registry
    {
        private $data;

        public function __construct($data = [])
        {
            $this->data = (array) $data;
        }

        public function get($key, $default = null)
        {
            return \array_key_exists($key, $this->data) ? $this->data[$key] : $default;
        }
    }
}

namespace Joomla\CMS\Uri {
    class Uri
    {
        public static $host = 'stub-host.example';

        public static function getInstance()
        {
            return new self();
        }

        public function getHost()
        {
            return self::$host;
        }

        public static function root($pathonly = false)
        {
            return $pathonly ? '' : 'https://stub-host.example/';
        }
    }
}

namespace Joomla\CMS\Language {
    class Text
    {
        public static function sprintf($key, ...$args)
        {
            return $key . ':' . implode(',', $args);
        }
    }
}

namespace Joomla\CMS\Event\Content {
    class ContentPrepareEvent
    {
    }
    class AfterTitleEvent
    {
    }
    class BeforeDisplayEvent
    {
    }
    class AfterDisplayEvent
    {
    }
}

// ---------------------------------------------------------------- runner
namespace {

    require dirname(__DIR__) . '/src/Extension/Preferredsources.php';

    use Bshumylo\Plugin\Content\Preferredsources\Extension\Preferredsources;

    class StubLanguage
    {
        private $tag;

        public function __construct(string $tag)
        {
            $this->tag = $tag;
        }

        public function getTag(): string
        {
            return $this->tag;
        }
    }

    class StubApp
    {
        public $langTag;

        public function __construct(string $langTag = 'en-GB')
        {
            $this->langTag = $langTag;
        }

        public function isClient($client): bool
        {
            return $client === 'site';
        }

        public function getLanguage()
        {
            return new StubLanguage($this->langTag);
        }

        public function getInput()
        {
            return new class {
                public function get($name, $default = null, $filter = 'cmd')
                {
                    return $default;
                }
            };
        }
    }

    $failures = 0;
    $count    = 0;

    function check(string $name, $actual, $expected): void
    {
        global $failures, $count;
        $count++;

        if ($actual === $expected) {
            echo "  ok   $name\n";
        } else {
            $failures++;
            echo "  FAIL $name — expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n";
        }
    }

    function makePlugin(array $params = [], string $langTag = 'en-GB'): Preferredsources
    {
        $plugin = new Preferredsources(['params' => $params]);
        $plugin->setApplication(new StubApp($langTag));

        return $plugin;
    }

    function invoke(object $obj, string $method, ...$args)
    {
        $ref = new ReflectionMethod($obj, $method);

        return $ref->invoke($obj, ...$args);
    }

    echo "resolveBadgeLanguage:\n";
    check('uk-UA -> uk', invoke(makePlugin([], 'uk-UA'), 'resolveBadgeLanguage'), 'uk');
    check('en-GB -> en', invoke(makePlugin([], 'en-GB'), 'resolveBadgeLanguage'), 'en');
    check('he-IL -> iw', invoke(makePlugin([], 'he-IL'), 'resolveBadgeLanguage'), 'iw');
    check('nb-NO -> no', invoke(makePlugin([], 'nb-NO'), 'resolveBadgeLanguage'), 'no');
    check('pt-BR -> pt-br', invoke(makePlugin([], 'pt-BR'), 'resolveBadgeLanguage'), 'pt-br');
    check('pt-PT -> pt-br', invoke(makePlugin([], 'pt-PT'), 'resolveBadgeLanguage'), 'pt-br');
    check('pl-PL -> en (fallback)', invoke(makePlugin([], 'pl-PL'), 'resolveBadgeLanguage'), 'en');

    echo "parseShortcodeAttributes:\n";
    check(
        'width/align/style/lang',
        invoke(makePlugin(), 'parseShortcodeAttributes', ' width=200 align=center style=dark lang=uk'),
        ['width' => '200', 'align' => 'center', 'style' => 'dark', 'lang' => 'uk']
    );
    check('empty', invoke(makePlugin(), 'parseShortcodeAttributes', ''), []);
    check('quoted values', invoke(makePlugin(), 'parseShortcodeAttributes', ' width="150"'), ['width' => '150']);
    check(
        'quoted value with spaces',
        invoke(makePlugin(), 'parseShortcodeAttributes', ' margin="24px 0" style=dark'),
        ['margin' => '24px 0', 'style' => 'dark']
    );

    echo "buildDisplayData:\n";
    $data = invoke(makePlugin(['domain' => 'https://Example.COM/path?x=1']), 'buildDisplayData', []);
    check('domain sanitised', $data['domain'], 'Example.COM');
    check('link', $data['link'], 'https://google.com/preferences/source?q=Example.COM');

    $data = invoke(makePlugin([]), 'buildDisplayData', []);
    check('domain falls back to host', $data['domain'], 'stub-host.example');

    $data = invoke(makePlugin(['badge_width' => 5000]), 'buildDisplayData', []);
    check('width clamped max', $data['width'], 676);

    $data = invoke(makePlugin(['badge_width' => 10]), 'buildDisplayData', []);
    check('width clamped min', $data['width'], 80);

    $data = invoke(makePlugin(['badge_align' => 'weird']), 'buildDisplayData', []);
    check('align validated', $data['align'], 'left');

    $data = invoke(makePlugin(['badge_style' => 'dark'], 'uk-UA'), 'buildDisplayData', []);
    check('dark style path', strpos($data['src'], 'badges/uk/badge_dark.png') !== false, true);
    check('srcset has 2x', strpos($data['srcset'], 'badge_dark@2x.png 2x') !== false, true);
    check('dark style: no auto dark srcset', $data['darkSrcset'], '');

    $data = invoke(makePlugin([]), 'buildDisplayData', []);
    check('default style is auto: light img', strpos($data['src'], 'badge_light.png') !== false, true);
    check('default style is auto: dark srcset set', strpos($data['darkSrcset'], 'badge_dark@2x.png 2x') !== false, true);

    $data = invoke(makePlugin(['badge_style' => 'weird']), 'buildDisplayData', []);
    check('bad style -> auto', $data['darkSrcset'] !== '', true);

    check('margin valid', invoke(makePlugin(), 'sanitizeMargin', '24px 0'), '24px 0');
    check('margin valid 4 values', invoke(makePlugin(), 'sanitizeMargin', '1.5rem auto 2em 5%'), '1.5rem auto 2em 5%');
    check('margin negative allowed', invoke(makePlugin(), 'sanitizeMargin', '-8px 0'), '-8px 0');
    check('margin blocks css injection', invoke(makePlugin(), 'sanitizeMargin', '0; position:fixed'), '');
    check('margin blocks parentheses', invoke(makePlugin(), 'sanitizeMargin', 'calc(100% - 5px)'), '');
    check('margin blocks quotes', invoke(makePlugin(), 'sanitizeMargin', '"24px"'), '');
    check('margin length limit', invoke(makePlugin(), 'sanitizeMargin', str_repeat('1', 61)), '');

    $data = invoke(makePlugin(['badge_margin' => '0; top:0']), 'buildDisplayData', []);
    check('bad margin param dropped', $data['margin'], '');

    $data = invoke(makePlugin([]), 'buildDisplayData', ['margin' => '32px 0']);
    check('shortcode margin override', $data['margin'], '32px 0');

    $data = invoke(makePlugin([]), 'buildDisplayData', ['lang' => 'ja', 'size' => '160', 'align' => 'right']);
    check('shortcode lang override', strpos($data['src'], 'badges/ja/') !== false, true);
    check('shortcode size override', $data['width'], 160);
    check('shortcode align override', $data['align'], 'right');
    check('height keeps ratio', $data['height'], (int) round(160 * 106 / 338));

    $data = invoke(makePlugin([]), 'buildDisplayData', ['lang' => 'xx']);
    check('bad shortcode lang -> auto', strpos($data['src'], 'badges/en/') !== false, true);

    echo "isSupportedContext:\n";
    check('article allowed', invoke(makePlugin(), 'isSupportedContext', 'com_content.article'), true);
    check('category blocked by default', invoke(makePlugin(), 'isSupportedContext', 'com_content.category'), false);
    check('category allowed when enabled', invoke(makePlugin(['show_in_listings' => 1]), 'isSupportedContext', 'com_content.category'), true);
    check('other component blocked', invoke(makePlugin(['show_in_listings' => 1]), 'isSupportedContext', 'com_contact.contact'), false);

    echo "renderBadge (layout output):\n";
    $html = invoke(makePlugin(['domain' => 'example.com'], 'uk-UA'), 'renderBadge', []);
    check('contains link', strpos($html, 'https://google.com/preferences/source?q=example.com') !== false, true);
    check('contains uk badge', strpos($html, 'badges/uk/badge_light.png') !== false, true);
    check('has noopener', strpos($html, 'rel="noopener noreferrer"') !== false, true);
    check('has alt text', strpos($html, 'PLG_CONTENT_PREFERREDSOURCES_BADGE_ALT:example.com') !== false, true);
    check('auto style renders picture source', strpos($html, 'media="(prefers-color-scheme: dark)"') !== false, true);

    $html = invoke(makePlugin(['domain' => 'example.com', 'badge_style' => 'light']), 'renderBadge', []);
    check('light style has no dark source', strpos($html, 'prefers-color-scheme') === false, true);

    $html = invoke(makePlugin(['domain' => 'example.com', 'badge_margin' => '24px 0']), 'renderBadge', []);
    check('margin lands in wrapper style', strpos($html, 'margin: 24px 0;') !== false, true);

    // XSS attempt through css_class / domain must be escaped or stripped.
    $html = invoke(makePlugin(['domain' => 'exa"><script>alert(1)</script>mple.com', 'css_class' => '"><script>x</script>']), 'renderBadge', []);
    check('no raw <script> in output', strpos($html, '<script>') === false, true);

    echo "\n$count checks, $failures failure(s)\n";
    exit($failures === 0 ? 0 : 1);
}
