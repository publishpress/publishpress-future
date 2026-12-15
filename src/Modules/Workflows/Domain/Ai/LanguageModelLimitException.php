<?php

/**
 * Reports when a workflow request exceeds the prompt or completion budget.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Ai;

use RuntimeException;

\defined('ABSPATH') || exit;

class LanguageModelLimitException extends RuntimeException
{
    /** @since 4.13.0 */
    public function __construct(public readonly bool $outputLimitReached = false)
    {
        parent::__construct($outputLimitReached
            ? 'The language model reached the completion token limit.'
            : 'The language model prompt exceeds the request size limit.');
    }
}
