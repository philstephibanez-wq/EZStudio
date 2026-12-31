<?php
declare(strict_types=1);
namespace App\Api\Controller;
use App\Shared\DemoPlatformData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class LaboratoryJobsController extends AbstractController
{
    #[Route('/api/v1/laboratory/jobs', name: 'api_laboratory_jobs', methods: ['GET'])]
    public function __invoke(DemoPlatformData $data): JsonResponse
    { return $this->json(['data' => array_values(array_filter($data->snapshot()['queue'], static fn (array $job): bool => $job['module'] === 'Lab')), 'meta' => ['demo' => true]]); }
}