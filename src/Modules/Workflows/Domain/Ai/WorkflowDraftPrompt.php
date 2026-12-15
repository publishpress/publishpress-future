<?php

/**
 * Teach the model the same contracts used by the workflow compiler.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Ai;

use PublishPress\Future\Modules\Workflows\Domain\Language\StepCatalog;

\defined('ABSPATH') || exit;

class WorkflowDraftPrompt
{
    /**
     * @param array<string, array<string, mixed>> $catalog
     * @param array<string, list<string>> $siteValues
     * @return list<array{role: string, content: string}>
     * @since 4.13.0
     */
    public function messages(string $description, array $catalog, array $siteValues = []): array
    {
        $specification = <<<'SPEC'
Return exactly one YAML workflow blueprint, without Markdown fences or commentary.
Required root keys: version: 1, title (1-120 bytes), trigger, steps. Optional description (1-300 bytes).
Trigger: {type: language_name, with: parameters}. Steps is a nonempty sequence.
Each ordinary step: {type: language_name, with: parameters}. Use only available contracts below.
Never supply native editor settings, node IDs, slugs, versions, coordinates, or handles.
At most 32 nodes including the trigger; at most 8 nested branches. No YAML tags, anchors, aliases, or document markers.
References are exact mappings {ref: name}, never {{expressions}}. Use references only in fields that accept them.
The trigger contract declares event references. site.admin_email is an email reference.
Use only explicitly declared reference names; never invent properties such as event.post.price or replace an unavailable integration trigger with a post trigger.
A text field (such as an email subject or message) takes either plain text or exactly one {ref: name}. Text cannot embed references: never combine text and references, use lists, {{expressions}} or placeholders in one field.
Optional step id (lowercase letters, digits, underscores, starts with a letter) exposes typed outputs as steps.id.output.
References must exist earlier in the same sequence or an enclosing scope. Branch outputs cannot be used in siblings or after the if.
Use a conditional only when an "if" contract is available. Syntax: {if: {left: {ref: scalar}, op: eq, right: value}, then: [...], else: [...]}.
The if mapping contains exactly left, op, right. Never wrap it in condition, conditions, or with. then and else are siblings of if.
Operators: eq, neq, gt, gte, lt, lte. Right must match the left reference type, or be a reference of that type.
Either branch may be empty or omitted. Steps after an if are the shared continuation, run once after the chosen branch.
A wait needs a subsequent step. A condition needs at least one branch step or a shared continuation; an empty branch may end the workflow.
Sequence example:
version: 1
title: Review old posts
trigger: {type: post.published, with: {post_types: [post]}}
steps:
  - {type: wait, with: {for: "7 days"}}
  - {type: post.set_status, with: {post: {ref: event.post}, status: draft}}
Conditional example (only when if is available):
version: 1
title: Review content
trigger: {type: post.published, with: {post_types: [post, page]}}
steps:
  - if: {left: {ref: event.post.type}, op: eq, right: post}
    then:
      - {type: wait, with: {for: "7 days"}}
      - {type: post.set_status, with: {post: {ref: event.post}, status: draft}}
    else:
      - if: {left: {ref: event.post.status}, op: eq, right: publish}
        then:
          - {type: email.send, with: {to: {ref: site.admin_email}, subject: Page published, message: Please review.}}
        else: []
  - {type: email.send, with: {to: {ref: site.admin_email}, subject: Review complete, message: Review finished.}}
SPEC;
        if (isset($catalog['cart.order_created'], $catalog['if'])) {
            $specification .= <<<'CART'

PublishPress Cart order amount example (decimal strings must be quoted):
version: 1
title: Notify admin of large Cart orders
trigger: {type: cart.order_created, with: {}}
steps:
  - if: {left: {ref: event.order.amount}, op: gt, right: "100"}
    then:
      - {type: email.send, with: {to: {ref: site.admin_email}, subject: Large order, message: A Cart order over 100 was created.}}
    else: []
CART;
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Pure prompt builder.
        $contracts = json_encode([
            'steps' => (new StepCatalog())->describe($catalog),
            'registered_values' => $siteValues,
        ], JSON_THROW_ON_ERROR);
        if (! isset($catalog['if'])) {
            $specification = explode('Conditional example', $specification, 2)[0];
        }
        // phpcs:ignore WordPressVIPMinimum.Functions.StripTags.StripTagsOneParameter -- Pure prompt builder.
        $description = strip_tags(str_replace("\0", '', $description));
        $description = preg_replace('/\A(.{0,2000}).*\z/us', '$1', $description) ?? '';
        return [
            ['role' => 'system', 'content' => $specification . "\nAvailable contracts:\n" . $contracts],
            ['role' => 'user', 'content' => $description],
        ];
    }
}
