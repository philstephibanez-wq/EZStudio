<?php
declare(strict_types=1);
namespace App\Controller;
use App\Shared\DemoPlatformData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final class LaboratoryController extends AbstractController
{
    #[Route('/laboratory', name: 'laboratory_home', methods: ['GET'])]
    public function index(DemoPlatformData $data): Response
    { return $this->render('laboratory/index.html.twig', ['songs' => $data->snapshot()['songs']]); }
}