<?php

/** @var string $csrf */
/** @var string $baseUrl */
/** @var array<string, mixed>|null $flashMessage */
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
