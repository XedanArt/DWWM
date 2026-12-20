<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Service\TokenService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels de l'activation de compte :
 * - l'inscription génère un token d'activation dédié (hashé en base,
 *   en clair uniquement dans le lien envoyé par e-mail) ;
 * - un token valide permet de définir le mot de passe puis purge le token ;
 * - un token expiré ou inconnu est rejeté (redirection vers la connexion).
 */
class AccountActivationTest extends WebTestCase
{
    /** @var list<string> Emails des utilisateurs créés pendant les tests (nettoyés en tearDown) */
    private array $createdEmails = [];

    protected function tearDown(): void
    {
        $this->deleteCreatedUsers();
        parent::tearDown();
    }

    public function testRegistrationGeneratesActivationToken(): void
    {
        $client = static::createClient();
        $email = $this->uniqueEmail();
        $this->createdEmails[] = $email;

        $crawler = $client->request('GET', '/auth/register');
        $token = $crawler->filter('input[name="registration_form[_token]"]')->attr('value');

        $client->request('POST', '/auth/register', [
            'registration_form' => [
                'username' => 'act_' . uniqid(),
                'email' => $email,
                'plainPassword' => 'Passw0rd!',
                'confirmPassword' => 'Passw0rd!',
                '_token' => $token,
            ],
        ]);

        $this->assertResponseRedirects('http://localhost/auth/login');

        $user = $this->findUserByEmail($email);
        $this->assertNotNull($user, 'L\'utilisateur doit être persisté.');
        $this->assertNotNull($user->getActivationToken(), 'Un token d\'activation haché doit être stocké.');
        $this->assertNotNull($user->getActivationExpiresAt(), 'Le token d\'activation doit avoir une date d\'expiration.');
        $this->assertGreaterThan(new \DateTime(), $user->getActivationExpiresAt(), 'L\'expiration doit être dans le futur.');
    }

    public function testValidActivationTokenSetsPasswordAndPurgesToken(): void
    {
        $client = static::createClient();
        $email = $this->uniqueEmail();
        $this->createdEmails[] = $email;

        $rawToken = $this->createUserWithActivationToken($email, new \DateTime('+1 hour'));

        // Le lien d'activation affiche le formulaire de mot de passe.
        $crawler = $client->request('GET', '/auth/activate/' . $rawToken);
        $this->assertResponseIsSuccessful();

        $tokenInput = $crawler->filter('input[name$="[_token]"]');
        $this->assertGreaterThan(0, $tokenInput->count(), 'Le formulaire doit être rendu.');
        $csrfName = $tokenInput->attr('name'); // ex. new_password_form[_token]
        $prefix = substr($csrfName, 0, strpos($csrfName, '['));

        $client->request('POST', '/auth/activate/' . $rawToken, [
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
        $this->assertNull($user->getActivationToken(), 'Le token d\'activation doit être purgé après usage.');
        $this->assertNull($user->getActivationExpiresAt(), 'La date d\'expiration doit être purgée.');
    }

    public function testExpiredActivationTokenIsRejected(): void
    {
        $client = static::createClient();
        $email = $this->uniqueEmail();
        $this->createdEmails[] = $email;

        $rawToken = $this->createUserWithActivationToken($email, new \DateTime('-1 hour'));

        $client->request('GET', '/auth/activate/' . $rawToken);

        $this->assertResponseRedirects('http://localhost/auth/login');

        // Le compte n'est pas activé : le token expiré reste en base (non purgé)
        // et le mot de passe initial n'a pas été remplacé.
        $user = $this->findUserByEmail($email);
        $this->assertNotNull($user);
        $this->assertNotNull($user->getActivationToken(), 'Un token expiré n\'est pas purgé par la tentative d\'activation.');
    }

    public function testUnknownActivationTokenIsRejected(): void
    {
        $client = static::createClient();

        $client->request('GET', '/auth/activate/' . str_repeat('f', 64));

        $this->assertResponseRedirects('http://localhost/auth/login');
    }

    // ---- Helpers ----

    private function uniqueEmail(): string
    {
        return 'act_' . uniqid() . '@example.com';
    }

    /**
     * Crée un utilisateur en base avec un token d'activation en clair connu
     * (seul son hash SHA-256 est stocké, comme en production).
     */
    private function createUserWithActivationToken(string $email, \DateTimeInterface $expiresAt): string
    {
        $tokenService = static::getContainer()->get(TokenService::class);
        $rawToken = $tokenService->generate();

        $user = new User();
        $user->setEmail($email);
        $user->setUsername('user_' . uniqid());
        $user->setRoles(['ROLE_USER']);
        $user->setPassword('!non-utilise!');
        $user->setActivationToken($tokenService->hash($rawToken));
        $user->setActivationExpiresAt(\DateTime::createFromInterface($expiresAt));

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
        if ($this->createdEmails === []) {
            return;
        }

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
}