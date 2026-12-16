<?php

/**
 * Verify YAML restrictions independently of workflow schema validation.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Language;

use Codeception\Test\Unit;
use InvalidArgumentException;
use PublishPress\Future\Modules\Workflows\Domain\Language\BlueprintParser;

class BlueprintParserTest extends Unit
{
    public function test_should_reject_yaml_tags_anchors_aliases_and_document_markers(): void
    {
        foreach ([
            'title: &name Review',
            "title: &name Review\ndescription: *name",
            'title: !!str Review',
            'title: !custom Review',
            'title: !<tag:example.org,2026:string> Review',
            'title: [ &name Review ]',
            'title: { key: &name Review }',
            "title: A } bracket\nvalues: [Review, &name Content]",
            "title:\n  - &name Review",
            "title: Let's review\ndescription: &name Review\nother: It's fine",
            "\xEF\xBB\xBF&name title: Review",
            "title: Review\rdescription: &name Review",
            "---\ntitle: Review",
            "title: Review\n...",
            "%YAML 1.2\n---\ntitle: Review",
        ] as $yaml) {
            try {
                (new BlueprintParser())->parse($yaml);
                $this->fail('Forbidden YAML was accepted: ' . $yaml);
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('not allowed', $exception->getMessage());
            }
        }
    }

    public function test_should_allow_literal_punctuation_and_multiline_text(): void
    {
        $parsed = (new BlueprintParser())->parse(<<<'YAML'
title: Let's review Alice & Bob!
quoted: "!literal &anchor *alias"
single: 'It''s quoted: &literal'
multiline: "A quoted
  &literal string"
message: |
  ---
  * Please review & approve!
  ! This is literal text.
  # Including comments in the message.
description: Review content # &this is a comment
YAML);
        $this->assertSame("Let's review Alice & Bob!", $parsed['title']);
        $this->assertSame('!literal &anchor *alias', $parsed['quoted']);
        $this->assertStringContainsString('&literal', $parsed['multiline']);
        $this->assertStringContainsString('# Including comments', $parsed['message']);
        $this->assertSame('Review content', $parsed['description']);
    }

    public function test_should_reject_duplicate_keys_multiple_documents_and_resource_exhaustion(): void
    {
        foreach ([
            "title: One\ntitle: Two",
            '{title: One, title: Two}',
            "title: One\n---\ntitle: Two",
            str_repeat('a', BlueprintParser::MAX_BYTES + 1),
            'title: ' . str_repeat('[', 40) . '1' . str_repeat(']', 40),
        ] as $yaml) {
            try {
                (new BlueprintParser())->parse($yaml);
                $this->fail('Unsafe YAML was accepted.');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringStartsWith('blueprint:', $exception->getMessage());
            }
        }
    }

    public function test_should_parse_json_blueprints_and_report_invalid_json(): void
    {
        $parsed = (new BlueprintParser())->parse('{"version": 1, "title": "Review", "steps": [{"type": "wait"}]}');
        $this->assertSame(1, $parsed['version']);
        $this->assertSame('wait', $parsed['steps'][0]['type']);
        try {
            (new BlueprintParser())->parse('{"version": 1,}');
            $this->fail('Invalid JSON was accepted');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('invalid JSON', $exception->getMessage());
        }
    }

    public function test_should_never_let_yaml_accept_malformed_json(): void
    {
        foreach (['{"version": 1, "title": "Review",}', "{\"version\": 1, 'title': 'Review'}", '{version: 1}', '{"version": 1'] as $json) {
            foreach ([BlueprintParser::FORMAT_AUTO, BlueprintParser::FORMAT_JSON] as $format) {
                try {
                    (new BlueprintParser())->parse($json, $format);
                    $this->fail('Malformed JSON was accepted: ' . $json);
                } catch (InvalidArgumentException $exception) {
                    $this->assertStringStartsWith('blueprint: invalid JSON', $exception->getMessage());
                }
            }
        }
        // Requested JSON is strict even when it does not look like an object.
        $this->expectExceptionMessage('blueprint: invalid JSON');
        (new BlueprintParser())->parse("title: Review\nversion: 1", BlueprintParser::FORMAT_JSON);
    }

    public function test_should_parse_yaml_flow_mappings_only_when_yaml_is_requested(): void
    {
        $this->assertSame(['version' => 1, 'title' => 'Review'],
            (new BlueprintParser())->parse('{version: 1, title: Review}', BlueprintParser::FORMAT_YAML));
        $this->assertSame(['version' => 1, 'title' => 'Review'],
            (new BlueprintParser())->parse("version: 1\ntitle: Review"));
        $this->assertSame(['version' => 1], (new BlueprintParser())->parse(' {"version": 1}', BlueprintParser::FORMAT_JSON));
    }
}
