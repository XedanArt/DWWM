<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Crée (ou met à jour) un compte utilisateur en base — commande idempotente.
 *
 * Sans argument, crée le compte « bateau » de développement :
 *   email admin@morningsoul.fr / mot de passe admin123 / ROLE_ADMIN
 *
 * Exemples :
 *   php bin/console app:seed-user                                        # compte bateau (dev)
 *   php bin/console app:seed-user superadmin@superadmin.fr SuperAdmin 'MdpF0rt!' ROLE_SUPER_ADMIN
 *   php bin/console app:seed-user --reset-password                          # réinit. mdp compte bateau
 *
 * Sécurité :
 *   - le mot de passe est hashé (UserPasswordHasherInterface) avant stockage ;
 *   - en environnement « prod », les identifiants par défaut sont refusés
 *     sauf option --force explicite (évite un compte admin/admin123 en prod).
 */
#[AsCommand(
    name: 'app:seed-user',
    description: 'Crée un compte utilisateur en base (idempotent). Sans argument : compte admin de développement admin@morningsoul.fr / admin123.',
)]
class SeedUserCommand extends Command
{
    private const DEFAULT_EMAIL = 'admin@morningsoul.fr';
    private const DEFAULT_USERNAME = 'admin';
    private const DEFAULT_PASSWORD = 'admin123';
    private const DEFAULT_ROLE = 'ROLE_ADMIN';

    private const VALID_ROLES = ['ROLE_USER', 'ROLE_ADMIN', 'ROLE_SUPER_ADMIN'];

    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private KernelInterface $kernel,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::OPTIONAL, 'Email du compte (identifiant de connexion). Défaut : ' . self::DEFAULT_EMAIL)
            ->addArgument('username', InputArgument::OPTIONAL, 'Pseudo affiché. Défaut : ' . self::DEFAULT_USERNAME)
            ->addArgument('password', InputArgument::OPTIONAL, 'Mot de passe en clair (hashé automatiquement). Défaut : mot de passe du compte bateau (dev uniquement).')
            ->addArgument('role', InputArgument::OPTIONAL, 'ROLE_USER | ROLE_ADMIN | ROLE_SUPER_ADMIN (ou user/admin/superadmin). Défaut : ROLE_ADMIN')
            ->addOption('reset-password', null, InputOption::VALUE_NONE, 'Réinitialise le mot de passe (et le rôle) si le compte existe déjà')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Autorise les identifiants par défaut même en production');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email    = strtolower(trim((string) $input->getArgument('email'))) ?: self::DEFAULT_EMAIL;
        $username = trim((string) $input->getArgument('username')) ?: self::DEFAULT_USERNAME;
        $password = (string) ($input->getArgument('password') ?: self::DEFAULT_PASSWORD);
        $role     = $this->normalizeRole((string) $input->getArgument('role'));

        if ($role === null) {
            $io->error(sprintf(
                'Rôle invalide : « %s ». Rôles acceptés : %s.',
                (string) $input->getArgument('role'),
                implode(', ', self::VALID_ROLES)
            ));
            return Command::FAILURE;
        }

        // Garde-fou : pas d'identifiants bateau en production.
        $isDefaultCredentials = ($email === self::DEFAULT_EMAIL && $password === self::DEFAULT_PASSWORD);
        if ($this->kernel->getEnvironment() === 'prod' && $isDefaultCredentials && !$input->getOption('force')) {
            $io->error([
                'Refusé : le compte par défaut (admin@morningsoul.fr / admin123) est réservé au développement.',
                'Passez des identifiants réels en arguments, ou --force en connaissance de cause.',
            ]);
            return Command::FAILURE;
        }

        $repository = $this->em->getRepository(User::class);
        $existing   = $repository->findOneBy(['email' => $email]);

        // Compte déjà présent : commande idempotente, pas de doublon.
        if ($existing !== null) {
            if (!$input->getOption('reset-password')) {
                $io->warning(sprintf(
                    'Le compte %s existe déjà (rôles : %s) — aucune création.',
                    $email,
                    implode(', ', $existing->getRoles())
                ));
                $io->note('Utilisez --reset-password pour réinitialiser son mot de passe et son rôle.');
                return Command::SUCCESS;
            }

            $existing->setPassword($this->hasher->hashPassword($existing, $password));
            $existing->setRoles([$role]);
            $this->em->flush();

            $io->success(sprintf('Mot de passe et rôle du compte %s réinitialisés (%s).', $email, $role));
            return Command::SUCCESS;
        }

        // Unicité du pseudo (colonne unique en base) : message explicite plutôt qu'une erreur SQL.
        if ($repository->findOneBy(['username' => $username]) !== null) {
            $io->error(sprintf('Le pseudo « %s » est déjà pris par un autre compte.', $username));
            return Command::FAILURE;
        }

        $user = new User();
        $user->setEmail($email);
        $user->setUsername($username);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $user->setRoles([$role]);
        $user->setAvatar('default.png'); // convention de l'application (cf. AccountController)
        $user->setBio('Utilisateur généré via app:seed-user.');

        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Utilisateur créé : %s <%s> (%s)', $user->getDisplayUsername(), $email, $role));

        if ($isDefaultCredentials) {
            $io->warning([
                'Identifiants par défaut (compte bateau) créés : admin@morningsoul.fr / admin123.',
                'À changer impérativement dans toute environnement accessible publiquement.',
            ]);
        }

        return Command::SUCCESS;
    }

    /**
     * Normalise un rôle CLI : accepte « admin », « ROLE_ADMIN », « superadmin », etc.
     * Retourne null si le rôle est inconnu.
     */
    private function normalizeRole(string $role): ?string
    {
        $role = strtoupper(trim($role));
        if ($role === '') {
            return self::DEFAULT_ROLE;
        }
        if (!str_starts_with($role, 'ROLE_')) {
            $role = 'ROLE_' . str_replace('_', '', $role); // « superadmin » → ROLE_SUPERADMIN
        }
        if ($role === 'ROLE_SUPERADMIN') {
            $role = 'ROLE_SUPER_ADMIN';
        }
        return in_array($role, self::VALID_ROLES, true) ? $role : null;
    }
}