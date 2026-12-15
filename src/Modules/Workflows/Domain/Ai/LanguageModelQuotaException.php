<?php

/**
 * Reports exhausted provider quota without exposing provider response details.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Ai;

use RuntimeException;

\defined('ABSPATH') || exit;

class LanguageModelQuotaException extends RuntimeException
{
    /** @since 4.13.0 */
    public function __construct()
    {
        parent::__construct('The language model API account has no available credit.');
    }
}
