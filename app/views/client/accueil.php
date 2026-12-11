<?php
$items = is_array($items ?? null) ? $items : [];
$cart = is_array($cart ?? null) ? $cart : [];
$categories = is_array($categories ?? null) ? $categories : [];
$title = "Aesthettica — Soins botaniques de saison";
require __DIR__ . '/_header.php';
?>
			<section class="grid grid-cols-1 items-center gap-gutter-xl lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
				<div class="flex max-w-prose flex-col gap-gutter-md">
					<span class="font-mono text-mono-md uppercase tracking-wide text-light-secondary">Nouvelle récolte</span>
					<h1 class="font-headline text-display-lg-mobile text-light-on-surface md:text-display-lg">Soins botaniques de saison</h1>
					<p class="font-body text-body-lg text-light-on-surface-variant">Formules concentrées en actifs méditerranéens, pressées à froid et conditionnées en verre protecteur. Une routine simple, sensorielle et efficace.</p>
					<div class="flex flex-wrap items-center gap-gutter-sm">
						<a href="/produits" class="inline-flex items-center gap-gutter-xs rounded-full bg-light-primary px-gutter-lg py-3 font-body text-label-md text-light-on-primary transition-colors hover:bg-light-primary-container">
							<span class="material-symbols-outlined text-[18px]" aria-hidden="true">spa</span>
							Découvrir le catalogue
						</a>
						<a href="/panier" class="inline-flex items-center gap-gutter-xs rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-lg py-3 font-body text-label-md text-light-on-surface transition-colors hover:border-light-outline">
							<span class="material-symbols-outlined text-[18px]" aria-hidden="true">shopping_bag</span>
							Voir mon panier
						</a>
					</div>
					<div class="flex flex-wrap items-center gap-gutter-lg border-t border-light-outline-variant pt-gutter-md font-body text-body-sm text-light-on-surface-variant">
						<span class="inline-flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[18px] text-light-primary" aria-hidden="true">eco</span> Ingrédients naturels</span>
						<span class="inline-flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[18px] text-light-primary" aria-hidden="true">local_shipping</span> Livraison offerte dès 60 000 Ar</span>
					</div>
				</div>
				<div class="relative overflow-hidden rounded-lg border border-light-outline-variant bg-light-surface-container-low p-gutter-xl">
					<div class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-light-secondary-container/60 blur-2xl" aria-hidden="true"></div>
					<div class="pointer-events-none absolute -bottom-16 -left-10 h-40 w-40 rounded-full bg-light-primary-container/20 blur-2xl" aria-hidden="true"></div>
					<div class="relative flex flex-col gap-gutter-lg">
						<span class="material-symbols-outlined text-[48px] text-light-primary" aria-hidden="true">spa</span>
						<div class="flex flex-col gap-gutter-xs">
							<span class="font-headline text-headline-sm text-light-on-surface">Le rituel Aesthettica</span>
							<p class="font-body text-body-md text-light-on-surface-variant">Nettoyer, hydrater, protéger. Trois gestes essentiels pour une peau lumineuse au fil des saisons.</p>
						</div>
						<ul class="flex flex-col gap-gutter-sm">
							<?php foreach (array_slice($categories, 0, 3) as $category): ?>
								<li>
									<a href="/produits?<?= e(http_build_query(['categorie' => (string) $category['id'], 'page' => 1])) ?>" class="flex items-center justify-between gap-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-3 transition-colors hover:border-light-outline">
										<span class="font-body text-label-lg text-light-on-surface"><?= e($category['nom']) ?></span>
										<span class="material-symbols-outlined text-[18px] text-light-on-surface-variant" aria-hidden="true">arrow_forward</span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
			</section>

			<?php if ($categories !== []): ?>
				<section class="flex flex-col gap-gutter-md" aria-label="Catégories">
					<div class="flex flex-wrap items-end justify-between gap-gutter-sm">
						<h2 class="font-headline text-headline-md text-light-on-surface">Explorer par catégorie</h2>
						<a href="/produits" class="font-body text-label-md text-light-primary hover:underline">Tout voir</a>
					</div>
					<div class="grid grid-cols-2 gap-gutter-sm sm:grid-cols-3 lg:grid-cols-6">
						<?php foreach ($categories as $category): ?>
							<a href="/produits?<?= e(http_build_query(['categorie' => (string) $category['id'], 'page' => 1])) ?>" class="flex flex-col items-center justify-center gap-gutter-xs rounded-lg border border-light-outline-variant bg-light-surface-container-lowest px-gutter-sm py-gutter-lg text-center transition-colors hover:border-light-outline">
								<span class="material-symbols-outlined text-[24px] text-light-secondary" aria-hidden="true">local_florist</span>
								<span class="font-body text-label-md text-light-on-surface"><?= e($category['nom']) ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<section class="flex flex-col gap-gutter-lg" aria-label="Produits récents">
				<div class="flex flex-wrap items-end justify-between gap-gutter-sm">
					<div class="flex flex-col gap-gutter-xs">
						<h2 class="font-headline text-headline-md text-light-on-surface">Produits récents</h2>
						<p class="font-body text-body-sm text-light-on-surface-variant">Une sélection de soins à intégrer dès aujourd'hui dans votre routine.</p>
					</div>
					<a href="/produits" class="inline-flex items-center gap-gutter-xs rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 font-body text-label-md text-light-on-surface transition-colors hover:border-light-outline">
						Tous les soins
						<span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
					</a>
				</div>

				<?php if ($items === []): ?>
					<div class="flex min-h-64 flex-col items-center justify-center gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-low px-gutter-xl py-section text-center">
						<span class="material-symbols-outlined text-[36px] text-light-secondary" aria-hidden="true">spa</span>
						<h3 class="font-headline text-headline-sm text-light-on-surface">La sélection arrive bientôt</h3>
						<p class="max-w-prose font-body text-body-md text-light-on-surface-variant">Nos soins de saison seront bientôt disponibles. Revenez très vite.</p>
					</div>
				<?php else: ?>
					<div class="grid grid-cols-1 items-stretch gap-gutter-lg sm:grid-cols-2 lg:grid-cols-3">
						<?php foreach ($items as $product): ?>
							<?php
							$productId = (int) $product['id'];
							$remaining = max(0, (int) ($product['stock'] ?? 0) - (int) ($cart[$productId] ?? 0));
							$productUrl = '/produits/' . rawurlencode((string) $productId);
							?>
							<article class="flex h-full flex-col justify-between gap-gutter-md overflow-hidden rounded-lg border border-light-outline-variant bg-light-surface-container-lowest p-gutter-md transition-colors hover:border-light-outline">
								<div class="flex flex-col gap-gutter-md">
									<a href="<?= e($productUrl) ?>" class="flex aspect-[3/4] items-center justify-center overflow-hidden rounded-md bg-light-surface-container-low">
										<?php if (!empty($product['image_path'])): ?>
											<img src="<?= e($product['image_path']) ?>" alt="<?= e($product['nom']) ?>" class="h-full w-full object-cover">
										<?php else: ?>
											<span class="font-headline text-headline-sm text-light-secondary"><?= e($product['categorie']) ?></span>
										<?php endif; ?>
									</a>
									<div class="flex flex-col gap-gutter-xs">
										<span class="font-body text-label-md text-light-secondary"><?= e($product['categorie']) ?></span>
										<h3 class="font-headline text-title-lg text-light-on-surface"><a href="<?= e($productUrl) ?>"><?= e($product['nom']) ?></a></h3>
										<p class="line-clamp-2 font-body text-body-sm text-light-on-surface-variant"><?= e($product['description'] ?? '') ?></p>
									</div>
								</div>
								<footer class="flex items-center justify-between gap-gutter-sm border-t border-light-outline-variant pt-gutter-sm">
									<span class="font-body text-title-md text-light-on-surface"><?= $product['prix_actuel'] !== null ? e(number_format((float) $product['prix_actuel'], 0, ',', ' ') . ' Ar') : 'Indisponible' ?></span>
									<?php if ($remaining > 0 && $product['prix_actuel'] !== null): ?>
										<form method="post" action="/panier/ajouter" class="flex items-center gap-gutter-xs" data-cart-add>
											<?= csrf_field($csrf ?? '') ?>
											<input type="hidden" name="id_produit" value="<?= e($productId) ?>">
											<label class="sr-only" for="accueil-quantity-<?= e($productId) ?>">Quantité</label>
											<input id="accueil-quantity-<?= e($productId) ?>" type="number" name="quantite" value="1" min="1" max="<?= e($remaining) ?>" required class="w-14 rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-1 py-2 text-center font-mono text-mono-sm text-light-on-surface">
											<button type="submit" aria-label="Ajouter <?= e($product['nom']) ?> au panier" class="rounded-full bg-light-primary px-gutter-md py-2 font-body text-label-md text-light-on-primary hover:bg-light-primary-container">Ajouter</button>
										</form>
									<?php else: ?>
										<span class="font-body text-label-sm text-light-on-surface-variant">Indisponible</span>
									<?php endif; ?>
								</footer>
							</article>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
<?php require __DIR__ . '/_footer.php'; ?>
