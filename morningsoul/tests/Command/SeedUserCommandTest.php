<?php

namespace App\Tests\Command;

use App\Command\SeedUserCommand;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Tests de la commande app:seed-user (Refactor I — compte admin automatique).
 *
 * Couvre :
 *  - création du compte bateau par défaut (admin@morningsoul.fr / admin123 / ROLE_ADMIN) ;
 *  - idempotence : deux exécutions ne créent pas de doublon ;
 *  - --reset-password : réinitialise mot de passe + rôle ;
 *  - validation du rôle (inconnu refusé, alias normalisés) ;
 *  - mot de passe réellement hashé (password_verify).
 */
class SeedUserCommandTest extends KernelTestCase
{
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->commandTester = new CommandTester(static::getContainer()->get(SeedUserCommand::class));
    }

    protected function tearDown(): void
    {
        $this->cleanSeededUsers();
        parent::tearDown();
    }

    public function testDefaultRunCreatesBoatAdminAccount(): void
    {
        $exitCode = $this->commandTester->execute([]);

        $this->assertSame(0, $exitCode);

        $user = $this->findUserByEmail('admin@morningsoul.fr');
        $this->assertNotNull($user, 'Le compte bateau doit être créé sans argument.');
        $this->assertSame('admin', $user->getUsername());
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
        $this->assertTrue(
            password_verify('admin123', $user->getPassword()),
            'Le mot de passe du compte bateau doit être admin123 (hashé).'
        );
    }

    public function testCommandIsIdempotent(): void
    {
        $email = $this->uniqueEmail();

        $this->commandTester->execute(['email' => $email, 'username' => 'pseudo1', 'password' => 'Passw0rd!', 'role' => 'ROLE_USER']);
        $this->commandTester->execute(['email' => $email, 'username' => 'pseudo1', 'password' => 'Passw0rd!', 'role' => 'ROLE_USER']);

        $this->assertSame(1, $this->countUsersByEmail($email), 'Deux exécutions ne doivent pas créer de doublon.');
        $this->assertStringContainsString('existe déjà', $this->commandTester->getDisplay());
    }

    public function testResetPasswordOption(): void
    {
        $email = $this->uniqueEmail();

        $this->commandTester->execute(['email' => $email, 'username' => 'resetuser', 'password' => 'AncienMdp123', 'role' => 'ROLE_USER']);
        $user = $this->findUserByEmail($email);
        $this->assertTrue(password_verify('AncienMdp123', $user->getPassword()));

        $this->commandTester->execute(['email' => $email, 'password' => 'NouveauMdp456', 'role' => 'ROLE_ADMIN', '--reset-password' => true]);

        $user = $this->findUserByEmail($email);
        $this->assertFalse(password_verify('AncienMdp123', $user->getPassword()), 'L’ancien mot de passe doit être invalidé.');
        $this->assertTrue(password_verify('NouveauMdp456', $user->getPassword()));
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
    }

    public function testInvalidRoleIsRejected(): void
    {
        $exitCode = $this->commandTester->execute(['email' => $this->uniqueEmail(), 'role' => 'ROLE_BIDON']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Rôle invalide', $this->commandTester->getDisplay());
    }

    public function testRoleAliasesAreNormalized(): void
    {
        $email = $this->uniqueEmail();
        $this->commandTester->execute(['email' => $email, 'username' => 'aliasuser', 'password' => 'Passw0rd!', 'role' => 'superadmin']);

        $user = $this->findUserByEmail($email);
        $this->assertContains('ROLE_SUPER_ADMIN', $user->getRoles());
    }

    public function testTakenUsernameIsRejected(): void
    {
        $email = $this->uniqueEmail();
        $this->commandTester->execute(['email' => $email, 'username' => 'pseudo unique', 'password' => 'Passw0rd!', 'role' => 'ROLE_USER']);

        $exitCode = $this->commandTester->execute([
            'email'    => $this->uniqueEmail(),
            'username' => 'pseudo unique',
            'password' => 'Passw0rd!',
            'role'     => 'ROLE_USER',
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('déjà pris', $this->commandTester->getDisplay());
    }

    // ---- Helpers ----

    private function uniqueEmail(): string
    {
        return 'seedtest_' . uniqid() . '@example.com';
    }

    private function findUserByEmail(string $email): ?User
    {
        return static::getContainer()->get('doctrine')->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    private function countUsersByEmail(string $email): int
    {
        return $this->findUserByEmail($email) !== null ? 1 : 0;
    }

    private function cleanSeededUsers(): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->createQuery('DELETE FROM App\Entity\User u WHERE u.email LIKE :pattern OR u.email = :boat')
            ->setParameter('pattern', 'seedtest_%')
            ->setParameter('boat', 'admin@morningsoul.fr')
            ->execute();
    }
}