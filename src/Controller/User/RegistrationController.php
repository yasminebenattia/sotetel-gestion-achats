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
use Symfony\Component\String\Slugger\SluggerInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        // Si on arrive en GET (ex: lien direct vers /register), on affiche juste la page
        if (!$request->isMethod('POST')) {
            return $this->render('user/login.html.twig', ['active_tab' => 'register']);
        }

        // ---- Récupération des champs du formulaire ----
        $nom = trim((string) $request->request->get('nom'));
        $prenom = trim((string) $request->request->get('prenom'));
        $email = trim((string) $request->request->get('email'));
        $telephone = trim((string) $request->request->get('telephone'));
        $role = (string) $request->request->get('role');
        $password = (string) $request->request->get('password');
        $passwordConfirm = (string) $request->request->get('password_confirm');
        $photoFile = $request->files->get('photo');

        // ---- Validation manuelle simple ----
        $errors = [];

        if ($nom === '' || $prenom === '') {
            $errors[] = 'Le nom et le prénom sont obligatoires.';
        }

        if ($telephone === '') {
            $errors[] = 'Le numéro de téléphone est obligatoire.';
        } elseif (!preg_match('/^\d{8}$/', $telephone)) {
            $errors[] = 'Le numéro de téléphone doit contenir exactement 8 chiffres.';
        }

        if ($email === '' || !str_ends_with(strtolower($email), '@gmail.com')) {
            $errors[] = 'Merci d\'utiliser une adresse Gmail valide.';
        }

        // Sécurité : ROLE_ADMIN ne peut JAMAIS être obtenu via l'inscription publique,
        // même si la requête est forgée manuellement (Postman, DevTools...).
        // Un compte Admin ne peut être créé que directement en base de données.
        if (!in_array($role, ['ROLE_USER', 'ROLE_SUPERIEUR'], true)) {
            $errors[] = 'Le rôle sélectionné est invalide.';
        }

        if (strlen($password) === 0) {
            $errors[] = 'Le mot de passe est obligatoire.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if (strlen($passwordConfirm) === 0) {
            $errors[] = 'La confirmation du mot de passe est obligatoire.';
        } elseif ($password !== $passwordConfirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }

        // Vérifie si l'email est déjà utilisé
        if ($email !== '') {
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
            if ($existingUser !== null) {
                $errors[] = 'Un compte existe déjà avec cette adresse email.';
            }
        }

        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
            return $this->render('user/login.html.twig', [
                'active_tab' => 'register',
                'old_input' => [
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'telephone' => $telephone,
                    'role' => $role,
                ],
            ]);
        }

        // ---- Upload de la photo (facultatif) ----
        $photoFilename = null;
        if ($photoFile) {
            $originalFilename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $photoFilename = $safeFilename . '-' . uniqid() . '.' . $photoFile->guessExtension();

            try {
                $photoFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/photos',
                    $photoFilename
                );
            } catch (FileException $e) {
                $this->addFlash('error', 'Une erreur est survenue lors de l\'envoi de la photo.');
                return $this->render('user/login.html.twig', [
                    'active_tab' => 'register',
                    'old_input' => [
                        'nom' => $nom,
                        'prenom' => $prenom,
                        'email' => $email,
                        'telephone' => $telephone,
                        'role' => $role,
                    ],
                ]);
            }
        }

        // ---- Création de l'utilisateur ----
        $user = new User();
        $user->setNom($nom);
        $user->setPrenom($prenom);
        $user->setEmail($email);
        $user->setTelephone($telephone !== '' ? $telephone : null);
        $user->setRoles([$role]);
        $user->setPhoto($photoFilename);
        $user->setPassword($userPasswordHasher->hashPassword($user, $password));

        $entityManager->persist($user);
        $entityManager->flush();

        $this->addFlash('success', 'Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter.');

        return $this->redirectToRoute('app_login');
    }
}