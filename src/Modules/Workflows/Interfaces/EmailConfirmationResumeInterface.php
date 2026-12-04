<?php

namespace PublishPress\Future\Modules\Workflows\Interfaces;

\defined('ABSPATH') || exit;

interface EmailConfirmationResumeInterface
{
    /**
     * @param array<string, mixed> $record
     */
    public function canContinue(array $record): bool;

    /**
     * @param array<string, mixed> $record
     */
    public function continueFromChoice(array $record, string $optionName): bool;
}
