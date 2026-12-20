<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\LoginFormType;
use App\Form\NewPasswordFormType;
use App\Form\RegistrationFormType;
use App\Form\ForgotPasswordType;
use App\Service\MailService;
use App\Service\TokenService;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Attribute\AsRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;


class AuthController extends AbstractController
{
    public function __construct(
        private readonly TokenService $tokenService
    ) {
    }

    #[Route('/auth/login', name: 'auth.login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('homepage.index');
        }

        $form = $this->createForm(LoginFormType::class);

        $error = $authenticationUtils->getLastAuthenticationError();

        return $this->render('auth/login.html.twig', [
            'form' => $form->createView(),
            'error' => $error,
        ]);
    }

    #[Route('/auth/register', name: 'auth.register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $em,
        MailService $mailService
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('account.profile');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            $confirmPassword = $form->get('confirmPassword')->getData();

            if ($plainPassword !== $confirmPassword) {
                $form->addError(new FormError('Les mots de passe ne correspondent pas.'));
            } else {
                $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
                $user->setPassword($hashedPassword);
                $user->setRoles(['ROLE_USER']);

                // Token d'activation : seul le hash SHA-256 est stocké en
                // base ; le token en clair n'existe que dans le lien envoyé
                // par e-mail. Validité 72 h.
                $rawActivationToken = $this->tokenService->generate();
                $user->setActivationToken($this->tokenService->hash($rawActivationToken));
                $user->setActivationExpiresAt(new \DateTime('+72 hours'));

                $em->persist($user);
                $em->flush();

                $activationLink = $this->generateUrl('auth.activate', [
                    'token' => $rawActivationToken,
                ], UrlGeneratorInterface::ABSOLUTE_URL);

                $mailService->sendAccountConfirmation($user->getEmail(), $user->getUsername(), $activationLink);

                $this->addFlash('success', 'Inscription réussie');
                return $this->redirectToRoute('auth.login');
            }
        }

        return $this->render('auth/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/auth/forgot_password', name: 'auth.forgot_password', methods: ['GET', 'POST'])]
    public function forgotPassword(
        Request $request,
        EntityManagerInterface $em,
        MailService $mailService,
        #[Target('password_reset.limiter')] RateLimiterFactoryInterface $passwordResetLimiter
    ): Response {
        if ($this->getUser()) {
            return $this->render('auth/already_logged_in.html.twig');
        }

        $form = $this->createForm(ForgotPasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Rate limiting par IP : évite le spam de demandes de reset
            $limiter = $passwordResetLimiter->create($request->getClientIp() ?? 'unknown');
            if (!$limiter->consume()->isAccepted()) {
                $this->addFlash('error', 'Trop de demandes de réinitialisation. Veuillez réessayer plus tard.');

                return $this->render('auth/forgot_password.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $email = $form->get('email')->getData();
            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

            if ($user) {
                $now = new \DateTime();
                $lastRequest = $user->getLastPasswordRequestAt();

                if ($lastRequest && $now->getTimestamp() - $lastRequest->getTimestamp() < 600) {
                    $this->addFlash('error', 'Une demande a déjà été faite récemment. Veuillez patienter quelques minutes.');
                    return $this->redirectToRoute('auth.forgot_password');
                }

                // Le token en clair n'existe que dans le lien envoyé par email,
                // seul son hash SHA-256 est stocké en base.
                $rawToken = $this->tokenService->generate();
                $user->setResetToken($this->tokenService->hash($rawToken));
                $user->setTokenExpiresAt(new \DateTime('+1 hour'));
                $user->setLastPasswordRequestAt($now);

                $em->flush();

                $resetLink = $this->generateUrl('auth.password_reset', [
                    'token' => $rawToken,
                ], UrlGeneratorInterface::ABSOLUTE_URL);

                $mailService->sendPasswordReset($user->getEmail(), $resetLink);
            }

            $this->addFlash('success', "Si l'adresse existe, un lien de réinitialisation vous a été envoyé.");
        }

        return $this->render('auth/forgot_password.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/auth/reset-password/{token}', name: 'auth.password_reset', methods: ['GET', 'POST'])]
    public function resetPassword(
        string $token,
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        return $this->processNewPassword(
            $token,
            $request,
            $em,
            $passwordHasher,
            'auth/reset_password.html.twig',
            'auth.forgot_password',
            'auth.login',
            'Ton mot de passe a été mis à jour.',
            'resetToken',
            'tokenExpiresAt'
        );
    }

    #[Route('/auth/logout', name: 'auth.logout')]
    public function logout(): void
    {
        throw new \LogicException('Cette méthode peut rester vide — elle est interceptée par le firewall.');
    }

    #[Route('/auth/logged-out', name: 'auth.logged_out')]
    public function loggedOut(): Response
    {
        return $this->render('auth/logout.html.twig');
    }

    #[Route('/auth/activate/{token}', name: 'auth.activate', methods: ['GET', 'POST'])]
    public function activateAccount(
        string $token,
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        return $this->processNewPassword(
            $token,
            $request,
            $em,
            $passwordHasher,
            'auth/activate.html.twig',
            'auth.login',
            'auth.login',
            'Votre compte est activé. Vous pouvez maintenant vous connecter.',
            'activationToken',
            'activationExpiresAt'
        );
    }

    /**
     * Logique commune à la réinitialisation de mot de passe et à l'activation
     * de compte (validation du token, contrôle de la politique de mot de passe,
     * hashage, purge du token, redirection).
     *
     * Le formulaire NewPasswordFormType apporte la protection CSRF et la
     * comparaison motif/confirmation (RepeatedType).
     *
     * @param string $tokenField   Propriété User contenant le hash du token
     *                             ('resetToken' ou 'activationToken')
     * @param string $expiresField Propriété User contenant l'expiration
     */
    private function processNewPassword(
        string $token,
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
        string $template,
        string $invalidRedirectTo,
        string $successRedirectTo,
        string $successMessage,
        string $tokenField,
        string $expiresField
    ): Response {
        if ($this->getUser()) {
            return $this->render('auth/already_logged_in.html.twig');
        }

        // Le token reçu dans l'URL est comparé à son hash stocké en base
        $user = $em->getRepository(User::class)->findOneBy([
            $tokenField => $this->tokenService->hash($token),
        ]);

        $expires = $user?->{'get'.ucfirst($expiresField)}();

        if (!$user || $expires === null || $expires < new \DateTime()) {
            $this->addFlash('error', 'Lien invalide ou expiré.');
            return $this->redirectToRoute($invalidRedirectTo);
        }

        $form = $this->createForm(NewPasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // La politique de mot de passe est garantie par la contrainte
            // déclarative PasswordPolicy (voir NewPasswordFormType) : si le
            // formulaire est valide, le mot de passe est conforme.
            $newPassword = $form->get('newPassword')->getData();

            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
            $user->{'set'.ucfirst($tokenField)}(null);
            $user->{'set'.ucfirst($expiresField)}(null);

            $em->flush();

            $this->addFlash('success', $successMessage);
            return $this->redirectToRoute($successRedirectTo);
        }

        return $this->render($template, [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }
}