<?php

class ProduitController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();

        $recherche = trim($_GET['recherche'] ?? '');
        $categorieId = isset($_GET['categorie_id']) && $_GET['categorie_id'] !== '' ? (int)$_GET['categorie_id'] : null;

        try {
            $manager = new StockManager();
            $stats = $manager->getStatistiques();
            $categories = $manager->getCategories();
            $produits = $manager->getAllProduits($categorieId, $recherche !== '' ? $recherche : null);
        } catch (PDOException $e) {
            $stats = ['valeur_totale' => 0, 'nb_references' => 0, 'nb_alertes' => 0];
            $categories = [];
            $produits = [];
            $_SESSION['flash_error'] = "Erreur lors du chargement des donnees.";
        }

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->render('produits/index', [
            'stats' => $stats,
            'categories' => $categories,
            'produits' => $produits,
            'recherche' => $recherche,
            'categorieId' => $categorieId,
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
            'user' => $_SESSION['user'],
        ]);
    }

    public function ajouter(): void
    {
        $this->requireRole('ADMIN');

        $manager = new StockManager();
        $categories = $manager->getCategories();
        $erreurs = [];
        $old = [
            'libelle' => '',
            'prix' => '',
            'quantite' => '0',
            'seuil_alerte' => '5',
            'categorie_id' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['libelle'] = trim($_POST['libelle'] ?? '');
            $old['prix'] = trim($_POST['prix'] ?? '');
            $old['quantite'] = trim($_POST['quantite'] ?? '');
            $old['seuil_alerte'] = trim($_POST['seuil_alerte'] ?? '');
            $old['categorie_id'] = trim($_POST['categorie_id'] ?? '');

            if ($old['libelle'] === '' || mb_strlen($old['libelle']) > 100) {
                $erreurs[] = "Le libelle est obligatoire (100 caracteres max).";
            }
            if ($old['prix'] === '' || !is_numeric($old['prix']) || (float)$old['prix'] < 0) {
                $erreurs[] = "Le prix doit etre un nombre positif ou nul.";
            }
            if ($old['quantite'] === '' || filter_var($old['quantite'], FILTER_VALIDATE_INT) === false || (int)$old['quantite'] < 0) {
                $erreurs[] = "La quantite doit etre un entier positif ou nul.";
            }
            if ($old['seuil_alerte'] === '' || filter_var($old['seuil_alerte'], FILTER_VALIDATE_INT) === false || (int)$old['seuil_alerte'] < 0) {
                $erreurs[] = "Le seuil d'alerte doit etre un entier positif ou nul.";
            }

            $catArray = null;
            if ($old['categorie_id'] !== '') {
                $catId = (int)$old['categorie_id'];
                foreach ($categories as $cat) {
                    if ((int)$cat['id'] === $catId) {
                        $catArray = ['id' => $catId, 'libelle' => $cat['libelle']];
                        break;
                    }
                }
                if ($catArray === null) {
                    $erreurs[] = "La categorie selectionnee est invalide.";
                }
            }

            if (empty($erreurs)) {
                try {
                    $produit = new Produit(
                        null,
                        $old['libelle'],
                        (float)$old['prix'],
                        (int)$old['quantite'],
                        (int)$old['seuil_alerte'],
                        $catArray
                    );
                    if ($manager->ajouterProduit($produit)) {
                        $_SESSION['flash_success'] = "Produit ajoute avec succes.";
                        $this->redirect('produit/index');
                    }
                } catch (PDOException $e) {
                    if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                        $erreurs[] = "Ce produit existe deja en base (doublon).";
                    } else {
                        $erreurs[] = "Erreur base de donnees lors de l'ajout.";
                    }
                } catch (InvalidArgumentException $e) {
                    $erreurs[] = $e->getMessage();
                }
            }
        }

        $this->render('produits/ajouter', [
            'categories' => $categories,
            'erreurs' => $erreurs,
            'old' => $old,
            'user' => $_SESSION['user'],
        ]);
    }

    public function modifier(): void
    {
        $this->requireRole('ADMIN');

        $id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $_SESSION['flash_error'] = "Identifiant produit invalide.";
            $this->redirect('produit/index');
        }

        $manager = new StockManager();
        $produitExistant = $manager->getProduitById($id);
        if ($produitExistant === null) {
            $_SESSION['flash_error'] = "Produit introuvable.";
            $this->redirect('produit/index');
        }

        $categories = $manager->getCategories();
        $erreurs = [];
        $old = [
            'id' => $produitExistant->getId(),
            'libelle' => $produitExistant->getLibelle(),
            'prix' => (string)$produitExistant->getPrix(),
            'quantite' => (string)$produitExistant->getQuantite(),
            'seuil_alerte' => (string)$produitExistant->getSeuilAlerte(),
            'categorie_id' => (string)($produitExistant->getCategorie()['id'] ?? ''),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['libelle'] = trim($_POST['libelle'] ?? '');
            $old['prix'] = trim($_POST['prix'] ?? '');
            $old['quantite'] = trim($_POST['quantite'] ?? '');
            $old['seuil_alerte'] = trim($_POST['seuil_alerte'] ?? '');
            $old['categorie_id'] = trim($_POST['categorie_id'] ?? '');

            if ($old['libelle'] === '' || mb_strlen($old['libelle']) > 100) {
                $erreurs[] = "Le libelle est obligatoire (100 caracteres max).";
            }
            if ($old['prix'] === '' || !is_numeric($old['prix']) || (float)$old['prix'] < 0) {
                $erreurs[] = "Le prix doit etre un nombre positif ou nul.";
            }
            if ($old['quantite'] === '' || filter_var($old['quantite'], FILTER_VALIDATE_INT) === false || (int)$old['quantite'] < 0) {
                $erreurs[] = "La quantite doit etre un entier positif ou nul.";
            }
            if ($old['seuil_alerte'] === '' || filter_var($old['seuil_alerte'], FILTER_VALIDATE_INT) === false || (int)$old['seuil_alerte'] < 0) {
                $erreurs[] = "Le seuil d'alerte doit etre un entier positif ou nul.";
            }

            $catArray = null;
            if ($old['categorie_id'] !== '') {
                $catId = (int)$old['categorie_id'];
                foreach ($categories as $cat) {
                    if ((int)$cat['id'] === $catId) {
                        $catArray = ['id' => $catId, 'libelle' => $cat['libelle']];
                        break;
                    }
                }
                if ($catArray === null) {
                    $erreurs[] = "La categorie selectionnee est invalide.";
                }
            }

            if (empty($erreurs)) {
                try {
                    $produitModifie = new Produit(
                        $id,
                        $old['libelle'],
                        (float)$old['prix'],
                        (int)$old['quantite'],
                        (int)$old['seuil_alerte'],
                        $catArray
                    );
                    if ($manager->modifierProduit($produitModifie)) {
                        $_SESSION['flash_success'] = "Produit mis a jour.";
                        $this->redirect('produit/index');
                    }
                } catch (PDOException $e) {
                    if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                        $erreurs[] = "Conflit de doublon en base de donnees.";
                    } else {
                        $erreurs[] = "Erreur lors de la modification.";
                    }
                } catch (InvalidArgumentException $e) {
                    $erreurs[] = $e->getMessage();
                }
            }
        }

        $this->render('produits/modifier', [
            'categories' => $categories,
            'erreurs' => $erreurs,
            'old' => $old,
            'user' => $_SESSION['user'],
        ]);
    }

    public function supprimer(): void
    {
        $this->requireRole('ADMIN');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('produit/index');
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            try {
                $manager = new StockManager();
                $manager->supprimerProduit($id);
                $_SESSION['flash_success'] = "Produit supprime.";
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = "Impossible de supprimer ce produit.";
            }
        }

        $this->redirect('produit/index');
    }

    public function ajusterQuantite(): void
    {
        $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('produit/index');
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $delta = isset($_POST['delta']) ? (int)$_POST['delta'] : 0;

        if ($id > 0 && ($delta === 1 || $delta === -1)) {
            try {
                $manager = new StockManager();
                $manager->modifierQuantite($id, $delta);
                $_SESSION['flash_success'] = "Stock mis a jour.";
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = "Erreur lors de l'ajustement du stock.";
            }
        }

        $this->redirect('produit/index');
    }
}
