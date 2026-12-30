<?php
declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

final class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): RedirectResponse
    {
        $target = $request->getSession()->get('_security.main.target_path');
        if (is_string($target) && $this->isSafeLocalTarget($request, $target)) {
            $request->getSession()->remove('_security.main.target_path');

            return new RedirectResponse($target);
        }

        $request->getSession()->remove('_security.main.target_path');

        $roles = $token->getRoleNames();
        $route = in_array('ROLE_ADMIN', $roles, true) ? 'orchestrator_home' : 'catalogue';

        return new RedirectResponse($this->urlGenerator->generate($route));
    }

    private function isSafeLocalTarget(Request $request, string $target): bool
    {
        if ($target === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $target) === 1) {
            return false;
        }

        if (str_starts_with($target, '/') && !str_starts_with($target, '//')) {
            return true;
        }

        $targetParts = parse_url($target);
        if (!is_array($targetParts) || !isset($targetParts['scheme'], $targetParts['host'])) {
            return false;
        }

        return strtolower($targetParts['scheme']) === strtolower($request->getScheme())
            && strtolower($targetParts['host']) === strtolower($request->getHost())
            && (!isset($targetParts['port']) || $targetParts['port'] === $request->getPort());
    }
}
