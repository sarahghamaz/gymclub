<?php

namespace App\Entity;

use App\Repository\MembreRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MembreRepository::class)]
class Membre
{
    public const DUREES = [
        'Mensuelle' => 'mensuelle',
        'Trimestrielle' => 'trimestrielle',
        'Annuelle' => 'annuelle',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    private ?string $nom = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: "L'email n'est pas valide.")]
    private ?string $email = null;

    #[ORM\ManyToOne(inversedBy: 'membres')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "Le type d'abonnement est obligatoire.")]
    private ?TypeAbonnement $typeAbonnement = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: "La date d'inscription est obligatoire.")]
    private ?\DateTimeInterface $dateInscription = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['mensuelle', 'trimestrielle', 'annuelle'], message: 'Durée invalide.')]
    private ?string $duree = 'mensuelle';

    #[ORM\OneToMany(mappedBy: 'membre', targetEntity: Paiement::class, cascade: ['remove'])]
    private Collection $paiements;

    public function __construct()
    {
        $this->paiements = new ArrayCollection();
        $this->dateInscription = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getTypeAbonnement(): ?TypeAbonnement
    {
        return $this->typeAbonnement;
    }

    public function setTypeAbonnement(?TypeAbonnement $typeAbonnement): static
    {
        $this->typeAbonnement = $typeAbonnement;

        return $this;
    }

    public function getDateInscription(): ?\DateTimeInterface
    {
        return $this->dateInscription;
    }

    public function setDateInscription(\DateTimeInterface $dateInscription): static
    {
        $this->dateInscription = $dateInscription;

        return $this;
    }

    public function getDuree(): ?string
    {
        return $this->duree;
    }

    public function setDuree(string $duree): static
    {
        $this->duree = $duree;

        return $this;
    }

    public function getPaiements(): Collection
    {
        return $this->paiements;
    }

    public function getNombreMois(): int
    {
        return match ($this->duree) {
            'trimestrielle' => 3,
            'annuelle' => 12,
            default => 1,
        };
    }

    public function getDateFin(): ?\DateTimeInterface
    {
        if ($this->dateInscription === null) {
            return null;
        }

        return \DateTime::createFromInterface($this->dateInscription)
            ->modify('+' . $this->getNombreMois() . ' months');
    }

    public function isActif(): bool
    {
        $dateFin = $this->getDateFin();

        return $dateFin !== null && $dateFin >= new \DateTime('today');
    }

    public function getStatut(): string
    {
        return $this->isActif() ? 'actif' : 'expiré';
    }

    public function getJoursRestants(): int
    {
        $dateFin = $this->getDateFin();

        if ($dateFin === null) {
            return 0;
        }

        $diff = (new \DateTime('today'))->diff($dateFin);

        return $diff->invert ? -$diff->days : $diff->days;
    }

    public function getMontantAbonnement(): float
    {
        if ($this->typeAbonnement === null) {
            return 0;
        }

        return $this->typeAbonnement->getPrixMensuel() * $this->getNombreMois();
    }

    public function getTotalPaye(): float
    {
        $total = 0;

        foreach ($this->paiements as $paiement) {
            $total += $paiement->getMontant();
        }

        return $total;
    }

    public function __toString(): string
    {
        return (string) $this->nom;
    }
}