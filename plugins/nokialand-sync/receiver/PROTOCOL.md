# Nokialand Sync — protocol for custom-coded target sites

For a developer who wants to receive products from the Nokialand WooCommerce site in a
non-WordPress site (any language). `nls-receiver.php` in this folder is a working PHP example.

## Request

One URL on your site (the "endpoint"), `POST`, JSON body:

```json
{ "action": "ping | find | upsert", "source": "https://nokialand.com", "data": { ... } }
```

Headers:

| Header | Value |
|---|---|
| `X-NLS-Timestamp` | Unix time (seconds) |
| `X-NLS-Signature` | hex `HMAC-SHA256(timestamp + "." + raw_body, secret)` |
| `Authorization` | `Bearer <token>` — only if a token was set in the plugin |

Check the signature against the **raw** body, reject timestamps older than ~5 minutes.

## Response

Always JSON. Success: `{"ok": true, ...}`. Failure: `{"ok": false, "error": "text shown in the plugin log"}`
(any HTTP status).

## Actions

### `ping`
`data` is empty. Answer `{"ok": true, "message": "optional text"}`.

### `find`
`data = {"sku": "N105"}`. Answer `{"ok": true, "remote_id": "123", "remote_url": "https://..."}`
or `{"ok": true, "remote_id": null}` if not found. Used to link products that already exist on your site.

### `upsert`
```json
{
  "mode": "full | price",
  "remote_id": "123 or null",
  "create": true,
  "status": "draft | publish | pending | private",
  "options": { "sync_stock": true, "send_images": true },
  "variations": { "<source variation id>": "<your id>" },
  "product": { ...see below... }
}
```
- `mode = price`: update only prices and (if `sync_stock`) stock. Do not touch anything else.
- `mode = full`: update everything; if `remote_id` is null and `create` is true, create the product.
- If `remote_id` no longer exists on your side, answer an error with HTTP 404.

Answer:
```json
{ "ok": true, "remote_id": "123", "remote_url": "https://...", "variations": { "15": "456" }, "warnings": [] }
```
`variations` maps each source variation id to your id; it is sent back to you in later requests.

## `product` fields

Prices already have the site's price rule (multiplier / percent / rounding) applied. Prices are strings,
`""` means "no price" (for `sale_price`: no discount).

| Field | Notes |
|---|---|
| `source_id` | WooCommerce product id |
| `type` | `simple` or `variable` |
| `name`, `slug`, `sku`, `status` | |
| `regular_price`, `sale_price`, `price` | empty for `variable`: see variations |
| `currency` | currency of the source site (e.g. `IRT`) |
| `manage_stock`, `stock_quantity`, `stock_status` | `stock_status`: `instock`, `outofstock`, `onbackorder` |
| `description`, `short_description` | HTML |
| `weight`, `dimensions{length,width,height}` | |
| `categories[]` | `{name, slug, path:[{name, slug}, ... root → leaf]}` |
| `tags[]` | names |
| `images[]` | `{src, alt}`, first one is the main image |
| `attributes[]` | `{name, options[], visible, variation}` |
| `variations[]` | `{id, sku, status, regular_price, sale_price, price, manage_stock, stock_quantity, stock_status, attributes{name: option}, image{src,alt}|null}` |
| `permalink`, `modified` | product URL and last change (ISO 8601) on the source |

## Pull instead of push

The source also serves a read-only feed with the same product shape:
`GET https://nokialand.com/wp-json/nls/v1/products?page=1&per_page=50[&modified_after=ISO][&site=<site id>]`
with header `X-NLS-Key: <feed key>` (WooCommerce → همگام‌سازی سایت‌ها → تنظیمات و فید).
