<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ContactUserType;
use App\Repository\UserRepository;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Tableau de bord administrateur — garde principale.
 *
 * Les actions métier (modération, suppression d'entrées, logs) ont été
 * extraites dans App\Controller\Dashboard\* pour éviter un contrôleur
 * monolithique. Les noms de routes sont inchangés.
 */
class DashboardController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/dashboard', name: 'dashboard')]
    public function index(UserRepository $userRepository): Response
    {
        $users = $userRepository->findAllWithRelations();
        $currentUser = $this->getUser();

        return $this->render('dashboard/index.html.twig', [
            'users' => $users,
            'user' => $currentUser
        ]);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/dashboard/contact/{id}', name: 'dashboard.contact_user')]
    public function contactUser(
        User $user, 
        Request $request, 
        MailerInterface $mailer
    ): Response {
        $form = $this->createForm(ContactUserType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $html = $this->renderView('emails/contact_user.html.twig', [
                'user' => $user,
                'message' => $data['message']
            ]);

            $email = (new Email())
                ->from('contact@morningsoul.fr')
                ->to($user->getEmail())
                ->subject('Message de l\'administration')
                ->text($data['message'])
                ->html($html);
            
            $mailer->send($email);

            $this->addFlash('success', 'Message envoyé à' . $user->getDisplayUsername());
            return $this->redirectToRoute('dashboard');
        }

        return $this->render('dashboard/contact_user.html.twig', [
            'targetUser' => $user,
            'form' => $form->createView()
        ]);
    }
}