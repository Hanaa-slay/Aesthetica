<?php

use flight\Session;

/** @return array<string, mixed>|null */
function flash(?string $type = null, ?string $message = null, ?Session $session = null): ?array
{
    if ($session === null) return null;
    if ($message !== null && in_array($type, ['success', 'error', 'info'], true)) {
        $session->set('_flash', ['type' => $type, 'message' => $message]);
        return null;
    }
    $value = $session->get('_flash');
    $session->delete('_flash');
    return is_array($value) ? $value : null;
}
