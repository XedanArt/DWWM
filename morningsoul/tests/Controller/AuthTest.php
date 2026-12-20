<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels du module d'authentification :
 * inscription (politique de mot de passe, hachage, rôles),
 * connexion (succès / échec) et protection des pages privées.
 */
class AuthTest extends WebTestCase
{
    /** @var list<string> Emails des utilisateurs créés pendant les tests (nettoyés en tearDown) */
    private array $createdEmails = [];

    protected function tearDown(): void
    {
        $this->deleteCreatedUsers();
        $this->resetLoginRateLimiter();
        parent::tearDown();
    }

    public function testRegisterPageIsAccessibleAnonymously(): void
    {
        $client = static::createClient();
        $client->request('GET', '/auth/register');

        $this->assertResponseIsSuccessful();
    }

    public function testRegisterWithWeakPasswordIsRejected(): void
    {
        $client = static::createClient();
        $email = $this->uniqueEmail();

        $crawler = $client->request('GET', '/auth/register');
        $token = $crawler->filter('input[name="registration_form[_token]"]')->attr('value');

        $client->request('POST', '/auth/register', [
            'registration_form' => [
                'username' => 'weak_' . uniqid(),
                'email' => $email,
                'plainPassword' => 'weak', // trop court, sans composition requise
                'confirmPassword' => 'weak',
                '_token' => $token,
            ],
        ]);

        // Le formulaire est réaffiché avec les erreurs de validation.
        $this->assertResponseIsSuccessful();
        $this->assertNull(
            $this->findUserByEmail($email),
            'Aucun utilisateur ne doit être créé avec un mot de passe faible.'
        );
    }

    public function testValidRegistrationCreatesHashedUser(): void
    {
        $client = static::createClient();
        $email = $this->uniqueEmail();

        $crawler = $client->request('GET', '/auth/register');
        $token = $crawler->filter('input[name="registration_form[_token]"]')->attr('value');

        $client->request('POST', '/auth/register', [
            'registration_form' => [
                'username' => 'user' . uniqid(),
                'email' => $email,
                'plainPassword' => 'Passw0rd!',
                'confirmPassword' => 'Passw0rd!',
                '_token' => $token,
            ],
        ]);

        $this->assertResponseRedirects('http://localhost/auth/login');

        $user = $this->findUserByEmail($email);
        $this->assertNotNull($user, 'L\'utilisateur doit être persisté.');
        $this->createdEmails[] = $email;

        $this->assertContains('ROLE_USER', $user->getRoles());
        $this->assertNotSame('Passw0rd!', $user->getPassword(), 'Le mot de passe doit être haché.');
        $this->assertTrue(
            static::getContainer()->get('security.user_password_hasher')
                ->isPasswordValid($user, 'Passw0rd!'),
            'Le mot de passe haché doit être valide.'
        );
    }

    public function testDashboardRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/dashboard');

        $this->assertResponseRedirects('http://localhost/auth/login');
    }

    public function testSuccessfulLoginRedirectsToAccount(): void
    {
        $client = static::createClient();
        $this->resetLoginRateLimiter();
        $user = $this->createUser($this->uniqueEmail(), 'Passw0rd!');
        $this->createdEmails[] = $user->getEmail();

        $crawler = $client->request('GET', '/auth/login');
        $token = $crawler->filter('input[name="login_form[_csrf_token]"]')->attr('value');

        $client->request('POST', '/auth/login', [
            'login_form' => [
                'email' => $user->getEmail(),
                'password' => 'Passw0rd!',
                '_csrf_token' => $token,
            ],
        ]);

        $this->assertResponseRedirects('http://localhost/account');
    }

    public function testFailedLoginRedirectsBackToLogin(): void
    {
        $client = static::createClient();
        $this->resetLoginRateLimiter();
        $user = $this->createUser($this->uniqueEmail(), 'Passw0rd!');
        $this->createdEmails[] = $user->getEmail();

        $crawler = $client->request('GET', '/auth/login');
        $token = $crawler->filter('input[name="login_form[_csrf_token]"]')->attr('value');

        $client->request('POST', '/auth/login', [
            'login_form' => [
                'email' => $user->getEmail(),
                'password' => 'WrongPassword!',
                '_csrf_token' => $token,
            ],
        ]);

        $this->assertResponseRedirects('http://localhost/auth/login');
    }

    // ---- Helpers ----

    private function uniqueEmail(): string
    {
        return 'test_' . uniqid() . '@example.com';
    }

    private function createUser(string $email, string $plainPassword): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setUsername('user_' . uniqid());
        $user->setRoles(['ROLE_USER']);
        $user->setPassword(
            static::getContainer()->get('security.user_password_hasher')->hashPassword($user, $plainPassword)
        );

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($user);
        $em->flush();

        return $user;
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

    private function resetLoginRateLimiter(): void
    {
        $limiter = static::getContainer()->get('limiter.login');
        foreach (['127.0.0.1', 'unknown'] as $key) {
            $limiter->create($key)->reset();
        }
    }
}