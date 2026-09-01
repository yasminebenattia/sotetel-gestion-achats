<?php

namespace App\Controller\Budget;

use App\Entity\Budget;
use App\Entity\MouvementBudget;
use App\Entity\Projet;
use App\Repository\BudgetRepository;
use App\Repository\ProjetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/budgets')]
#[IsGranted('ROLE_USER')]
class BudgetController extends AbstractController
{
    #[Route('', name: 'app_budget_index', methods: ['GET'])]
    public function index(BudgetRepository $budgetRepository): Response
    {
        return $this->render('budget/index.html.twig', [
            'budgets' => $budgetRepository->findAllOrderedByDate(),
        ]);
    }

    #[Route('/new', name: 'app_budget_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SUPERIEUR')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ProjetRepository $projetRepository,
        BudgetRepository $budgetRepository
    ): Response {
        // Projets sans budget existant
        $projetsAvecBudget = array_map(fn (Budget $b) => $b->getProjet()->getId(), $budgetRepository->findAllOrderedByDate());
        $projetsDisponibles = array_filter(
            $projetRepository->findAllOrderedByName(),
            fn (Projet $p) => !in_array($p->getId(), $projetsAvecBudget, true)
        );

        if ($request->isMethod('POST')) {
            $projetId = $request->request->get('projet');
            $montant = (string) $request->request->get('montantAlloue', '0');
            $periode = trim((string) $request->request->get('periode'));

            $projet = $projetId ? $entityManager->getRepository(Projet::class)->find($projetId) : null;

            if (!$projet || (float) $montant <= 0) {
                $this->addFlash('error', 'Merci de choisir un projet et un montant valide.');
                return $this->redirectToRoute('app_budget_new');
            }

            if ($budgetRepository->findByProjet($projet)) {
                $this->addFlash('error', 'Ce projet possède déjà un budget.');
                return $this->redirectToRoute('app_budget_new');
            }

            $budget = new Budget();
            $budget->setProjet($projet);
            $budget->setMontantAlloue($montant);
            $budget->setPeriode($periode ?: null);

            $entityManager->persist($budget);
            $entityManager->flush();

            $this->addFlash('success', 'Budget créé pour le projet "' . $projet->getNom() . '".');

            return $this->redirectToRoute('app_budget_show', ['id' => $budget->getId()]);
        }

        return $this->render('budget/new.html.twig', [
            'projets' => $projetsDisponibles,
        ]);
    }

    #[Route('/{id}', name: 'app_budget_show', methods: ['GET'])]
    public function show(Budget $budget): Response
    {
        return $this->render('budget/show.html.twig', [
            'budget' => $budget,
        ]);
    }

    #[Route('/{id}/ajuster', name: 'app_budget_ajuster', methods: ['POST'])]
    #[IsGranted('ROLE_SUPERIEUR')]
    public function ajuster(Request $request, Budget $budget, EntityManagerInterface $entityManager): Response
    {
        $montant = (string) $request->request->get('montant', '0');
        $type = $request->request->get('type') === 'entree' ? 'entree' : 'sortie';
        $motif = trim((string) $request->request->get('motif'));

        if ((float) $montant <= 0) {
            $this->addFlash('error', 'Le montant doit être supérieur à 0.');
            return $this->redirectToRoute('app_budget_show', ['id' => $budget->getId()]);
        }

        $mouvement = new MouvementBudget();
        $mouvement->setType($type);
        $mouvement->setMontant($montant);
        $mouvement->setMotif($motif ?: ($type === 'entree' ? 'Ajustement manuel (entrée)' : 'Ajustement manuel (sortie)'));

        $budget->addMouvement($mouvement);
        $entityManager->flush();

        $this->addFlash('success', 'Mouvement budgétaire ajouté.');

        return $this->redirectToRoute('app_budget_show', ['id' => $budget->getId()]);
    }
}