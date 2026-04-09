<?php

require_once APP_ROOT . '/models/SettingsModel.php';
require_once APP_ROOT . '/modules/db/QueryBuilder.php';

/**
 * Settings API controller.
 *
 * Routes:
 *   GET    /api/settings          — list all settings
 *   POST   /api/settings          — create a new setting
 *   GET    /api/settings/{name}   — get a single setting by key
 *   PUT    /api/settings/{name}   — update a setting's value by key
 *   DELETE /api/settings/{name}   — delete a setting by key
 */
class SettingsController extends Controller
{
    /**
     * Handles /api/settings (no name segment).
     *
     * GET  → returns all settings.
     * POST → creates a new setting; expects JSON body {"key":"…","value":"…"}.
     *
     * @return void
     */
    public function index(): void
    {
        $model = new SettingsModel();

        switch ($this->method) {
            case 'GET':
                $this->ok($model->all());
                break;

            case 'POST':
                $key   = trim($this->body['key'] ?? '');
                $value = $this->body['value']     ?? null;

                if ($key === '') {
                    $this->error('key is required.');
                    return;
                }

                try {
                    $id  = $model->insert(['key' => $key, 'value' => $value]);
                    $row = $model->find($id);
                    $this->ok($row);
                } catch (\PDOException $e) {
                    if (str_contains($e->getMessage(), 'Duplicate entry')) {
                        $this->error("A setting with key '{$key}' already exists.", 409);
                    } else {
                        throw $e;
                    }
                }
                break;

            default:
                $this->methodNotAllowed();
        }
    }

    /**
     * Handles /api/settings/{name} where $action is the setting key.
     *
     * GET    → returns the setting row.
     * PUT    → updates the setting value; expects JSON body {"value":"…"}.
     * DELETE → deletes the setting.
     *
     * @param string $action The setting key (name segment from the URL).
     * @param array  $params Remaining path segments (unused).
     * @return void
     */
    public function handle(string $action, array $params): void
    {
        $name  = $action;
        $model = new SettingsModel();
        $row   = SettingsModel::query()->where('key', '=', $name)->first();

        switch ($this->method) {
            case 'GET':
                if ($row === null) {
                    $this->notFound("Setting '{$name}' not found.");
                    return;
                }
                $this->ok($row);
                break;

            case 'PUT':
                if ($row === null) {
                    $this->notFound("Setting '{$name}' not found.");
                    return;
                }
                $value = $this->body['value'] ?? null;
                $model->update((int) $row['id'], ['value' => $value]);
                $this->ok($model->find((int) $row['id']));
                break;

            case 'DELETE':
                if ($row === null) {
                    $this->notFound("Setting '{$name}' not found.");
                    return;
                }
                $model->delete((int) $row['id']);
                $this->ok(null);
                break;

            default:
                $this->methodNotAllowed();
        }
    }
}
