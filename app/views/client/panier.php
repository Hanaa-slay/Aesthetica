<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<h1>Mon panier</h1>
<?php if ($lines === []): ?><p>Votre panier est vide.</p><p><a href="/produits">Voir les produits</a></p>
<?php else: ?>
<?php foreach ($lines as $line): $product = $line['produit']; ?><article>
<?php if ($product !== null): ?><h2><?= e($product['nom']) ?></h2><p>Prix unitaire : <?= e(number_format($line['prix'], 0, ',', ' ')) ?> Ar</p><p>Sous-total : <?= e(number_format($line['sous_total'], 0, ',', ' ')) ?> Ar</p><p>Stock disponible : <?= e($line['stock']) ?></p>
<form method="post" action="/panier/modifier"><?= csrf_field($csrf) ?><input type="hidden" name="id_produit" value="<?= e($line['id']) ?>"><label>Quantité <input type="number" name="quantite" min="1" max="<?= e($line['stock']) ?>" value="<?= e($line['quantite']) ?>" required></label><button type="submit">Modifier</button></form>
<?php else: ?><p>Ce produit n’est plus disponible.</p><?php endif; ?>
<form method="post" action="/panier/retirer"><?= csrf_field($csrf) ?><input type="hidden" name="id_produit" value="<?= e($line['id']) ?>"><button type="submit">Retirer</button></form></article><?php endforeach; ?>
<p><strong>Total : <?= e(number_format($total, 0, ',', ' ')) ?> Ar</strong></p>
<form method="post" action="/panier/vider"><?= csrf_field($csrf) ?><button type="submit">Vider le panier</button></form>
<p><a href="/panier/valider">Continuer vers le paiement</a></p>
<?php endif; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
