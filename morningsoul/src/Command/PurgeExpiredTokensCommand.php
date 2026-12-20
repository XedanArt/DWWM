<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Purge en base des jetons d'activation / de réinitialisation de mot de passe
 * dont l'expiration est déjà passée. À planifier quotidiennement
 * (voir docs/12_commands.md).
 *
 * php bin/console app:tokens:purge
 */
#[AsCommand(
    name: 'app:tokens:purge',
    description: 'Supprime (nullifie) les jetons d\'activation et de reset de mot de passe expirés.',
)]
class PurgeExpiredTokensCommand extends Command
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = new \DateTimeImmutable();

        // Jetons d'activation expirés.
        $activationPurged = $this->entityManager->createQueryBuilder()
            ->update(User::class, 'u')
            ->set('u.activationToken', 'NULL')
            ->set('u.activationExpiresAt', 'NULL')
            ->where('u.activationToken IS NOT NULL')
            ->andWhere('u.activationExpiresAt IS NOT NULL')
            ->andWhere('u.activationExpiresAt < :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();

        // Jetons de réinitialisation de mot de passe expirés.
        $resetPurged = $this->entityManager->createQueryBuilder()
            ->update(User::class, 'u')
            ->set('u.resetToken', 'NULL')
            ->set('u.tokenExpiresAt', 'NULL')
            ->where('u.resetToken IS NOT NULL')
            ->andWhere('u.tokenExpiresAt IS NOT NULL')
            ->andWhere('u.tokenExpiresAt < :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();

        $output->writeln(sprintf(
            '<info>Purge terminée :</info> %d jeton(s) d\'activation et %d jeton(s) de reset expiré(s) nullifié(s).',
            $activationPurged,
            $resetPurged
        ));

        return Command::SUCCESS;
    }
}