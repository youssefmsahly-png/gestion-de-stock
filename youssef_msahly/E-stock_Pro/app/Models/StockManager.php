<?php

class StockManager
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? ConnexionBDD::getInstance();
    }

    public function trouverUtilisateurParEmail(string $email): ?Utilisateur
    {
        $sql = "SELECT id, nom, prenom, email, mot_de_passe, role FROM utilisateurs WHERE email = :email LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $user = new Utilisateur(
            $row['nom'],
            $row['prenom'],
            $row['email'],
            $row['mot_de_passe'],
            $row['role']
        );

        return $user;
    }

    public function getCategories(): array
    {
        $sql = "SELECT id, libelle FROM categories ORDER BY libelle ASC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    public function getAllProduits(?int $categorieId = null, ?string $recherche = null): array
    {
        $sql = "SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte, p.categorie_id, c.libelle AS categorie_libelle
                FROM produits p
                LEFT JOIN categories c ON p.categorie_id = c.id
                WHERE 1=1";
        $params = [];

        if ($categorieId !== null && $categorieId > 0) {
            $sql .= " AND p.categorie_id = :categorie_id";
            $params[':categorie_id'] = $categorieId;
        }

        if ($recherche !== null && trim($recherche) !== '') {
            $sql .= " AND p.libelle LIKE :recherche";
            $params[':recherche'] = '%' . trim($recherche) . '%';
        }

        $sql .= " ORDER BY p.id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $produits = [];
        foreach ($rows as $row) {
            $categorie = null;
            if ($row['categorie_id'] !== null) {
                $categorie = [
                    'id' => (int)$row['categorie_id'],
                    'libelle' => $row['categorie_libelle'] ?? 'Non classee'
                ];
            }

            $produits[] = new Produit(
                (int)$row['id'],
                $row['libelle'],
                (float)$row['prix'],
                (int)$row['quantite'],
                (int)$row['seuil_alerte'],
                $categorie
            );
        }

        return $produits;
    }

    public function getProduitById(int $id): ?Produit
    {
        $sql = "SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte, p.categorie_id, c.libelle AS categorie_libelle
                FROM produits p
                LEFT JOIN categories c ON p.categorie_id = c.id
                WHERE p.id = :id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $categorie = null;
        if ($row['categorie_id'] !== null) {
            $categorie = [
                'id' => (int)$row['categorie_id'],
                'libelle' => $row['categorie_libelle'] ?? 'Non classee'
            ];
        }

        return new Produit(
            (int)$row['id'],
            $row['libelle'],
            (float)$row['prix'],
            (int)$row['quantite'],
            (int)$row['seuil_alerte'],
            $categorie
        );
    }

    public function getStatistiques(): array
    {
        $sql = "SELECT
                    COALESCE(SUM(prix * quantite), 0) AS valeur_totale,
                    COUNT(*) AS nb_references,
                    COALESCE(SUM(CASE WHEN quantite <= seuil_alerte THEN 1 ELSE 0 END), 0) AS nb_alertes
                FROM produits";
        $stmt = $this->pdo->query($sql);
        $stats = $stmt->fetch();

        return [
            'valeur_totale' => (float)($stats['valeur_totale'] ?? 0),
            'nb_references' => (int)($stats['nb_references'] ?? 0),
            'nb_alertes' => (int)($stats['nb_alertes'] ?? 0),
        ];
    }

    public function ajouterProduit(Produit $p): bool
    {
        $sql = "INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id)
                VALUES (:libelle, :prix, :quantite, :seuil_alerte, :categorie_id)";
        $stmt = $this->pdo->prepare($sql);
        $catId = $p->getCategorie()['id'] ?? null;

        $stmt->bindValue(':libelle', $p->getLibelle(), PDO::PARAM_STR);
        $stmt->bindValue(':prix', $p->getPrix());
        $stmt->bindValue(':quantite', $p->getQuantite(), PDO::PARAM_INT);
        $stmt->bindValue(':seuil_alerte', $p->getSeuilAlerte(), PDO::PARAM_INT);
        if ($catId === null) {
            $stmt->bindValue(':categorie_id', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':categorie_id', (int)$catId, PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    public function modifierProduit(Produit $p): bool
    {
        if ($p->getId() === null) {
            return false;
        }

        $sql = "UPDATE produits
                SET libelle = :libelle,
                    prix = :prix,
                    quantite = :quantite,
                    seuil_alerte = :seuil_alerte,
                    categorie_id = :categorie_id
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $catId = $p->getCategorie()['id'] ?? null;

        $stmt->bindValue(':id', $p->getId(), PDO::PARAM_INT);
        $stmt->bindValue(':libelle', $p->getLibelle(), PDO::PARAM_STR);
        $stmt->bindValue(':prix', $p->getPrix());
        $stmt->bindValue(':quantite', $p->getQuantite(), PDO::PARAM_INT);
        $stmt->bindValue(':seuil_alerte', $p->getSeuilAlerte(), PDO::PARAM_INT);
        if ($catId === null) {
            $stmt->bindValue(':categorie_id', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':categorie_id', (int)$catId, PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    public function modifierQuantite(int $idProduit, int $delta): bool
    {
        $produit = $this->getProduitById($idProduit);
        if ($produit === null) {
            return false;
        }

        $nouvelleQuantite = max(0, $produit->getQuantite() + $delta);
        $sql = "UPDATE produits SET quantite = :quantite WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':quantite', $nouvelleQuantite, PDO::PARAM_INT);
        $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function supprimerProduit(int $idProduit): bool
    {
        $sql = "DELETE FROM produits WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function exporterStockCSV(string $filename): void
    {
        $sql = "SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte, c.libelle AS categorie
                FROM produits p
                LEFT JOIN categories c ON p.categorie_id = c.id
                ORDER BY p.id ASC";
        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        fwrite($output, "ï»¿");

        fputcsv($output, ['ID', 'Libelle', 'Prix', 'Quantite', 'Statut', 'Categorie'], ';');

        foreach ($rows as $row) {
            $statut = ((int)$row['quantite'] <= (int)$row['seuil_alerte']) ? 'ALERTE STOCK' : 'EN STOCK';
            fputcsv($output, [
                (int)$row['id'],
                $row['libelle'],
                number_format((float)$row['prix'], 2, '.', ''),
                (int)$row['quantite'],
                $statut,
                $row['categorie'] ?? 'Aucune',
            ], ';');
        }

        fclose($output);
        exit;
    }
}
