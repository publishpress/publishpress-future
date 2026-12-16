<?php

/**
 * Compile a model blueprint before any workflow persistence.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Ai;

use InvalidArgumentException;
use PublishPress\Future\Modules\Workflows\Domain\Language\BlueprintParser;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\WorkflowCompiler;

\defined('ABSPATH') || exit;

class WorkflowDraftAssembler
{
    /** @since 4.13.0 */
    public function __construct(
        private readonly BlueprintParser $parser = new BlueprintParser(),
        private readonly WorkflowCompiler $compiler = new WorkflowCompiler()
    ) {
    }

    /**
     * @param array<string, array<string, mixed>> $catalog
     * @param array<string, array<string, mixed>> $preserved
     * @param array<string, array<string, string|int>> $identities
     * @param string $format A BlueprintParser format: JSON when the text was requested or serialized as JSON.
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function assemble(
        string $yaml,
        array $catalog,
        CompilationContext $context,
        bool $debug = false,
        array $preserved = [],
        array $identities = [],
        string $format = BlueprintParser::FORMAT_AUTO
    ): array
    {
        $parsed = null;
        try {
            $parsed = $this->parser->parse($yaml, $format);
            $compiled = $this->compiler->compile($parsed, $catalog, $context, $debug, $preserved, $identities);
            $result = ['ok' => true, 'error' => ''] + $compiled;
        } catch (InvalidArgumentException $exception) {
            $result = ['ok' => false, 'error' => $exception->getMessage(),
                'title' => '', 'description' => '', 'flow' => []];
        }
        if ($debug) {
            $trace = $parsed === null ? [] : $this->compiler->getTrace();
            if ($trace !== [] && $trace[array_key_last($trace)]['status'] === 'compiling') {
                $trace[array_key_last($trace)]['status'] = 'failed';
                $trace[array_key_last($trace)]['error'] = $result['error'];
            }
            $result['debug'] = [
                'blueprint' => $yaml,
                'parsed' => $parsed,
                'nodes' => $trace,
                'flow' => $result['flow'],
                'error' => $result['error'],
            ];
        }
        return $result;
    }
}
