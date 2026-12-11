<?php

declare(strict_types=1);

namespace App\Utils;

final class Mailer
{
    private string $logFile;

    public function __construct(string $logFile)
    {
        $this->logFile = $logFile;
    }

    public function send(string $to, string $subject, string $body): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $entry = str_repeat('-', 40) . "\n"
            . 'Date: ' . date('Y-m-d H:i:s') . "\n"
            . "To: $to\nSubject: $subject\n\n$body\n";
        file_put_contents($this->logFile, $entry, FILE_APPEND | LOCK_EX);
    }
}