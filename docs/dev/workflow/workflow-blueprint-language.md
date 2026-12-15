# Workflow Blueprint version 1

This is Future's internal AI output language. Users describe workflows in the existing dialog and review inactive drafts in the visual editor. Existing workflows and the runtime format do not change.

Required root fields: `version: 1`, `title`, `trigger`, and a nonempty `steps` sequence. Optional `description` is plain text. A trigger or ordinary step has `type` and `with`. Optional `id` exposes typed outputs as `steps.id.output`. References use `{ref: name}`; native expressions and editor storage fields are rejected.

Each condition uses `if: {left: {ref: name}, op: eq, right: value}`, with `then` and `else` sequences. Operators: `eq`, `neq`, `gt`, `gte`, `lt`, `lte`. The right value must match the left reference type. Branches may be nested or empty. Steps following a condition run once after the selected branch, including after a scheduled delay. Conditional execution requires Pro.

References from earlier steps and enclosing scopes are available. Branch outputs cannot escape into siblings or the shared continuation. Trigger contracts declare event references. `site.admin_email` is always an email reference. Post selections require concrete post references; the compiler never stores the editor's "first available post" placeholder.

Wait durations are relative to when the wait step runs. Post types and statuses must be registered on the current site. Required parameters must be provided; unknown fields, unavailable steps, invalid types, and invalid values cause a path-specific error before any workflow is created.

Limits: 32 KiB YAML, 32 parser nesting levels, 32 native nodes, eight nested branches, and 2048 expanded runtime routine steps. YAML tags, anchors, aliases, duplicate keys, and document markers are rejected. Waits and conditions require outgoing connections; a condition may have an empty branch that ends the workflow.

When PublishPress Cart is active, `cart.order_created` exposes `event.order.amount` from the native order total. The total is a decimal string, so use a quoted decimal comparison value such as `right: "100"` with `op: gt`. With Pro, a conditional can send email to `{ref: site.admin_email}` only on the true branch, with an empty false branch. Cart order events must not be substituted with post-published events or invented post price references.

Only registered step definitions implementing `WorkflowLanguageStepInterface` are available to the compiler and model. Integration availability comes from the existing step registry; Pro-only nodes are omitted on Free. Route access requires the workflow editing capability and REST nonce. Compilation never saves or executes anything. The AI route persists a draft only after compilation and native graph validation succeed.

Generation uses WordPress AI provider connections and the exact provider and model selected in Future settings. The model dropdown loads available text-generation models grouped by connected provider. Failed loading or an unavailable saved model preserves the existing settings until a valid replacement is selected. Future does not collect a separate API key or fall back to another model. Setup offers the official OpenAI adapter installer when no adapter is installed, or links to WordPress Connections. Each request has a 16 KiB combined prompt limit, 2,048 output-token limit, and 45-second timeout. One generation is attempted; truncated output is rejected without a retry or partial save. Each user can make up to eight attempts per ten minutes. These are request limits; actual costs depend on provider and model pricing.

## Node contracts

Generated from the same `getLanguageDefinition()` and output schemas used by the compiler and prompt. Regenerate with `wp eval-file docs/dev/workflow/generate-blueprint-reference.php`. This reference includes registered Pro definitions; the prompt filters them according to the installation.

### `post.updated`

```json
{
    "references": {
        "event.post": {
            "type": "post",
            "path": "postAfter"
        },
        "event.post.type": {
            "type": "string",
            "path": "postAfter.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "postAfter.status"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.title": {
            "type": "string",
            "path": "postAfter.title"
        }
    },
    "name": "post.updated",
    "parameters": {
        "post_types": {
            "type": "post_types",
            "required": true,
            "description": "Registered post type slugs."
        }
    },
    "examples": [
        {
            "post_types": [
                "post"
            ]
        }
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "postBefore",
            "type": "post"
        },
        {
            "name": "postAfter",
            "type": "post"
        },
        {
            "name": "postId",
            "type": "integer"
        }
    ]
}
```

### `post.published`

```json
{
    "references": {
        "event.post": {
            "type": "post",
            "path": "postAfter"
        },
        "event.post.type": {
            "type": "string",
            "path": "postAfter.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "postAfter.status"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.title": {
            "type": "string",
            "path": "postAfter.title"
        }
    },
    "name": "post.published",
    "parameters": {
        "post_types": {
            "type": "post_types",
            "required": true,
            "description": "Registered post type slugs."
        }
    },
    "examples": [
        {
            "post_types": [
                "post",
                "page"
            ]
        }
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "postBefore",
            "type": "post"
        },
        {
            "name": "postAfter",
            "type": "post"
        },
        {
            "name": "postId",
            "type": "integer"
        }
    ]
}
```

### `cart.order_created`

```json
{
    "name": "cart.order_created",
    "description": "When a PublishPress Cart order is created. Use this for Cart orders, not post.published.",
    "parameters": [],
    "references": {
        "event.order": {
            "type": "post",
            "path": "post"
        },
        "event.order.id": {
            "type": "integer",
            "path": "orderId"
        },
        "event.order.status": {
            "type": "string",
            "path": "status"
        },
        "event.order.amount": {
            "type": "string",
            "path": "orderAmount",
            "description": "Total as a decimal string. Compare with a quoted decimal string, e.g. right: \"100\"."
        }
    },
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "post",
            "type": "post"
        },
        {
            "name": "orderId",
            "type": "integer"
        },
        {
            "name": "status",
            "type": "string"
        },
        {
            "name": "orderAmount",
            "type": "string"
        },
        {
            "name": "customerName",
            "type": "string"
        },
        {
            "name": "customerEmail",
            "type": "string"
        },
        {
            "name": "customerUser",
            "type": "user"
        },
        {
            "name": "products",
            "type": "array"
        },
        {
            "name": "orderDate",
            "type": "datetime"
        }
    ]
}
```

### `post.set_status`

```json
{
    "name": "post.set_status",
    "parameters": {
        "post": {
            "type": "post",
            "required": true,
            "description": "A typed post reference."
        },
        "status": {
            "type": "status",
            "required": true,
            "description": "A registered post status slug."
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "status": "draft"
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        }
    ]
}
```

### `email.send`

```json
{
    "name": "email.send",
    "parameters": {
        "to": {
            "type": "email",
            "required": true,
            "description": "Email list or an email reference."
        },
        "subject": {
            "type": "expression",
            "required": true,
            "description": "Text or a scalar reference."
        },
        "message": {
            "type": "expression",
            "required": true,
            "description": "Text or a scalar reference."
        }
    },
    "examples": [
        {
            "to": {
                "ref": "site.admin_email"
            },
            "subject": "Review content",
            "message": "Please review the published content."
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        }
    ]
}
```

### `wait`

```json
{
    "name": "wait",
    "parameters": {
        "for": {
            "type": "duration",
            "required": true,
            "description": "1-9999 minutes, hours, days, weeks or months, relative to this step."
        }
    },
    "examples": [
        {
            "for": "7 days"
        }
    ],
    "elementaryType": "advanced",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "schedule_date",
            "type": "datetime"
        },
        {
            "name": "action_uid_hash",
            "type": "string"
        },
        {
            "name": "repeat_count",
            "type": "integer"
        },
        {
            "name": "repeat_limit",
            "type": "integer"
        }
    ]
}
```

### `if`

```json
{
    "name": "if",
    "syntax": "{if: {left: {ref: name}, op: eq, right: value}, then: [...], else: [...]}",
    "examples": [
        {
            "if": {
                "left": {
                    "ref": "event.post.type"
                },
                "op": "eq",
                "right": "post"
            },
            "then": [],
            "else": []
        }
    ],
    "elementaryType": "advanced",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "branch",
            "type": "string"
        }
    ]
}
```
