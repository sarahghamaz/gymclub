<?php

namespace App\Repository;

use App\Entity\Membre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class MembreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Membre::class);
    }

    public function rechercher(
        ?string $nom,
        ?int $typeId,
        ?string $statut,
        ?\DateTimeInterface $du,
        ?\DateTimeInterface $au
    ): array {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.typeAbonnement', 't')
            ->addSelect('t')
            ->orderBy('m.dateInscription', 'DESC')
            ->addOrderBy('m.id', 'DESC');

        if ($nom !== null && $nom !== '') {
            $qb->andWhere('m.nom LIKE :nom')
                ->setParameter('nom', '%' . $nom . '%');
        }

        if ($typeId !== null) {
            $qb->andWhere('t.id = :typeId')
                ->setParameter('typeId', $typeId);
        }

        if ($du !== null) {
            $qb->andWhere('m.dateInscription >= :du')
                ->setParameter('du', $du);
        }

        if ($au !== null) {
            $qb->andWhere('m.dateInscription <= :au')
                ->setParameter('au', $au);
        }

        $membres = $qb->getQuery()->getResult();

        if ($statut === 'actif') {
            $membres = array_filter($membres, fn (Membre $m) => $m->isActif());
        } elseif ($statut === 'expire') {
            $membres = array_filter($membres, fn (Membre $m) => !$m->isActif());
        }

        return array_values($membres);
    }
}