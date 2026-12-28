<?php

namespace App\Controller;

use App\Entity\Membre;
use App\Repository\MembreRepository;
use App\Repository\PaiementRepository;
use App\Repository\TypeAbonnementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard')]
    public function index(
        MembreRepository $membreRepository,
        PaiementRepository $paiementRepository,
        TypeAbonnementRepository $typeRepository
    ): Response {
        $membres = $membreRepository->findAll();
        $actifs = array_values(array_filter($membres, fn (Membre $m) => $m->isActif()));
        $expires = array_values(array_filter($membres, fn (Membre $m) => !$m->isActif()));

        $aRenouveler = array_values(array_filter($actifs, fn (Membre $m) => $m->getJoursRestants() <= 30));
        usort($aRenouveler, fn (Membre $a, Membre $b) => $a->getJoursRestants() <=> $b->getJoursRestants());

        $paiements = $paiementRepository->findAll();
        $totalEncaisse = 0;
        $encaisseMois = 0;
        $debutMois = new \DateTime('first day of this month 00:00:00');

        foreach ($paiements as $paiement) {
            $totalEncaisse += $paiement->getMontant();
            if ($paiement->getDatePaiement() >= $debutMois) {
                $encaisseMois += $paiement->getMontant();
            }
        }

        $parType = [];
        foreach ($typeRepository->findBy([], ['libelle' => 'ASC']) as $type) {
            $nombre = 0;
            $nombreActifs = 0;
            foreach ($type->getMembres() as $membre) {
                $nombre++;
                if ($membre->isActif()) {
                    $nombreActifs++;
                }
            }
            $parType[] = [
                'libelle' => $type->getLibelle(),
                'nombre' => $nombre,
                'actifs' => $nombreActifs,
            ];
        }

        $derniersPaiements = $paiementRepository->findBy([], ['datePaiement' => 'DESC', 'id' => 'DESC'], 5);

        return $this->render('dashboard/index.html.twig', [
            'totalMembres' => count($membres),
            'nombreActifs' => count($actifs),
            'nombreExpires' => count($expires),
            'totalEncaisse' => $totalEncaisse,
            'encaisseMois' => $encaisseMois,
            'parType' => $parType,
            'aRenouveler' => $aRenouveler,
            'derniersPaiements' => $derniersPaiements,
        ]);
    }
}