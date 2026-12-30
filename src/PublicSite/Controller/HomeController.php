<?php

declare(strict_types=1);

namespace App\PublicSite\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'home', defaults: ['_locale' => 'fr'], methods: ['GET'])]
    #[Route('/en', name: 'home_en', defaults: ['_locale' => 'en'], methods: ['GET'])]
    public function __invoke(UserRepository $users): Response
    {
        if (!$users->hasAnyAdministrator()) {
            return $this->redirectToRoute('app_first_admin_setup');
        }

        return $this->render('home/index.html.twig');
    }
}
