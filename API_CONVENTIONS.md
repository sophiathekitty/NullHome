# NullHome Template — API Conventions

All API endpoints go through `/api/index.php`, the single API front controller.

---

## 1. URL Structure and Routing Algorithm

### URL Patterns

Three path patterns are supported:

```
/api/{controller name}
/api/{controller name}/{param}
/api/{controller name}/{function name}/{param}
```

| Pattern | Example URL | `$resource` | `$action` | `$params` | Dispatched to |
|---|---|---|---|---|---|
| `/api/{controller name}` | `/api/settings` | `settings` | `null` | `[]` | `index()` |
| `/api/{controller name}/{param}` | `/api/settings/dark_mode` | `settings` | `dark_mode` | `[]` | `handle('dark_mode', [])` |
| `/api/{controller name}/{function name}/{param}` | `/api/settings/toggle/dark_mode` | `settings` | `toggle` | `['dark_mode']` | `toggle(['dark_mode'])` |

**Notes:**
- In the second pattern (`/{param}`), if the segment matches a method name on the controller, that method is called directly instead of `handle()`. The example above assumes `dark_mode` is not a method name on `SettingsController`, so `handle()` is invoked.
- In the third pattern (`/{function name}/{param}`), if `{function name}` matches a method name on the controller, that method is called with `[{param}]` as its argument; otherwise, `handle()` is called with `{function name}` as its first argument and `[{param}]` as the params array.

### Resolution Algorithm

```
1. Parse REQUEST_URI → strip /api/ prefix → split on /
2. $segments[0] = $resource   (the controller name, lower-case)
3. $segments[1] = $action     (the function name or param; null if absent)
4. $segments[2..n] = $params  (additional path segments, e.g. [{param}])
5. Build controller path: APP_ROOT . '/controllers/' . ucfirst($resource) . 'Controller.php'
6. If file does not exist → 404 JSON {"success":false,"data":null,"error":"Unknown resource: {$resource}"}
7. require_once the file, instantiate ucfirst($resource) . 'Controller'
8. If $action is null or empty → call $controller->index()
9. Else if method_exists($controller, $action) → call $controller->{$action}($params)
10. Else → call $controller->handle($action, $params)
    (handle() is abstract on Controller — all controllers must implement it)
11. Wrap entire dispatch in try/catch \Throwable → emit 500 on unexpected error
```

---

## 2. Standard Response Envelope

**Every API response must use this shape:**

```json
{
    "success": true,
    "data": <payload or null>,
    "error": <string or null>
}
```

Rules:
- Both `data` and `error` keys are **always present**.
- On success: `success = true`, `error = null`.
- On failure: `success = false`, `data = null`.
- `Content-Type: application/json; charset=utf-8` must be set on every response.

---

## 3. Response Examples

### Success

```json
{
    "success": true,
    "data": {
        "id": 42,
        "name": "Living Room Lamp",
        "state": 1
    },
    "error": null
}
```

### Error

```json
{
    "success": false,
    "data": null,
    "error": "Device not found."
}
```

### Validation Error (400)

```json
{
    "success": false,
    "data": null,
    "error": "The 'name' field is required."
}
```

---

## 4. Debug Key (reserved)

A `"debug"` key may be appended to the envelope during local development for additional diagnostic information. It must **never** be present in production responses and is omitted in all normal operation.

```json
{
    "success": false,
    "data": null,
    "error": "Something went wrong.",
    "debug": "PDOException: SQLSTATE[42S02]..."
}
```
