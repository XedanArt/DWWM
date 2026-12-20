<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Service\TokenService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels de la réinitialisation de mot de passe :
 * - une demande génère un token de reset hashé (SHA-256) en base ;
 * - un token valide permet de définir un nouveau mot de passe puis purge le token ;
 * - un token expiré ou inconnu est rejeté (redirection vers la connexion) ;
 * - une adresse inconnue ne provoque aucune fuite d'information ;
 * - le rate limiter password_reset est réinitialisé après chaque test.
 */
class ForgotPasswordTest extends WebTestCase
{
    /** @var list<string> Emails des utilisateurs créés pendant les tests (nettoyés en tearDown) */
    private array $createdEmails = [];

    protected function tearDown(): void
    {
        $this->deleteCreatedUsers();
        $this->resetPasswordResetRateLimiter();
        parent::tearDown();
    }

    public function testForgotPasswordGeneratesHashedResetToken(): void
    {
        $client = static::createClient();
        $email = $this->uniqueEmail();
        $this->createdEmails[] = $email;
        $this->createUser($email);

        $token = $this->submitForgotPasswordForm($client, $email);
        $this->assertGreaterThan(0, $token, 'Le formulaire doit être rendu.');

        $user = $this->findUserByEmail($email);
        $this->assertNotNull($user);
        $this->assertNotNull($user->getResetToken(), 'Un token de reset hashé doit être stocké.');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $user->getResetToken(), 'Le token stocké doit être un hash SHA-256.');
        $this->assertNotNull($user->getTokenExpiresAt(), 'Le token doit avoir une date d\'expiration.');
        $this->assertGreaterThan(new \DateTime(), $user->getTokenExpiresAt(), 'L\'expiration doit être dans le futur.');
        $this->assertNotNull($user->getLastPasswordRequestAt(), 'La date de dernière demande doit être enregistrée (garde-fou 600 s).');
    }

    public function testValidResetTokenChangesPasswordAndPurgesToken(): void
    {
        $client = static::createClient();
        $email = $this->uniqueEmail();
        $this->createdEmails[] = $email;

        $rawToken = $this->createUserWithResetToken($email, new \DateTime('+1 hour'));

        // Le lien de reset affiche le formulaire de nouveau mot de passe.
        $crawler = $client->request('GET', '/auth/reset-password/' . $rawToken);
        $this->assertResponseIsSuccessful();

        $tokenInput = $crawler->filter('input[name$="[_token]"]');
        $this->assertGreaterThan(0, $tokenInput->count(), 'Le formulaire doit être rendu.');
        $csrfName = $tokenInput->attr('name'); // ex. new_password_form[_token]
        $prefix = substr($csrfName, 0, strpos($csrfName, '['));

        $client->request('POST', '/auth/reset-password/' . $rawToken, [
            $prefix => [
                // Le champ s'appelle « newPassword » (camelCase) : le FormType
                // n'applique aucune conversion de nommage.
                'newPassword' => [
                    'first' => 'N3wPassw0rd!',
                    'second' => 'N3wPassw0rd!',
                ],
                '_token' => $tokenInput->attr('value'),
            ],
        ]);

        $this->assertResponseRedirects('http://localhost/auth/login');

        // Le mot de passe a été changé, le token a été purgé.
        $user = $this->findUserByEmail($email);
        $this->assertNotNull($user);
        $this->assertTrue(
            static::getContainer()->get('security.user_password_hasher')->isPasswordValid($user, 'N3wPassw0rd!'),
            'Le nouveau mot de passe doit être valide.'
        );
        $this->assertNull($user->getResetToken(), 'Le token de reset doit être purgé après usage.');
        $this->assertNull($user->getTokenExpiresAt(), 'La date d\'expiration doit être purgée.');
    }

    public function testExpiredResetTokenIsRejected(): void
    {
        $client = static::createClient();
        $email = $this->uniqueEmail();
        $this->createdEmails[] = $email;

        $rawToken = $this->createUserWithResetToken($email, new \DateTime('-1 hour'));

        $client->request('GET', '/auth/reset-password/' . $rawToken);

        // Le contrôleur redirige vers la page de demande de reset (flash « Lien invalide ou expiré »).
        $this->assertResponseRedirects('http://localhost/auth/forgot_password');
    }

    public function testUnknownResetTokenIsRejected(): void
    {
        $client = static::createClient();

        $client->request('GET', '/auth/reset-password/' . str_repeat('f', 64));

        $this->assertResponseRedirects('http://localhost/auth/forgot_password');
    }

    public function testUnknownEmailDoesNotLeak(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/auth/forgot_password');
        $token = $this->submitForgotPasswordForm($client, 'inconnu_' . uniqid() . '@example.com');
        $this->assertGreaterThan(0, $token, 'Le formulaire doit être réaffiché.');

        // Réponse identique à une demande existante : le formulaire est
        // réaffiché sans aucun indice sur l'existence du compte. Le message
        // flash « Si l'adresse existe... » n'apparaît qu'à la requête suivante.
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('name="forgot_password[email]"', $client->getResponse()->getContent());
        $this->assertNull($this->findUserByEmail('inconnu_' . uniqid() . '@example.com'));
    }

    // ---- Helpers ----

    private function uniqueEmail(): string
    {
        return 'fpr_' . uniqid() . '@example.com';
    }

    /**
     * Soumet le formulaire de demande de reset et retourne la valeur du
     * token CSRF (0 si le formulaire n'a pas été rendu).
     */
    private function submitForgotPasswordForm($client, string $email): string
    {
        $crawler = $client->request('GET', '/auth/forgot_password');
        $tokenInput = $crawler->filter('input[name$="[_token]"]');
        if ($tokenInput->count() === 0) {
            return '';
        }
        $csrfName = $tokenInput->attr('name'); // ex. forgot_password[_token]
        $prefix = substr($csrfName, 0, strpos($csrfName, '['));

        $client->request('POST', '/auth/forgot_password', [
            $prefix => [
                'email' => $email,
                '_token' => $tokenInput->attr('value'),
            ],
        ]);

        return $tokenInput->attr('value');
    }

    private function createUser(string $email): void
    {
        $user = new User();
        $user->setEmail($email);
        $user->setUsername('membre_' . uniqid());
        $user->setRoles(['ROLE_USER']);
        $user->setPassword('inutilisé — ces tests ne passent pas par le login');

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($user);
        $em->flush();
    }

    /**
     * Crée un utilisateur en base avec un token de reset en clair connu
     * (seul son hash SHA-256 est stocké, comme en production).
     */
    private function createUserWithResetToken(string $email, \DateTimeInterface $expiresAt): string
    {
        $tokenService = static::getContainer()->get(TokenService::class);
        $rawToken = $tokenService->generate();

        $user = new User();
        $user->setEmail($email);
        $user->setUsername('membre_' . uniqid());
        $user->setRoles(['ROLE_USER']);
        $user->setPassword('inutilisé');
        $user->setResetToken($tokenService->hash($rawToken));
        $user->setTokenExpiresAt(\DateTime::createFromInterface($expiresAt));

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($user);
        $em->flush();

        return $rawToken;
    }

    private function findUserByEmail(string $email): ?User
    {
        return static::getContainer()->get('doctrine')->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    private function deleteCreatedUsers(): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        foreach ($this->createdEmails as $email) {
            $user = $this->findUserByEmail($email);
            if ($user !== null) {
                $em->remove($user);
            }
        }
        $em->flush();
        $this->createdEmails = [];
    }

    private function resetPasswordResetRateLimiter(): void
    {
        $limiter = static::getContainer()->get('limiter.password_reset');
        foreach (['127.0.0.1', 'unknown'] as $key) {
            $limiter->create($key)->reset();
        }
    }
}