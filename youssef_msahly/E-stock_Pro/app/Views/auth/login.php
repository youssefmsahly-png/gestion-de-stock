<div class="auth-card">
    <h1>Connexion</h1>
    <p class="subtitle">Connectez-vous pour acceder a E-Stock Pro.</p>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($erreurs as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?route=auth/login" class="form-box">
        <div class="form-group">
            <label for="email">Adresse email</label>
            <input type="email" id="email" name="email" value="<?= e($email ?? '') ?>" placeholder="Veuillez entrer votre adresse email" required>
        </div>
        <div class="form-group">
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="*********" required>
        </div>
        <button type="submit" class="btn btn-primary full-width">Se connecter</button>
    </form>
</div>
