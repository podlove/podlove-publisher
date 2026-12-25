<?php

use Podlove\Template\TwigSandbox;
use PodlovePublisher_Vendor\Twig;

/**
 * @internal
 *
 * @coversNothing
 */
class TwigAutoescapeTest extends WP_UnitTestCase
{
    /**
     * @dataProvider templates
     */
    public function testEnclosingStrategy(string $source, string $expected): void
    {
        $twig = new Twig\Environment(new Twig\Loader\ArrayLoader([
            'layout' => '{% block title %}{% endblock %}',
            'page' => $source,
        ]), ['autoescape' => false]);
        $twig->addExtension(new Twig\Extension\SandboxExtension(TwigSandbox::getSecurityPolicy(), true));

        $this->assertSame($expected, $twig->render('page', ['text' => 'A&B']));
    }

    public static function templates(): array
    {
        $embed = '{% embed "layout" %}{% block title %}{{ text }}{% endblock %}{% endembed %}';

        return [
            'embedded block' => [
                '{% autoescape "html" %}'.$embed.'{% endautoescape %}{{ text }}',
                'A&amp;BA&B',
            ],
            'macro with JavaScript escaping' => [
                '{% autoescape "js" %}{% macro label(x) %}{{ x }}{% endmacro %}{% endautoescape %}'
                .'{{ _self.label(text) }}',
                'A\u0026B',
            ],
            'block inside macro' => [
                '{% macro label(x) %}{% autoescape "html" %}{% block title %}{{ x }}{% endblock %}'
                .'{% endautoescape %}{% endmacro %}{{ _self.label(text) }}',
                'A&amp;B',
            ],
            'nested override and restoration' => [
                '{% autoescape "html" %}{% autoescape false %}'.$embed.'{% endautoescape %}'
                .$embed.'{% endautoescape %}',
                'A&BA&amp;B',
            ],
        ];
    }
}
