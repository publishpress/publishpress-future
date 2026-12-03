<?php

/**
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Steps\Processors;

use Codeception\Test\Unit;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Processors\BulkPostQueryArgs;
use PublishPress\Future\Modules\Workflows\Module;

/**
 * Unit tests for the bulk post query argument builder.
 *
 * Loaded by the Codeception Unit suite. No production caller.
 *
 * @since 4.12.0
 */
class BulkPostQueryArgsTest extends Unit
{
    /**
     * @var string[]
     */
    private const REGISTERED_STATUSES = ['publish', 'draft', 'private', 'pending', 'future', 'trash'];

    /**
     * @param array<string, mixed> $query
     * @return array{args: array<string, mixed>, maxPosts: int}|null
     */
    private function build(array $query, int $maxPosts = 1000): ?array
    {
        return BulkPostQueryArgs::build($query, $maxPosts, self::REGISTERED_STATUSES);
    }

    public function testBuildAndsEveryFilterAndCapsTheQuery(): void
    {
        $built = $this->build([
            'postType' => ['post', Module::POST_TYPE_WORKFLOW],
            'postStatus' => ['publish', 'draft'],
            'postId' => ['10', 11],
            'postAuthor' => [4],
            'postTerms' => ['category:3', 'post_tag:8'],
        ], 1000);

        $this->assertNotNull($built);
        $this->assertSame(1000, $built['maxPosts']);
        $this->assertSame(['post'], $built['args']['post_type']);
        $this->assertSame(['publish', 'draft'], $built['args']['post_status']);
        $this->assertSame([10, 11], $built['args']['post__in']);
        $this->assertSame([4], $built['args']['author__in']);
        $this->assertSame('ids', $built['args']['fields']);
        $this->assertSame('ID', $built['args']['orderby']);
        $this->assertTrue($built['args']['suppress_filters']);
        $this->assertSame(1000, $built['args']['posts_per_page']);
        $this->assertSame('OR', $built['args']['tax_query']['relation']);
        $this->assertSame('category', $built['args']['tax_query'][0]['taxonomy']);
        $this->assertSame([3], $built['args']['tax_query'][0]['terms']);
        $this->assertFalse($built['args']['tax_query'][0]['include_children']);
        $this->assertSame([8], $built['args']['tax_query'][1]['terms']);
        $this->assertFalse($built['args']['tax_query'][1]['include_children']);
    }

    public function testBuildAbortsWhenTypeOrStatusIsEmpty(): void
    {
        $this->assertNull($this->build([
            'postType' => [],
            'postStatus' => ['publish'],
        ], 1000));

        $this->assertNull($this->build([
            'postType' => ['post'],
            'postStatus' => [],
            'postId' => [5],
        ], 1000));

        $this->assertNull($this->build([
            'postType' => [Module::POST_TYPE_WORKFLOW],
            'postStatus' => ['publish'],
        ], 1000));
    }

    public function testBuildAbortsWhenAnIdAuthorOrTermIsInvalid(): void
    {
        $this->assertNull($this->build([
            'postType' => ['post'],
            'postStatus' => ['publish'],
            'postId' => ['{{post.id}}'],
        ], 1000));

        $this->assertNull($this->build([
            'postType' => ['post'],
            'postStatus' => ['publish'],
            'postAuthor' => ['not-an-id'],
        ], 1000));

        $this->assertNull($this->build([
            'postType' => ['post'],
            'postStatus' => ['publish'],
            'postTerms' => ['category'],
        ], 1000));
    }

    public function testBuildAbortsWhenAStatusIsNotRegistered(): void
    {
        $this->assertNull($this->build([
            'postType' => ['post'],
            'postStatus' => ['publsh'],
        ]));

        $this->assertNull($this->build([
            'postType' => ['post'],
            'postStatus' => ['publish', 'missing-status'],
        ]));

        $this->assertNull($this->build([
            'postType' => ['post'],
            'postStatus' => ['any'],
        ]));
    }

    public function testNonPositiveCeilingBecomesOne(): void
    {
        $built = $this->build([
            'postType' => ['post'],
            'postStatus' => ['draft'],
        ], 0);

        $this->assertNotNull($built);
        $this->assertSame(1, $built['maxPosts']);
        $this->assertSame(1, $built['args']['posts_per_page']);
        $this->assertArrayNotHasKey('post__in', $built['args']);
        $this->assertArrayNotHasKey('author__in', $built['args']);
        $this->assertArrayNotHasKey('tax_query', $built['args']);
    }
}
