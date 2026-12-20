<?php

namespace App\Controller\Dashboard;

use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Consultation des journaux d'actions administrateur.
 *
 * Extrait de l'ancien DashboardController monolithique.
 */
class LogsController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/dashboard/logs', name: 'dashboard.logs')]
    public function viewLogs(Request $request, PaginatorInterface $paginator): Response
    {
        $logPath = $this->getParameter('kernel.logs_dir') . '/controllers/admin_actions.log';

        if (!file_exists($logPath)) {
            $logs = ['Fichier de log introuvable.'];
        } else {
            $lines = file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $logs = array_reverse($lines);
        }

        $pagination = $paginator->paginate(
            $logs,
            $request->query->getInt('page', 1),
            10
        );

        return $this->render('dashboard/logs.html.twig', [
            'logs' => $pagination
        ]);
    }
}