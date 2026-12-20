<?php

namespace App\EventListener;

use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Ajoute les en-têtes de sécurité HTTP standard à toutes les réponses.
 *
 * Le FrameworkBundle 7.3 ne fournit pas de configuration `framework.headers`
 * pour ces en-têtes ; on les applique donc via un listener kernel.response.
 * Aucun en-tête déjà posé par le contrôleur n'est écrasé.
 *
 * En production uniquement, ajoute aussi Strict-Transport-Security (HSTS).
 */
#[AsEventListener(event: KernelEvents::RESPONSE)]
class SecurityHeadersListener
{
    public function __construct(private readonly KernelInterface $kernel)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $response = $event->getResponse();

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];

        if ('prod' === $this->kernel->getEnvironment()) {
            // HSTS : force HTTPS pendant 1 an (uniquement effectif en prod,
            // le navigateur ignore cet en-tête sur une connexion HTTP).
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (!$response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }
    }
}