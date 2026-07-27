<?php

namespace App\Controller\User;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{
    #[Route('', name: 'app_admin_users', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('user/admin_users.html.twig', [
            'users' => $userRepository->findBy([], ['dateCreation' => 'DESC']),
        ]);
    }

    #[Route('/{id}/role', name: 'app_admin_users_role', methods: ['POST'])]
    public function changeRole(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $newRole = (string) $request->request->get('role');

        // Même logique de sécurité : un admin ne peut pas promouvoir quelqu'un
        // Admin depuis cette liste — uniquement User <-> Supérieur.
        // (Retire cette restriction plus tard si tu veux permettre la promotion Admin ici.)
        if (!in_array($newRole, ['ROLE_USER', 'ROLE_SUPERIEUR'], true)) {
            $this->addFlash('admin_error', 'Rôle invalide.');
            return $this->redirectToRoute('app_admin_users');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('admin_error', 'Vous ne pouvez pas modifier votre propre rôle depuis cette page.');
            return $this->redirectToRoute('app_admin_users');
        }

        $user->setRoles([$newRole]);
        $entityManager->flush();

        $this->addFlash('admin_success', 'Le rôle de ' . $user->getNomComplet() . ' a été mis à jour.');

        return $this->redirectToRoute('app_admin_users');
    }

    #[Route('/{id}/delete', name: 'app_admin_users_delete', methods: ['POST'])]
    public function delete(User $user, EntityManagerInterface $entityManager): Response
    {
        if ($user === $this->getUser()) {
            $this->addFlash('admin_error', 'Vous ne pouvez pas supprimer votre propre compte depuis cette page.');
            return $this->redirectToRoute('app_admin_users');
        }

        $entityManager->remove($user);
        $entityManager->flush();

        $this->addFlash('admin_success', 'Le compte a été supprimé.');

        return $this->redirectToRoute('app_admin_users');
    }
}