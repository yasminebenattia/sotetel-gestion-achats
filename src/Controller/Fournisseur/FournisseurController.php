<?php

namespace App\Controller\Fournisseur;

use App\Entity\Fournisseur;
use App\Form\FournisseurType;
use App\Repository\FournisseurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/fournisseurs')]
#[IsGranted('ROLE_USER')]
class FournisseurController extends AbstractController
{
    #[Route('', name: 'app_fournisseur_index', methods: ['GET'])]
    public function index(FournisseurRepository $fournisseurRepository): Response
    {
        return $this->render('fournisseur/index.html.twig', [
            'fournisseurs' => $fournisseurRepository->findAllOrderedByName(),
        ]);
    }

    #[Route('/export/pdf', name: 'app_fournisseur_export_pdf', methods: ['GET'])]
    public function exportPdf(FournisseurRepository $fournisseurRepository): Response
    {
        $html = $this->renderView('fournisseur/pdf.html.twig', [
            'fournisseurs' => $fournisseurRepository->findAllOrderedByName(),
            'date' => new \DateTimeImmutable(),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="fournisseurs-sotetel-' . (new \DateTimeImmutable())->format('Y-m-d') . '.pdf"',
            ]
        );
    }

    #[Route('/new', name: 'app_fournisseur_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $fournisseur = new Fournisseur();
        $form = $this->createForm(FournisseurType::class, $fournisseur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleLogoUpload($form, $fournisseur, $slugger);

            $entityManager->persist($fournisseur);
            $entityManager->flush();

            $this->addFlash('success', 'Le fournisseur "' . $fournisseur->getNom() . '" a été créé avec succès.');

            return $this->redirectToRoute('app_fournisseur_index');
        }

        return $this->render('fournisseur/new.html.twig', [
            'fournisseur' => $fournisseur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_fournisseur_show', methods: ['GET'])]
    public function show(Fournisseur $fournisseur): Response
    {
        return $this->render('fournisseur/show.html.twig', [
            'fournisseur' => $fournisseur,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_fournisseur_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, Fournisseur $fournisseur, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(FournisseurType::class, $fournisseur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleLogoUpload($form, $fournisseur, $slugger);

            $entityManager->flush();

            $this->addFlash('success', 'Le fournisseur "' . $fournisseur->getNom() . '" a été mis à jour.');

            return $this->redirectToRoute('app_fournisseur_index');
        }

        return $this->render('fournisseur/edit.html.twig', [
            'fournisseur' => $fournisseur,
            'form' => $form,
        ]);
    }

    private function handleLogoUpload($form, Fournisseur $fournisseur, SluggerInterface $slugger): void
    {
        /** @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $logoFile */
        $logoFile = $form->get('logoFile')->getData();

        if (!$logoFile) {
            return;
        }

        $originalFilename = pathinfo($logoFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = 'FOURN-' . $safeFilename . '-' . uniqid() . '.' . $logoFile->guessExtension();

        try {
            $logoFile->move(
                $this->getParameter('kernel.project_dir') . '/public/uploads/fournisseurs',
                $newFilename
            );
            $fournisseur->setLogo($newFilename);
        } catch (FileException $e) {
            $this->addFlash('error', 'Une erreur est survenue lors de l\'envoi du logo.');
        }
    }

    #[Route('/{id}/delete', name: 'app_fournisseur_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Fournisseur $fournisseur, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $fournisseur->getId(), $request->request->get('_token'))) {
            $entityManager->remove($fournisseur);
            $entityManager->flush();

            $this->addFlash('success', 'Le fournisseur a été supprimé.');
        }

        return $this->redirectToRoute('app_fournisseur_index');
    }
}