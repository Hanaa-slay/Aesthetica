<?php

/** @var string $csrf */
/** @var string $baseUrl */
/** @var string $title */
/** @var string $currentPath */
/** @var array<string, mixed>|null $user */
/** @var array<int|string, int> $cart */
/** @var array<string, mixed>|null $flashMessage */
/** @var string|null $developmentResetLink */
require dirname(__DIR__) . '/client/_header.php';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mot de passe oublié — Aesthetica</title>
  <link rel="stylesheet" href="<?= e($baseUrl) ?>css/global.css">
</head>
<body class="bg-light-surface text-light-on-surface font-body">
  <main class="max-w-xl mx-auto p-gutter-lg">
    <h1 class="font-headline text-headline-md">Mot de passe oublié</h1>
    <p>Indiquez l’adresse e-mail de votre compte. Si elle correspond à un compte, un lien de réinitialisation sera envoyé.</p>
    <?php if ($flashMessage !== null): ?>
      <p role="status"><?= e($flashMessage['message'] ?? '') ?></p>
    <?php endif; ?>
    <form action="<?= e($baseUrl) ?>mot-de-passe-oublie" method="post">
      <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
      <label for="reset-email">Adresse e-mail</label>
      <input id="reset-email" type="email" name="email" autocomplete="email" maxlength="254" required>
      <button type="submit">Envoyer le lien</button>
    </form>
    <p><a href="<?= e($baseUrl) ?>login">Retour à la connexion</a></p>
  </main>
</body>
</html>
<section class="mx-auto flex w-full max-w-xl flex-col gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-lowest p-gutter-lg">
  <h1 class="font-headline text-headline-md">Mot de passe oublié</h1>
  <p class="font-body text-body-md text-light-on-surface-variant">Indiquez l’adresse e-mail de votre compte. Si elle correspond à un compte, un lien de réinitialisation sera envoyé.</p>
  <form action="<?= e($baseUrl) ?>mot-de-passe-oublie" method="post" class="flex flex-col gap-gutter-md">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
    <label for="reset-email" class="flex flex-col gap-gutter-xs font-body text-label-md">Adresse e-mail
      <input id="reset-email" type="email" name="email" autocomplete="email" required class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
    </label>
    <button type="submit" class="self-start rounded-full bg-light-primary px-gutter-lg py-2.5 font-body text-label-md text-light-on-primary hover:bg-light-primary-container">Envoyer le lien</button>
  </form>
  <?php if ($developmentResetLink !== null): ?>
    <div class="rounded-md border border-light-outline-variant bg-light-surface-container-low p-gutter-md" role="status">
      <p class="font-body text-label-md">Lien de test (mode développement)</p>
      <a class="break-all font-body text-body-sm text-light-primary underline" href="<?= e($developmentResetLink) ?>"><?= e($developmentResetLink) ?></a>
    </div>
  <?php endif; ?>
  <a href="<?= e($baseUrl) ?>login" class="font-body text-label-md text-light-primary hover:underline">Retour à la connexion</a>
</section>
<?php require dirname(__DIR__) . '/client/_footer.php'; ?>
