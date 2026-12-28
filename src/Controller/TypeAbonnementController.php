<?php

namespace App\Controller;

use App\Entity\TypeAbonnement;
use App\Form\TypeAbonnementType;
use App\Repository\TypeAbonnementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/type/abonnement')]
class TypeAbonnementController extends AbstractController
{
    #[Route('', name: 'app_type_abonnement_index', methods: ['GET'])]
    public function index(TypeAbonnementRepository $repository): Response
    {
        return $this->render('type_abonnement/index.html.twig', [
            'types' => $repository->findBy([], ['libelle' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'app_type_abonnement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $type = new TypeAbonnement();
        $form = $this->createForm(TypeAbonnementType::class, $type);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($type);
            $em->flush();
            $this->addFlash('success', "Le type d'abonnement a été ajouté.");

            return $this->redirectToRoute('app_type_abonnement_index');
        }

        return $this->render('type_abonnement/form.html.twig', [
            'form' => $form,
            'titre' => "Nouveau type d'abonnement",
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_type_abonnement_edit', methods: ['GET', 'POST'])]
    public function edit(TypeAbonnement $type, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(TypeAbonnementType::class, $type);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', "Le type d'abonnement a été modifié.");

            return $this->redirectToRoute('app_type_abonnement_index');
        }

        return $this->render('type_abonnement/form.html.twig', [
            'form' => $form,
            'titre' => "Modifier le type d'abonnement",
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_type_abonnement_delete', methods: ['POST'])]
    public function delete(TypeAbonnement $type, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $type->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_type_abonnement_index');
        }

        if (count($type->getMembres()) > 0) {
            $this->addFlash('danger', "Impossible de supprimer ce type : des membres l'utilisent.");

            return $this->redirectToRoute('app_type_abonnement_index');
        }

        $em->remove($type);
        $em->flush();
        $this->addFlash('success', "Le type d'abonnement a été supprimé.");

        return $this->redirectToRoute('app_type_abonnement_index');
    }
}