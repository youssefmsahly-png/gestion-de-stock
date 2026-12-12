# E-Stock Pro — guide du code

E-Stock Pro est une petite application PHP de gestion de stock. Elle permet de se connecter, de consulter et filtrer les produits, de suivre les seuils d'alerte, d'ajuster les quantités, d'administrer les produits et d'exporter l'inventaire au format CSV.

Ce guide décrit le rôle des fichiers et le parcours du code afin de retrouver rapidement la bonne partie à modifier.

## 1. Comment lire l'architecture

Le projet utilise une architecture **MVC légère**, avec un point d'entrée unique :

- **[ENTRÉE]** reçoit la requête HTTP et prépare l'application.
- **[ROUTAGE]** associe une URL logique à une méthode de contrôleur.
- **[C — Contrôleur]** traite les paramètres, vérifie les droits, appelle les données et choisit la réponse.
- **[M — Modèle / données]** représente les objets métier et exécute les opérations sur la base de données.
- **[V — Vue]** produit le HTML affiché à l'utilisateur.
- **[CONFIG]** configure la connexion et les fonctions communes.
- **[ASSET]** contient les ressources statiques, comme le CSS.
- **[BDD]** définit les tables et les données initiales.

Cette MVC est adaptée au projet et n'est pas une séparation stricte : `StockManager` joue à la fois le rôle d'accès aux données et de service métier. Les contrôleurs contiennent aussi la validation des formulaires.

## 2. Étapes suivies par le site pour fonctionner

Voici le déroulement dans l'ordre, depuis la préparation de la base jusqu'à la réponse envoyée au navigateur.

### A. Préparation initiale (à faire une fois)

1. **Créer la base de données** : exécuter [`database.sql`](database.sql). Le script crée `gestion_stock_db1`, ses tables, les catégories de départ et les comptes de démonstration.
2. **Configurer MySQL** : vérifier l'hôte, le nom de la base, l'utilisateur et le mot de passe dans [`config/database.php`](config/database.php).
3. **Démarrer les services** : lancer Apache et MySQL, par exemple avec XAMPP.
4. **Ouvrir le site** : accéder à `public/index.php` depuis le navigateur, par exemple `http://localhost/E-stock-Pro/public/`.

### B. Traitement de chaque requête navigateur

1. **Le navigateur demande une page ou une action** : l'URL contient une route, par exemple `?route=produit/index`. Les formulaires peuvent aussi envoyer des paramètres GET ou des données POST.
2. **Le point d'entrée démarre** : [`public/index.php`](public/index.php) appelle `session_start()` pour retrouver ou démarrer la session.
3. **La configuration est chargée** : `public/index.php` inclut [`config/database.php`](config/database.php), qui fournit notamment l'aide d'échappement HTML `e()` et la classe de connexion PDO `ConnexionBDD`.
4. **Les classes sont rendues chargeables** : l'autoloader de `public/index.php` cherche une classe demandée dans `app/Core/`, `app/Models/` puis `app/Controllers/`, et charge le fichier trouvé.
5. **Les routes sont enregistrées** : le point d'entrée associe les noms comme `produit/index` ou `auth/login` à un contrôleur et à une méthode.
6. **La route demandée est choisie** : le site lit `$_GET['route']`. Si aucune route n'est donnée, il choisit `produit/index`.
7. **Le routeur distribue la requête** : [`app/Core/Router.php`](app/Core/Router.php) normalise le nom, retrouve le contrôleur et sa méthode, puis appelle cette méthode. Si rien ne correspond, il renvoie une réponse HTTP 404.
8. **Le contrôleur applique les règles** : la méthode dans `app/Controllers/` vérifie, selon l'action, la connexion et le rôle de l'utilisateur, puis lit et valide les paramètres GET ou POST.
9. **Les données sont demandées au modèle/service** : le contrôleur appelle une méthode de [`app/Models/StockManager.php`](app/Models/StockManager.php) pour lire ou modifier les données nécessaires.
10. **La connexion à MySQL est obtenue au besoin** : `StockManager` utilise `ConnexionBDD::getInstance()`. PDO exécute les requêtes SQL; les données lues peuvent être transformées en objets `Produit` ou `Utilisateur`.
11. **Le contrôleur décide de la réponse** :
    - pour une page HTML, il rassemble les données puis appelle `render()` dans [`app/Core/Controller.php`](app/Core/Controller.php);
    - après une opération réussie, il peut enregistrer un message temporaire en session puis rediriger vers une autre route;
    - pour l'export, le contrôleur délègue la réponse CSV à `StockManager`;
    - en cas d'accès interdit ou de route inexistante, le site renvoie la réponse correspondante.
12. **Les vues construisent la page** : `render()` inclut [`app/Views/layout/header.php`](app/Views/layout/header.php), la vue demandée (par exemple `app/Views/produits/index.php`), puis [`app/Views/layout/footer.php`](app/Views/layout/footer.php).
13. **Le navigateur reçoit le résultat** : la vue produit le HTML et échappe les textes dynamiques avec `e()`. L'en-tête charge [`public/assets/css/style.css`](public/assets/css/style.css) pour la présentation, puis le navigateur affiche la page.

### C. Exemple : afficher le tableau de bord

1. Le navigateur demande `index.php?route=produit/index`.
2. `public/index.php` démarre la session et envoie `produit/index` au routeur.
3. `Router` appelle `ProduitController::index()` dans `app/Controllers/ProduitController.php`.
4. `requireLogin()` vérifie qu'un utilisateur est connecté; sinon, l'utilisateur est redirigé vers `auth/login`.
5. `ProduitController::index()` récupère les filtres de recherche, puis demande les statistiques, catégories et produits à `StockManager`.
6. `StockManager` interroge MySQL et renvoie les résultats; les produits sont représentés par des objets `Produit`.
7. Le contrôleur transmet les résultats à `render('produits/index', ...)`.
8. `Controller::render()` assemble l'en-tête, la vue `app/Views/produits/index.php` et le pied de page.
9. Le navigateur affiche le tableau de bord avec le CSS chargé par l'en-tête.

### D. Exemple : enregistrer un formulaire

1. L'utilisateur soumet le formulaire; le navigateur envoie une requête POST vers la route correspondante.
2. `public/index.php` puis `Router` dirigent la requête vers la méthode du contrôleur.
3. Le contrôleur vérifie le rôle autorisé et valide les valeurs reçues.
4. Si les valeurs sont invalides, le contrôleur réaffiche le formulaire avec les erreurs et les valeurs saisies.
5. Si les valeurs sont valides, le contrôleur crée ou met à jour l'objet métier puis appelle `StockManager` pour enregistrer les changements en base.
6. En cas de succès, le contrôleur met un message temporaire en session et redirige vers le tableau de bord, qui affichera ce message.

La base n'est pas recréée à chaque visite : l'exécution de `database.sql` est une préparation initiale. En revanche, les étapes B se répètent pour chaque requête du navigateur.

## 3. Fichiers et responsabilités

### Point d'entrée, routage et configuration

| Fichier | Étiquette | Rôle |
|---|---|---|
| [`public/index.php`](public/index.php) | **[ENTRÉE] [ROUTAGE]** | Lance la session, charge `config/database.php`, définit l'autoloader, déclare les routes et transmet la route demandée au routeur. La route par défaut est `produit/index`. |
| [`app/Core/Router.php`](app/Core/Router.php) | **[ROUTAGE]** | Stocke les routes avec `add()`. `dispatch()` normalise la route, choisit la classe et la méthode à appeler, et renvoie une réponse 404 si la route, la classe ou la méthode n'existe pas. |
| [`app/Core/Controller.php`](app/Core/Controller.php) | **[C — base commune]** | Classe abstraite héritée par les contrôleurs. `render()` inclut le layout et une vue avec les données fournies; `redirect()` redirige vers une route; `requireLogin()` impose une session utilisateur; `requireRole()` impose un rôle et refuse l'accès si nécessaire. |
| [`config/database.php`](config/database.php) | **[CONFIG] [BDD]** | Définit `e()` pour échapper une valeur destinée au HTML. `ConnexionBDD::getInstance()` fournit une connexion PDO MySQL unique (singleton), configure le jeu de caractères, le mode d'erreur et les requêtes préparées. Les identifiants de connexion sont configurés dans cette classe. |
| [`database.sql`](database.sql) | **[BDD — schéma et données initiales]** | Crée la base `gestion_stock_db1`, les tables `categories`, `produits` et `utilisateurs`, leurs clés et contraintes, puis insère des catégories et deux comptes de démonstration. |

### Contrôleurs

| Fichier | Étiquette | Rôle et actions |
|---|---|---|
| [`app/Controllers/AuthController.php`](app/Controllers/AuthController.php) | **[C — authentification]** | `login()` valide les champs, cherche l'utilisateur, vérifie son mot de passe, renouvelle l'identifiant de session et y enregistre le profil connecté. `logout()` vide et détruit la session, puis redirige vers la connexion. |
| [`app/Controllers/ProduitController.php`](app/Controllers/ProduitController.php) | **[C — produits / stock]** | `index()` charge les statistiques, les catégories et les produits filtrés. `ajouter()` et `modifier()` valident les champs et sont réservées à l'ADMIN. `supprimer()` supprime un produit par POST et est réservée à l'ADMIN. `ajusterQuantite()` est accessible à tout utilisateur connecté et n'accepte qu'un delta de `+1` ou `-1`. |
| [`app/Controllers/ExportController.php`](app/Controllers/ExportController.php) | **[C — export]** | `csv()` exige une connexion, prépare un nom de fichier daté et délègue la génération du téléchargement CSV à `StockManager`. |

Les contrôleurs sont responsables de la coordination : ils ne construisent pas directement les requêtes SQL. Ils lisent les entrées, appliquent les vérifications et envoient les données à une vue ou déclenchent une redirection.

### Modèles et accès aux données

| Fichier | Étiquette | Rôle |
|---|---|---|
| [`app/Models/Produit.php`](app/Models/Produit.php) | **[M — entité métier]** | Représente un produit : identifiant, libellé, prix, quantité, seuil d'alerte et catégorie. Les accesseurs exposent les propriétés; les setters vérifient les valeurs élémentaires. `estEnAlerte()` compare la quantité au seuil et `__toString()` fournit un résumé textuel. |
| [`app/Models/Personne.php`](app/Models/Personne.php) | **[M — classe de base]** | Classe abstraite qui regroupe le nom, le prénom et l'email communs aux personnes. Les setters retirent les espaces superflus. |
| [`app/Models/Utilisateur.php`](app/Models/Utilisateur.php) | **[M — entité utilisateur]** | Hérite de `Personne` et ajoute le mot de passe et le rôle. Peut hacher un mot de passe avec `password_hash()`, vérifier une saisie avec `password_verify()` et n'accepte que les rôles `ADMIN` ou `GESTIONNAIRE`. |
| [`app/Models/StockManager.php`](app/Models/StockManager.php) | **[M — accès aux données / service]** | Utilise PDO pour retrouver les utilisateurs, lister les catégories et les produits, filtrer les produits, charger les statistiques, ajouter/modifier/supprimer un produit, ajuster la quantité et générer le CSV. Les requêtes utilisant des données fournies par l'utilisateur sont préparées. |

### Vues et présentation

| Fichier | Étiquette | Rôle |
|---|---|---|
| [`app/Views/layout/header.php`](app/Views/layout/header.php) | **[V — layout commun]** | Ouvre le document HTML, charge la feuille de style et affiche la navigation. Les liens d'administration sont conditionnés par le rôle en session. |
| [`app/Views/layout/footer.php`](app/Views/layout/footer.php) | **[V — layout commun]** | Ferme la zone principale et le document HTML, puis affiche le pied de page. |
| [`app/Views/auth/login.php`](app/Views/auth/login.php) | **[V — authentification]** | Affiche le formulaire de connexion et les erreurs envoyées par `AuthController`. Le champ email conserve sa valeur après une erreur. |
| [`app/Views/produits/index.php`](app/Views/produits/index.php) | **[V — tableau de bord]** | Affiche les messages temporaires, les indicateurs du stock, les filtres et le tableau des produits. Montre les alertes et, pour l'ADMIN, les liens d'administration. |
| [`app/Views/produits/ajouter.php`](app/Views/produits/ajouter.php) | **[V — formulaire produit]** | Affiche les champs de création, la liste des catégories et les erreurs de validation. Les données saisies sont conservées dans `old`. |
| [`app/Views/produits/modifier.php`](app/Views/produits/modifier.php) | **[V — formulaire produit]** | Affiche le même type de champs préremplis avec le produit existant et renvoie les changements à la route `produit/modifier`. |

Les vues affichent le HTML et ne devraient pas décider d'effectuer des opérations en base. Les sorties textuelles passent par `e()` pour éviter d'interpréter comme HTML le contenu fourni par l'utilisateur.

### Ressources publiques

| Fichier | Étiquette | Rôle |
|---|---|---|
| [`public/assets/css/style.css`](public/assets/css/style.css) | **[ASSET — présentation]** | Définit les styles globaux, la barre de navigation, les cartes de statistiques, filtres, tableaux, formulaires, alertes et boutons. Il ne contient pas de logique métier. |

## 4. Routes et droits d'accès

Toutes les routes sont déclarées dans `public/index.php`.

| Route | Méthode appelée | Accès vérifié dans le contrôleur |
|---|---|---|
| `auth/login` | `AuthController::login()` | Public; une session déjà ouverte est redirigée vers le tableau de bord. |
| `auth/logout` | `AuthController::logout()` | Détruit la session courante. |
| `produit/index` | `ProduitController::index()` | Utilisateur connecté. |
| `produit/ajouter` | `ProduitController::ajouter()` | ADMIN. |
| `produit/modifier` | `ProduitController::modifier()` | ADMIN. |
| `produit/supprimer` | `ProduitController::supprimer()` | ADMIN; traitement prévu par POST. |
| `produit/ajusterQuantite` | `ProduitController::ajusterQuantite()` | Utilisateur connecté; traitement prévu par POST. |
| `export/csv` | `ExportController::csv()` | Utilisateur connecté. |

Masquer un lien dans une vue améliore l'interface, mais ne remplace pas le contrôle d'accès dans le contrôleur. Les règles effectives sont celles vérifiées côté serveur par `requireLogin()` et `requireRole()`.

## 5. Parcours fonctionnels typiques

### Connexion

`auth/login` → `AuthController::login()` → `StockManager::trouverUtilisateurParEmail()` → `Utilisateur::verifierMotDePasse()` → session utilisateur → redirection vers `produit/index`.

### Consultation et filtrage

`produit/index` → `ProduitController::index()` → `StockManager` récupère catégories, statistiques et produits → objets `Produit` → vue `produits/index.php`.

### Création ou modification d'un produit

Le formulaire envoie un POST → le contrôleur valide les champs et la catégorie → il construit un objet `Produit` → `StockManager` exécute l'INSERT ou l'UPDATE → message flash en session → redirection.

### Ajustement rapide du stock

La vue envoie le produit et un delta `+1` ou `-1` par POST → le contrôleur vérifie la connexion et les valeurs acceptées → `StockManager::modifierQuantite()` conserve une quantité minimale de zéro → redirection.

### Export

`export/csv` → `ExportController::csv()` → `StockManager::exporterStockCSV()` sélectionne les données, envoie les en-têtes HTTP et écrit les lignes du fichier dans la réponse.

## 6. Étapes pour savoir où intervenir

1. **Trouver la route** dans `public/index.php` à partir de l'URL `?route=...`.
2. **Ouvrir le contrôleur** correspondant dans `app/Controllers/` pour comprendre l'action, les validations et les droits.
3. **Suivre les appels de données** dans `app/Models/StockManager.php`; vérifier l'entité concernée dans `app/Models/`.
4. **Regarder la vue** dans `app/Views/` si le changement touche le HTML ou les données affichées.
5. **Consulter `database.sql`** si le changement touche les tables ou leurs relations.
6. **Consulter `config/database.php`** si le changement concerne PDO ou l'échappement HTML partagé.
7. **Modifier `public/assets/css/style.css`** seulement si la présentation doit changer.

Pour ajouter une nouvelle page, le trajet habituel est donc : **route → méthode de contrôleur → accès aux données / modèle → vue**. Pour une nouvelle action de formulaire, ajouter également la validation côté serveur et le contrôle de droit adapté.

## 7. Mise en route locale

1. Démarrer Apache et MySQL, par exemple depuis XAMPP.
2. Exécuter `database.sql` dans MySQL/phpMyAdmin pour créer la base et ses tables.
3. Vérifier les paramètres MySQL dans `config/database.php` (hôte, nom de base, utilisateur et mot de passe).
4. Ouvrir le point d'entrée public dans le navigateur, par exemple `http://localhost/E-stock-Pro/public/`, en adaptant l'URL à l'emplacement du projet.
5. Les comptes insérés par le script SQL sont `admin@estock.ma` et `stock@estock.ma`; le mot de passe de démonstration indiqué par le SQL est `password`. Ces identifiants sont destinés à une base locale de démonstration, pas à un déploiement réel.

L'application nécessite PHP avec PDO MySQL et l'extension multibyte utilisée par `mb_strlen()` dans la validation des formulaires.
