<?php

use Podlove\Cache\TemplateCache;

/**
 * @internal
 *
 * @coversNothing
 */
class TemplateCachePurgeTest extends WP_UnitTestCase
{
    /**
     * @dataProvider objectCacheProvider
     */
    public function testPurgeInvalidatesCachedContent(bool $using_ext_object_cache): void
    {
        $cache = TemplateCache::get_instance();
        $previous = wp_using_ext_object_cache($using_ext_object_cache);

        try {
            $this->assertSame('old', $cache->cache_for('purge-test', fn () => 'old'));
            $this->assertSame('old', $cache->cache_for('purge-test', fn () => 'new'));

            $cache->purge();

            $this->assertSame('new', $cache->cache_for('purge-test', fn () => 'new'));
        } finally {
            wp_using_ext_object_cache((bool) $previous);
        }
    }

    public static function objectCacheProvider(): array
    {
        return [
            'transients in the options table' => [false],
            'transients in a persistent object cache' => [true],
        ];
    }
}
