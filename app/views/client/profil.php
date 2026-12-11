<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<?php
/** @var \flight\util\Collection $profile */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
/** @var string $csrf */
?>
<h1>Mon profil</h1>

<section aria-labelledby="profile-info-title">
    <h2 id="profile-info-title">Mes informations</h2>
    <form method="post" action="/mon-compte">
        <?= csrf_field($csrf) ?>
        <label for="nom">Nom</label>
        <input id="nom" name="nom" required minlength="2" maxlength="100" value="<?= e($values['nom'] ?? $profile['nom']) ?>">
        <?php if (isset($errors['nom'])): ?>
            <p class="error" role="alert"><?= e($errors['nom']) ?></p><?php endif; ?>

        <label for="email">Adresse email</label>
        <input id="email" type="email" name="email" required maxlength="254" value="<?= e($values['email'] ?? $profile['email']) ?>">
        <?php if (isset($errors['email'])): ?>
            <p class="error" role="alert"><?= e($errors['email']) ?></p><?php endif; ?>

        <label for="numero">Numéro de téléphone</label>
        <input id="numero" name="numero" maxlength="30" value="<?= e($values['numero'] ?? $profile['numero'] ?? '') ?>">
        <?php if (isset($errors['numero'])): ?>
            <p class="error" role="alert"><?= e($errors['numero']) ?></p><?php endif; ?>

        <button type="submit">Enregistrer</button>
        <a href="/produits">Annuler</a>
    </form>
</section>

<section aria-labelledby="profile-password-title">
    <h2 id="profile-password-title">Modifier mon mot de passe</h2>
    <form method="post" action="/mon-compte/mot-de-passe">
        <?= csrf_field($csrf) ?>
        <label for="mot_de_passe_actuel">Mot de passe actuel</label>
        <input id="mot_de_passe_actuel" type="password" name="mot_de_passe_actuel" autocomplete="current-password"
            required>
        <?php if (isset($errors['mot_de_passe_actuel'])): ?>
            <p class="error" role="alert"><?= e($errors['mot_de_passe_actuel']) ?></p><?php endif; ?>

        <label for="nouveau_mot_de_passe">Nouveau mot de passe</label>
        <input id="nouveau_mot_de_passe" type="password" name="nouveau_mot_de_passe" minlength="6"
            autocomplete="new-password" required>
        <?php if (isset($errors['nouveau_mot_de_passe'])): ?>
            <p class="error" role="alert"><?= e($errors['nouveau_mot_de_passe']) ?></p><?php endif; ?>

        <label for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe</label>
        <input id="confirmation_mot_de_passe" type="password" name="confirmation_mot_de_passe" minlength="6"
            autocomplete="new-password" required>
        <?php if (isset($errors['confirmation_mot_de_passe'])): ?>
            <p class="error" role="alert"><?= e($errors['confirmation_mot_de_passe']) ?></p><?php endif; ?>

        <button type="submit">Enregistrer</button>
        <a href="/mon-compte">Annuler</a>
    </form>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
