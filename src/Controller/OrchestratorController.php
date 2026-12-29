<?php

declare(strict_types=1);

namespace App\Controller;

use App\Shared\DemoPlatformData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrchestratorController extends AbstractController
{
    #[Route('/orchestrator', name: 'orchestrator_home', methods: ['GET'])]
    public function index(DemoPlatformData $data): Response
    {
        return $this->render('orchestrator/index.html.twig', $data->snapshot());
    }

    #[Route('/api/v1/orchestrator/queue', name: 'api_orchestrator_queue', methods: ['GET'])]
    public function queue(DemoPlatformData $data): JsonResponse
    {
        return $this->json([
            'data' => $data->snapshot()['queue'],
            'meta' => ['demo' => true, 'active_limit' => 1],
        ]);
    }
}
