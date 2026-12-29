<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AuthMockController extends AbstractController
{
    #[Route('/login', name: 'app_login', defaults: ['_locale' => 'fr'], methods: ['GET'])]
    #[Route('/en/login', name: 'app_login_en', defaults: ['_locale' => 'en'], methods: ['GET'])]
    public function __invoke(): Response
    {
        return $this->render('auth/login.html.twig');
    }
}
