<?php
declare(strict_types=1);
namespace App\PublicSite\Controller;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final class HomeController extends AbstractController
{
    #[Route('', name: 'home', methods: ['GET'])]
    public function __invoke(UserRepository $users): Response
    {
        if (!$users->hasAnyAdministrator()) { return $this->redirectToRoute('app_first_admin_setup', ['_locale' => $this->getParameter('kernel.default_locale')]); }
        return $this->render('home/index.html.twig');
    }
}