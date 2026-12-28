<?php

namespace App\Controller;

use App\Entity\Membre;
use App\Form\MembreType;
use App\Repository\MembreRepository;
use App\Repository\TypeAbonnementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/membre')]
class MembreController extends AbstractController
{
    #[Route('', name: 'app_membre_index', methods: ['GET'])]
    public function index(
        Request $request,
        MembreRepository $repository,
        TypeAbonnementRepository $typeRepository
    ): Response {
        $nom = trim((string) $request->query->get('nom', ''));
        $typeId = $request->query->get('type') !== null && $request->query->get('type') !== ''
            ? (int) $request->query->get('type')
            : null;
        $statut = (string) $request->query->get('statut', '');
        $du = $this->lireDate((string) $request->query->get('du', ''));
        $au = $this->lireDate((string) $request->query->get('au', ''));

        $membres = $repository->rechercher($nom, $typeId, $statut, $du, $au);

        return $this->render('membre/index.html.twig', [
            'membres' => $membres,
            'types' => $typeRepository->findBy([], ['libelle' => 'ASC']),
            'filtres' => [
                'nom' => $nom,
                'type' => $typeId,
                'statut' => $statut,
                'du' => (string) $request->query->get('du', ''),
                'au' => (string) $request->query->get('au', ''),
            ],
        ]);
    }

    #[Route('/nouveau', name: 'app_membre_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $membre = new Membre();
        $form = $this->createForm(MembreType::class, $membre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($membre);
            $em->flush();
            $this->addFlash('success', 'Le membre a été inscrit.');

            return $this->redirectToRoute('app_membre_index');
        }

        return $this->render('membre/form.html.twig', [
            'form' => $form,
            'titre' => 'Nouveau membre',
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_membre_edit', methods: ['GET', 'POST'])]
    public function edit(Membre $membre, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(MembreType::class, $membre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Le membre a été modifié.');

            return $this->redirectToRoute('app_membre_index');
        }

        return $this->render('membre/form.html.twig', [
            'form' => $form,
            'titre' => 'Modifier le membre',
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_membre_delete', methods: ['POST'])]
    public function delete(Membre $membre, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $membre->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_membre_index');
        }

        $em->remove($membre);
        $em->flush();
        $this->addFlash('success', 'Le membre a été supprimé.');

        return $this->redirectToRoute('app_membre_index');
    }

    private function lireDate(string $valeur): ?\DateTime
    {
        if ($valeur === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $valeur);

        return $date !== false ? $date->setTime(0, 0) : null;
    }
}