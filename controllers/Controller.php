<?php

/**
 * Abstract base controller for all API controllers.
 *
 * Provides HTTP method detection, JSON request body parsing,
 * and standard JSON response helpers.
 */
abstract class Controller
{
    /** @var string HTTP request method (uppercased). */
    protected string $method;

    /** @var array Decoded JSON request body. */
    protected array $body;

    /**
     * Initialises the controller with the current HTTP method and parsed request body.
     */
    public function __construct()
    {
        $this->method  = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawBody       = file_get_contents('php://input');
        $this->body    = json_decode($rawBody, true) ?? [];
    }

    /**
     * Called when a path segment does not match any method on the controller.
     * Controllers must implement this; return a 404 response for unknown actions.
     *
     * @param string $action The unrecognised action string.
     * @param array  $params Remaining path segments.
     * @return void
     */
    abstract public function handle(string $action, array $params): void;

    /**
     * Called when no action segment is present in the URL.
     * Default implementation returns 404; controllers should override.
     *
     * @return void
     */
    public function index(): void
    {
        $this->notFound('No default action defined for this resource.');
    }

    // ── JSON response helpers ─────────────────────────────────────────────────

    /**
     * Emits a successful JSON response (HTTP 200).
     *
     * @param mixed $data Payload to include under the "data" key.
     * @return void
     */
    protected function ok(mixed $data = null): void
    {
        $this->respond(true, $data, null);
    }

    /**
     * Emits an error JSON response.
     *
     * @param string $message Human-readable error description.
     * @param int    $status  HTTP status code (default 400).
     * @return void
     */
    protected function error(string $message, int $status = 400): void
    {
        http_response_code($status);
        $this->respond(false, null, $message);
    }

    /**
     * Emits a 404 JSON response.
     *
     * @param string $message Human-readable not-found description.
     * @return void
     */
    protected function notFound(string $message = 'Not found'): void
    {
        $this->error($message, 404);
    }

    /**
     * Emits a 405 Method Not Allowed JSON response.
     *
     * @return void
     */
    protected function methodNotAllowed(): void
    {
        $this->error('Method not allowed', 405);
    }

    /**
     * Serialises and outputs the standard JSON envelope, then exits.
     *
     * @param bool        $success Whether the request succeeded.
     * @param mixed       $data    Response payload (null on failure).
     * @param string|null $error   Error message (null on success).
     * @return void
     */
    private function respond(bool $success, mixed $data, ?string $error): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $success,
            'data'    => $data,
            'error'   => $error,
        ]);
        exit;
    }
}
