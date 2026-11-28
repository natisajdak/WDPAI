<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Entity\User;
use App\Domain\Enum\Role;
use App\Domain\ReadModel\FaultView;
use App\Mail\MailComposer;
use App\Mail\MailerInterface;
use App\Mail\MailException;
use App\Repository\Contract\UserRepositoryInterface;

/**
 * E-maile o usterkach: nowe zgłoszenie do kierowników, zmiana statusu do zgłaszającego.
 * Każdy dostaje wiadomość w swoim języku. Błąd SMTP jest logowany i nie cofa zapisanej usterki.
 */
final class FaultNotifier
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly MailerInterface $mailer,
        private readonly MailComposer $composer,
        private readonly string $appUrl,
    ) {
    }

    public function faultReported(FaultView $fault): void
    {
        foreach ($this->users->findActiveByRole(Role::Admin) as $admin) {
            $this->send($admin, $fault, 'mail.fault_reported.subject', 'emails/fault-reported');
        }
    }

    public function statusChanged(FaultView $fault): void
    {
        $reporter = $fault->reportedById === null ? null : $this->users->findById($fault->reportedById);

        if ($reporter !== null && $reporter->isActive) {
            $this->send($reporter, $fault, 'mail.fault_status.subject', 'emails/fault-status-changed');
        }
    }

    private function send(User $recipient, FaultView $fault, string $subjectKey, string $template): void
    {
        $message = $this->composer->compose($recipient->email, $recipient->fullName(), $recipient->locale, $subjectKey, $template, [
            'name' => $recipient->firstName,
            'fault' => $fault,
            'link' => rtrim($this->appUrl, '/') . '/faults/' . $fault->id,
        ]);

        try {
            $this->mailer->send($message);
        } catch (MailException $e) {
            error_log($e->getMessage());
        }
    }
}
