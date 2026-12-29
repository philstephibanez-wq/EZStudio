<?php

declare(strict_types=1);

namespace App\Shared\Twig;

use App\Shared\TranslationCatalog;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TranslationExtension extends AbstractExtension
{
    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('t', [$this, 'translate'])];
    }

    public function translate(string $key): string
    {
        $locale = $this->requestStack->getCurrentRequest()?->getLocale() ?? 'fr';

        return TranslationCatalog::get($locale, $key);
    }
}
