<?php

/**
 * Verify site values remain available in nested compilation scopes.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Language;

use Codeception\Test\Unit;
use InvalidArgumentException;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;

class CompilationContextTest extends Unit
{
    public function test_should_resolve_site_values_in_nested_scope(): void
    {
        $context = new CompilationContext(['post'], ['draft'], 'blueprint', ['editor'], ['category'],
            static fn($term, $taxonomy) => $term === 'news' && $taxonomy === 'category' ? 7 : null);
        $nested = $context->at('steps[0]');
        $this->assertSame('editor', $nested->role('editor', 'role'));
        $this->assertSame('category', $nested->taxonomy('category', 'taxonomy'));
        $this->assertSame(7, $nested->term('news', 'category', 'terms'));
        $nested->register('steps.query.posts', 'posts', 'queryPosts1.posts');
        $this->assertSame('queryPosts1.posts', $nested->resolve(['ref' => 'steps.query.posts'], 'post', 'post'));
        $this->expectException(InvalidArgumentException::class);
        $nested->role('administrator', 'role');
    }
}
