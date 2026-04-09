# NullHome Template — Conventions

This document is the authoritative reference for all code conventions used in the NullHome Template project.

---

## 1. Directory Structure

| Directory / File | Purpose |
|---|---|
| `.github/workflows/` | GitHub Actions CI pipelines |
| `api/` | API front controller (`index.php`) |
| `app/` | SPA shell (`index.php`) — outputs the HTML document |
| `controllers/` | PHP controller classes (one per resource) |
| `install/` | Install wizard |
| `models/` | PHP model classes (database layer) |
| `modules/db/` | `DB.php` (PDO singleton), `QueryBuilder.php`, and `DatabaseValidationService.php` |
| `public/css/` | All application stylesheets |
| `public/js/` | All client-side JavaScript |
| `public/js/models/` | Front-end model classes |
| `public/js/views/` | Front-end view classes |
| `public/js/controllers/` | Front-end controller classes |
| `services/` | Cron-triggered PHP service scripts |
| `tests/` | PHPUnit test files |
| `tests/js/` | Jest test files |
| `views/` | PHP view partials |

---

## 2. Separation of Concerns

- **Modules are HTTP-unaware.** Files in `modules/` must not read `$_GET`, `$_POST`, `$_SERVER`, or `php://input`. They receive data as function arguments only. Currently `modules/db/` contains the database layer (`DB`, `QueryBuilder`, `DatabaseValidationService`); add new subdirectories under `modules/` for additional infrastructure concerns.
- **Views have no logic.** PHP view files in `views/` output HTML only. No database queries or business logic.
- **Controllers are thin.** Controllers parse input, call the appropriate model/service, and return a response. They contain no SQL.
- **Models are persistence-only.** Model classes interact with the database exclusively through `DB::query()` or the `QueryBuilder` (via `Model::query()`). They must not contain raw MySQL driver calls, PDO instantiation, or hand-rolled connection logic. They return plain PHP arrays or typed objects and never output HTML or JSON.
- **JS Views contain no business logic.** JS view classes render data; they do not fetch data or make decisions.
- **JS Models never touch the DOM.** JS model classes communicate with the API only.

---

## 3. Naming Conventions

### PHP

| Item | Convention | Example |
|---|---|---|
| Classes | PascalCase | `SettingsModel`, `DeviceController` |
| Methods | camelCase | `findByRoom()`, `getTable()` |
| Variables | camelCase | `$rawBody`, `$controllerFile` |
| Database columns | snake_case | `room_id`, `created_at` |
| Files | Match class name | `SettingsModel.php` |
| Constants | UPPER_SNAKE_CASE | `APP_ROOT`, `DB_HOST` |

### JavaScript

| Item | Convention | Example |
|---|---|---|
| Files | kebab-case | `base-model.js`, `app-events.js` |
| Classes | PascalCase | `BaseModel`, `AppEvents` |
| Methods | camelCase | `startPolling()`, `cloneTemplate()` |
| Private fields | `#camelCase` | `#listeners` |
| Events | `resource:action` kebab-case | `app:ready`, `device:updated` |

---

## 4. PHPDoc Standards

Every PHP class file must have a PHPDoc block at the class level. Every public and protected method must also be documented.

**Required tags per method:**

```php
/**
 * Short one-line description.
 *
 * Optional longer description.
 *
 * @param  type $name  Description.
 * @return type        Description.
 * @throws ExceptionClass When/why it throws.
 */
```

- Use `@param` for every parameter.
- Use `@return` (even for `void`).
- Use `@throws` whenever the method can throw.

---

## 5. JSDoc Standards

Every JavaScript function and method must have a JSDoc block.

**Required tags:**

```javascript
/**
 * Short one-line description.
 *
 * @param  {type} name  Description.
 * @returns {type}      Description.
 * @async               Present when the function is async.
 */
```

- Use `@param` for every parameter.
- Use `@returns` (not `@return`) for the return value.
- Add `@async` on async functions.

---

## 6. MVC Layering

| Layer | PHP | JS | Responsibility |
|---|---|---|---|
| Model | `models/*.php` | `public/js/models/*.js` | Data access / API calls |
| View | `views/*.php` | `public/js/views/*.js` | Presentation only |
| Controller | `controllers/*.php` | `public/js/controllers/*.js` | Orchestration |
| Events | — | `public/js/app-events.js` | Pub/sub between layers |
| Bootstrap | `index.php` / `api/index.php` | `public/js/app.js` | Entry points |

---

## 7. Path Constant Rule

**Always use `APP_ROOT` to build file system paths.**

```php
// ✅ Correct
require_once APP_ROOT . '/models/Device.php';

// ❌ Wrong — never use dirname() chains
require_once dirname(__DIR__) . '/models/Device.php';
```

`APP_ROOT` is defined in `config.php` and `config.test.php` as `__DIR__` of the project root. Every file that needs to reference other files must use this constant.

---

## 8. Writing a Controller

**File location:** `controllers/{Resource}Controller.php`

Every controller must extend the abstract `Controller` base class and implement the `handle()` method. Override `index()` to respond to routes that have no action segment.

```php
<?php

require_once APP_ROOT . '/models/ExampleModel.php';

/**
 * Example resource controller.
 *
 * Routes:
 *   GET  /api/example          — list all items
 *   GET  /api/example/{id}     — get a single item
 *   PUT  /api/example/{id}     — update an item
 *   GET  /api/example/advanced — specialized handler function
 */
class ExampleController extends Controller
{
    /**
     * Handles /api/example (no action segment).
     *
     * @return void
     */
    public function index(): void
    {
        $model = new ExampleModel();

        if ($this->method === 'GET') {
            $this->ok($model->all());
            return;
        }

        $this->methodNotAllowed();
    }

    /**
     * Handles GET /api/example/advanced — a specialized named action.
     *
     * @param array $params Remaining path segments (unused).
     * @return void
     */
    public function advanced(array $params): void
    {
        if ($this->method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        $model = new ExampleModel();
        $this->ok($model->findAdvanced());
    }

    /**
     * Handles /api/example/{id} where $action is an item ID.
     *
     * GET → returns the item.
     * PUT → updates the item; expects JSON body {"name":"…"}.
     *
     * @param string $action Path segment after the resource name (item ID).
     * @param array  $params Remaining path segments (unused).
     * @return void
     */
    public function handle(string $action, array $params): void
    {
        $id    = (int) $action;
        $model = new ExampleModel();

        switch ($this->method) {
            case 'GET':
                $row = $model->find($id);
                if ($row === null) {
                    $this->notFound("Item {$id} not found.");
                    return;
                }
                $this->ok($row);
                break;

            case 'PUT':
                $row = $model->find($id);
                if ($row === null) {
                    $this->notFound("Item {$id} not found.");
                    return;
                }
                $model->update($id, $this->body);
                $this->ok($model->find($id));
                break;

            default:
                $this->methodNotAllowed();
        }
    }
}
```

**Rules:**
- One controller per resource; the class name must be `{Resource}Controller` (PascalCase).
- Controllers are thin: parse input, call the model, return a response. No SQL.
- Use `$this->ok()`, `$this->error()`, `$this->notFound()`, and `$this->methodNotAllowed()` for responses.
- Access the HTTP method via `$this->method`; access the JSON request body via `$this->body`.

---

## 9. Writing a Model

**File location:** `models/{Resource}Model.php`

Every model must extend the abstract `Model` base class and implement `getTable()` and `getFields()`. The base class provides `all()`, `find()`, `insert()`, `update()`, and `delete()` via the `DB` class. Use `Model::query()` for more complex queries; it returns a `QueryBuilder` instance.

**Models must never contain raw MySQL driver calls or hand-rolled PDO connections.** All database access must go through `DB::query()` or the `QueryBuilder`.

```php
<?php

require_once APP_ROOT . '/models/Model.php';
require_once APP_ROOT . '/modules/db/QueryBuilder.php';

/**
 * Example model — stores example records in the database.
 *
 * Table: examples
 * Columns: id (PK), name VARCHAR(100) NOT NULL, value TEXT NULL
 */
class ExampleModel extends Model
{
    /**
     * Returns the database table name.
     *
     * @return string
     */
    public function getTable(): string
    {
        return 'examples';
    }

    /**
     * Returns the field definitions for schema synchronisation.
     *
     * Each entry defines a column; `DB::sync()` (called automatically by every
     * base-class method) will create or alter the table to match these definitions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFields(): array
    {
        return [
            [
                'name'     => 'name',
                'type'     => 'VARCHAR',
                'length'   => 100,
                'nullable' => false,
                'default'  => null,
            ],
            [
                'name'     => 'value',
                'type'     => 'TEXT',
                'length'   => null,
                'nullable' => true,
                'default'  => null,
            ],
        ];
    }

    /**
     * Returns all rows with a specific value (QueryBuilder example).
     *
     * @param string $value The value to filter by.
     * @return array<int, array<string, mixed>>
     */
    public function findByValue(string $value): array
    {
        // ✅ Use the QueryBuilder — never write raw SQL inline here
        return static::query()
            ->where('value', $value)
            ->orderBy('name')
            ->get();
    }
}
```

**Rules:**
- One model per resource; the class name must be `{Resource}Model` (PascalCase).
- Implement `getTable()` (returns the table name) and `getFields()` (returns column definitions).
- `DB::sync()` is called automatically by every base-class method before each query. It is idempotent: it creates the table if it does not exist and adds or modifies columns to match `getFields()`, making it safe to call repeatedly.
- For custom queries use `static::query()` (returns `QueryBuilder`) or `DB::query($sql, $params)`.
- Never use raw MySQL driver functions (`mysqli_*`) or instantiate PDO directly.
- Register new models in `modules/db/DatabaseValidationService.php` so the install wizard can validate the schema.

---

## 10. Writing a Module

**File location:** `modules/{concern}/{ClassName}.php`

Modules are reusable, HTTP-unaware infrastructure classes. They must not read superglobals (`$_GET`, `$_POST`, `$_SERVER`, `php://input`). All inputs must be passed as method arguments.

Place each module in its own subdirectory under `modules/` named after the infrastructure concern (e.g. `modules/mail/`, `modules/cache/`).

```php
<?php

/**
 * Example module — demonstrates the module pattern.
 *
 * Modules are stateless helpers or singletons. They receive all data as
 * arguments and never interact with the HTTP layer.
 */
class ExampleService
{
    /**
     * Performs some reusable operation.
     *
     * @param string $input Data to process.
     * @return string Processed result.
     */
    public static function process(string $input): string
    {
        // Business logic here — no $_GET, $_POST, or echo
        return strtolower(trim($input));
    }
}
```

**Rules:**
- No superglobal access (`$_GET`, `$_POST`, `$_SERVER`, `php://input`).
- No HTML output (`echo`, `print`).
- Every public method must be fully documented with PHPDoc.
- Load modules with `require_once APP_ROOT . '/modules/{concern}/{ClassName}.php'`.
