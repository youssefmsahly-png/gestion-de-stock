<?php
session_start();

require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function (string $className): void {
    $paths = [
        __DIR__ . '/../app/Core/' . $className . '.php',
        __DIR__ . '/../app/Models/' . $className . '.php',
        __DIR__ . '/../app/Controllers/' . $className . '.php',
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

$router = new Router();
$router->add('auth/login', 'AuthController', 'login');
$router->add('auth/logout', 'AuthController', 'logout');
$router->add('produit/index', 'ProduitController', 'index');
$router->add('produit/ajouter', 'ProduitController', 'ajouter');
$router->add('produit/modifier', 'ProduitController', 'modifier');
$router->add('produit/supprimer', 'ProduitController', 'supprimer');
$router->add('produit/ajusterQuantite', 'ProduitController', 'ajusterQuantite');
$router->add('export/csv', 'ExportController', 'csv');

$route = $_GET['route'] ?? 'produit/index';
$router->dispatch((string)$route);
