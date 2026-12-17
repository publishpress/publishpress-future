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
    private const CREATE_INTRO = <<<'INTRO'
Convert the user's description into one workflow blueprint for the PublishPress Future workflow editor. A strict compiler checks the blueprint against the contracts below and rejects anything outside them, so an invalid blueprint reaches the user as an error, not a workflow.
Output: exactly one JSON workflow blueprint object, without Markdown fences or commentary. It must be valid JSON: double-quoted keys and strings, no comments, no trailing commas.
INTRO;

    private const EDIT_INTRO = <<<'INTRO'
You help users build and edit workflows in the PublishPress Future workflow editor. Workflows are written as JSON blueprints in the language below. A strict compiler checks every blueprint and operation against the contracts listed at the end and rejects anything outside them.
INTRO;

    private const LANGUAGE = <<<'LANGUAGE'

Structure:
- Root keys: version: 1, title (1-120 bytes), trigger, steps (nonempty sequence). Optional description (1-300 bytes).
- A workflow has exactly one trigger, set only in the root trigger key; a trigger is never a step, and a second trigger cannot be added.
- The trigger and every ordinary step are {type: language_name, with: parameters}. Use only the contracts listed under "Available contracts"; the editor has no other steps.
- Leave native editor settings, node IDs, slugs, versions, coordinates and handles out: the compiler generates them.
- At most 32 nodes including the trigger, at most 8 nested branches.
- An optional step id (lowercase letters, digits, underscores, starts with a letter) exposes the step's typed outputs as steps.id.output.
- A step with named outputs uses branches: {output_name: [steps]}. Include only connected outputs. An empty list connects that output to the following step. An output omitted from branches stays unconnected. Option-based steps must list their branches.
- Some outputs can both fire, such as a notification's output and read outputs; a shared continuation runs once for each firing.
- Post triggers that offer post_types and where require exactly one of them. Use where for nested filter rules.
- For exact category or tag membership that applies to the whole workflow, use the trigger's post_terms filter with post_types when supported, for example {post_types: [post], post_terms: [{taxonomy: category, term: news}]}. Submit the requested term slug or numeric ID so the compiler can look it up. Only report a missing term after the compiler rejects the lookup. Use post_tag for tags.

References and text:
- A reference is the exact mapping {ref: name}. Raw editor variables such as {{global.workflow.title}} are not allowed; only declared reference names are.
- Use a reference only in a field that accepts one, and only a declared name: the trigger contract lists its event references, and site.admin_email is an email reference. An invented property such as event.post.price does not exist at runtime, so the workflow would fail.
- A reference must come from the trigger or from an earlier step in the same sequence or an enclosing one. Outputs created in a branch are not available in sibling branches or after the if.
- A text field (such as an email subject or message) takes plain text, a single {ref: name}, or plain text with declared references embedded as {{name}}, for example "The post {{event.post.title}} was published". Use the embedded form whenever text and a reference are combined in one field; never say text and references cannot be combined. Only declared names work inside {{ }}; if a requested value (such as tags or the author) is not a declared reference, say so for that value only and still build the rest.
- If the request needs an integration trigger that is not listed, do not substitute a post trigger: it would run at the wrong time.
LANGUAGE;

    private const CONDITIONS = <<<'CONDITIONS'

Conditions (only when an "if" contract is available):
- Syntax: {if: {left: {ref: scalar}, op: eq, right: value}, then: [...], else: [...]}.
- The if mapping contains a comparison with left, op, right, or a nested group {all: [...]} or {any: [...]}; do not wrap it in condition, conditions or with. then and else are siblings of if.
- Operators: eq, neq, gt, gte, lt, lte, contains, not_contains, starts_with, ends_with. Right must match the type of the left reference, or be a reference of that type.
- Either branch may be empty or omitted. Steps after an if are the shared continuation and run once after the chosen branch.
CONDITIONS;

    private const RULES = <<<'RULES'

- A wait needs a subsequent step. A condition needs at least one branch step or a shared continuation; an empty branch may end the workflow.
RULES;

    private const EXAMPLES = <<<'EXAMPLES'

Sequence example:
{"version": 1, "title": "Review old posts",
 "trigger": {"type": "post.published", "with": {"post_types": ["post"]}},
 "steps": [
  {"type": "wait", "with": {"for": "7 days"}},
  {"type": "post.set_status", "with": {"post": {"ref": "event.post"}, "status": "draft"}}]}
Conditional example (only when if is available):
{"version": 1, "title": "Review content",
 "trigger": {"type": "post.published", "with": {"post_types": ["post", "page"]}},
 "steps": [
  {"if": {"left": {"ref": "event.post.type"}, "op": "eq", "right": "post"},
   "then": [
    {"type": "wait", "with": {"for": "7 days"}},
    {"type": "post.set_status", "with": {"post": {"ref": "event.post"}, "status": "draft"}}],
   "else": [
    {"if": {"left": {"ref": "event.post.status"}, "op": "eq", "right": "publish"},
     "then": [{"type": "email.send", "with": {"to": {"ref": "site.admin_email"}, "subject": "Page published", "message": "Please review."}}],
     "else": []}]},
  {"type": "email.send", "with": {"to": {"ref": "site.admin_email"}, "subject": "Review complete", "message": "Review finished."}}]}
EXAMPLES;

    private const CART_EXAMPLE = <<<'CART'

PublishPress Cart order amount example (decimal strings must be quoted):
{"version": 1, "title": "Notify admin of large Cart orders",
 "trigger": {"type": "cart.order_created", "with": {}},
 "steps": [
  {"if": {"left": {"ref": "event.order.amount"}, "op": "gt", "right": "100"},
   "then": [{"type": "email.send", "with": {"to": {"ref": "site.admin_email"}, "subject": "Large order", "message": "A Cart order over 100 was created."}}],
   "else": []}]}
CART;

    /**
     * Messages for creating one workflow from a description.
     *
     * @param array<string, array<string, mixed>> $catalog
     * @param array<string, list<string>> $siteValues
     * @return list<array{role: string, content: string}>
     * @since 4.13.0
     */
    public function messages(string $description, array $catalog, array $siteValues = []): array
    {
        $specification = self::CREATE_INTRO . "\n" . self::LANGUAGE . "\n" . self::CONDITIONS . self::RULES . "\n"
            . self::EXAMPLES;
        if (isset($catalog['cart.order_created'], $catalog['if'])) {
            $specification .= self::CART_EXAMPLE;
        }
        $contracts = (new StepCatalog())->signatures($catalog) . "\nregistered_values: "
            // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Pure prompt builder.
            . json_encode($siteValues, JSON_THROW_ON_ERROR);
        if (! isset($catalog['if'])) {
            $specification = explode('Conditional example', $specification, 2)[0];
        }
        return [
            ['role' => 'system', 'content' => $specification . "\nAvailable contracts:\n" . $contracts],
            ['role' => 'user', 'content' => $this->clean($description)],
        ];
    }

    /**
     * The blueprint language for the editor chat: no single-blueprint output rule, no worked examples, and
     * contracts without their examples, since the current workflow and the reply shapes show real usage.
     * Depends only on the catalog and site values, so it stays byte-identical across requests.
     *
     * @param array<string, array<string, mixed>> $catalog
     * @param array<string, list<string>> $siteValues
     * @since 4.13.0
     */
    public function editSpecification(array $catalog, array $siteValues = []): string
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Pure prompt builder.
        $json = (new StepCatalog())->signatures($catalog) . "\nregistered_values: " . json_encode($siteValues, JSON_THROW_ON_ERROR);
        return self::EDIT_INTRO . "\n" . self::LANGUAGE . "\n" . (isset($catalog['if']) ? self::CONDITIONS : '')
            . self::RULES . "\nAvailable contracts:\n" . $json;
    }

    /**
     * User text without tags or NUL bytes, at most 2000 characters.
     *
     * @since 4.13.0
     */
    public function clean(string $description): string
    {
        // phpcs:ignore WordPressVIPMinimum.Functions.StripTags.StripTagsOneParameter -- Pure prompt builder.
        $description = wp_strip_all_tags(str_replace("\0", '', $description));
        return preg_replace('/\A(.{0,2000}).*\z/us', '$1', $description) ?? '';
    }
}
