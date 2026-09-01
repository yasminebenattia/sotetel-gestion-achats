<?php

namespace App\Controller\CommandeAchat;

use App\Entity\CommandeAchat;
use App\Entity\HistoriqueStatutCommande;
use App\Entity\LigneCommandeAchat;
use App\Entity\MouvementBudget;
use App\Repository\ArticleRepository;
use App\Repository\BudgetRepository;
use App\Repository\CommandeAchatRepository;
use App\Repository\FournisseurRepository;
use App\Repository\ProjetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commandes')]
#[IsGranted('ROLE_USER')]
class CommandeAchatController extends AbstractController
{
    #[Route('', name: 'app_commande_index', methods: ['GET'])]
    public function index(CommandeAchatRepository $commandeAchatRepository): Response
    {
        return $this->render('commande_achat/index.html.twig', [
            'commandes' => $commandeAchatRepository->findAllOrderedByDate(),
        ]);
    }

    #[Route('/new', name: 'app_commande_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        FournisseurRepository $fournisseurRepository,
        ProjetRepository $projetRepository,
        CommandeAchatRepository $commandeAchatRepository
    ): Response {
        if ($request->isMethod('POST')) {
            $fournisseurId = $request->request->get('fournisseur');
            $projetId = $request->request->get('projet');

            $fournisseur = $fournisseurId ? $entityManager->getRepository(\App\Entity\Fournisseur::class)->find($fournisseurId) : null;
            $projet = $projetId ? $entityManager->getRepository(\App\Entity\Projet::class)->find($projetId) : null;

            if (!$fournisseur || !$projet) {
                $this->addFlash('error', 'Merci de choisir un fournisseur et un projet.');
                return $this->redirectToRoute('app_commande_new');
            }

            $commande = new CommandeAchat();
            $commande->setReference($commandeAchatRepository->generateNextReference());
            $commande->setFournisseur($fournisseur);
            $commande->setProjet($projet);
            $commande->setCreateur($this->getUser());
            $commande->setStatut('brouillon');

            $entityManager->persist($commande);

            $this->logHistorique($entityManager, $commande, null, 'brouillon', 'Commande créée.');

            $entityManager->flush();

            $this->addFlash('success', 'Commande "' . $commande->getReference() . '" créée en brouillon. Ajoutez maintenant vos articles.');

            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        return $this->render('commande_achat/new.html.twig', [
            'fournisseurs' => $fournisseurRepository->findAllOrderedByName(),
            'projets' => $projetRepository->findAllOrderedByName(),
        ]);
    }

    #[Route('/{id}', name: 'app_commande_show', methods: ['GET'])]
    public function show(CommandeAchat $commande, ArticleRepository $articleRepository): Response
    {
        return $this->render('commande_achat/show.html.twig', [
            'commande' => $commande,
            'articles' => $articleRepository->findAllOrderedByDesignation(),
        ]);
    }

    #[Route('/{id}/lignes/add', name: 'app_commande_ligne_add', methods: ['POST'])]
    public function addLigne(Request $request, CommandeAchat $commande, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessCreateurOuAdmin($commande);

        if (!$commande->isModifiable()) {
            $this->addFlash('error', 'Cette commande n\'est plus modifiable (elle n\'est plus en brouillon).');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        $articleId = $request->request->get('article');
        $quantite = (int) $request->request->get('quantite', 1);

        $article = $entityManager->getRepository(\App\Entity\Article::class)->find($articleId);

        if (!$article || $quantite < 1) {
            $this->addFlash('error', 'Article ou quantité invalide.');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        $ligne = new LigneCommandeAchat();
        $ligne->setArticle($article);
        $ligne->setQuantite($quantite);
        $ligne->setPrixUnitaire($article->getPrixAchat());

        $commande->addLigne($ligne);
        $entityManager->flush();

        $this->addFlash('success', 'Article ajouté à la commande.');

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/lignes/{ligneId}/delete', name: 'app_commande_ligne_delete', methods: ['POST'])]
    public function deleteLigne(
        Request $request,
        CommandeAchat $commande,
        int $ligneId,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessCreateurOuAdmin($commande);

        if (!$commande->isModifiable()) {
            $this->addFlash('error', 'Cette commande n\'est plus modifiable.');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        $ligne = $entityManager->getRepository(LigneCommandeAchat::class)->find($ligneId);

        if ($ligne && $ligne->getCommande() === $commande) {
            $commande->removeLigne($ligne);
            $entityManager->remove($ligne);
            $entityManager->flush();
            $this->addFlash('success', 'Ligne supprimée.');
        }

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/soumettre', name: 'app_commande_soumettre', methods: ['POST'])]
    public function soumettre(CommandeAchat $commande, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessCreateurOuAdmin($commande);

        if ($commande->getStatut() !== 'brouillon') {
            $this->addFlash('error', 'Seule une commande en brouillon peut être soumise.');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        if ($commande->getLignes()->isEmpty()) {
            $this->addFlash('error', 'Impossible de soumettre une commande sans article.');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        $ancien = $commande->getStatut();
        $commande->setStatut('soumise');
        $this->logHistorique($entityManager, $commande, $ancien, 'soumise', 'Commande soumise pour validation.');
        $entityManager->flush();

        $this->addFlash('success', 'Commande soumise pour validation.');

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/valider', name: 'app_commande_valider', methods: ['POST'])]
    #[IsGranted('ROLE_SUPERIEUR')]
    public function valider(CommandeAchat $commande, EntityManagerInterface $entityManager, BudgetRepository $budgetRepository): Response
    {
        if ($commande->getStatut() !== 'soumise') {
            $this->addFlash('error', 'Seule une commande soumise peut être validée.');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        $ancien = $commande->getStatut();
        $commande->setStatut('validee');
        $commande->setValidateur($this->getUser());
        $commande->setDateValidation(new \DateTimeImmutable());
        $this->logHistorique($entityManager, $commande, $ancien, 'validee', 'Commande validée.');

        // ---- Intégration Budget : enregistre automatiquement une sortie budgétaire ----
        $budget = $budgetRepository->findByProjet($commande->getProjet());
        if ($budget) {
            $mouvement = new MouvementBudget();
            $mouvement->setType('sortie');
            $mouvement->setMontant((string) $commande->getMontantTotal());
            $mouvement->setMotif('Commande d\'achat ' . $commande->getReference() . ' validée');
            $mouvement->setCommande($commande);
            $budget->addMouvement($mouvement);

            if ($budget->isDepasse()) {
                $this->addFlash('error', 'Attention : cette validation fait dépasser le budget alloué du projet "' . $commande->getProjet()->getNom() . '" !');
            } elseif ($budget->isProcheDuSeuil()) {
                $this->addFlash('success', 'Commande validée. Le budget du projet approche de son seuil (≥ 80% consommé).');
            }
        }

        $entityManager->flush();

        $this->addFlash('success', 'Commande validée avec succès.');

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/refuser', name: 'app_commande_refuser', methods: ['POST'])]
    #[IsGranted('ROLE_SUPERIEUR')]
    public function refuser(Request $request, CommandeAchat $commande, EntityManagerInterface $entityManager): Response
    {
        if ($commande->getStatut() !== 'soumise') {
            $this->addFlash('error', 'Seule une commande soumise peut être refusée.');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        $motif = trim((string) $request->request->get('motif'));

        $ancien = $commande->getStatut();
        $commande->setStatut('refusee');
        $commande->setValidateur($this->getUser());
        $commande->setDateValidation(new \DateTimeImmutable());
        $commande->setCommentaireRefus($motif ?: null);
        $this->logHistorique($entityManager, $commande, $ancien, 'refusee', $motif ?: 'Commande refusée.');
        $entityManager->flush();

        $this->addFlash('success', 'Commande refusée.');

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/livrer', name: 'app_commande_livrer', methods: ['POST'])]
    #[IsGranted('ROLE_SUPERIEUR')]
    public function livrer(CommandeAchat $commande, EntityManagerInterface $entityManager): Response
    {
        if ($commande->getStatut() !== 'validee') {
            $this->addFlash('error', 'Seule une commande validée peut être marquée comme livrée.');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        foreach ($commande->getLignes() as $ligne) {
            $article = $ligne->getArticle();
            $article->setQuantiteStock($article->getQuantiteStock() + $ligne->getQuantite());
            $ligne->setQuantiteRecue($ligne->getQuantite());
        }

        $ancien = $commande->getStatut();
        $commande->setStatut('livree');
        $this->logHistorique($entityManager, $commande, $ancien, 'livree', 'Marchandise réceptionnée, stock mis à jour.');
        $entityManager->flush();

        $this->addFlash('success', 'Commande marquée comme livrée. Le stock a été mis à jour.');

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    private function logHistorique(
        EntityManagerInterface $entityManager,
        CommandeAchat $commande,
        ?string $ancienStatut,
        string $nouveauStatut,
        ?string $commentaire = null
    ): void {
        $historique = new HistoriqueStatutCommande();
        $historique->setCommande($commande);
        $historique->setAncienStatut($ancienStatut);
        $historique->setNouveauStatut($nouveauStatut);
        $historique->setUtilisateur($this->getUser());
        $historique->setCommentaire($commentaire);

        $entityManager->persist($historique);
    }

    private function denyAccessUnlessCreateurOuAdmin(CommandeAchat $commande): void
    {
        if ($commande->getCreateur() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous ne pouvez modifier que vos propres commandes.');
        }
    }
}