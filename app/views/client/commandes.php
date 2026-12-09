<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<h1>Mes commandes</h1>
<?php if ($items === []): ?><p>Vous n’avez pas encore de commande.</p><?php else: ?>
<?php foreach ($items as $commande): ?><article><h2>Commande #<?= e($commande['id']) ?></h2><p>Date : <?= e($commande['date']) ?></p><p>Statut : <?= e($commande['statut'] ?? 'Inconnu') ?></p><p>Total : <?= e(number_format((float) $commande['total'], 0, ',', ' ')) ?> Ar</p><a href="/mes-commandes/<?= e($commande['id']) ?>">Voir le détail</a></article><?php endforeach; ?>
<nav aria-label="Pagination commandes"><?php for ($number = 1; $number <= $pages; $number++): ?><a href="/mes-commandes?page=<?= $number ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a><?php endfor; ?></nav>
<?php endif; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
