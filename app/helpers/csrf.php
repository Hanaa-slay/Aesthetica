<?php

function csrf_token(?string $token = null): string
{
    return $token ?? '';
}

function csrf_field(?string $token = null): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token($token)) . '">';
}
