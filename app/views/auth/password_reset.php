<?php

/** @var string $csrf */
/** @var string $baseUrl */
/** @var string $title */
/** @var string $currentPath */
/** @var array<string, mixed>|null $user */
/** @var array<int|string, int> $cart */
/** @var string $token */
/** @var bool $valid */
/** @var string|null $error */
/** @var array<string, string> $errors */
require dirname(__DIR__) . '/client/_header.php';
?>
<section class="mx-auto flex w-full max-w-xl flex-col gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-lowest p-gutter-lg">
    <h1 class="font-headline text-headline-md">Nouveau mot de passe</h1>
    <?php if ($error !== null): ?><p class="text-light-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($valid): ?>
      <form action="<?= e($baseUrl) ?>reinitialiser-mot-de-passe" method="post" class="flex flex-col gap-gutter-md">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label for="new-password" class="flex flex-col gap-gutter-xs font-body text-label-md">Nouveau mot de passe
          <input id="new-password" type="password" name="password" autocomplete="new-password" minlength="8" required class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
        </label>
        <?php if (isset($errors['password'])): ?><p class="text-light-error" role="alert"><?= e($errors['password']) ?></p><?php endif; ?>
        <label for="new-password-confirmation" class="flex flex-col gap-gutter-xs font-body text-label-md">Confirmer le mot de passe
          <input id="new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
        </label>
        <?php if (isset($errors['password_confirmation'])): ?><p class="text-light-error" role="alert"><?= e($errors['password_confirmation']) ?></p><?php endif; ?>
        <button type="submit" class="self-start rounded-full bg-light-primary px-gutter-lg py-2.5 font-body text-label-md text-light-on-primary hover:bg-light-primary-container">Enregistrer le nouveau mot de passe</button>
      </form>
    <?php else: ?>
      <p class="font-body text-body-md text-light-on-surface-variant">Demandez un nouveau lien pour réessayer.</p>
      <p><a class="font-body text-label-md text-light-primary hover:underline" href="<?= e($baseUrl) ?>mot-de-passe-oublie">Demander un lien</a></p>
    <?php endif; ?>
    <a class="font-body text-label-md text-light-primary hover:underline" href="<?= e($baseUrl) ?>login">Retour à la connexion</a>
</section>
<?php require dirname(__DIR__) . '/client/_footer.php'; ?>
