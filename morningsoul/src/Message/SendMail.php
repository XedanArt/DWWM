<?php

namespace App\Message;

/**
 * Message transportable désignant un e-mail à envoyer.
 *
 * Encapsule les données nécessaires à la construction d'un Email
 * (destinataire, sujet, template Twig et contexte de rendu).
 *
 * Selon le transport configuré (sync:// en développement,
 * doctrine:// en production), l'envoi est soit immédiat,
 * soit mis en file pour traitement asynchrone.
 */
class SendMail
{
    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly string $template,
        public readonly array $context = [],
        public readonly ?string $replyTo = null,
    ) {
    }
}