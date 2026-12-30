<?php
declare(strict_types=1);

namespace App\Controller;

use App\Entity\Role;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class AuthController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    #[Route('/en/login', name: 'app_login_en', defaults: ['_locale' => 'en'], methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils, UserRepository $users): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'orchestrator_home' : 'catalogue');
        }

        if (!$users->hasAnyAdministrator()) {
            return $this->redirectToRoute('app_first_admin_setup');
        }

        return $this->render('auth/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
            'is_first_admin' => !$users->hasAnyAdministrator(),
        ]);
    }

    #[Route('/first-admin', name: 'app_first_admin_setup', methods: ['GET', 'POST'])]
    public function firstAdmin(
        Request $request,
        UserRepository $users,
        EntityManagerInterface $entityManager,
        Connection $connection,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        if ($users->hasAnyAdministrator()) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('first_admin_setup', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $email = mb_strtolower(trim((string) $request->request->get('_username')));
            $password = (string) $request->request->get('plainPassword');
            $confirmation = (string) $request->request->get('plainPasswordConfirm');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || !hash_equals($password, $confirmation)) {
                return $this->render('auth/login.html.twig', [
                    'last_username' => $email,
                    'error_message' => 'Adresse e-mail invalide, mot de passe de 8 caractères minimum ou confirmation incorrecte.',
                    'is_first_admin' => true,
                ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            $connection->beginTransaction();
            try {
                $connection->executeStatement("SELECT pg_advisory_xact_lock(hashtext('ezstudio:first-admin-setup'))");
                if ($users->hasAnyAdministrator()) {
                    $connection->commit();
                    return $this->redirectToRoute('app_login');
                }

                $username = $this->usernameFromEmail($email);
                $displayName = strstr($email, '@', true);
                $user = new User($email, is_string($displayName) ? $displayName : $username);
                $user->setUsername($username);
                $user->setPasswordHash($passwordHasher->hashPassword($user, $password));

                $roleRepository = $entityManager->getRepository(Role::class);
                $userRole = $roleRepository->findOneBy(['code' => 'ROLE_USER']);
                $adminRole = $roleRepository->findOneBy(['code' => 'ROLE_ADMIN']);
                if (!$userRole instanceof Role || !$adminRole instanceof Role) {
                    throw new \RuntimeException('Les rôles initiaux sont absents. Exécuter les migrations Doctrine.');
                }

                $user->addRole($userRole);
                $user->addRole($adminRole);
                $entityManager->persist($user);
                $entityManager->flush();
                $connection->commit();

                return $this->redirectToRoute('app_login', ['setup' => 'complete']);
            } catch (\Throwable $exception) {
                if ($connection->isTransactionActive()) {
                    $connection->rollBack();
                }
                throw $exception;
            }
        }

        return $this->render('auth/login.html.twig', [
            'last_username' => '',
            'error' => null,
            'is_first_admin' => true,
        ]);
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Cette route est interceptée par le firewall Symfony.');
    }

    private function usernameFromEmail(string $email): string
    {
        $localPart = strstr($email, '@', true);
        $candidate = is_string($localPart) ? $localPart : 'admin';
        $candidate = preg_replace('/[^a-z0-9._-]+/i', '-', $candidate) ?? 'admin';

        return mb_substr(mb_strtolower($candidate), 0, 64);
    }
}
