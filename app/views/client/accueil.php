<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<h1>Soins skincare</h1><p>Découvrez notre sélection de produits.</p>
<h2>Catégories</h2><ul><?php foreach ($categories as $category): ?><li><a href="/produits?categorie=<?= e($category['id']) ?>"><?= e($category['nom']) ?></a></li><?php endforeach; ?></ul>
<h2>Produits récents</h2><?php foreach ($items as $product): ?><article><h3><?= e($product['nom']) ?></h3><p><?= e($product['categorie']) ?> · <?= $product['prix_actuel'] !== null ? e(number_format((float) $product['prix_actuel'], 0, ',', ' ') . ' Ar') : 'Prix indisponible' ?></p><a href="/produits/<?= e($product['id']) ?>">Voir</a></article><?php endforeach; ?>
<p><a href="/produits">Tous les produits</a></p>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
