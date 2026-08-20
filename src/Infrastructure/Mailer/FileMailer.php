<?php

declare(strict_types=1);

namespace App\Infrastructure\Mailer;

use App\Application\MailerInterface;

final readonly class FileMailer implements MailerInterface
{
    public function __construct(private string $filePath)
    {
    }

    public function send(string $to, string $subject, string $message): void
    {
        $line = sprintf(
            "[%s] To: %s\nSubject: %s\n%s\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $message,
        );

        file_put_contents($this->filePath, $line, FILE_APPEND | LOCK_EX);
    }
}
