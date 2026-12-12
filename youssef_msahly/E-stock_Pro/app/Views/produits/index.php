<div class="page-header">
    <h1>Tableau de bord du stock</h1>
</div>

<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success"><?= e($flashSuccess) ?></div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
    <div class="alert alert-error"><?= e($flashError) ?></div>
<?php endif; ?>

<section class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-label">Valeur totale du stock</span>
        <strong class="kpi-value"><?= number_format((float)($stats['valeur_totale'] ?? 0), 2, ',', ' ') ?> DH</strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Nombre de references</span>
        <strong class="kpi-value"><?= (int)($stats['nb_references'] ?? 0) ?></strong>
    </div>
    <div class="kpi-card kpi-alert">
        <span class="kpi-label">Produits en alerte</span>
        <strong class="kpi-value"><?= (int)($stats['nb_alertes'] ?? 0) ?></strong>
    </div>
</section>

<section class="filter-bar">
    <form method="GET" action="index.php" class="filter-form">
        <input type="hidden" name="route" value="produit/index">
        <input type="text" name="recherche" placeholder="Rechercher un produit..." value="<?= e($recherche ?? '') ?>">
        <select name="categorie_id">
            <option value="">Toutes les categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= ((int)($categorieId ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                    <?= e($cat['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <a href="index.php?route=produit/index" class="btn btn-secondary">Reinitialiser</a>
    </form>
</section>

<section class="table-wrapper">
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Libelle</th>
                <th>Categorie</th>
                <th>Prix (DH)</th>
                <th>Quantite</th>
                <th>Seuil</th>
                <th>Statut</th>
                <th>Ajustement stock</th>
                <?php if (($user['role'] ?? '') === 'ADMIN'): ?>
                    <th>Actions Admin</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($produits)): ?>
                <tr>
                    <td colspan="<?= (($user['role'] ?? '') === 'ADMIN') ? 9 : 8 ?>" class="empty-cell">
                        Aucun produit trouve.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($produits as $p): ?>
                    <?php $enAlerte = $p->estEnAlerte(); ?>
                    <tr class="<?= $enAlerte ? 'row-alert' : '' ?>">
                        <td><?= (int)$p->getId() ?></td>
                        <td><?= e($p->getLibelle()) ?></td>
                        <td><?= e($p->getCategorie()['libelle'] ?? 'Aucune') ?></td>
                        <td><?= number_format($p->getPrix(), 2, ',', ' ') ?></td>
                        <td><strong><?= (int)$p->getQuantite() ?></strong></td>
                        <td><?= (int)$p->getSeuilAlerte() ?></td>
                        <td>
                            <?php if ($enAlerte): ?>
                                <span class="badge badge-danger">ALERTE STOCK</span>
                            <?php else: ?>
                                <span class="badge badge-success">EN STOCK</span>
                            <?php endif; ?>
                        </td>
                        <td class="inline-actions">
                            <form method="POST" action="index.php?route=produit/ajusterQuantite">
                                <input type="hidden" name="id" value="<?= (int)$p->getId() ?>">
                                <input type="hidden" name="delta" value="-1">
                                <button type="submit" class="btn btn-sm btn-secondary">-</button>
                            </form>
                            <form method="POST" action="index.php?route=produit/ajusterQuantite">
                                <input type="hidden" name="id" value="<?= (int)$p->getId() ?>">
                                <input type="hidden" name="delta" value="1">
                                <button type="submit" class="btn btn-sm btn-secondary">+</button>
                            </form>
                        </td>
                        <?php if (($user['role'] ?? '') === 'ADMIN'): ?>
                            <td class="inline-actions">
                                <a href="index.php?route=produit/modifier&amp;id=<?= (int)$p->getId() ?>" class="btn btn-sm btn-warning">Modifier</a>
                                <form method="POST" action="index.php?route=produit/supprimer" onsubmit="return confirm('Supprimer ce produit ?');">
                                    <input type="hidden" name="id" value="<?= (int)$p->getId() ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>
