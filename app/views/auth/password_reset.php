<?php

/** @var string $csrf */
/** @var string $baseUrl */
/** @var string $token */
/** @var bool $valid */
/** @var string|null $error */
/** @var array<string, string> $errors */
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Réinitialiser le mot de passe — Aesthetica</title>
  <link rel="stylesheet" href="<?= e($baseUrl) ?>css/global.css">
</head>
<body class="bg-light-surface text-light-on-surface font-body">
  <main class="max-w-xl mx-auto p-gutter-lg">
    <h1 class="font-headline text-headline-md">Nouveau mot de passe</h1>
    <?php if ($error !== null): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($valid): ?>
      <form action="<?= e($baseUrl) ?>reinitialiser-mot-de-passe" method="post">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label for="new-password">Nouveau mot de passe</label>
        <input id="new-password" type="password" name="password" autocomplete="new-password" minlength="8" required>
        <?php if (isset($errors['password'])): ?><p role="alert"><?= e($errors['password']) ?></p><?php endif; ?>
        <label for="new-password-confirmation">Confirmer le mot de passe</label>
        <input id="new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
        <?php if (isset($errors['password_confirmation'])): ?><p role="alert"><?= e($errors['password_confirmation']) ?></p><?php endif; ?>
        <button type="submit">Enregistrer le nouveau mot de passe</button>
      </form>
    <?php else: ?>
      <p>Demandez un nouveau lien pour réessayer.</p>
      <p><a href="<?= e($baseUrl) ?>mot-de-passe-oublie">Demander un lien</a></p>
    <?php endif; ?>
    <p><a href="<?= e($baseUrl) ?>login">Retour à la connexion</a></p>
  </main>
</body>
</html>
