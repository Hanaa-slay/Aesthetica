<?php
/** @var \flight\util\Collection $profile */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
/** @var string $csrf */
require __DIR__ . '/_header.php';
?>
<section class="flex flex-col gap-gutter-lg">
    <h1 class="font-headline text-headline-md text-light-on-surface">Mon profil</h1>

<section aria-labelledby="profile-info-title" class="flex flex-col gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-lowest p-gutter-lg">
    <h2 id="profile-info-title" class="font-headline text-headline-sm">Mes informations</h2>
    <form method="post" action="/mon-compte" class="flex max-w-xl flex-col gap-gutter-md">
        <?= csrf_field($csrf) ?>
        <label for="nom" class="flex flex-col gap-gutter-xs font-body text-label-md">Nom
            <input id="nom" name="nom" required minlength="2" value="<?= e($values['nom'] ?? $profile['nom']) ?>" class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
        </label>
        <?php if (isset($errors['nom'])): ?>
            <p class="text-light-error" role="alert"><?= e($errors['nom']) ?></p><?php endif; ?>

        <label for="email" class="flex flex-col gap-gutter-xs font-body text-label-md">Adresse e-mail
            <input id="email" type="email" name="email" required value="<?= e($values['email'] ?? $profile['email']) ?>" class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
        </label>
        <?php if (isset($errors['email'])): ?>
            <p class="text-light-error" role="alert"><?= e($errors['email']) ?></p><?php endif; ?>
        <?php if (!empty($profile['pending_email'])): ?>
            <p role="status">Nouvelle adresse en attente de confirmation : <?= e($profile['pending_email']) ?>. L’adresse actuelle reste active jusque-là.</p>
        <?php endif; ?>
        <?php if (!empty($developmentLink)): ?>
            <p>Confirmation de développement : <a class="underline" href="<?= e($developmentLink) ?>">Vérifier la nouvelle adresse</a></p>
        <?php endif; ?>

        <label for="numero" class="flex flex-col gap-gutter-xs font-body text-label-md">Numéro de téléphone
            <input id="numero" name="numero" maxlength="30" value="<?= e($values['numero'] ?? $profile['numero'] ?? '') ?>" class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
        </label>
        <?php if (isset($errors['numero'])): ?>
            <p class="text-light-error" role="alert"><?= e($errors['numero']) ?></p><?php endif; ?>

        <div class="flex flex-wrap items-center gap-gutter-sm">
            <button type="submit" class="rounded-full bg-light-primary px-gutter-lg py-2.5 font-body text-label-md text-light-on-primary hover:bg-light-primary-container">Enregistrer</button>
            <a href="/produits" class="font-body text-label-md text-light-primary hover:underline">Annuler</a>
        </div>
    </form>
</section>

<section aria-labelledby="profile-password-title" class="flex flex-col gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-lowest p-gutter-lg">
    <h2 id="profile-password-title" class="font-headline text-headline-sm">Modifier mon mot de passe</h2>
    <form method="post" action="/mon-compte/mot-de-passe" class="flex max-w-xl flex-col gap-gutter-md">
        <?= csrf_field($csrf) ?>
        <label for="mot_de_passe_actuel" class="flex flex-col gap-gutter-xs font-body text-label-md">Mot de passe actuel
            <input id="mot_de_passe_actuel" type="password" name="mot_de_passe_actuel" autocomplete="current-password" required class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
        </label>
        <?php if (isset($errors['mot_de_passe_actuel'])): ?>
            <p class="text-light-error" role="alert"><?= e($errors['mot_de_passe_actuel']) ?></p><?php endif; ?>

        <label for="nouveau_mot_de_passe" class="flex flex-col gap-gutter-xs font-body text-label-md">Nouveau mot de passe
            <input id="nouveau_mot_de_passe" type="password" name="nouveau_mot_de_passe" minlength="6" autocomplete="new-password" required class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
        </label>
        <?php if (isset($errors['nouveau_mot_de_passe'])): ?>
            <p class="text-light-error" role="alert"><?= e($errors['nouveau_mot_de_passe']) ?></p><?php endif; ?>

        <label for="confirmation_mot_de_passe" class="flex flex-col gap-gutter-xs font-body text-label-md">Confirmer le nouveau mot de passe
            <input id="confirmation_mot_de_passe" type="password" name="confirmation_mot_de_passe" minlength="6" autocomplete="new-password" required class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
        </label>
        <?php if (isset($errors['confirmation_mot_de_passe'])): ?>
            <p class="text-light-error" role="alert"><?= e($errors['confirmation_mot_de_passe']) ?></p><?php endif; ?>

        <div class="flex flex-wrap items-center gap-gutter-sm">
            <button type="submit" class="rounded-full bg-light-primary px-gutter-lg py-2.5 font-body text-label-md text-light-on-primary hover:bg-light-primary-container">Enregistrer</button>
            <a href="/mon-compte" class="font-body text-label-md text-light-primary hover:underline">Annuler</a>
        </div>
    </form>
</section>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
