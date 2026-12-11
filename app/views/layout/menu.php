<?php $currentPath = $currentPath ?? ''; ?>
<?php
/** @var array<string, mixed>|null $user */
/** @var string $csrf */
?>
<nav aria-label="Navigation principale"><a href="/produits" <?= strpos($currentPath, '/produits') === 0 ? 'aria-current="page"' : '' ?>>Produits</a> <a href="/panier" <?= strpos($currentPath, '/panier') === 0 ? 'aria-current="page"' : '' ?>>Panier</a>
<?php if (is_array($user)): ?><a href="/mon-compte" <?= strpos($currentPath, '/mon-compte') === 0 ? 'aria-current="page"' : '' ?>><?= e($user['nom'] ?? 'Mon profil') ?></a> <a href="/mes-commandes" <?= strpos($currentPath, '/mes-commandes') === 0 ? 'aria-current="page"' : '' ?>>Mes commandes</a><form method="post" action="/logout" class="inline"><?= csrf_field($csrf) ?><button type="submit">Déconnexion</button></form>
<?php else: ?><a href="/login" <?= $currentPath === '/login' ? 'aria-current="page"' : '' ?>>Connexion</a> <a href="/register" <?= $currentPath === '/register' ? 'aria-current="page"' : '' ?>>Inscription</a><?php endif; ?>
<?php if (is_array($user) && in_array($user['role'] ?? '', ['gestionnaire', 'admin'], true) && is_file(__DIR__ . '/menu_gestion.php')) require __DIR__ . '/menu_gestion.php'; ?></nav>
