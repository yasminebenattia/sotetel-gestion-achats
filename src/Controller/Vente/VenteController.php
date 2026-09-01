<?php

namespace App\Controller\Vente;

use App\Entity\Article;
use App\Entity\LigneVente;
use App\Entity\Vente;
use App\Repository\ArticleRepository;
use App\Repository\VenteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/ventes')]
#[IsGranted('ROLE_USER')]
class VenteController extends AbstractController
{
    #[Route('', name: 'app_vente_index', methods: ['GET'])]
    public function index(VenteRepository $venteRepository): Response
    {
        // Un User ne voit que ses propres ventes ; Supérieur/Admin voient tout
        $ventes = $this->isGranted('ROLE_SUPERIEUR')
            ? $venteRepository->findAllOrderedByDate()
            : $venteRepository->findByVendeur($this->getUser());

        return $this->render('vente/index.html.twig', [
            'ventes' => $ventes,
        ]);
    }

    #[Route('/new', name: 'app_vente_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, VenteRepository $venteRepository): Response
    {
        if ($request->isMethod('POST')) {
            $client = trim((string) $request->request->get('client'));

            if ($client === '') {
                $this->addFlash('error', 'Le nom du client est obligatoire.');
                return $this->redirectToRoute('app_vente_new');
            }

            $vente = new Vente();
            $vente->setReference($venteRepository->generateNextReference());
            $vente->setClient($client);
            $vente->setVendeur($this->getUser());
            $vente->setStatut('brouillon');

            $entityManager->persist($vente);
            $entityManager->flush();

            $this->addFlash('success', 'Vente "' . $vente->getReference() . '" créée en brouillon. Ajoutez maintenant les articles vendus.');

            return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
        }

        return $this->render('vente/new.html.twig');
    }

    #[Route('/{id}', name: 'app_vente_show', methods: ['GET'])]
    public function show(Vente $vente, ArticleRepository $articleRepository): Response
    {
        $this->denyAccessUnlessVendeurOuSuperieur($vente);

        return $this->render('vente/show.html.twig', [
            'vente' => $vente,
            'articles' => $articleRepository->findAllOrderedByDesignation(),
        ]);
    }

    #[Route('/{id}/lignes/add', name: 'app_vente_ligne_add', methods: ['POST'])]
    public function addLigne(Request $request, Vente $vente, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessCreateurOuAdmin($vente);

        if (!$vente->isModifiable()) {
            $this->addFlash('error', 'Cette vente n\'est plus modifiable.');
            return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
        }

        $articleId = $request->request->get('article');
        $quantite = (int) $request->request->get('quantite', 1);

        $article = $entityManager->getRepository(Article::class)->find($articleId);

        if (!$article || $quantite < 1) {
            $this->addFlash('error', 'Article ou quantité invalide.');
            return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
        }

        // Vérifie que le stock disponible est suffisant (en tenant compte des lignes déjà ajoutées dans cette vente)
        $dejaReserve = 0;
        foreach ($vente->getLignes() as $ligneExistante) {
            if ($ligneExistante->getArticle() === $article) {
                $dejaReserve += $ligneExistante->getQuantite();
            }
        }

        if ($quantite + $dejaReserve > $article->getQuantiteStock()) {
            $this->addFlash('error', 'Stock insuffisant pour "' . $article->getDesignation() . '" (disponible : ' . $article->getQuantiteStock() . ').');
            return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
        }

        $ligne = new LigneVente();
        $ligne->setArticle($article);
        $ligne->setQuantite($quantite);
        $ligne->setPrixUnitaire($article->getPrixVente());
        $ligne->setPrixAchatUnitaire($article->getPrixAchat());

        $vente->addLigne($ligne);
        $entityManager->flush();

        $this->addFlash('success', 'Article ajouté à la vente.');

        return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
    }

    #[Route('/{id}/lignes/{ligneId}/delete', name: 'app_vente_ligne_delete', methods: ['POST'])]
    public function deleteLigne(Vente $vente, int $ligneId, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessCreateurOuAdmin($vente);

        if (!$vente->isModifiable()) {
            $this->addFlash('error', 'Cette vente n\'est plus modifiable.');
            return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
        }

        $ligne = $entityManager->getRepository(LigneVente::class)->find($ligneId);

        if ($ligne && $ligne->getVente() === $vente) {
            $vente->removeLigne($ligne);
            $entityManager->remove($ligne);
            $entityManager->flush();
            $this->addFlash('success', 'Ligne supprimée.');
        }

        return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
    }

    #[Route('/{id}/finaliser', name: 'app_vente_finaliser', methods: ['POST'])]
    public function finaliser(Vente $vente, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessCreateurOuAdmin($vente);

        if (!$vente->isModifiable()) {
            $this->addFlash('error', 'Cette vente est déjà finalisée.');
            return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
        }

        if ($vente->getLignes()->isEmpty()) {
            $this->addFlash('error', 'Impossible de finaliser une vente sans article.');
            return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
        }

        // Double vérification du stock au moment de la finalisation (sécurité)
        foreach ($vente->getLignes() as $ligne) {
            if ($ligne->getQuantite() > $ligne->getArticle()->getQuantiteStock()) {
                $this->addFlash('error', 'Stock insuffisant pour "' . $ligne->getArticle()->getDesignation() . '". Vente non finalisée.');
                return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
            }
        }

        foreach ($vente->getLignes() as $ligne) {
            $article = $ligne->getArticle();
            $article->setQuantiteStock($article->getQuantiteStock() - $ligne->getQuantite());
        }

        $vente->setStatut('finalisee');
        $vente->setDateFinalisation(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash('success', 'Vente finalisée avec succès. Le stock a été mis à jour.');

        return $this->redirectToRoute('app_vente_show', ['id' => $vente->getId()]);
    }

    private function denyAccessUnlessVendeurOuSuperieur(Vente $vente): void
    {
        if ($vente->getVendeur() !== $this->getUser() && !$this->isGranted('ROLE_SUPERIEUR')) {
            throw $this->createAccessDeniedException('Vous ne pouvez consulter que vos propres ventes.');
        }
    }

    private function denyAccessUnlessCreateurOuAdmin(Vente $vente): void
    {
        if ($vente->getVendeur() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous ne pouvez modifier que vos propres ventes.');
        }
    }
}