<?php $title = $title ?? 'Aesthetica'; $user = $user ?? null; $csrf = $csrf ?? ''; $flashMessage = $flashMessage ?? null; $currentPath = $currentPath ?? ''; ?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?></title><link rel="stylesheet" href="/css/style.css"></head><body>
<header><a href="/">Aesthetica</a><?php require __DIR__ . '/menu.php'; ?></header>
<?php if (is_array($flashMessage)): ?><div role="status" class="flash <?= e($flashMessage['type'] ?? 'info') ?>"><span aria-hidden="true"><?= ($flashMessage['type'] ?? '') === 'error' ? '!' : '✓' ?></span> <span><?= e($flashMessage['message'] ?? '') ?></span><button type="button" aria-label="Fermer" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>
<main>
