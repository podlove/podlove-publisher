<?php

/**
 * @internal
 *
 * @coversNothing
 */
class DeprecationNoticeSecurityTest extends WP_UnitTestCase
{
    public function testMatchedShortcodeAndTitleAreRenderedAsText(): void
    {
        $id = self::factory()->post->create(['post_title' => '<em>Episode</em>']);
        $match = '[podlove-episode-summary <span data-client="podlove">{{ 1 + 2 }}</span>]';

        ob_start();
        podlove_render_deprecations([[
            'context' => ['type' => 'post', 'id' => $id],
            'deprecated' => ['type' => 'shortcode', 'content' => $match],
            'instead' => '<code>{{ episode.summary }}</code>',
        ]]);
        $notice = ob_get_clean();

        $this->assertStringContainsString('<code>'.esc_html($match).'</code>', $notice);
        $this->assertStringContainsString('&lt;em&gt;Episode&lt;/em&gt;', $notice);
        $this->assertStringNotContainsString('<span data-client', $notice);
        $this->assertStringContainsString('<code>{{ episode.summary }}</code>', $notice);
    }
}
