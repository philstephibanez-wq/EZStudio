<?php
declare(strict_types=1);
namespace App\Api\Controller;
use App\Shared\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class OrchestratorQueueController extends AbstractController
{
    #[Route('/api/v1/orchestrator/queue', name: 'api_orchestrator_queue', methods: ['GET'])]
    public function __invoke(DemoDataProvider $data): JsonResponse
    { return $this->json(['data' => $data->queue(), 'meta' => ['demo' => true, 'active_limit' => 1]]); }
}