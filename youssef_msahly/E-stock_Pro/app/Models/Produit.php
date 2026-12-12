<?php

class Produit
{
    private ?int $id;
    private string $libelle;
    private float $prix;
    private int $quantite;
    private int $seuilAlerte;
    private ?array $categorie;

    public function __construct(
        ?int $id = null,
        string $libelle = '',
        float $prix = 0.0,
        int $quantite = 0,
        int $seuilAlerte = 5,
        ?array $categorie = null
    ) {
        $this->id = $id;
        $this->setLibelle($libelle);
        $this->setPrix($prix);
        $this->setQuantite($quantite);
        $this->setSeuilAlerte($seuilAlerte);
        $this->setCategorie($categorie);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): void
    {
        $libelle = trim($libelle);
        if ($libelle === '') {
            throw new InvalidArgumentException("Le libelle du produit est obligatoire.");
        }
        $this->libelle = $libelle;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): void
    {
        if ($prix < 0) {
            throw new InvalidArgumentException("Le prix doit etre positif ou nul.");
        }
        $this->prix = $prix;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): void
    {
        if ($quantite < 0) {
            throw new InvalidArgumentException("La quantite doit etre positive ou nulle.");
        }
        $this->quantite = $quantite;
    }

    public function getSeuilAlerte(): int
    {
        return $this->seuilAlerte;
    }

    public function setSeuilAlerte(int $seuilAlerte): void
    {
        if ($seuilAlerte < 0) {
            throw new InvalidArgumentException("Le seuil d'alerte doit etre positif ou nul.");
        }
        $this->seuilAlerte = $seuilAlerte;
    }

    public function getCategorie(): ?array
    {
        return $this->categorie;
    }

    public function setCategorie(?array $categorie): void
    {
        $this->categorie = $categorie;
    }

    public function estEnAlerte(): bool
    {
        return $this->quantite <= $this->seuilAlerte;
    }

    public function __toString(): string
    {
        return sprintf(
            "%s (%.2f DH | Stock: %d)",
            $this->libelle,
            $this->prix,
            $this->quantite
        );
    }
}
