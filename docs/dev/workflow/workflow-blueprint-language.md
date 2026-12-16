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

### `site.admin_initialized`

```json
{
    "name": "site.admin_initialized",
    "risk": "This workflow can run on every admin request. Review its actions and performance impact.",
    "parameters": [],
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": []
}
```

### `cart.checkout_completed`

```json
{
    "name": "cart.checkout_completed",
    "parameters": {
        "product_ids": {
            "type": "post_ids"
        },
        "customer": {
            "type": "customer_filter"
        },
        "date_range": {
            "type": "date_range"
        },
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
    "references": {
        "event.order": {
            "type": "post",
            "path": "post"
        },
        "event.order.id": {
            "type": "integer",
            "path": "orderId"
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

### `cart.coupon_applied`

```json
{
    "name": "cart.coupon_applied",
    "parameters": {
        "product_ids": {
            "type": "post_ids"
        },
        "customer": {
            "type": "customer_filter"
        },
        "date_range": {
            "type": "date_range"
        },
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        },
        "coupon_codes": {
            "type": "text"
        },
        "restrict_to_order": {
            "type": "boolean"
        }
    },
    "references": {
        "event.order": {
            "type": "post",
            "path": "post"
        },
        "event.order.id": {
            "type": "integer",
            "path": "orderId"
        },
        "event.coupon_code": {
            "type": "string",
            "path": "couponCode"
        },
        "event.coupon_id": {
            "type": "integer",
            "path": "couponId"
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
            "name": "couponCode",
            "type": "string"
        },
        {
            "name": "couponId",
            "type": "integer"
        },
        {
            "name": "productId",
            "type": "integer"
        },
        {
            "name": "orderId",
            "type": "integer"
        },
        {
            "name": "customerEmail",
            "type": "string"
        }
    ]
}
```

### `cart.order_created`

```json
{
    "name": "cart.order_created",
    "description": "When a PublishPress Cart order is created. Use this for Cart orders, not post.published.",
    "note": "Order amount is a decimal string; compare it with a quoted decimal string.",
    "parameters": {
        "product_ids": {
            "type": "post_ids"
        },
        "customer": {
            "type": "customer_filter"
        },
        "date_range": {
            "type": "date_range"
        },
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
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

### `cart.order_refunded`

```json
{
    "name": "cart.order_refunded",
    "parameters": {
        "product_ids": {
            "type": "post_ids"
        },
        "customer": {
            "type": "customer_filter"
        },
        "date_range": {
            "type": "date_range"
        },
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
    "references": {
        "event.order": {
            "type": "post",
            "path": "post"
        },
        "event.order.id": {
            "type": "integer",
            "path": "orderId"
        },
        "event.refund_amount": {
            "type": "string",
            "path": "refundAmount"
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
            "name": "refundAmount",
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

### `cart.subscription_created`

```json
{
    "name": "cart.subscription_created",
    "parameters": {
        "product_ids": {
            "type": "post_ids"
        },
        "customer": {
            "type": "customer_filter"
        },
        "date_range": {
            "type": "date_range"
        },
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        },
        "subscription_statuses": {
            "type": "choice_list",
            "choices": [
                "pending-payment",
                "active",
                "trialing",
                "past_due",
                "paused",
                "canceled",
                "completed",
                "unpaid",
                "incomplete"
            ]
        }
    },
    "references": {
        "event.subscription": {
            "type": "post",
            "path": "post"
        },
        "event.subscription.id": {
            "type": "integer",
            "path": "subscriptionId"
        },
        "event.subscription.status": {
            "type": "string",
            "path": "status"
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
            "name": "subscriptionId",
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

### `cart.subscription_status_changed`

```json
{
    "name": "cart.subscription_status_changed",
    "parameters": {
        "product_ids": {
            "type": "post_ids"
        },
        "customer": {
            "type": "customer_filter"
        },
        "date_range": {
            "type": "date_range"
        },
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        },
        "new_statuses": {
            "type": "choice_list",
            "choices": [
                "pending-payment",
                "active",
                "trialing",
                "past_due",
                "paused",
                "canceled",
                "completed",
                "unpaid",
                "incomplete"
            ]
        },
        "old_statuses": {
            "type": "choice_list",
            "choices": [
                "pending-payment",
                "active",
                "trialing",
                "past_due",
                "paused",
                "canceled",
                "completed",
                "unpaid",
                "incomplete"
            ]
        }
    },
    "references": {
        "event.subscription": {
            "type": "post",
            "path": "post"
        },
        "event.subscription.id": {
            "type": "integer",
            "path": "subscriptionId"
        },
        "event.subscription.status": {
            "type": "string",
            "path": "status"
        },
        "event.old_status": {
            "type": "string",
            "path": "oldStatus"
        },
        "event.new_status": {
            "type": "string",
            "path": "newStatus"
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
            "name": "subscriptionId",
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
        },
        {
            "name": "oldStatus",
            "type": "string"
        },
        {
            "name": "newStatus",
            "type": "string"
        }
    ]
}
```

### `hook.received`

```json
{
    "name": "hook.received",
    "risk": "This step uses a custom WordPress hook; review the hook name and its arguments.",
    "parameters": {
        "hook": {
            "type": "text",
            "required": true
        },
        "priority": {
            "type": "integer"
        },
        "args": {
            "type": "args"
        }
    },
    "examples": [
        {
            "hook": "my_custom_hook"
        }
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "args",
            "type": "__dynamic__:args"
        }
    ]
}
```

### `site.initialized`

```json
{
    "name": "site.initialized",
    "risk": "This workflow can run on every site request. Review its actions and performance impact.",
    "parameters": [],
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": []
}
```

### `post.legacy_action`

```json
{
    "name": "post.legacy_action",
    "parameters": [],
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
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
            "name": "postId",
            "type": "integer"
        }
    ]
}
```

### `post.author_changed`

```json
{
    "name": "post.author_changed",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "postAfter"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "postAfter.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "postAfter.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "postAfter.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "postAfter.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "postAfter.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "postAfter.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "postAfter.terms.category.name"
        },
        "event.previous_post": {
            "type": "post",
            "path": "postBefore"
        },
        "event.previous_post.id": {
            "type": "integer",
            "path": "postBefore.id"
        },
        "event.previous_post.type": {
            "type": "string",
            "path": "postBefore.type"
        },
        "event.previous_post.status": {
            "type": "string",
            "path": "postBefore.status"
        },
        "event.previous_post.title": {
            "type": "string",
            "path": "postBefore.title"
        },
        "event.previous_post.author.name": {
            "type": "string",
            "path": "postBefore.author.display_name"
        },
        "event.previous_post.author.email": {
            "type": "email",
            "path": "postBefore.author.email"
        },
        "event.previous_post.tags": {
            "type": "string",
            "path": "postBefore.terms.post_tag.name"
        },
        "event.previous_post.categories": {
            "type": "string",
            "path": "postBefore.terms.category.name"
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

### `post.authors_changed`

```json
{
    "name": "post.authors_changed",
    "parameters": [],
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
        },
        "event.author_emails": {
            "type": "email",
            "path": "authorEmails"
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
            "name": "postId",
            "type": "integer"
        },
        {
            "name": "authors",
            "type": "array"
        },
        {
            "name": "authorEmails",
            "type": "string"
        }
    ]
}
```

### `post.created`

```json
{
    "name": "post.created",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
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
            "name": "post",
            "type": "post"
        },
        {
            "name": "postId",
            "type": "integer"
        }
    ]
}
```

### `post.meta_changed`

```json
{
    "name": "post.meta_changed",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        },
        "meta_keys": {
            "type": "text"
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
        }
    },
    "examples": [
        {
            "post_types": [
                "post"
            ],
            "meta_keys": "review"
        }
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "post",
            "type": "post"
        },
        {
            "name": "postId",
            "type": "integer"
        },
        {
            "name": "action",
            "type": "string"
        },
        {
            "name": "metaId",
            "type": "integer"
        },
        {
            "name": "metaKey",
            "type": "string"
        },
        {
            "name": "metaValue",
            "type": "string"
        },
        {
            "name": "oldMetaValue",
            "type": "string"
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
        },
        "event.post.author.name": {
            "type": "string",
            "path": "postAfter.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "postAfter.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "postAfter.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "postAfter.terms.category.name"
        }
    },
    "name": "post.published",
    "parameters": {
        "post_types": {
            "type": "post_types",
            "description": "Registered post type slugs."
        },
        "where": {
            "type": "condition",
            "description": "Post filter rules."
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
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

### `post.row_action`

```json
{
    "name": "post.row_action",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        },
        "label": {
            "type": "text"
        },
        "confirmation": {
            "type": "confirmation"
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
        }
    },
    "examples": [
        {
            "post_types": [
                "post"
            ],
            "label": "Review"
        }
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "post",
            "type": "post"
        },
        {
            "name": "postId",
            "type": "integer"
        }
    ]
}
```

### `post.saved`

```json
{
    "name": "post.saved",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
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
            "name": "post",
            "type": "post"
        },
        {
            "name": "update",
            "type": "boolean"
        },
        {
            "name": "postId",
            "type": "integer"
        }
    ]
}
```

### `post.scheduled`

```json
{
    "name": "post.scheduled",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "postAfter"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "postAfter.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "postAfter.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "postAfter.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "postAfter.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "postAfter.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "postAfter.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "postAfter.terms.category.name"
        },
        "event.previous_post": {
            "type": "post",
            "path": "postBefore"
        },
        "event.previous_post.id": {
            "type": "integer",
            "path": "postBefore.id"
        },
        "event.previous_post.type": {
            "type": "string",
            "path": "postBefore.type"
        },
        "event.previous_post.status": {
            "type": "string",
            "path": "postBefore.status"
        },
        "event.previous_post.title": {
            "type": "string",
            "path": "postBefore.title"
        },
        "event.previous_post.author.name": {
            "type": "string",
            "path": "postBefore.author.display_name"
        },
        "event.previous_post.author.email": {
            "type": "email",
            "path": "postBefore.author.email"
        },
        "event.previous_post.tags": {
            "type": "string",
            "path": "postBefore.terms.post_tag.name"
        },
        "event.previous_post.categories": {
            "type": "string",
            "path": "postBefore.terms.category.name"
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

### `post.status_changed`

```json
{
    "name": "post.status_changed",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "postAfter"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "postAfter.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "postAfter.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "postAfter.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "postAfter.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "postAfter.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "postAfter.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "postAfter.terms.category.name"
        },
        "event.previous_post": {
            "type": "post",
            "path": "postBefore"
        },
        "event.previous_post.id": {
            "type": "integer",
            "path": "postBefore.id"
        },
        "event.previous_post.type": {
            "type": "string",
            "path": "postBefore.type"
        },
        "event.previous_post.status": {
            "type": "string",
            "path": "postBefore.status"
        },
        "event.previous_post.title": {
            "type": "string",
            "path": "postBefore.title"
        },
        "event.previous_post.author.name": {
            "type": "string",
            "path": "postBefore.author.display_name"
        },
        "event.previous_post.author.email": {
            "type": "email",
            "path": "postBefore.author.email"
        },
        "event.previous_post.tags": {
            "type": "string",
            "path": "postBefore.terms.post_tag.name"
        },
        "event.previous_post.categories": {
            "type": "string",
            "path": "postBefore.terms.category.name"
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
        },
        "event.post.author.name": {
            "type": "string",
            "path": "postAfter.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "postAfter.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "postAfter.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "postAfter.terms.category.name"
        }
    },
    "name": "post.updated",
    "parameters": {
        "post_types": {
            "type": "post_types",
            "description": "Registered post type slugs."
        },
        "where": {
            "type": "condition",
            "description": "Post filter rules."
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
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

### `post.workflow_enabled`

```json
{
    "name": "post.workflow_enabled",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        },
        "label": {
            "type": "text"
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
        }
    },
    "examples": [
        {
            "post_types": [
                "post"
            ],
            "label": "Review"
        }
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "post",
            "type": "post"
        },
        {
            "name": "postId",
            "type": "integer"
        }
    ]
}
```

### `schedule.trigger`

```json
{
    "name": "schedule.trigger",
    "parameters": {
        "schedule": {
            "type": "schedule",
            "required": true
        }
    },
    "references": {
        "event.schedule_date": {
            "type": "datetime",
            "path": "schedule_date"
        },
        "event.repeat_count": {
            "type": "integer",
            "path": "repeat_count"
        },
        "event.repeat_limit": {
            "type": "integer",
            "path": "repeat_limit"
        }
    },
    "examples": [
        {
            "schedule": {
                "whenToRun": "now",
                "dateSource": "calendar",
                "recurrence": "single"
            }
        }
    ],
    "elementaryType": "trigger",
    "outputs": [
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

### `post.terms_added`

```json
{
    "name": "post.terms_added",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        },
        "terms": {
            "type": "terms",
            "required": true
        }
    },
    "references": {
        "event.post": {
            "type": "post",
            "path": "postAfter"
        },
        "event.post.id": {
            "type": "integer",
            "path": "postId"
        },
        "event.post.type": {
            "type": "string",
            "path": "postAfter.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "postAfter.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "postAfter.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "postAfter.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "postAfter.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "postAfter.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "postAfter.terms.category.name"
        },
        "event.previous_post": {
            "type": "post",
            "path": "postBefore"
        },
        "event.previous_post.id": {
            "type": "integer",
            "path": "postBefore.id"
        },
        "event.previous_post.type": {
            "type": "string",
            "path": "postBefore.type"
        },
        "event.previous_post.status": {
            "type": "string",
            "path": "postBefore.status"
        },
        "event.previous_post.title": {
            "type": "string",
            "path": "postBefore.title"
        },
        "event.previous_post.author.name": {
            "type": "string",
            "path": "postBefore.author.display_name"
        },
        "event.previous_post.author.email": {
            "type": "email",
            "path": "postBefore.author.email"
        },
        "event.previous_post.tags": {
            "type": "string",
            "path": "postBefore.terms.post_tag.name"
        },
        "event.previous_post.categories": {
            "type": "string",
            "path": "postBefore.terms.category.name"
        }
    },
    "examples": [
        {
            "post_types": [
                "post"
            ],
            "terms": {
                "taxonomy": "category",
                "terms": [
                    1
                ]
            }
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

### `user.created`

```json
{
    "name": "user.created",
    "parameters": {
        "roles": {
            "type": "roles",
            "description": "Trigger only for these user roles."
        }
    },
    "references": {
        "event.user": {
            "type": "user",
            "path": "user"
        },
        "event.user.id": {
            "type": "integer",
            "path": "user.id"
        },
        "event.user.email": {
            "type": "email",
            "path": "user.email"
        },
        "event.user.login": {
            "type": "string",
            "path": "user.login"
        },
        "event.user.display_name": {
            "type": "string",
            "path": "user.display_name"
        }
    },
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "user",
            "type": "user"
        },
        {
            "name": "userId",
            "type": "integer"
        },
        {
            "name": "roles",
            "type": "array"
        }
    ]
}
```

### `user.deleted`

```json
{
    "name": "user.deleted",
    "parameters": {
        "roles": {
            "type": "roles"
        },
        "user_ids": {
            "type": "user_ids"
        }
    },
    "references": {
        "event.user.id": {
            "type": "integer",
            "path": "user.id"
        },
        "event.user.email": {
            "type": "email",
            "path": "user.email"
        },
        "event.user.login": {
            "type": "string",
            "path": "user.login"
        },
        "event.user.display_name": {
            "type": "string",
            "path": "user.display_name"
        }
    },
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "user",
            "type": "user"
        },
        {
            "name": "userId",
            "type": "integer"
        },
        {
            "name": "roles",
            "type": "array"
        }
    ]
}
```

### `user.role_changed`

```json
{
    "name": "user.role_changed",
    "parameters": {
        "roles_before": {
            "type": "roles"
        },
        "roles_after": {
            "type": "roles"
        },
        "user_ids": {
            "type": "user_ids"
        }
    },
    "references": {
        "event.user": {
            "type": "user",
            "path": "user"
        },
        "event.user.id": {
            "type": "integer",
            "path": "user.id"
        },
        "event.user.email": {
            "type": "email",
            "path": "user.email"
        },
        "event.user.login": {
            "type": "string",
            "path": "user.login"
        },
        "event.user.display_name": {
            "type": "string",
            "path": "user.display_name"
        }
    },
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "user",
            "type": "user"
        },
        {
            "name": "addedRoles",
            "type": "array"
        },
        {
            "name": "removedRoles",
            "type": "array"
        }
    ]
}
```

### `woo.coupon_applied`

```json
{
    "name": "woo.coupon_applied",
    "parameters": [],
    "references": {
        "event.coupon_code": {
            "type": "string",
            "path": "couponCode"
        },
        "event.coupon_id": {
            "type": "integer",
            "path": "couponId"
        }
    },
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "couponCode",
            "type": "string"
        },
        {
            "name": "couponId",
            "type": "integer"
        }
    ]
}
```

### `woo.membership_status_changed`

```json
{
    "name": "woo.membership_status_changed",
    "parameters": [],
    "references": {
        "event.membership_id": {
            "type": "integer",
            "path": "membershipId"
        },
        "event.user_id": {
            "type": "integer",
            "path": "userId"
        },
        "event.old_status": {
            "type": "string",
            "path": "oldStatus"
        },
        "event.new_status": {
            "type": "string",
            "path": "newStatus"
        }
    },
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "membershipId",
            "type": "integer"
        },
        {
            "name": "userId",
            "type": "integer"
        },
        {
            "name": "oldStatus",
            "type": "string"
        },
        {
            "name": "newStatus",
            "type": "string"
        }
    ]
}
```

### `woo.order_status_changed`

```json
{
    "name": "woo.order_status_changed",
    "parameters": [],
    "references": {
        "event.order_id": {
            "type": "integer",
            "path": "orderId"
        },
        "event.old_status": {
            "type": "string",
            "path": "oldStatus"
        },
        "event.new_status": {
            "type": "string",
            "path": "newStatus"
        }
    },
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "orderId",
            "type": "integer"
        },
        {
            "name": "oldStatus",
            "type": "string"
        },
        {
            "name": "newStatus",
            "type": "string"
        }
    ]
}
```

### `woo.product_price_changed`

```json
{
    "name": "woo.product_price_changed",
    "parameters": [],
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "productId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
        },
        "event.product_id": {
            "type": "integer",
            "path": "productId"
        },
        "event.price": {
            "type": "string",
            "path": "price"
        },
        "event.regular_price": {
            "type": "string",
            "path": "regularPrice"
        },
        "event.sale_price": {
            "type": "string",
            "path": "salePrice"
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
            "name": "productId",
            "type": "integer"
        },
        {
            "name": "price",
            "type": "string"
        },
        {
            "name": "regularPrice",
            "type": "string"
        },
        {
            "name": "salePrice",
            "type": "string"
        }
    ]
}
```

### `woo.product_stock_changed`

```json
{
    "name": "woo.product_stock_changed",
    "parameters": [],
    "references": {
        "event.post": {
            "type": "post",
            "path": "post"
        },
        "event.post.id": {
            "type": "integer",
            "path": "productId"
        },
        "event.post.type": {
            "type": "string",
            "path": "post.type"
        },
        "event.post.status": {
            "type": "string",
            "path": "post.status"
        },
        "event.post.title": {
            "type": "string",
            "path": "post.title"
        },
        "event.post.author.name": {
            "type": "string",
            "path": "post.author.display_name"
        },
        "event.post.author.email": {
            "type": "email",
            "path": "post.author.email"
        },
        "event.post.tags": {
            "type": "string",
            "path": "post.terms.post_tag.name"
        },
        "event.post.categories": {
            "type": "string",
            "path": "post.terms.category.name"
        },
        "event.product_id": {
            "type": "integer",
            "path": "productId"
        },
        "event.stock_quantity": {
            "type": "string",
            "path": "stockQuantity"
        },
        "event.stock_status": {
            "type": "string",
            "path": "stockStatus"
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
            "name": "productId",
            "type": "integer"
        },
        {
            "name": "stockQuantity",
            "type": "string"
        },
        {
            "name": "stockStatus",
            "type": "string"
        }
    ]
}
```

### `woo.subscription_status_changed`

```json
{
    "name": "woo.subscription_status_changed",
    "parameters": [],
    "references": {
        "event.subscription_id": {
            "type": "integer",
            "path": "subscriptionId"
        },
        "event.old_status": {
            "type": "string",
            "path": "oldStatus"
        },
        "event.new_status": {
            "type": "string",
            "path": "newStatus"
        }
    },
    "examples": [
        []
    ],
    "elementaryType": "trigger",
    "outputs": [
        {
            "name": "subscriptionId",
            "type": "integer"
        },
        {
            "name": "oldStatus",
            "type": "string"
        },
        {
            "name": "newStatus",
            "type": "string"
        }
    ]
}
```

### `post.add_author`

```json
{
    "name": "post.add_author",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "authors": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "authors": "editor"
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

### `post.add_meta`

```json
{
    "name": "post.add_meta",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "key": {
            "type": "text",
            "required": true
        },
        "value": {
            "type": "expression",
            "required": true
        },
        "single": {
            "type": "boolean"
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "key": "reviewed",
            "value": "yes"
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "metaId",
            "type": "integer"
        }
    ]
}
```

### `post.add_terms`

```json
{
    "name": "post.add_terms",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "terms": {
            "type": "terms",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "terms": {
                "taxonomy": "category",
                "terms": [
                    1
                ]
            }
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

### `user.add_role`

```json
{
    "name": "user.add_role",
    "risk": "This step adds a role to the selected user. Review the user and role before applying.",
    "parameters": {
        "user": {
            "type": "user",
            "required": true
        },
        "role": {
            "type": "role",
            "required": true
        }
    },
    "examples": [
        {
            "user": {
                "ref": "event.user"
            },
            "role": "editor"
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

### `debug.log`

```json
{
    "name": "debug.log",
    "parameters": {
        "message": {
            "type": "expression"
        },
        "level": {
            "type": "choice",
            "choices": [
                "debug",
                "info",
                "notice",
                "warning",
                "error",
                "critical",
                "alert"
            ]
        }
    },
    "examples": [
        {
            "message": "Workflow ran",
            "level": "info"
        }
    ],
    "elementaryType": "advanced",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        }
    ]
}
```

### `post.bulk_set_status`

```json
{
    "name": "post.bulk_set_status",
    "risk": "This step changes the status of every matching post.",
    "parameters": {
        "post_types": {
            "type": "post_types",
            "required": true
        },
        "post_statuses": {
            "type": "post_statuses",
            "required": true
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "status": {
            "type": "status",
            "required": true
        }
    },
    "examples": [
        {
            "post_types": [
                "post"
            ],
            "post_statuses": [
                "draft"
            ],
            "status": "publish"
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

### `post.bulk_delete`

```json
{
    "name": "post.bulk_delete",
    "risk": "This step trashes or permanently deletes every matching post.",
    "parameters": {
        "post_types": {
            "type": "post_types",
            "required": true
        },
        "post_statuses": {
            "type": "post_statuses",
            "required": true
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "mode": {
            "type": "choice",
            "choices": [
                "trash",
                "delete"
            ],
            "required": true
        }
    },
    "examples": [
        {
            "post_types": [
                "post"
            ],
            "post_statuses": [
                "draft"
            ],
            "mode": "trash"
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

### `user.set_role`

```json
{
    "name": "user.set_role",
    "risk": "This step replaces the selected user\u2019s roles. Review the user and role before applying.",
    "parameters": {
        "user": {
            "type": "user",
            "required": true
        },
        "role": {
            "type": "role",
            "required": true
        }
    },
    "examples": [
        {
            "user": {
                "ref": "event.user"
            },
            "role": "editor"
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

### `post.deactivate_workflow`

```json
{
    "name": "post.deactivate_workflow",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "workflow": {
            "type": "workflow",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "workflow": {
                "ref": "workflow.current"
            }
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

### `post.delete`

```json
{
    "name": "post.delete",
    "risk": "This step permanently deletes the selected post. Review the target before applying.",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            }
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

### `post.delete_meta`

```json
{
    "name": "post.delete_meta",
    "risk": "This step deletes post metadata. An empty value deletes all values for the key.",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "key": {
            "type": "text",
            "required": true
        },
        "value": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "key": "reviewed",
            "value": "yes"
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "metaId",
            "type": "integer"
        }
    ]
}
```

### `user.delete_meta`

```json
{
    "name": "user.delete_meta",
    "risk": "This step deletes user metadata. Review the selected user and meta key before applying.",
    "parameters": {
        "user": {
            "type": "user",
            "required": true
        },
        "key": {
            "type": "text",
            "required": true
        }
    },
    "examples": [
        {
            "user": {
                "ref": "event.user"
            },
            "key": "department"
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

### `hook.execute`

```json
{
    "name": "hook.execute",
    "risk": "This step uses a custom WordPress hook; review the hook name and its arguments.",
    "parameters": {
        "hook": {
            "type": "text",
            "required": true
        },
        "args": {
            "type": "args"
        }
    },
    "examples": [
        {
            "hook": "my_custom_hook"
        }
    ],
    "elementaryType": "advanced",
    "outputs": [
        {
            "name": "args",
            "type": "__dynamic__:args"
        }
    ]
}
```

### `post.duplicate`

```json
{
    "name": "post.duplicate",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "status": {
            "type": "status"
        },
        "title_prefix": {
            "type": "text",
            "required": true
        },
        "copy_meta": {
            "type": "boolean"
        },
        "copy_taxonomies": {
            "type": "boolean"
        },
        "copy_featured_image": {
            "type": "boolean",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "title_prefix": "Copy of ",
            "copy_featured_image": false
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "newPostIds",
            "type": "array"
        },
        {
            "name": "input",
            "type": "input"
        }
    ]
}
```

### `cart.add_order_note`

```json
{
    "name": "cart.add_order_note",
    "parameters": {
        "order_id": {
            "type": "expression",
            "required": true
        },
        "note": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "order_id": {
                "ref": "event.order.id"
            },
            "note": "Please review"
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

### `cart.cancel_subscription`

```json
{
    "name": "cart.cancel_subscription",
    "risk": "This step cancels the selected Cart subscription.",
    "parameters": {
        "subscription_id": {
            "type": "expression",
            "required": true
        },
        "when": {
            "type": "choice",
            "choices": [
                "now",
                "period_end"
            ]
        }
    },
    "examples": [
        {
            "subscription_id": "123",
            "when": "period_end"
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

### `cart.set_order_status`

```json
{
    "name": "cart.set_order_status",
    "parameters": {
        "order_id": {
            "type": "expression",
            "required": true
        },
        "status": {
            "type": "choice",
            "required": true,
            "choices": [
                "pending-payment",
                "paid",
                "completed",
                "refunded",
                "failed"
            ]
        }
    },
    "examples": [
        {
            "order_id": {
                "ref": "event.order.id"
            },
            "status": "completed"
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

### `cart.create_coupon`

```json
{
    "name": "cart.create_coupon",
    "parameters": {
        "code": {
            "type": "expression",
            "required": true
        },
        "discount_type": {
            "type": "choice",
            "choices": [
                "percent",
                "fixed"
            ],
            "required": true
        },
        "amount": {
            "type": "expression",
            "required": true
        },
        "expiry_date": {
            "type": "expression"
        }
    },
    "examples": [
        {
            "code": "SAVE10",
            "discount_type": "percent",
            "amount": "10"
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

### `cart.duplicate_product`

```json
{
    "name": "cart.duplicate_product",
    "parameters": {
        "product_id": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "product_id": "123"
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "productId",
            "type": "integer"
        }
    ]
}
```

### `cart.expire_coupon`

```json
{
    "name": "cart.expire_coupon",
    "parameters": {
        "coupon": {
            "type": "expression",
            "required": true
        },
        "date": {
            "type": "expression"
        }
    },
    "examples": [
        {
            "coupon": "SAVE10"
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

### `cart.generate_coupon`

```json
{
    "name": "cart.generate_coupon",
    "parameters": {
        "prefix": {
            "type": "expression"
        },
        "discount_type": {
            "type": "choice",
            "choices": [
                "percent",
                "fixed"
            ],
            "required": true
        },
        "amount": {
            "type": "expression",
            "required": true
        },
        "expiry_date": {
            "type": "expression"
        },
        "email_to": {
            "type": "email"
        }
    },
    "examples": [
        {
            "discount_type": "percent",
            "amount": "10"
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

### `cart.change_subscription_pause`

```json
{
    "name": "cart.change_subscription_pause",
    "risk": "This step pauses or resumes a Cart subscription.",
    "parameters": {
        "subscription_id": {
            "type": "expression",
            "required": true
        },
        "action": {
            "type": "choice",
            "choices": [
                "pause",
                "resume"
            ]
        }
    },
    "examples": [
        {
            "subscription_id": "123",
            "action": "pause"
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

### `cart.refund_order`

```json
{
    "name": "cart.refund_order",
    "risk": "This step refunds the Cart order. An omitted amount refunds the full order.",
    "parameters": {
        "order_id": {
            "type": "expression",
            "required": true
        },
        "amount": {
            "type": "expression"
        },
        "restock": {
            "type": "choice",
            "choices": [
                "NO",
                "YES"
            ]
        }
    },
    "examples": [
        {
            "order_id": {
                "ref": "event.order.id"
            },
            "amount": "10.00"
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

### `post.query`

```json
{
    "name": "post.query",
    "parameters": {
        "post_types": {
            "type": "post_types"
        },
        "post_statuses": {
            "type": "post_statuses"
        },
        "post_ids": {
            "type": "post_ids"
        },
        "post_authors": {
            "type": "post_authors"
        },
        "post_terms": {
            "type": "post_terms"
        },
        "where": {
            "type": "condition"
        }
    },
    "examples": [
        {
            "post_types": [
                "post"
            ],
            "post_statuses": [
                "draft"
            ]
        }
    ],
    "elementaryType": "advanced",
    "outputs": [
        {
            "name": "posts",
            "type": "array"
        },
        {
            "name": "input",
            "type": "input"
        }
    ]
}
```

### `post.remove_author`

```json
{
    "name": "post.remove_author",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "authors": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "authors": "editor"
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

### `post.remove_terms`

```json
{
    "name": "post.remove_terms",
    "risk": "This step removes terms from the selected post. Review the taxonomy and terms before applying.",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "terms": {
            "type": "terms",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "terms": {
                "taxonomy": "category",
                "terms": [
                    1
                ]
            }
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

### `user.remove_role`

```json
{
    "name": "user.remove_role",
    "risk": "This step removes a role from the selected user. Review the user and role before applying.",
    "parameters": {
        "user": {
            "type": "user",
            "required": true
        },
        "role": {
            "type": "role",
            "required": true
        }
    },
    "examples": [
        {
            "user": {
                "ref": "event.user"
            },
            "role": "editor"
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

### `email.ask`

```json
{
    "name": "email.ask",
    "note": "Each option is a separate output. Expiry is in minutes.",
    "parameters": {
        "to": {
            "type": "email",
            "required": true
        },
        "subject": {
            "type": "expression",
            "required": true
        },
        "message": {
            "type": "expression",
            "required": true
        },
        "options": {
            "type": "options",
            "required": true
        },
        "require_login": {
            "type": "boolean"
        },
        "expires_minutes": {
            "type": "integer",
            "min": 1,
            "max": 525600
        }
    },
    "examples": [
        {
            "to": {
                "ref": "site.admin_email"
            },
            "subject": "Approval",
            "message": "Please choose.",
            "options": [
                {
                    "name": "yes",
                    "label": "Yes"
                },
                {
                    "name": "no",
                    "label": "No"
                }
            ]
        }
    ],
    "elementaryType": "advanced",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "optionName",
            "type": "string"
        },
        {
            "name": "recipient",
            "type": "email"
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

### `notification.send`

```json
{
    "name": "notification.send",
    "note": "The output and read branches may both run. readBy and readingTime are available only in read.",
    "parameters": {
        "to": {
            "type": "expression",
            "required": true
        },
        "subject": {
            "type": "expression",
            "required": true
        },
        "message": {
            "type": "expression",
            "required": true
        },
        "notification_type": {
            "type": "choice",
            "required": true,
            "choices": [
                "info",
                "success",
                "warning",
                "error"
            ]
        }
    },
    "examples": [
        {
            "to": "administrator",
            "subject": "Review",
            "message": "Please review.",
            "notification_type": "info"
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "readingTime",
            "type": "datetime"
        },
        {
            "name": "readBy",
            "type": "user"
        }
    ]
}
```

### `debug.ray`

```json
{
    "name": "debug.ray",
    "parameters": {
        "data": {
            "type": "debug_data"
        },
        "label": {
            "type": "text"
        },
        "color": {
            "type": "choice",
            "choices": [
                "default",
                "green",
                "orange",
                "red",
                "blue",
                "purple",
                "gray"
            ]
        }
    },
    "examples": [
        {
            "data": {
                "input": true
            },
            "label": "Workflow",
            "color": "blue"
        }
    ],
    "elementaryType": "advanced",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        }
    ]
}
```

### `post.set_authors`

```json
{
    "name": "post.set_authors",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "authors": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "authors": "editor"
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

### `post.set_terms`

```json
{
    "name": "post.set_terms",
    "risk": "This step replaces terms on the selected post. Review the taxonomy and terms before applying.",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "terms": {
            "type": "terms",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "terms": {
                "taxonomy": "category",
                "terms": [
                    1
                ]
            }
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

### `post.stick`

```json
{
    "name": "post.stick",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            }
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

### `post.unstick`

```json
{
    "name": "post.unstick",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            }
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

### `post.update`

```json
{
    "name": "post.update",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "data": {
            "type": "post_data",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "data": {
                "title": "Updated title"
            }
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "updatedPost",
            "type": "post"
        }
    ]
}
```

### `post.update_meta`

```json
{
    "name": "post.update_meta",
    "parameters": {
        "post": {
            "type": "post",
            "required": true
        },
        "key": {
            "type": "text",
            "required": true
        },
        "value": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "post": {
                "ref": "event.post"
            },
            "key": "reviewed",
            "value": "yes"
        }
    ],
    "elementaryType": "action",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "metaId",
            "type": "integer"
        }
    ]
}
```

### `user.update_meta`

```json
{
    "name": "user.update_meta",
    "risk": "This step changes user metadata. Review the selected user and meta key before applying.",
    "parameters": {
        "user": {
            "type": "user",
            "required": true
        },
        "key": {
            "type": "text",
            "required": true
        },
        "value": {
            "type": "expression"
        }
    },
    "examples": [
        {
            "user": {
                "ref": "event.user"
            },
            "key": "department",
            "value": "sales"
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

### `user.update_profile`

```json
{
    "name": "user.update_profile",
    "risk": "This step changes user profile data. Review the selected user and fields before applying.",
    "parameters": {
        "user": {
            "type": "user",
            "required": true
        },
        "display_name": {
            "type": "expression"
        },
        "first_name": {
            "type": "expression"
        },
        "last_name": {
            "type": "expression"
        },
        "email": {
            "type": "email"
        },
        "url": {
            "type": "expression"
        },
        "description": {
            "type": "expression"
        }
    },
    "examples": [
        {
            "user": {
                "ref": "event.user"
            },
            "first_name": "Pat"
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

### `interaction.ask`

```json
{
    "name": "interaction.ask",
    "parameters": {
        "responders": {
            "type": "expression",
            "required": true
        },
        "subject": {
            "type": "expression",
            "required": true
        },
        "message": {
            "type": "expression",
            "required": true
        },
        "notification_type": {
            "type": "choice",
            "required": true,
            "choices": [
                "info",
                "success",
                "warning",
                "error"
            ]
        },
        "options": {
            "type": "options",
            "required": true
        }
    },
    "examples": [
        {
            "responders": "administrator",
            "subject": "Approval requested",
            "message": "Please choose an option.",
            "notification_type": "info",
            "options": [
                {
                    "name": "yes",
                    "label": "Yes"
                },
                {
                    "name": "no",
                    "label": "No"
                }
            ]
        }
    ],
    "elementaryType": "advanced",
    "outputs": [
        {
            "name": "input",
            "type": "input"
        },
        {
            "name": "responders",
            "type": "string"
        },
        {
            "name": "optionName",
            "type": "string"
        }
    ]
}
```

### `woo.add_membership`

```json
{
    "name": "woo.add_membership",
    "parameters": {
        "user_id": {
            "type": "expression",
            "required": true
        },
        "plan_id": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "user_id": "123",
            "plan_id": "123"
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

### `woo.add_order_note`

```json
{
    "name": "woo.add_order_note",
    "parameters": {
        "order_id": {
            "type": "expression",
            "required": true
        },
        "note": {
            "type": "expression",
            "required": true
        },
        "note_type": {
            "type": "choice",
            "choices": [
                "private",
                "customer"
            ]
        }
    },
    "examples": [
        {
            "order_id": "123",
            "note": "Review"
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

### `woo.cancel_subscription`

```json
{
    "name": "woo.cancel_subscription",
    "risk": "This step cancels a WooCommerce subscription.",
    "parameters": {
        "subscription_id": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "subscription_id": "123"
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

### `woo.change_order_status`

```json
{
    "name": "woo.change_order_status",
    "risk": "This step changes order statuses and may affect multiple orders.",
    "parameters": {
        "order_id": {
            "type": "expression"
        },
        "match_status": {
            "type": "choice",
            "choices": [
                "any"
            ]
        },
        "older_than_days": {
            "type": "expression"
        },
        "status": {
            "type": "choice",
            "choices": [],
            "required": true
        }
    },
    "examples": [
        {
            "order_id": "123",
            "status": "completed"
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

### `woo.change_subscription_status`

```json
{
    "name": "woo.change_subscription_status",
    "risk": "This step changes a WooCommerce subscription status and can cancel it.",
    "parameters": {
        "subscription_id": {
            "type": "expression",
            "required": true
        },
        "status": {
            "type": "choice",
            "choices": [
                "active",
                "on-hold",
                "cancelled",
                "pending-cancel",
                "expired"
            ],
            "required": true
        }
    },
    "examples": [
        {
            "subscription_id": "123",
            "status": "on-hold"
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

### `woo.create_coupon`

```json
{
    "name": "woo.create_coupon",
    "parameters": {
        "code": {
            "type": "expression",
            "required": true
        },
        "discount_type": {
            "type": "choice",
            "choices": [
                "percent",
                "fixed_cart",
                "fixed_product"
            ],
            "required": true
        },
        "amount": {
            "type": "expression",
            "required": true
        },
        "expiry_date": {
            "type": "expression"
        },
        "usage_limit": {
            "type": "expression"
        }
    },
    "examples": [
        {
            "code": "SAVE10",
            "discount_type": "percent",
            "amount": "10"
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

### `woo.create_order`

```json
{
    "name": "woo.create_order",
    "parameters": {
        "product_id": {
            "type": "expression",
            "required": true
        },
        "quantity": {
            "type": "expression"
        },
        "customer_id": {
            "type": "expression"
        },
        "status": {
            "type": "choice",
            "choices": [],
            "required": true
        }
    },
    "examples": [
        {
            "product_id": "123",
            "status": "pending"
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

### `woo.create_product`

```json
{
    "name": "woo.create_product",
    "parameters": {
        "name": {
            "type": "expression",
            "required": true
        },
        "regular_price": {
            "type": "expression",
            "required": true
        },
        "sale_price": {
            "type": "expression"
        },
        "sku": {
            "type": "expression"
        },
        "stock_quantity": {
            "type": "expression"
        },
        "description": {
            "type": "expression"
        },
        "status": {
            "type": "choice",
            "choices": [
                "publish",
                "draft",
                "pending",
                "private"
            ],
            "required": true
        }
    },
    "examples": [
        {
            "name": "Product",
            "regular_price": "10.00",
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

### `woo.expire_coupon`

```json
{
    "name": "woo.expire_coupon",
    "parameters": {
        "coupon": {
            "type": "expression",
            "required": true
        },
        "date": {
            "type": "expression"
        }
    },
    "examples": [
        {
            "coupon": "SAVE10"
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

### `woo.generate_coupon`

```json
{
    "name": "woo.generate_coupon",
    "parameters": {
        "prefix": {
            "type": "expression"
        },
        "discount_type": {
            "type": "choice",
            "choices": [
                "percent",
                "fixed_cart",
                "fixed_product"
            ],
            "required": true
        },
        "amount": {
            "type": "expression",
            "required": true
        },
        "expiry_date": {
            "type": "expression"
        },
        "usage_limit": {
            "type": "expression"
        },
        "email_to": {
            "type": "email"
        }
    },
    "examples": [
        {
            "discount_type": "percent",
            "amount": "10"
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

### `woo.remove_membership`

```json
{
    "name": "woo.remove_membership",
    "parameters": {
        "user_id": {
            "type": "expression",
            "required": true
        },
        "plan_id": {
            "type": "expression",
            "required": true
        }
    },
    "examples": [
        {
            "user_id": "123",
            "plan_id": "123"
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

### `woo.set_product_price`

```json
{
    "name": "woo.set_product_price",
    "parameters": {
        "product": {
            "type": "expression",
            "required": true
        },
        "regular_price": {
            "type": "expression"
        },
        "sale_price": {
            "type": "expression"
        }
    },
    "examples": [
        {
            "product": "123",
            "sale_price": "10.00"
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

### `woo.set_product_stock`

```json
{
    "name": "woo.set_product_stock",
    "parameters": {
        "product": {
            "type": "expression",
            "required": true
        },
        "quantity": {
            "type": "expression"
        },
        "status": {
            "type": "choice",
            "choices": [
                "",
                "instock",
                "outofstock",
                "onbackorder"
            ]
        }
    },
    "examples": [
        {
            "product": "123",
            "quantity": "5"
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
