<?php

namespace App\Service;

use App\Message\SendMail;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Point d'entrée unique pour les e-mails transactionnels.
 *
 * Les envois sont encapsulés dans des messages SendMail transportés par
 * Symfony Messenger : en développement le transport sync:// envoie
 * immédiatement (comportement historique préservé), tandis qu'en
 * production un transport doctrine:// permet une vraie file d'attente
 * (voir config/packages/messenger.yaml et docs/).
 *
 * Les exceptions d'envoi sont journalisées mais pas propagées : une
 * panne de messagerie ne doit jamais bloquer une inscription ou une
 * réinitialisation de mot de passe.
 */
class MailService
{
    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {
    }

    public function sendAccountConfirmation(string $to, string $username, ?string $activationLink = null): void
    {
        $this->dispatch(new SendMail(
            to: $to,
            subject: 'Bienvenue sur Morning Soul !',
            template: 'emails/account_confirmation.html.twig',
            context: [
                'username' => $username,
                'activationLink' => $activationLink,
            ],
        ), 'confirmation de compte');
    }

    public function sendPasswordReset(string $to, string $resetLink): void
    {
        $this->dispatch(new SendMail(
            to: $to,
            subject: 'Réinitialisation de ton mot de passe',
            template: 'emails/password_reset.html.twig',
            context: [
                'resetLink' => $resetLink,
            ],
        ), 'réinitialisation de mot de passe');
    }

    private function dispatch(SendMail $message, string $kind): void
    {
        try {
            $this->bus->dispatch($message);
        } catch (\Throwable $e) {
            $this->logger->error('Erreur envoi mail : ' . $kind, [
                'to' => $message->to,
                'exception' => $e->getMessage(),
            ]);
        }
    }
}