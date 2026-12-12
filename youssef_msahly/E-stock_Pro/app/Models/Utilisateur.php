<?php

class Utilisateur extends Personne
{
    private string $motDePasse;
    private string $role;

    public function __construct(
        string $nom = '',
        string $prenom = '',
        string $email = '',
        string $motDePasse = '',
        string $role = 'GESTIONNAIRE'
    ) {
        parent::__construct($nom, $prenom, $email);
        $this->setRole($role);
        if ($motDePasse !== '') {
            $this->setMotDePasse($motDePasse, true);
        } else {
            $this->motDePasse = '';
        }
    }

    public function getMotDePasse(): string
    {
        return $this->motDePasse;
    }

    public function setMotDePasse(string $motDePasse, bool $alreadyHashed = false): void
    {
        if ($alreadyHashed) {
            $this->motDePasse = $motDePasse;
        } else {
            $this->motDePasse = password_hash($motDePasse, PASSWORD_DEFAULT);
        }
    }

    public function verifierMotDePasse(string $clair): bool
    {
        return password_verify($clair, $this->motDePasse);
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $roleUpper = strtoupper(trim($role));
        if ($roleUpper === 'ADMIN' || $roleUpper === 'GESTIONNAIRE') {
            $this->role = $roleUpper;
        } else {
            throw new InvalidArgumentException("Role invalide.");
        }
    }
}
