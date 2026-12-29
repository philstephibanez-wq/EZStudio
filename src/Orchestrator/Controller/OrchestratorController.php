<?php

declare(strict_types=1);

namespace App\Orchestrator\Controller;

use App\Shared\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrchestratorController extends AbstractController
{
    #[Route('/orchestrator', name: 'orchestrator_home', defaults: ['_locale' => 'fr'], methods: ['GET'])]
    #[Route('/en/orchestrator', name: 'orchestrator_home_en', defaults: ['_locale' => 'en'], methods: ['GET'])]
    public function index(DemoDataProvider $data): Response
    {
        return $this->render('orchestrator/index.html.twig', [
            'queue' => $data->queue(),
            'metrics' => $data->metrics(),
        ]);
    }

    #[Route('/api/v1/orchestrator/queue', name: 'api_orchestrator_queue', methods: ['GET'])]
    public function queue(DemoDataProvider $data): JsonResponse
    {
        return $this->json(['data' => $data->queue(), 'meta' => ['demo' => true, 'active_limit' => 1]]);
    }
}
