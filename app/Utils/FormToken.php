<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

final class FormToken
{
    private const KEY = 'form_tokens';
    private const MAX = 20;

    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function issue(): string
    {
        $token  = bin2hex(random_bytes(16));
        $tokens = $this->tokens();
        $tokens[] = $token;

        $this->session->set(self::KEY, array_slice($tokens, -self::MAX));

        return $token;
    }

    public function consume($token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        $tokens = $this->tokens();
        foreach ($tokens as $i => $known) {
            if (hash_equals($known, $token)) {
                unset($tokens[$i]);
                $this->session->set(self::KEY, array_values($tokens));
                return true;
            }
        }

        return false;
    }

    private function tokens(): array
    {
        $tokens = $this->session->get(self::KEY);

        return is_array($tokens) ? array_values(array_filter($tokens, 'is_string')) : [];
    }
}