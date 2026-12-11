<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Mailer;
use PHPUnit\Framework\TestCase;

class MailerTest extends TestCase
{
    public function testSendAppendsMessageToLog(): void
    {
        $file = sys_get_temp_dir() . '/mail-' . uniqid() . '.log';
        (new Mailer($file))->send('a@b.mg', 'Sujet', 'Corps du message');
        $content = file_get_contents($file);
        $this->assertStringContainsString('To: a@b.mg', $content);
        $this->assertStringContainsString('Subject: Sujet', $content);
        $this->assertStringContainsString('Corps du message', $content);
        unlink($file);
    }
}