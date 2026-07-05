<?php

namespace App\Controller;

use App\Entity\Fan;
use App\Form\RegistrationFormType;
use App\Security\AppAuthenticator;
use App\Service\MailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;

class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        UserAuthenticatorInterface $userAuthenticator,
        AppAuthenticator $authenticator,
        MailService $mailService,
    ): Response {
        $fan = new Fan();
        $form = $this->createForm(RegistrationFormType::class, $fan);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $fan->setPassword($passwordHasher->hashPassword($fan, $form->get('plainPassword')->getData()));
            $fan->setRoles(['ROLE_USER']);

            $entityManager->persist($fan);
            $entityManager->flush();

            $mailService->sendWelcomeEmail($fan);

            return $userAuthenticator->authenticateUser($fan, $authenticator, $request);
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
