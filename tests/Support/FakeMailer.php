<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Application\MailerInterface;

final class FakeMailer implements MailerInterface
{
    /** @var list<array{to: string, subject: string, message: string}> */
    public array $sent = [];

    public function send(string $to, string $subject, string $message): void
    {
        $this->sent[] = ['to' => $to, 'subject' => $subject, 'message' => $message];
    }
}
