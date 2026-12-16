<?php

/**
 * Generate with: wp eval-file docs/dev/workflow/generate-blueprint-reference.php
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

use PublishPress\Future\Core\DI\Container;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Modules\Workflows\Domain\Language\StepCatalog;

defined('ABSPATH') || exit;

$stepCatalog = new StepCatalog();
$steps = $blueprintReferenceSteps ?? Container::getInstance()->get(ServicesAbstract::STEP_TYPES_MODEL)->getAllStepTypes();
$contracts = $stepCatalog->describe($stepCatalog->build($steps, true));
$reference = <<<'MARKDOWN'
# Workflow Blueprint version 1

This is Future's internal AI output language. Users describe workflows in the existing dialog and review inactive drafts in the visual editor. Existing workflows and the runtime format do not change.

Required root fields: `version: 1`, `title`, `trigger`, and a nonempty `steps` sequence. Optional `description` is plain text. A trigger or ordinary step has `type` and `with`. Optional `id` exposes typed outputs as `steps.id.output`. References use `{ref: name}`; native expressions and editor storage fields are rejected.

Each condition uses `if: {left: {ref: name}, op: eq, right: value}`, with `then` and `else` sequences. Operators: `eq`, `neq`, `gt`, `gte`, `lt`, `lte`, `contains`, `not_contains`, `starts_with`, `ends_with`. Conditions can use nested `all` and `any` groups. The right value must match the left reference type. Branches may be nested or empty. Steps following a condition run once after the selected branch, including after a scheduled delay. Conditional execution requires Pro.

References from earlier steps and enclosing scopes are available. Branch outputs cannot escape into siblings or the shared continuation. Trigger contracts declare event references. `site.admin_email` is always an email reference. Post selections require concrete post references; the compiler never stores the editor's "first available post" placeholder.

Wait durations are relative to when the wait step runs. Post types and statuses must be registered on the current site. Required parameters must be provided; unknown fields, unavailable steps, invalid types, and invalid values cause a path-specific error before any workflow is created.

Limits: 32 KiB YAML, 32 parser nesting levels, 32 native nodes, eight nested branches, and 2048 expanded runtime routine steps. YAML tags, anchors, aliases, duplicate keys, and document markers are rejected. Waits and conditions require outgoing connections; a condition may have an empty branch that ends the workflow.

When PublishPress Cart is active, `cart.order_created` exposes `event.order.amount` from the native order total. The total is a decimal string, so use a quoted decimal comparison value such as `right: "100"` with `op: gt`. With Pro, a conditional can send email to `{ref: site.admin_email}` only on the true branch, with an empty false branch. Cart order events must not be substituted with post-published events or invented post price references.

Only registered step definitions implementing `BlueprintStepInterface` are available to the compiler and model. Integration availability comes from the existing step registry; Pro-only nodes are omitted on Free. Route access requires the workflow editing capability and REST nonce. Compilation never saves or executes anything. The AI route persists a draft only after compilation and native graph validation succeed.

Generation uses WordPress AI provider connections and the exact provider and model selected in Future settings. The model dropdown loads available text-generation models grouped by connected provider. Failed loading or an unavailable saved model preserves the existing settings until a valid replacement is selected. Future does not collect a separate API key or fall back to another model. Setup offers the official OpenAI adapter installer when no adapter is installed, or links to WordPress Connections. Each request has a configurable combined prompt limit (48 KiB by default; 32–512 KiB), a 2,048 output-token limit, and a 45-second timeout. One generation is attempted; truncated output is rejected without a retry or partial save. Each user can make up to eight attempts per ten minutes. These are request limits; actual costs depend on provider and model pricing.

## Node contracts

Blueprints are JSON. Typed triggers and steps with multiple outputs can use `branches`; an omitted output remains unconnected. Output and read/finished branches can both run. Existing settings are preserved when untouched, and unsupported settings remain opaque `keep` entries. Post passwords are never included in a blueprint. Risk warnings are computed from the compiled workflow.

Generated from the same `getBlueprintDefinition()` and output schemas used by the compiler and prompt. Regenerate with `wp eval-file docs/dev/workflow/generate-blueprint-reference.php`. This reference includes the definitions registered in the environment used to generate it; the prompt filters integrations and Pro features according to the installation.

MARKDOWN;

foreach ($contracts as $contract) {
    $reference .= "\n### `" . $contract['name'] . "`\n\n```json\n"
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Developer reference generator.
        . json_encode($contract, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
        . "\n```\n";
}

// This developer command deliberately updates the checked-in reference.
// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_file_put_contents
file_put_contents(__DIR__ . '/workflow-blueprint-language.md', $reference);
