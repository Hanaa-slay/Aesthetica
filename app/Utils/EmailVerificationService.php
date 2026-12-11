<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\EmailVerificationModel;
use App\Model\UtilisateurModel;

class EmailVerificationService
{
    public function __construct(private EmailVerificationModel $tokens, private UtilisateurModel $users, private EmailVerificationMailer $mailer, private Config $config) {}

    public function sendRegistrationLink(int $userId, string $email): ?string
    {
        return $this->issue($userId, $email);
    }

    public function resend(string $email): ?string
    {
        $hash = $this->emailHash($email);
        $user = $this->users->getByVerificationEmail($email);
        if (!$this->checkLimit($hash)) { $this->tokens->addRequest(null, $hash, null, date('Y-m-d H:i:s'), null); return null; }
        if ($user === null || (strtolower((string) ($user['pending_email'] ?? '')) !== strtolower($email) && (!empty($user['email_verified_at']) || strtolower((string) $user['email']) !== strtolower($email)))) {
            $this->tokens->addRequest(null, $hash, null, date('Y-m-d H:i:s'), null);
            return null;
        }
        return $this->issue((int) $user['id'], $email);
    }

    public function requestEmailChange(int $userId, string $email): ?string
    {
        $hash = $this->emailHash($email);
        if (!$this->checkLimit($hash)) { $this->tokens->addRequest(null, $hash, null, date('Y-m-d H:i:s'), null); return null; }
        $raw = $this->newToken();
        $now = date('Y-m-d H:i:s');
        $this->tokens->beginEmailChange($userId, $hash, hash('sha256', $raw), $now, date('Y-m-d H:i:s', time() + 3600), $email);
        return $this->send($email, $raw);
    }

    public function verify(string $token): bool
    {
        if (!preg_match('/^[A-Za-z0-9_-]{40,60}$/', $token)) return false;
        return $this->tokens->verify(hash('sha256', $token), date('Y-m-d H:i:s'));
    }

    private function issue(int $userId, string $email): ?string
    {
        $hash = $this->emailHash($email);
        if (!$this->checkLimit($hash)) { $this->tokens->addRequest(null, $hash, null, date('Y-m-d H:i:s'), null); return null; }
        $raw = $this->newToken();
        $this->tokens->addRequest($userId, $hash, hash('sha256', $raw), date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + 3600));
        return $this->send($email, $raw);
    }

    private function checkLimit(string $hash): bool
    {
        return $this->tokens->countRequestsSince($hash, date('Y-m-d H:i:s', time() - 3600)) < 3;
    }

    private function send(string $email, string $raw): string
    {
        $url = $this->config->baseUrl() . 'verifier-email?token=' . rawurlencode($raw);
        $this->mailer->send($email, $url);
        return $url;
    }

    private function newToken(): string { return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='); }
    private function emailHash(string $email): string { return hash('sha256', strtolower(trim($email))); }
}
