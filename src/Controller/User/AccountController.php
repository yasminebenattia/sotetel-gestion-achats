<?php

namespace App\Controller\User;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

class AccountController extends AbstractController
{
    #[Route('/account', name: 'app_account', methods: ['GET'])]
    public function show(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        return $this->render('user/account.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/account/edit', name: 'app_account_edit', methods: ['POST'])]
    public function edit(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();

        $nom = trim((string) $request->request->get('nom'));
        $prenom = trim((string) $request->request->get('prenom'));
        $telephone = trim((string) $request->request->get('telephone'));
        $photoFile = $request->files->get('photo');

        $errors = [];

        if ($nom === '' || $prenom === '') {
            $errors[] = 'Le nom et le prénom sont obligatoires.';
        }

        if ($telephone === '') {
            $errors[] = 'Le numéro de téléphone est obligatoire.';
        } elseif (!preg_match('/^\d{8}$/', $telephone)) {
            $errors[] = 'Le numéro de téléphone doit contenir exactement 8 chiffres.';
        }

        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->addFlash('account_error', $error);
            }
            return $this->redirectToRoute('app_account');
        }

        // ---- Upload de la nouvelle photo (facultatif) ----
        if ($photoFile) {
            $originalFilename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $photoFilename = $safeFilename . '-' . uniqid() . '.' . $photoFile->guessExtension();

            try {
                $photoFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/photos',
                    $photoFilename
                );
                $user->setPhoto($photoFilename);
            } catch (FileException $e) {
                $this->addFlash('account_error', 'Une erreur est survenue lors de l\'envoi de la photo.');
                return $this->redirectToRoute('app_account');
            }
        }

        $user->setNom($nom);
        $user->setPrenom($prenom);
        $user->setTelephone($telephone);

        $entityManager->flush();

        $this->addFlash('account_success', 'Vos informations ont été mises à jour avec succès.');

        return $this->redirectToRoute('app_account');
    }

    #[Route('/account/delete', name: 'app_account_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        TokenStorageInterface $tokenStorage
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();

        $password = (string) $request->request->get('confirm_password');

        if (!$passwordHasher->isPasswordValid($user, $password)) {
            $this->addFlash('account_error', 'Mot de passe incorrect. Suppression annulée.');
            return $this->redirectToRoute('app_account');
        }

        $entityManager->remove($user);
        $entityManager->flush();

        // Déconnecte immédiatement l'utilisateur supprimé
        $tokenStorage->setToken(null);
        $request->getSession()->invalidate();

        return $this->redirectToRoute('app_home');
    }
}