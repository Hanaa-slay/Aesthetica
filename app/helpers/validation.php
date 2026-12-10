<?php

/**
 * @param array<string, mixed> $data
 * @param array<string, string> $rules
 * @return array<string, string>
 */
function validate(array $data, array $rules): array
{
    $errors = [];
    foreach ($rules as $field => $fieldRules) {
        foreach (explode('|', (string) $fieldRules) as $rule) {
            $value = trim((string) ($data[$field] ?? ''));
            if ($rule === 'required' && $value === '') $errors[$field] = 'Ce champ est requis.';
            elseif ($rule === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) $errors[$field] = 'Adresse email invalide.';
            elseif (preg_match('/^min:(\d+)$/', $rule, $m) && $value !== '' && strlen($value) < (int) $m[1]) $errors[$field] = 'Valeur trop courte.';
            elseif ($rule === 'positive' && $value !== '' && (!is_numeric($value) || (float) $value <= 0)) $errors[$field] = 'La valeur doit être positive.';
        }
    }
    return $errors;
}

/** @param array<string, mixed> $values */
function old(string $field, array $values = []): string
{
    return e($values[$field] ?? '');
}
