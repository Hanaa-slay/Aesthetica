<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

/**
 * Minimal session-backed CSRF token helper for state-changing backoffice forms.
 */
class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public function __construct(private Session $session) {}

    /**
     * Return the current token, creating one when needed.
     */
    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public function validate(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $stored = $this->session->get(self::SESSION_KEY);

        return is_string($stored) && $stored !== '' && hash_equals($stored, $token);
    }
}
