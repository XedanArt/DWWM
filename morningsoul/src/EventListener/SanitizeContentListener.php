<?php

namespace App\EventListener;

use App\Entity\Topic;
use App\Service\ContentSanitizer;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Events;

/**
 * Sanitise automatiquement le contenu HTML des sujets (TinyMCE)
 * avant persistance, quel que soit le chemin d'entrée :
 * forum public, administration ou seeds.
 *
 * Seul Topic::$content est sanitized : il est rendu en brut
 * ({{ topic.content|raw }}) dans topic.show.html.twig.
 * Post::$content est du texte brut rendu via |nl2br (échappé par
 * Twig) : le sanitiser corromprait la saisie utilisateur (<3, etc.).
 */
class SanitizeContentListener implements EventSubscriber
{
    public function __construct(
        private readonly ContentSanitizer $sanitizer
    ) {
    }

    public function getSubscribedEvents(): array
    {
        return [
            Events::prePersist,
            Events::preUpdate,
        ];
    }

    public function prePersist(object $entity): void
    {
        $this->sanitizeTopic($entity);
    }

    public function preUpdate(object $entity): void
    {
        $this->sanitizeTopic($entity);
    }

    private function sanitizeTopic(object $entity): void
    {
        if (!$entity instanceof Topic) {
            return;
        }

        $clean = $this->sanitizer->sanitize($entity->getContent());

        if ($clean !== $entity->getContent()) {
            $entity->setContent($clean);
        }
    }
}