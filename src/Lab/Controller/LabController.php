<?php

declare(strict_types=1);

namespace App\Lab\Controller;

use App\Shared\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LabController extends AbstractController
{
    #[Route('/laboratory', name: 'laboratory_home', defaults: ['_locale' => 'fr'], methods: ['GET'])]
    #[Route('/en/laboratory', name: 'laboratory_home_en', defaults: ['_locale' => 'en'], methods: ['GET'])]
    public function index(DemoDataProvider $data): Response
    {
        return $this->render('laboratory/index.html.twig', ['songs' => $data->songs()]);
    }

    #[Route('/api/v1/laboratory/jobs', name: 'api_laboratory_jobs', methods: ['GET'])]
    public function jobs(DemoDataProvider $data): JsonResponse
    {
        return $this->json([
            'data' => $data->queue(),
            'meta' => ['demo' => true],
        ]);
    }
}
