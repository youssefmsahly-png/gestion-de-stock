<?php

class AuthController extends Controller
{
    public function login(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirect('produit/index');
        }

        $erreurs = [];
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $motDePasse = $_POST['mot_de_passe'] ?? '';

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $erreurs[] = "Veuillez saisir une adresse email valide.";
            }
            if ($motDePasse === '') {
                $erreurs[] = "Veuillez saisir votre mot de passe.";
            }

            if (empty($erreurs)) {
                try {
                    $manager = new StockManager();
                    $user = $manager->trouverUtilisateurParEmail($email);

                    if ($user !== null && $user->verifierMotDePasse($motDePasse)) {
                        session_regenerate_id(true);
                        $_SESSION['user'] = [
                            'nom' => $user->getNom(),
                            'prenom' => $user->getPrenom(),
                            'email' => $user->getEmail(),
                            'role' => $user->getRole(),
                        ];
                        $this->redirect('produit/index');
                    } else {
                        $erreurs[] = "Email ou mot de passe incorrect.";
                    }
                } catch (PDOException $e) {
                    $erreurs[] = "Erreur de connexion a la base de donnees.";
                }
            }
        }

        $this->render('auth/login', [
            'erreurs' => $erreurs,
            'email' => $email,
        ]);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        $this->redirect('auth/login');
    }
}
