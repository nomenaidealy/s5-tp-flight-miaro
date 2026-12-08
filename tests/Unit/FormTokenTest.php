<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\FormToken;
use flight\Session;
use PHPUnit\Framework\TestCase;

class FormTokenTest extends TestCase
{
    private Session $session;
    private FormToken $tokens;

    protected function setUp(): void
    {
        $this->session = new Session(['start_session' => false, 'save_path' => sys_get_temp_dir()]);
        $this->tokens  = new FormToken($this->session);
    }

    public function testTokenCanBeUsedOnce(): void
    {
        $token = $this->tokens->issue();

        $this->assertTrue($this->tokens->consume($token));
        $this->assertFalse($this->tokens->consume($token)); // deuxième envoi refusé
    }

    public function testUnknownTokenIsRejected(): void
    {
        $this->tokens->issue();

        $this->assertFalse($this->tokens->consume('inconnu'));
    }

    public function testMissingOrForgedTokenIsRejected(): void
    {
        $this->assertFalse($this->tokens->consume(null));
        $this->assertFalse($this->tokens->consume(''));
        $this->assertFalse($this->tokens->consume(['x']));
    }

    public function testOnlyLastTwentyTokensAreKept(): void
    {
        $oldest = $this->tokens->issue();
        for ($i = 0; $i < 20; $i++) {
            $latest = $this->tokens->issue();
        }

        $this->assertFalse($this->tokens->consume($oldest)); // poussé hors de la liste
        $this->assertTrue($this->tokens->consume($latest));
        $this->assertCount(19, $this->session->get('form_tokens'));
    }
}