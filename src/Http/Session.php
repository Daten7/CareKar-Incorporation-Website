<?php

declare(strict_types=1);

namespace CareKar\Http;

/**
 * Wrapper around PHP's native session with secure cookie settings, flash messages and
 * "old input" for re-filling forms after a validation error.
 * Works on a plain array in tests (start() is never called there).
 */
final class Session
{
    /** @var array<string, mixed> */
    private array $data = [];
    private bool $native = false;

    public function start(string $savePath, bool $secure, string $name = 'carekar_session'): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->bindNative();

            return;
        }
        if (!is_dir($savePath)) {
            @mkdir($savePath, 0770, true);
        }
        if (is_dir($savePath) && is_writable($savePath)) {
            session_save_path($savePath);
        }
        session_name($secure ? '__Host-' . $name : $name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '28800');
        session_start();
        $this->bindNative();
        $this->ageFlash();
    }

    private function bindNative(): void
    {
        $this->data = &$_SESSION;
        $this->native = true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function forget(string $key): void
    {
        unset($this->data[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->forget($key);

        return $value;
    }

    /** Store a message for the next request only. */
    public function flash(string $type, string $message): void
    {
        $this->data['_flash']['new'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type: string, message: string}> */
    public function flashes(): array
    {
        return $this->data['_flash']['old'] ?? [];
    }

    /**
     * @param array<string, string> $input
     * @param array<string, string> $errors
     */
    public function flashInput(array $input, array $errors = []): void
    {
        unset($input['password'], $input['password_confirmation'], $input['current_password'], $input['_token']);
        $this->data['_flash']['input'] = $input;
        $this->data['_flash']['errors'] = $errors;
    }

    /** @return array<string, string> */
    public function oldInput(): array
    {
        return $this->data['_flash']['old_input'] ?? [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->data['_flash']['old_errors'] ?? [];
    }

    /** Move "new" flash data to "old" so it is visible during exactly one request. */
    public function ageFlash(): void
    {
        $flash = $this->data['_flash'] ?? [];
        $this->data['_flash'] = [
            'old' => $flash['new'] ?? [],
            'new' => [],
            'old_input' => $flash['input'] ?? [],
            'old_errors' => $flash['errors'] ?? [],
        ];
    }

    public function regenerate(): void
    {
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function invalidate(): void
    {
        $this->data = [];
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_regenerate_id(true);
            $this->bindNative();
        }
    }
}
