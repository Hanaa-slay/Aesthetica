<?php
$product = array_replace([
	'id' => 0,
	'id_categorie' => 0,
	'nom' => 'Soin botanique',
	'categorie' => 'Soins',
	'description' => '',
	'prix_actuel' => null,
	'image_path' => null,
], is_array($product ?? null) ? $product : []);
$title = e($product['nom']) . " — Aesthettica";
require __DIR__ . '/_header.php';
$productId = (int) $product['id'];
$remaining = max(0, (int) ($remainingStock ?? 0));
?>
			<nav aria-label="Fil d’Ariane" class="font-body text-body-sm text-light-on-surface-variant">
				<a href="/" class="hover:text-light-primary">Accueil</a><span class="px-2" aria-hidden="true">/</span>
				<a href="/produits?categorie=<?= e($product['id_categorie']) ?>" class="hover:text-light-primary"><?= e($product['categorie']) ?></a><span class="px-2" aria-hidden="true">/</span>
				<span aria-current="page" class="text-light-on-surface"><?= e($product['nom']) ?></span>
			</nav>
			<section class="grid grid-cols-1 gap-gutter-xl md:grid-cols-2 md:items-start">
				<div class="flex aspect-[4/5] items-center justify-center overflow-hidden rounded-lg border border-light-outline-variant bg-light-surface-container-low">
					<?php if (!empty($product['image_path'])): ?>
						<img src="<?= e($product['image_path']) ?>" alt="<?= e($product['nom']) ?>" class="h-full w-full object-cover">
					<?php else: ?>
						<span class="font-headline text-headline-md text-light-secondary"><?= e($product['categorie']) ?></span>
					<?php endif; ?>
				</div>
				<div class="flex flex-col gap-gutter-lg">
					<div class="flex flex-col gap-gutter-sm">
						<span class="font-body text-label-md text-light-secondary"><?= e($product['categorie']) ?></span>
						<h1 class="font-headline text-display-lg-mobile text-light-on-surface md:text-display-lg"><?= e($product['nom']) ?></h1>
						<div class="flex flex-col gap-1"><span class="font-body text-label-sm text-light-on-surface-variant">Prix</span><p class="font-body text-headline-md text-light-on-surface"><?= $product['prix_actuel'] !== null ? e(number_format((float) $product['prix_actuel'], 0, ',', ' ') . ' Ar') : 'Prix indisponible' ?></p></div>
					</div>
					<p class="whitespace-pre-line font-body text-body-lg text-light-on-surface-variant"><?= e($product['description'] ?? '') ?></p>
					<div class="flex items-center gap-gutter-xs border-y border-light-outline-variant py-gutter-md font-body text-label-md <?= $remaining > 0 ? 'text-light-secondary' : 'text-light-on-surface-variant' ?>">
						<span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= $remaining > 0 ? 'check_circle' : 'do_not_disturb_on' ?></span>
						<?= $remaining > 0 ? 'En stock · ' . e($remaining) . ' disponible(s)' : 'Stock indisponible ou quantité maximale déjà dans votre panier.' ?>
					</div>
					<?php if ($remaining > 0 && $product['prix_actuel'] !== null): ?>
						<form method="post" action="/panier/ajouter" class="flex flex-wrap items-end gap-gutter-sm" data-cart-add>
							<?= csrf_field($csrf ?? '') ?>
							<input type="hidden" name="id_produit" value="<?= e($productId) ?>">
							<label class="flex flex-col gap-gutter-xs font-body text-label-md text-light-on-surface" for="detail-quantity">Quantité
								<input id="detail-quantity" type="number" name="quantite" value="1" min="1" max="<?= e($remaining) ?>" required class="w-24 rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-3 text-center font-mono text-mono-md text-light-on-surface">
							</label>
							<button type="submit" class="inline-flex items-center gap-gutter-xs rounded-full bg-light-primary px-gutter-lg py-3 font-body text-label-md text-light-on-primary transition-colors hover:bg-light-primary-container"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">shopping_bag</span>Ajouter au panier</button>
						</form>
					<?php endif; ?>
					<a href="/produits<?= !empty($backQuery) ? '?' . e($backQuery) : '' ?>" class="font-body text-label-md text-light-primary hover:underline">← Retour aux soins</a>
				</div>
			</section>
<?php require __DIR__ . '/_footer.php'; ?>
