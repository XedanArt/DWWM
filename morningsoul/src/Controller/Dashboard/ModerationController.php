<?php

namespace App\Controller\Dashboard;

use App\Entity\User;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Modération des comptes utilisateurs (bannissement, suppression).
 *
 * Extrait de l'ancien DashboardController monolithique : la modération
 * forme un sous-domaine à part du tableau de bord administrateur.
 */
class ModerationController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/dashboard/ban/{id}/{duration}', name: 'dashboard.ban_user', methods: ['POST'])]
    public function banUser(
        User $user,
        int $duration,
        Request $request,
        EntityManagerInterface $em,
        #[Autowire(service: 'monolog.logger.admin_actions')]
        LoggerInterface $adminLogger
    ): Response {
        if (!$this->isCsrfTokenValid('ban-' . $duration . '-' . $user->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($user->getId() === 1) {
            $this->addFlash('error', 'Impossible de bannir le superadmin.');
            return $this->redirectToRoute('dashboard');
        }

        $banUntil = new \DateTimeImmutable("+{$duration} hours");
        $user->setBanUntil($banUntil);

        $em->persist($user);
        $em->flush();

        /** @var User|null $admin */
        $admin = $this->getUser();

        $adminLogger->warning("[BAN] Admin {$admin?->getUsername()} a banni {$user->getUsername()} jusqu’au {$banUntil->format('Y-m-d H:i')}.");

        $this->addFlash('warning', "L’utilisateur {$user->getDisplayUsername()} a été banni pour {$duration}h.");
        return $this->redirectToRoute('dashboard');
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/dashboard/delete-user/{id}', name: 'dashboard.delete_user', methods: ['POST'])]
    public function deleteUser(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        #[Autowire(service: 'monolog.logger.admin_actions')]
        LoggerInterface $adminLogger
    ): Response {
        $targetUser = $em->getRepository(User::class)->find($id);

        if (!$targetUser) {
            $this->addFlash('error', 'Utilisateur introuvable.');
            return $this->redirectToRoute('dashboard');
        }

        if (!$this->isCsrfTokenValid('delete-user-' . $targetUser->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User|null $admin */
        $admin = $this->getUser();

        if ($targetUser->getId() === $admin?->getId()) {
            $this->addFlash('error', 'Vous ne pouvez pas vous supprimer vous-même.');
            return $this->redirectToRoute('dashboard');
        }

        if (
            in_array('ROLE_ADMIN', $targetUser->getRoles()) ||
            in_array('ROLE_SUPERADMIN', $targetUser->getRoles())
        ) {
            $this->addFlash('error', 'Les comptes administrateurs ne peuvent pas être supprimés.');
            return $this->redirectToRoute('dashboard');
        }

        $adminLogger->info("[DELETE_USER] Admin {$admin?->getUsername()} a supprimé l’utilisateur {$targetUser->getUsername()} (ID: {$targetUser->getId()}).");

        $em->remove($targetUser);
        $em->flush();

        $this->addFlash('success', 'Utilisateur supprimé avec succès.');
        return $this->redirectToRoute('dashboard');
    }
}