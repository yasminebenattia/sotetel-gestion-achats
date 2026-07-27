<?php

namespace App\Controller\User;

use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\ResetPasswordRequestFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

#[Route('/reset-password')]
class ResetPasswordController extends AbstractController
{
    use ResetPasswordControllerTrait;

    public function __construct(
        private ResetPasswordHelperInterface $resetPasswordHelper,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Affiche & traite le formulaire de demande de réinitialisation.
     */
    #[Route('', name: 'app_forgot_password_request')]
    public function request(Request $request, MailerInterface $mailer, TranslatorInterface $translator): Response
    {
        // 1. Si l'utilisateur est déjà connecté, on envoie directement l'email à son adresse
        if ($currentUser = $this->getUser()) {
            /** @var User $currentUser */
            return $this->processSendingPasswordResetEmail($currentUser->getEmail(), $mailer, $translator);
        }

        // 2. Si un email est transmis en paramètre GET (ex: ?email=...)
        $queryEmail = trim((string) $request->query->get('email'));
        if ($queryEmail !== '') {
            return $this->processSendingPasswordResetEmail($queryEmail, $mailer, $translator);
        }

        // 3. Sinon : aucune page intermédiaire. Redirection directe vers la page de connexion
        $this->addFlash('error', 'Veuillez saisir votre adresse email dans le formulaire de connexion, puis cliquer sur "Mot de passe oublié ?".');

        return $this->redirectToRoute('app_login');
    }

    /**
     * Page de confirmation après la demande de réinitialisation.
     */
    #[Route('/check-email', name: 'app_check_email')]
    public function checkEmail(): Response
    {
        // Génère un faux token si l'utilisateur n'existe pas ou si on arrive ici directement.
        // Empêche de révéler si un compte existe ou non avec cet email.
        if (null === ($resetToken = $this->getTokenObjectFromSession())) {
            $resetToken = $this->resetPasswordHelper->generateFakeResetToken();
        }

        return $this->render('user/reset_password/check_email.html.twig', [
            'resetToken' => $resetToken,
        ]);
    }

    /**
     * Valide le token du lien reçu par email et permet de changer le mot de passe.
     */
    #[Route('/reset/{token}', name: 'app_reset_password')]
    public function reset(Request $request, UserPasswordHasherInterface $passwordHasher, TranslatorInterface $translator, ?string $token = null): Response
    {
        if ($token) {
            // On stocke le token en session et on le retire de l'URL, pour éviter qu'il
            // ne fuite via un système tiers si l'URL est chargée dans un navigateur.
            $this->storeTokenInSession($token);

            return $this->redirectToRoute('app_reset_password');
        }

        $token = $this->getTokenFromSession();

        if (null === $token) {
            throw $this->createNotFoundException('Aucun token de réinitialisation trouvé dans l\'URL ou en session.');
        }

        try {
            /** @var User $user */
            $user = $this->resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('reset_password_error', sprintf(
                '%s - %s',
                $translator->trans(ResetPasswordExceptionInterface::MESSAGE_PROBLEM_VALIDATE, [], 'ResetPasswordBundle'),
                $translator->trans($e->getReason(), [], 'ResetPasswordBundle')
            ));

            return $this->redirectToRoute('app_forgot_password_request');
        }

        // Le token est valide, on autorise le changement de mot de passe.
        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Un token de réinitialisation ne doit être utilisable qu'une seule fois.
            $this->resetPasswordHelper->removeResetRequest($token);

            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            $this->entityManager->flush();

            $this->cleanSessionAfterReset();

            $this->addFlash('success', 'Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.');

            // CORRECTION : redirection vers la page de connexion (au lieu de la route invalide générée par erreur)
            return $this->redirectToRoute('app_login');
        }

        return $this->render('user/reset_password/reset.html.twig', [
            'resetForm' => $form,
        ]);
    }

    private function processSendingPasswordResetEmail(string $emailFormData, MailerInterface $mailer, TranslatorInterface $translator): RedirectResponse
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'email' => $emailFormData,
        ]);

        // Ne jamais révéler si un compte existe ou non avec cet email (sécurité).
        if (!$user) {
            return $this->redirectToRoute('app_check_email');
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface $e) {
            return $this->redirectToRoute('app_check_email');
        }

        $email = (new TemplatedEmail())
            ->from(new Address('sotetelfinance@gmail.com', 'Sotetel'))
            ->replyTo(new Address('sotetelfinance@gmail.com', 'Sotetel'))
            ->to((string) $user->getEmail())
            ->subject('Réinitialisation de votre mot de passe')
            ->htmlTemplate('user/reset_password/email.html.twig')
            ->text(
                'Bonjour,' . "\n\n" .
                'Vous avez demandé la réinitialisation du mot de passe de votre compte Sotetel.' . "\n\n" .
                'Veuillez cliquer sur le lien ci-dessous pour choisir un nouveau mot de passe (valable 1 heure) :' . "\n\n" .
                $this->generateUrl('app_reset_password', ['token' => $resetToken->getToken()], UrlGeneratorInterface::ABSOLUTE_URL) . "\n\n" .
                'Si vous n\'êtes pas à l\'origine de cette demande, vous pouvez ignorer ce message.' . "\n\n" .
                'Cordialement,' . "\n" .
                'L\'équipe Sotetel'
            )
            ->context([
                'resetToken' => $resetToken,
                'userEmail'  => $user->getEmail(),
            ])
        ;

        $mailer->send($email);

        $this->setTokenObjectInSession($resetToken);

        return $this->redirectToRoute('app_check_email');
    }
}