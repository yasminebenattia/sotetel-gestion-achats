<?php

namespace App\Controller\User;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Récupère la dernière erreur de connexion, s'il y en a une
        $error = $authenticationUtils->getLastAuthenticationError();
        // Dernier email saisi, pour le repré-remplir dans le champ
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('user/login.html.twig', [
            'last_username' => $lastUsername,
            'login_error' => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        // Cette méthode reste vide : Symfony intercepte /logout
        // automatiquement via la config "logout" du firewall (security.yaml)
        throw new \LogicException('Cette méthode ne sera jamais appelée, Symfony gère la déconnexion automatiquement.');
    }
}