# Workflow Blueprint language and compiler

Status: Implemented. Language and generated node contracts are documented in [workflow-blueprint-language.md](workflow-blueprint-language.md). Compiler and engine tests pass. The processing indicator and plain-text error display were verified in a browser with mocked responses; native WordPress generation and Pro YAML loading were verified with intercepted HTTP requests.

Each node owns its parameter translation; one shared compiler assembles and validates the workflow graph. The model describes intent in a small workflow language instead of generating Future's editor storage format.

## 1. Introduce a small, versioned language

Use YAML as an internal AI output format, supporting sequences, conditions, and nested branches from the first version.

For example:

```yaml
version: 1
title: Review published content

trigger:
  type: post.published
  with:
    post_types: [post, page]

steps:
  - if:
      left: {ref: event.post.type}
      op: eq
      right: post
    then:
      - type: wait
        with:
          for: "7 days"
      - type: post.set_status
        with:
          post: {ref: event.post}
          status: draft
    else:
      - type: email.send
        with:
          to: {ref: site.admin_email}
          subject: "Page published"
          message: "Review the new page."
```

The model supplies intent and meaningful parameters. It never supplies React Flow IDs, coordinates, native settings wrappers, node versions, or connection handles.

YAML remains internal. Users continue describing workflows in the existing dialog and reviewing them in the visual editor.

## 2. Let nodes describe and compile their parameters

Add an optional `WorkflowLanguageStepInterface`, leaving the existing `StepTypeInterface` compatible with Pro and third-party extensions.

| Responsibility | Owner |
|---|---|
| Language name, parameter schema, descriptions, examples | Node definition |
| Translate parameters into native settings | Node compiler |
| References, connections, IDs, layout, graph validation | Shared compiler |
| Execute the compiled workflow | Existing workflow engine |

The optional interface provides:

- `getLanguageDefinition()` — stable language identifier, typed parameters, required values, constraints, and examples.
- `compileLanguageSettings(parameters, context)` — validated native settings, without saving or executing anything.

Reuse existing node metadata for versions, outputs, handles, and defaults. Provide shared field compilers for durations, post selections, statuses, expressions, and references so nodes do not duplicate those conversions.

Only nodes with registered language support are offered to the model. Enforce current integration availability, permissions, and Free/Pro restrictions. Conditional execution remains Pro-only.

## 3. Build one deterministic compilation pipeline

```mermaid
flowchart LR
    A[User description] --> B[Model instructions and node contracts]
    B --> C[YAML blueprint]
    C --> D[Parse and validate]
    D --> E[Compile settings and graph]
    E --> F[Validate native workflow]
    F --> G[Save inactive workflow]
```

Implementation:

- Evolve `WorkflowDraftAssembler` into a reusable compiler outside the AI-specific layer.
- Parse YAML with a bundled runtime dependency, not a development-only library. Reject custom tags, aliases, duplicate keys, multiple documents, and oversized/deep input.
- Validate the blueprint before compiling: one trigger, supported step types, required parameters, valid values, and valid references. Reject mistakes instead of silently substituting unrelated defaults.
- Resolve references through a compilation context. Generate native slugs and replace editor-only defaults such as "first available post" with concrete, valid references.
- Compile `if` conditions into the existing JSON Logic and editor condition representation. Connect `then` and `else` through the node's declared handles.
- Steps following a conditional become the shared continuation after either branch. Reject references to values that exist only in the other branch.
- Save only after compilation succeeds, always inactive. Return actionable errors such as `steps[0].then[1].with.status: unknown post status`.

The runtime engine and stored workflow format remain unchanged. No migration of existing workflows is needed.

## 4. Teach the model from the same contracts

Replace the current field-name catalog with:

- A short language specification.
- Only available, supported node contracts.
- Examples covering a sequence, conditional branches, and references.
- Instructions to return one blueprint without commentary or invented node types.

Generate documentation and prompt descriptions from the same contracts used by the compiler. This prevents the model's instructions and accepted syntax from drifting apart.

## 5. Delivery and acceptance

Default first delivery: post-published/post-updated triggers, waits, status changes, emails, and conditions, with other nodes adopting the optional interface incrementally.

Verify:

- Linear, nested, true/false, empty-branch, and shared-continuation behavior.
- Delays inside branches and downstream execution exactly once.
- Required parameters, unknown fields, unavailable integrations, and Pro restrictions.
- Reference types, scope, and editor-default resolution.
- Compiled workflows open correctly without the editor repairing their settings.
- Invalid blueprints create no workflow; valid ones remain inactive.
- Tests use mocked model responses and the existing engine, independently of API credit availability.

Implementation checks:

- Workflow unit and integration suites cover YAML restrictions, typed/scoped references, native settings, conditional graph paths, inactive saves, and rejected drafts with no persistence.
- Integration tests execute compiled status/email steps, route both branches through the native processor, and resume a real scheduled branch delay to verify the shared continuation runs once.
- Node metadata supplies native versions and handles. Generated documentation and AI prompt contracts come from the same definitions.
- Waits are relative to step execution. Runtime routine-tree expansion is bounded in addition to the blueprint's node/depth limits.
- Fixed an existing trailing-space typo in `PostResolver::__isset()` so the declared title reference resolves at runtime. Workflow storage and execution architecture remain unchanged.
