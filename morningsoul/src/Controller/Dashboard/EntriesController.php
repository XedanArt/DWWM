<?php

namespace App\Controller\Dashboard;

use App\Entity\User;
use App\Entity\Devblog;
use App\Entity\Changelog;
use App\Entity\Announcement;
use Psr\Log\LoggerInterface;
use App\Repository\DevblogRepository;
use App\Repository\ChangelogRepository;
use App\Repository\AnnouncementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Suppression des entrées de contenu (devblog, changelog, annonce).
 *
 * Extrait de l'ancien DashboardController monolithique.
 */
class EntriesController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/dashboard/delete-entries', name: 'admin.entry.delete')]
    public function deleteEntries(
        DevblogRepository $devblogRepo,
        ChangelogRepository $changelogRepo,
        AnnouncementRepository $announcementRepo,
        Request $request,
        PaginatorInterface $paginator
    ): Response {
        $devblogs = $paginator->paginate(
            $devblogRepo->createQueryBuilder('d')->orderBy('d.date', 'DESC')->getQuery(),
            $request->query->getInt('page_devblog', 1),
            5,
            ['pageParameterName' => 'page_devblog']
        );

        $changelogs = $paginator->paginate(
            $changelogRepo->createQueryBuilder('c')->orderBy('c.date', 'DESC')->getQuery(),
            $request->query->getInt('page_changelog', 1),
            5,
            ['pageParameterName' => 'page_changelog']
        );

        $announcements = $paginator->paginate(
            $announcementRepo->createQueryBuilder('a')->orderBy('a.createdAt', 'DESC')->getQuery(),
            $request->query->getInt('page_announcement', 1),
            5,
            ['pageParameterName' => 'page_announcement']
        );

        return $this->render('dashboard/delete_entries.html.twig', [
            'devblogs' => $devblogs,
            'changelogs' => $changelogs,
            'announcements' => $announcements
        ]);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/dashboard/delete-entry/{type}/{id}', name: 'admin.entry.delete_item', methods: ['POST'])]
    public function deleteEntry(
        string $type,
        int $id,
        Request $request,
        EntityManagerInterface $em,
        #[Autowire(service: 'monolog.logger.admin_actions')]
        LoggerInterface $adminLogger
    ): Response {
        $classMap = [
            'devblog' => Devblog::class,
            'changelog' => Changelog::class,
            'announcement' => Announcement::class,
        ];

        if (!array_key_exists($type, $classMap)) {
            throw $this->createNotFoundException('Type d’entrée invalide.');
        }

        $entry = $em->getRepository($classMap[$type])->find($id);

        if (!$entry) {
            throw $this->createNotFoundException('Entrée introuvable.');
        }

        // Si le jeton CSRF reçu ne correspond pas à celui attendu pour cette suppression d’entrée, alors on bloque l’action et on affiche une erreur de sécurité
        if (!$this->isCsrfTokenValid('delete-entry-' . $type . '-' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User|null $admin */
        $admin = $this->getUser();

        $adminLogger->info("[DELETE_ENTRY] Admin {$admin?->getUsername()} a supprimé un(e) {$type} (ID: {$entry->getId()}).");

        $em->remove($entry);
        $em->flush();

        $this->addFlash('success', ucfirst($type) . ' supprimé avec succès.');
        return $this->redirectToRoute('admin.entry.delete');
    }
}