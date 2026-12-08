<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

class Flash
{
    private const KEY = 'flash_messages';

    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function add(string $type, string $message): void
    {
        $messages = $this->session->get(self::KEY, []);
        $messages[] = ['type' => $type, 'message' => $message];
        $this->session->set(self::KEY, $messages);
    }

    public function pull(): array
    {
        $messages = $this->session->get(self::KEY, []);
        $this->session->delete(self::KEY);

        return is_array($messages) ? $messages : [];
    }
}