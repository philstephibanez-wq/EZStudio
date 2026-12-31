<?php
declare(strict_types=1);
namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
final class LocaleEntryController extends AbstractController
{
    #[Route('/', name: 'locale_entry', methods: ['GET'])]
    public function __invoke(): RedirectResponse
    { return $this->redirectToRoute('home', ['_locale' => $this->getParameter('app.default_locale')]); }
}