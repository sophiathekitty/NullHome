<?php

/**
 * API front controller.
 *
 * Single entry point for all /api/* requests. Parses the URL, resolves the
 * appropriate controller file, and dispatches to the correct method.
 */

header('Content-Type: application/json; charset=utf-8');

// ── Bootstrap ────────────────────────────────────────────────────────────────

if (!file_exists(__DIR__ . '/../config.php')) {
    http_response_code(503);
    echo json_encode(['success' => false, 'data' => null, 'error' => 'Application not configured. Please run the installer.']);
    exit;
}

require_once __DIR__ . '/../config.php';
require_once APP_ROOT . '/modules/db/DB.php';
require_once APP_ROOT . '/controllers/Controller.php';

// ── URL parsing ───────────────────────────────────────────────────────────────

try {
    $uri    = $_SERVER['REQUEST_URI'] ?? '/';
    $path   = parse_url($uri, PHP_URL_PATH);

    // Strip /api/ prefix and leading slash
    $path   = preg_replace('#^/?api/?#', '', $path);
    $path   = trim($path, '/');

    $segments = $path !== '' ? explode('/', $path) : [];

    $resource = $segments[0] ?? null;
    $action   = $segments[1] ?? null;
    $params   = array_slice($segments, 2);

    if (empty($resource)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'data' => null, 'error' => 'No resource specified.']);
        exit;
    }

    // ── Controller resolution ─────────────────────────────────────────────────

    $controllerFile  = APP_ROOT . '/controllers/' . ucfirst($resource) . 'Controller.php';

    if (!file_exists($controllerFile)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'data' => null, 'error' => "Unknown resource: {$resource}"]);
        exit;
    }

    require_once $controllerFile;

    $controllerClass = ucfirst($resource) . 'Controller';
    $controller      = new $controllerClass();

    // ── Dispatch ──────────────────────────────────────────────────────────────

    if ($action === null || $action === '') {
        $controller->index();
    } elseif (method_exists($controller, $action)) {
        $controller->{$action}($params);
    } else {
        $controller->handle($action, $params);
    }
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'data' => null, 'error' => 'Internal server error: ' . $e->getMessage()]);
    exit;
}
