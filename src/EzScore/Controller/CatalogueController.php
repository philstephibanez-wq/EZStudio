<?php
declare(strict_types=1);
namespace App\EzScore\Controller;
use App\Shared\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'catalogue', methods: ['GET'])]
    public function __invoke(DemoDataProvider $data): Response
    { return $this->render('ezscore/catalogue.html.twig', ['songs' => $data->songs()]); }
}