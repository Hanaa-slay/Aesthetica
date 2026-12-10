<?php
$lines = is_array($lines ?? null) ? $lines : [];
$total = max(0, (int) ($total ?? 0));
$csrf = is_string($csrf ?? null) ? $csrf : '';
$title = "Mon panier — Jardin d'Oranger";
$cart = [];
require __DIR__ . '/_header.php';
?>
<section class="flex flex-col gap-gutter-lg">
	<div class="flex flex-wrap items-end justify-between gap-gutter-sm">
		<div class="flex flex-col gap-gutter-xs"><span
				class="font-mono text-mono-sm uppercase tracking-wide text-light-secondary">Votre sélection</span>
			<h1 class="font-headline text-display-lg-mobile text-light-on-surface md:text-display-lg">Mon panier</h1>
		</div>
		<a href="/produits" class="font-body text-label-md text-light-primary hover:underline">Continuer mes achats
			→</a>
	</div>
	<?php if ($lines === []): ?>
		<div
			class="flex min-h-64 flex-col items-center justify-center gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-low px-gutter-xl py-section text-center">
			<span class="material-symbols-outlined text-[36px] text-light-secondary" aria-hidden="true">shopping_bag</span>
			<h2 class="font-headline text-headline-sm text-light-on-surface">Votre panier est vide</h2>
			<p class="max-w-prose font-body text-body-md text-light-on-surface-variant">Découvrez nos soins botaniques et
				composez votre routine.</p><a href="/produits"
				class="rounded-full bg-light-primary px-gutter-lg py-2.5 font-body text-label-md text-light-on-primary">Voir
				les soins</a>
		</div>
	<?php else: ?>
		<div class="grid grid-cols-1 items-start gap-gutter-xl lg:grid-cols-[minmax(0,1fr)_360px]">
			<div class="flex flex-col divide-y divide-light-outline-variant border-y border-light-outline-variant">
				<?php foreach ($lines as $line):
					$product = $line['produit']; ?>
					<article class="grid grid-cols-1 gap-gutter-md py-gutter-lg sm:grid-cols-[120px_minmax(0,1fr)]">
						<?php if ($product !== null): ?>
							<a href="/produits/<?= e($line['id']) ?>"
								class="flex aspect-square items-center justify-center overflow-hidden rounded-md bg-light-surface-container-low">
								<?php if (!empty($product['image_path'])): ?><img src="<?= e($product['image_path']) ?>"
										alt="<?= e($product['nom']) ?>" class="h-full w-full object-cover"><?php else: ?><span
										class="font-headline text-title-md text-light-secondary"><?= e($product['categorie']) ?></span><?php endif; ?>
							</a>
							<div class="flex flex-col justify-between gap-gutter-md">
								<div class="flex flex-wrap items-start justify-between gap-gutter-sm">
									<div><span
											class="font-body text-label-sm text-light-secondary"><?= e($product['categorie']) ?></span>
										<h2 class="font-headline text-title-lg text-light-on-surface"><a
												href="/produits/<?= e($line['id']) ?>"><?= e($product['nom']) ?></a></h2>
										<p class="font-body text-body-sm text-light-on-surface-variant">
											<?= e(number_format($line['prix'], 0, ',', ' ')) ?> Ar l’unité</p>
									</div><span
										class="font-body text-title-md text-light-on-surface"><?= e(number_format($line['sous_total'], 0, ',', ' ')) ?>
										Ar</span>
								</div>
								<div class="flex flex-wrap items-end justify-between gap-gutter-sm">
									<form method="post" action="/panier/modifier" class="flex items-end gap-gutter-xs">
										<?= csrf_field($csrf) ?><input type="hidden" name="id_produit"
											value="<?= e($line['id']) ?>"><label for="cart-quantity-<?= e($line['id']) ?>"
											class="flex flex-col gap-gutter-xs font-body text-label-sm text-light-on-surface">Quantité
											(stock : <?= e($line['stock']) ?>)<input id="cart-quantity-<?= e($line['id']) ?>"
												type="number" name="quantite" min="1" max="<?= e($line['stock']) ?>"
												value="<?= e($line['quantite']) ?>" required
												class="w-20 rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-2 py-2 text-center font-mono text-mono-sm"></label><button
											type="submit"
											class="rounded-full border border-light-outline-variant px-gutter-md py-2 font-body text-label-sm hover:border-light-outline">Modifier</button>
									</form>
									<form method="post" action="/panier/retirer"><?= csrf_field($csrf) ?><input type="hidden"
											name="id_produit" value="<?= e($line['id']) ?>"><button type="submit"
											class="font-body text-label-sm text-light-on-surface-variant underline hover:text-light-primary">Retirer</button>
									</form>
								</div>
							</div>
						<?php else: ?>
							<div class="flex items-center justify-between sm:col-span-2">
								<p class="font-body text-body-md text-light-on-surface-variant">Ce produit n’est plus disponible.
								</p>
								<form method="post" action="/panier/retirer"><?= csrf_field($csrf) ?><input type="hidden"
										name="id_produit" value="<?= e($line['id']) ?>"><button type="submit"
										class="font-body text-label-sm underline">Retirer</button></form>
							</div><?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
			<aside
				class="flex flex-col gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-low p-gutter-lg">
				<h2 class="font-headline text-headline-sm">Récapitulatif</h2>
				<div
					class="flex items-center justify-between border-t border-light-outline-variant pt-gutter-md font-body text-title-md">
					<span>Total</span><strong><?= e(number_format($total, 0, ',', ' ')) ?> Ar</strong></div>
				<p class="font-body text-body-sm text-light-on-surface-variant">Livraison offerte dès 60 000 Ar.</p><a
					href="/panier/valider"
					class="rounded-full bg-light-primary px-gutter-lg py-3 text-center font-body text-label-md text-light-on-primary hover:bg-light-primary-container">Continuer
					vers le paiement</a>
				<form method="post" action="/panier/vider"><?= csrf_field($csrf) ?><button type="submit"
						class="w-full rounded-full border border-light-outline-variant px-gutter-lg py-2.5 font-body text-label-md hover:border-light-outline">Vider
						le panier</button></form>
			</aside>
		</div>
	<?php endif; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>