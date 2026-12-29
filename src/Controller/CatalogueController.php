<?php

declare(strict_types=1);

namespace App\Controller;

use App\Shared\DemoPlatformData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'catalogue', methods: ['GET'])]
    public function index(DemoPlatformData $data): Response
    {
        return $this->render('ezscore/catalogue.html.twig', [
            'songs' => $data->snapshot()['songs'],
        ]);
    }
}
