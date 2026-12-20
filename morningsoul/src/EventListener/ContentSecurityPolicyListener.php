<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Content-Security-Policy avec nonces par requête.
 *
 * - kernel.request : génère un nonce aléatoire (base64, 16 octets) et
 *   l'expose aux templates via l'attribut de requête `csp_nonce`.
 * - kernel.response : pose l'en-tête Content-Security-Policy.
 *
 * Politique :
 *   default-src 'self'                → rien d'externe par défaut
 *   script-src 'self' 'nonce-...'     → scripts locaux + scripts inline noncés uniquement
 *   style-src 'self' 'unsafe-inline'  → styles inline tolérés (TinyMCE, badges)
 *   img-src 'self' data: blob:        → avatars/data-URL/TinyMCE
 *   font-src 'self' data:             → polices locales
 *   connect-src 'self'                → fetch/XHR limités à la même origine
 *   frame-ancestors 'self'            → anti-clickjacking (renforce X-Frame-Options)
 *   base-uri 'self' / form-action 'self' / object-src 'none'
 *   + upgrade-insecure-requests en prod
 *
 * Les handlers inline (onclick/onsubmit) sont interdits par cette politique :
 * les templates utilisent des attributs data-* traités par public/js/app.js.
 */
class ContentSecurityPolicyListener
{
    private ?string $nonce = null;

    public function __construct(private readonly KernelInterface $kernel)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $this->nonce = base64_encode(random_bytes(16));
        $event->getRequest()->attributes->set('csp_nonce', $this->nonce);
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();

        // Ne pas doubler un en-tête déjà posé (ex. par un reverse proxy).
        if ($response->headers->has('Content-Security-Policy')) {
            return;
        }

        $policy = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$this->nonce}'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ];

        if ('prod' === $this->kernel->getEnvironment()) {
            $policy[] = 'upgrade-insecure-requests';
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $policy) . ';');
    }
}