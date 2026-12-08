<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<h1>Produits de soin</h1>
<form method="get" action="/produits">
<label>Recherche<input name="q" value="<?= e($filters['q']) ?>"></label>
<label>Catégorie<select name="categorie"><option value="">Toutes</option><?php foreach ($categories as $category): ?><option value="<?= e($category['id']) ?>" <?= (string) $filters['categorie'] === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option><?php endforeach; ?></select></label>
<label>Prix minimum<input type="number" min="0" step="any" name="prix_min" value="<?= e($filters['prix_min']) ?>"></label>
<label>Prix maximum<input type="number" min="0" step="any" name="prix_max" value="<?= e($filters['prix_max']) ?>"></label><button>Filtrer</button></form>
<p><?= e($total) ?> produit(s)</p>
<?php if (!$items): ?><p>Aucun produit ne correspond à votre recherche.</p><?php endif; ?>
<?php foreach ($items as $product): ?><article>
<?php if (!empty($product['image_path'])): ?><img src="<?= e($product['image_path']) ?>" alt="<?= e($product['nom']) ?>" width="120"><?php endif; ?>
<h2><?= e($product['nom']) ?></h2><p><?= e($product['categorie']) ?></p>
<?php if ($product['prix_actuel'] !== null): ?><p><?= e(number_format((float) $product['prix_actuel'], 0, ',', ' ')) ?> Ar</p><?php else: ?><p>Prix indisponible</p><?php endif; ?>
<a href="/produits/<?= e($product['id']) ?>?<?= e(http_build_query($filters)) ?>">Voir</a></article><?php endforeach; ?>
<nav aria-label="Pagination"><?php for ($n = 1; $n <= $pages; $n++): $query = array_merge($filters, ['page' => $n]); ?><a href="/produits?<?= e(http_build_query($query)) ?>" <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a><?php endfor; ?></nav>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
