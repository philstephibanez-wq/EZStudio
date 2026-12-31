<?php
declare(strict_types=1);
namespace App\Orchestrator\Controller;
use App\Shared\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final class OrchestratorController extends AbstractController
{
    #[Route('/orchestrator', name: 'orchestrator_home', methods: ['GET'])]
    public function index(DemoDataProvider $data): Response
    { return $this->render('orchestrator/index.html.twig', ['queue' => $data->queue(), 'metrics' => $data->metrics()]); }
}