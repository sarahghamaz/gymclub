<?php

namespace App\Controller;

use App\Entity\Paiement;
use App\Form\PaiementType;
use App\Repository\MembreRepository;
use App\Repository\PaiementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/paiement')]
class PaiementController extends AbstractController
{
    #[Route('', name: 'app_paiement_index', methods: ['GET'])]
    public function index(PaiementRepository $paiementRepository, MembreRepository $membreRepository): Response
    {
        return $this->render('paiement/index.html.twig', [
            'paiements' => $paiementRepository->findBy([], ['datePaiement' => 'DESC', 'id' => 'DESC']),
            'membres' => $membreRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'app_paiement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, MembreRepository $membreRepository): Response
    {
        $paiement = new Paiement();

        $membreId = $request->query->get('membre');
        if ($membreId !== null && $membreId !== '') {
            $membre = $membreRepository->find((int) $membreId);
            if ($membre !== null) {
                $paiement->setMembre($membre);
            }
        }

        $form = $this->createForm(PaiementType::class, $paiement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($paiement);
            $em->flush();
            $this->addFlash('success', 'Le paiement a été enregistré.');

            return $this->redirectToRoute('app_paiement_index');
        }

        return $this->render('paiement/form.html.twig', [
            'form' => $form,
            'titre' => 'Nouveau paiement',
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_paiement_edit', methods: ['GET', 'POST'])]
    public function edit(Paiement $paiement, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PaiementType::class, $paiement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Le paiement a été modifié.');

            return $this->redirectToRoute('app_paiement_index');
        }

        return $this->render('paiement/form.html.twig', [
            'form' => $form,
            'titre' => 'Modifier le paiement',
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_paiement_delete', methods: ['POST'])]
    public function delete(Paiement $paiement, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $paiement->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_paiement_index');
        }

        $em->remove($paiement);
        $em->flush();
        $this->addFlash('success', 'Le paiement a été supprimé.');

        return $this->redirectToRoute('app_paiement_index');
    }
}