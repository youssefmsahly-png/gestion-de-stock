<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Stock Pro</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a href="index.php?route=produit/index" class="brand">E-Stock Pro</a>
        <?php if (!empty($_SESSION['user'])): ?>
            <nav class="nav-links">
                <a href="index.php?route=produit/index">Tableau de bord</a>
                <?php if (($_SESSION['user']['role'] ?? '') === 'ADMIN'): ?>
                    <a href="index.php?route=produit/ajouter" class="btn btn-primary btn-sm">+ Ajouter produit</a>
                <?php endif; ?>
                <a href="index.php?route=export/csv" class="btn btn-secondary btn-sm">Exporter l'inventaire en CSV</a>
                <span class="user-badge">
                    <?= e($_SESSION['user']['prenom'] . ' ' . $_SESSION['user']['nom']) ?>
                    (<?= e($_SESSION['user']['role']) ?>)
                </span>
                <a href="index.php?route=auth/logout" class="btn btn-danger btn-sm">Deconnexion</a>
            </nav>
        <?php endif; ?>
    </div>
</header>
<main class="container main-content">
