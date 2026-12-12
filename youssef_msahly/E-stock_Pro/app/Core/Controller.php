<?php

abstract class Controller
{
    protected function render(string $view, array $data = []): void
    {
        extract($data);
        $viewPath = __DIR__ . '/../Views/' . $view . '.php';
        $headerPath = __DIR__ . '/../Views/layout/header.php';
        $footerPath = __DIR__ . '/../Views/layout/footer.php';

        if (file_exists($headerPath)) {
            require $headerPath;
        }
        if (file_exists($viewPath)) {
            require $viewPath;
        }
        if (file_exists($footerPath)) {
            require $footerPath;
        }
    }

    protected function redirect(string $route): void
    {
        header('Location: index.php?route=' . $route);
        exit;
    }

    protected function requireLogin(): void
    {
        if (empty($_SESSION['user'])) {
            $this->redirect('auth/login');
        }
    }

    protected function requireRole(string $role): void
    {
        $this->requireLogin();
        if (($_SESSION['user']['role'] ?? '') !== $role) {
            http_response_code(403);
            $_SESSION['flash_error'] = "Acces refuse : action reservee a l'ADMIN.";
            $this->redirect('produit/index');
        }
    }
}
