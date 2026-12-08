<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<p><a href="/">Accueil</a> &gt; <a href="/produits?categorie=<?= e($product['id_categorie']) ?>"><?= e($product['categorie']) ?></a> &gt; <?= e($product['nom']) ?></p>
<article><?php if (!empty($product['image_path'])): ?><img src="<?= e($product['image_path']) ?>" alt="<?= e($product['nom']) ?>" width="240"><?php endif; ?><h1><?= e($product['nom']) ?></h1><p><?= nl2br(e($product['description'] ?? '')) ?></p><p>Catégorie : <?= e($product['categorie']) ?></p><p>Prix : <?= $product['prix_actuel'] !== null ? e(number_format((float) $product['prix_actuel'], 0, ',', ' ') . ' Ar') : 'Indisponible' ?></p><p>Stock disponible : <?= e($product['stock'] ?? 0) ?></p></article>
<p><a href="/produits<?= !empty($backQuery) ? '?' . e($backQuery) : '' ?>">Retour aux produits</a></p>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
