<?php
declare(strict_types=1);
namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
final class LegacyLocaleRedirectController extends AbstractController
{
    #[Route('/login', name: 'legacy_login', methods: ['GET'])]
    #[Route('/first-admin', name: 'legacy_first_admin', methods: ['GET'])]
    #[Route('/catalogue', name: 'legacy_catalogue', methods: ['GET'])]
    #[Route('/orchestrator', name: 'legacy_orchestrator', methods: ['GET'])]
    #[Route('/laboratory', name: 'legacy_laboratory', methods: ['GET'])]
    public function __invoke(Request $request): RedirectResponse
    {
        $route = match ($request->getPathInfo()) {
            '/login' => 'app_login', '/first-admin' => 'app_first_admin_setup',
            '/catalogue' => 'catalogue', '/orchestrator' => 'orchestrator_home',
            default => 'laboratory_home',
        };
        return $this->redirectToRoute($route, ['_locale' => 'fr'], 301);
    }
}