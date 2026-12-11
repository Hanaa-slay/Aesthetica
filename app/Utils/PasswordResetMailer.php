<?php

declare(strict_types=1);

namespace App\Utils;

/** Writes simulated password reset messages outside the public web root. */
class PasswordResetMailer
{
    public function __construct(private string $mailboxPath) {}

    public function sendResetLink(string $email, string $url): void
    {
        $message = sprintf(
            "[%s]\nTo: %s\nSubject: Réinitialisation de votre mot de passe\nLien: %s\n\n",
            date('Y-m-d H:i:s'),
            $email,
            $url
        );

        if (file_put_contents($this->mailboxPath, $message, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Impossible d’écrire le message simulé de réinitialisation.');
        }
    }
}
