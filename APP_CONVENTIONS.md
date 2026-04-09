# NullHome Template — App (Front-End) Conventions

All client-side code follows a strict Model → View → Controller pattern using
plain ES2022 classes. No frameworks, no bundlers.

---

## 1. Directory Structure

```
public/js/
├── app-events.js          ← Static event dispatcher
├── app.js                 ← Bootstrap — instantiates controllers
├── models/
│   └── base-model.js      ← HTTP client base class
├── views/
│   └── base-view.js       ← Template + container manager
└── controllers/
    └── base-controller.js ← Polling and lifecycle base class
```

Test files mirror this structure under `tests/js/`.

---

## 2. Layer Responsibilities

| Layer | File pattern | Responsibility |
|---|---|---|
| **Model** | `public/js/models/*.js` | Communicate with the PHP API only. No DOM access. |
| **View** | `public/js/views/*.js` | Render data into the DOM. No API calls, no decisions. |
| **Controller** | `public/js/controllers/*.js` | Orchestrate model → view. Handle user events. |
| **AppEvents** | `public/js/app-events.js` | Pub/sub bus. Decouples controllers from each other. |
| **app.js** | `public/js/app.js` | Bootstrap. Instantiate controllers and call `init()`. |

---

## 3. Class Interfaces

### BaseModel

```javascript
class BaseModel {
    constructor(basePath)               // stores this._basePath
    async get(path = '')                // GET  basePath+path
    async post(path, body)              // POST basePath+path
    async put(path, body)               // PUT  basePath+path
    async delete(path)                  // DELETE basePath+path
    async request(method, path, body)   // unwraps API envelope
}
```

### BaseView

```javascript
class BaseView {
    constructor(templateId, containerId)  // select by ID
    cloneTemplate()                       // → DocumentFragment (deep clone)
    clear()                               // empties container
    render(data)                          // → throws (must be overridden)
}
```

### BaseController

```javascript
class BaseController {
    constructor()                    // this._pollInterval = null
    init()                           // no-op; override in subclasses
    async refresh()                  // → throws (must be overridden)
    startPolling(intervalMs)         // setInterval → this.refresh()
    stopPolling()                    // clearInterval + null
}
```

---

## 4. AppEvents Interface

```javascript
AppEvents.on(eventName, callback)      // subscribe
AppEvents.off(eventName, callback)     // unsubscribe
AppEvents.emit(eventName, payload)     // publish
```

### Event Naming Convention

Events use `resource:action` format in kebab-case:

| Event | When fired |
|---|---|
| `app:ready` | After all controllers have been initialised |
| `device:updated` | After a device state change |
| `device:created` | After a new device is created |
| `settings:changed` | After a setting is updated |

Wildcard listeners (`'*'`) receive `(eventName, payload)` as arguments.

---

## 5. Envelope Rule

**Only `BaseModel#request()` may touch `response.success`, `response.data`, and `response.error`.**

All other code (callers of `get()`, `post()`, etc.) always receives the unwrapped `data` value.

When `response.success` is `false`, `request()` throws:
```javascript
throw new Error(response.error ?? 'API request failed.');
```

---

## 6. Template Rules

- Use `<template id="...">` elements in `app/index.php` for reusable HTML fragments.
- Clone with `BaseView#cloneTemplate()` — never with `innerHTML`.
- Each template must have a unique `id`.
- Templates contain no inline scripts or inline styles.

---

## 7. Naming Conventions

| Item | Convention | Example |
|---|---|---|
| JS files | kebab-case | `base-model.js`, `device-view.js` |
| Classes | PascalCase | `BaseModel`, `DeviceController` |
| Methods | camelCase | `startPolling()`, `cloneTemplate()` |
| Private fields | `#camelCase` | `#listeners` |
| Events | `resource:action` | `device:updated` |
| Test files | mirror source path + `.test.js` | `tests/js/models/base-model.test.js` |

---

## 8. What Belongs Where?

| Task | Layer |
|---|---|
| Fetch device list from API | Model |
| Render device cards to DOM | View |
| Wire model → view → user events | Controller |
| Broadcast "device updated" | Controller via AppEvents |
| React to "device updated" | Another controller via AppEvents |
| Bootstrap everything on load | app.js |

---

## 9. JS Testing Conventions

- **Test runner:** Jest 29+
- **Environment:** jsdom (configured in `jest.config.js`)
- **Test location:** `tests/js/` — mirrors `public/js/` directory structure.
- **File naming:** `<source-file>.test.js`
- **Coverage threshold:** ≥ 80% line coverage (`npm run test:coverage`)
- **Module system:** `module.exports` / `require()` — no ES module `import`/`export`.
- **Run tests:** `npm test`
- **Run coverage:** `npm run test:coverage`
- **Run linter:** `npm run lint`
