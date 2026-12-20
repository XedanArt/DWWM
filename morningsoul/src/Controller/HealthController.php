<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Point de supervision public : vérifie que le process PHP et la base de
 * données répondent. À utiliser par un uptime monitor externe.
 *
 * GET /health -> {"status":"ok","database":"ok","timestamp":"..."}
 */
class HealthController extends AbstractController
{
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function __invoke(Connection $connection): JsonResponse
    {
        $database = 'ok';
        $status = 'ok';

        try {
            $connection->executeQuery('SELECT 1');
        } catch (\Throwable $e) {
            $database = 'error';
            $status = 'degraded';
        }

        return new JsonResponse([
            'status' => $status,
            'database' => $database,
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ], $status === 'ok' ? 200 : 503);
    }
}