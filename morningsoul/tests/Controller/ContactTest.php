<?php

namespace App\Tests\Controller;

use App\Entity\Contact;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels du formulaire de contact (/contact/support) :
 * - la page est publique ;
 * - une soumission valide persiste le message en base (traçabilité) ;
 * - une soumission invalide réaffiche le formulaire avec les erreurs ;
 * - le rate limiter contact_form est réinitialisé après chaque test.
 */
class ContactTest extends WebTestCase
{
    protected function tearDown(): void
    {
        $this->resetContactRateLimiter();
        $this->deleteAllContacts();
        parent::tearDown();
    }

    public function testSupportPageIsPublic(): void
    {
        $client = static::createClient();
        $client->request('GET', '/contact/support');

        $this->assertResponseIsSuccessful();
    }

    public function testValidSubmissionPersistsContact(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/contact/support');
        $tokenInput = $crawler->filter('input[name$="[_token]"]');
        $this->assertGreaterThan(0, $tokenInput->count(), 'Le formulaire doit être rendu.');
        $csrfName = $tokenInput->attr('name'); // ex. contact[_token]
        $prefix = substr($csrfName, 0, strpos($csrfName, '['));

        $client->request('POST', '/contact/support', [
            $prefix => [
                'nom' => 'Visiteur test',
                'email' => 'visiteur_' . uniqid() . '@example.com',
                'message' => 'Ceci est un message de test fonctionnel d\'au moins dix caractères.',
                '_token' => $tokenInput->attr('value'),
            ],
        ]);

        $this->assertResponseRedirects('http://localhost/contact/support');

        // Traçabilité : le message est persisté en base.
        $count = static::getContainer()->get('doctrine')
            ->getRepository(Contact::class)
            ->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $this->assertEquals(1, (int) $count, 'Le message soumis doit être persisté en base.');
    }

    public function testInvalidSubmissionRedisplaysForm(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/contact/support');
        $tokenInput = $crawler->filter('input[name$="[_token]"]');
        $csrfName = $tokenInput->attr('name');
        $prefix = substr($csrfName, 0, strpos($csrfName, '['));

        $client->request('POST', '/contact/support', [
            $prefix => [
                'nom' => '',
                'email' => 'pas-un-email',
                'message' => '',
                '_token' => $tokenInput->attr('value'),
            ],
        ]);

        // Le formulaire est réaffiché (200) avec les erreurs de validation.
        $this->assertResponseIsSuccessful();
        // Message de la contrainte Email de ContactType : la valeur invalide
        // soumise est rejouée dans le message d'erreur (« ... pas-un-email ... »).
        $this->assertStringContainsString('pas-un-email', $client->getResponse()->getContent());
    }

    // ---- Helpers ----

    private function resetContactRateLimiter(): void
    {
        $limiter = static::getContainer()->get('limiter.contact_form');
        foreach (['127.0.0.1', 'unknown'] as $key) {
            $limiter->create($key)->reset();
        }
    }

    private function deleteAllContacts(): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->createQuery('DELETE FROM App\Entity\Contact')->execute();
    }
}