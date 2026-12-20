<?php

namespace App\MessageHandler;

use App\Message\SendMail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;
use Twig\Environment;

/**
 * Traite les messages SendMail : construit l'Email depuis le template
 * Twig indiqué et le délègue au MailerInterface.
 *
 * En cas d'échec d'envoi, l'exception est propagée : selon le transport,
 * Symfony Messenger la retentera (file doctrine) ou la laissera remonter
 * jusqu'à l'appelant (transport sync), qui journalise l'erreur.
 */
#[AsMessageHandler]
class SendMailHandler
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
    ) {
    }

    public function __invoke(SendMail $message): void
    {
        $email = (new Email())
            ->from('contact@morningsoul.fr')
            ->to($message->to)
            ->subject($message->subject)
            ->html($this->twig->render($message->template, $message->context));

        if ($message->replyTo !== null) {
            $email->replyTo($message->replyTo);
        }

        $this->mailer->send($email);
    }
}