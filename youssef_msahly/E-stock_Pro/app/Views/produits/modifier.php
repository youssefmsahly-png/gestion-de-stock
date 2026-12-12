<div class="page-header">
    <h1>Modifier le produit #<?= (int)($old['id'] ?? 0) ?></h1>
    <a href="index.php?route=produit/index" class="btn btn-secondary">Retour</a>
</div>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($erreurs as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?route=produit/modifier&amp;id=<?= (int)($old['id'] ?? 0) ?>" class="form-box">
    <input type="hidden" name="id" value="<?= (int)($old['id'] ?? 0) ?>">

    <div class="form-group">
        <label for="libelle">Libelle</label>
        <input type="text" id="libelle" name="libelle" value="<?= e($old['libelle'] ?? '') ?>" required>
    </div>

    <div class="form-group">
        <label for="prix">Prix (DH)</label>
        <input type="number" step="0.01" min="0" id="prix" name="prix" value="<?= e($old['prix'] ?? '') ?>" required>
    </div>

    <div class="form-group">
        <label for="quantite">Quantite</label>
        <input type="number" min="0" id="quantite" name="quantite" value="<?= e($old['quantite'] ?? '0') ?>" required>
    </div>

    <div class="form-group">
        <label for="seuil_alerte">Seuil d'alerte</label>
        <input type="number" min="0" id="seuil_alerte" name="seuil_alerte" value="<?= e($old['seuil_alerte'] ?? '5') ?>" required>
    </div>

    <div class="form-group">
        <label for="categorie_id">Categorie</label>
        <select id="categorie_id" name="categorie_id">
            <option value="">-- Aucune categorie --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= ((string)($old['categorie_id'] ?? '') === (string)$cat['id']) ? 'selected' : '' ?>>
                    <?= e($cat['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="btn btn-primary">Mettre a jour</button>
</form>
