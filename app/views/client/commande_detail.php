<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<h1>Commande #<?= e($commande['id']) ?></h1>
<p>Date : <?= e($commande['date']) ?></p><p>Statut : <?= e($commande['statut'] ?? 'Inconnu') ?></p>
<h2>Articles</h2><?php foreach ($lines as $line): ?><article><h3><?= e($line['nom']) ?></h3><p><?= e($line['qte']) ?> × <?= e(number_format((float) $line['prix'], 0, ',', ' ')) ?> Ar</p><p>Sous-total : <?= e(number_format((float) $line['sous_total'], 0, ',', ' ')) ?> Ar</p></article><?php endforeach; ?>
<p><strong>Total : <?= e(number_format((float) $commande['total'], 0, ',', ' ')) ?> Ar</strong></p>
<h2>Historique des statuts</h2><ol><?php foreach ($history as $entry): ?><li><?= e($entry['date']) ?> — <?= e($entry['statut']) ?> (<?= e($entry['auteur']) ?>)</li><?php endforeach; ?></ol>
<?php if (($commande['statut'] ?? '') === 'commandé'): ?><form method="post" action="/mes-commandes/<?= e($commande['id']) ?>/annuler"><?= csrf_field($csrf) ?><button type="submit">Annuler la commande</button></form><?php endif; ?>
<p><a href="/mes-commandes">Retour à mes commandes</a></p>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
