<?php
$user = is_array($user ?? null) ? $user : null;
$cart = is_array($cart ?? null) ? $cart : [];
$filters = is_array($filters ?? null) ? $filters : ['q' => '', 'categorie' => '', 'prix_min' => '', 'prix_max' => ''];
$items = is_array($items ?? null) ? $items : [];
$categories = is_array($categories ?? null) ? $categories : [];
$total = max(0, (int) ($total ?? 0));
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$cartCount = array_sum(array_map('intval', $cart));
$csrf = is_string($csrf ?? null) ? $csrf : '';
$gridItems = count($items) > 1 ? array_slice($items, 2) : $items;
$selectedCategory = (string) ($filters['categorie'] ?? '');
$filterQuery = static function (array $changes = []) use ($filters): string {
		return http_build_query(array_merge($filters, $changes));
};
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Catalogue des produits — Aesthettica</title>
	<link rel="stylesheet" href="/css/global.css">
</head>
<body class="min-h-screen bg-light-surface text-light-on-surface font-body antialiased">
	<div class="min-h-screen flex flex-col">
		<header class="sticky top-0 z-30 border-b border-light-outline-variant bg-light-surface">
			<div class="mx-auto flex h-20 w-full max-w-[1280px] items-center justify-between gap-gutter-lg px-gutter-md md:px-page-margin">
				<a href="/" class="flex items-center gap-gutter-sm text-light-primary">
					<span class="material-symbols-outlined text-[24px]" aria-hidden="true">spa</span>
					<span class="font-headline text-headline-sm">Aesthettica</span>
				</a>
				<nav aria-label="Navigation principale" class="hidden items-center gap-gutter-xl md:flex">
					<a href="/produits" aria-current="page" class="border-b-2 border-light-primary py-1 font-body text-label-lg text-light-primary">Tous les soins</a>
					<?php foreach ($categories as $category): ?>
						<a href="/produits?<?= e($filterQuery(['categorie' => (string) $category['id'], 'page' => 1])) ?>" class="py-1 font-body text-label-lg text-light-on-surface-variant transition-colors hover:text-light-on-surface">
							<?= e($category['nom']) ?>
						</a>
					<?php endforeach; ?>
				</nav>
				<div class="flex items-center gap-gutter-sm">
					<?php if ($user !== null): ?>
						<a href="/mes-commandes" class="hidden rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 text-label-md text-light-on-surface sm:inline-flex">Mes commandes</a>
						<form method="post" action="/logout" class="inline-flex">
							<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
							<button type="submit" class="rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 text-label-md text-light-on-surface">Déconnexion</button>
						</form>
					<?php else: ?>
						<a href="/login" class="rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 text-label-md text-light-on-surface">Connexion</a>
					<?php endif; ?>
					<a href="/panier" aria-label="Panier, <?= e($cartCount) ?> article(s)" class="inline-flex items-center gap-gutter-xs rounded-full bg-light-primary px-gutter-md py-2 text-light-on-primary transition-colors hover:bg-light-primary-container">
						<span class="material-symbols-outlined text-[18px]" aria-hidden="true">shopping_bag</span>
						<span class="font-body text-label-md">Panier</span>
						<span data-cart-count class="rounded-full bg-light-surface-container-lowest px-1.5 py-0.5 font-mono text-mono-sm text-light-primary"><?= e($cartCount) ?></span>
					</a>
					<?php if ($user !== null): ?>
						<a href="/mon-compte" aria-label="Profil de <?= e($user['nom'] ?? 'utilisateur') ?>" class="inline-flex max-w-[180px] items-center gap-gutter-xs truncate rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 text-label-md text-light-on-surface transition-colors hover:bg-light-surface-container-low">
							<span class="material-symbols-outlined text-[18px]" aria-hidden="true">person</span>
							<span class="truncate"><?= e($user['nom'] ?? 'Mon profil') ?></span>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</header>
		<div id="cart-feedback" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>

		<main class="mx-auto flex w-full max-w-[1280px] flex-1 flex-col gap-section px-gutter-md pb-24 pt-gutter-xl md:px-page-margin">
			<?php if (is_array($flashMessage ?? null)): ?>
				<div role="status" class="rounded-md border border-light-outline-variant bg-light-surface-container-low px-gutter-lg py-gutter-md text-body-md">
					<?= e($flashMessage['message'] ?? '') ?>
				</div>
			<?php endif; ?>

			<section class="flex flex-col gap-gutter-lg">
				<div class="flex flex-col justify-between gap-gutter-md md:flex-row md:items-end">
					<div class="flex max-w-prose flex-col gap-gutter-xs">
						<h1 class="font-headline text-display-lg-mobile text-light-on-surface md:text-display-lg">Soins botaniques de saison</h1>
					</div>
					<span class="font-mono text-mono-md text-light-on-surface-variant"><?= e($total) ?> soin<?= (int) $total === 1 ? '' : 's' ?> disponible<?= (int) $total === 1 ? '' : 's' ?></span>
				</div>

				<form method="get" action="/produits" class="grid grid-cols-1 gap-gutter-sm border-y border-light-outline-variant py-gutter-md sm:grid-cols-2 lg:grid-cols-[minmax(220px,1fr)_180px_140px_140px_auto]">
					<label class="flex flex-col gap-gutter-xs font-body text-label-md text-light-on-surface">
						Rechercher un soin
						<input type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Sérum, crème, actif..." class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
					</label>
					<label class="flex flex-col gap-gutter-xs font-body text-label-md text-light-on-surface">
						Catégorie
						<select name="categorie" class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
							<option value="">Toutes</option>
							<?php foreach ($categories as $category): ?>
								<option value="<?= e($category['id']) ?>" <?= $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="flex flex-col gap-gutter-xs font-body text-label-md text-light-on-surface">
						Prix minimum
						<input type="number" min="0" step="any" name="prix_min" value="<?= e($filters['prix_min'] ?? '') ?>" class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
					</label>
					<label class="flex flex-col gap-gutter-xs font-body text-label-md text-light-on-surface">
						Prix maximum
						<input type="number" min="0" step="any" name="prix_max" value="<?= e($filters['prix_max'] ?? '') ?>" class="w-full rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2.5 font-body text-body-md text-light-on-surface focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary">
					</label>
					<button type="submit" class="self-end rounded-full bg-light-primary px-gutter-lg py-3 font-body text-label-md text-light-on-primary transition-colors hover:bg-light-primary-container">Filtrer</button>
				</form>

				<div class="flex flex-wrap items-center gap-gutter-sm" role="group" aria-label="Filtrer par catégorie">
					<a href="/produits?<?= e($filterQuery(['categorie' => '', 'page' => 1])) ?>" class="rounded-full px-gutter-md py-2 font-body text-label-md <?= $selectedCategory === '' ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface' ?>">Tous les soins</a>
					<?php foreach ($categories as $category): ?>
						<?php $isSelected = $selectedCategory === (string) $category['id']; ?>
						<a href="/produits?<?= e($filterQuery(['categorie' => (string) $category['id'], 'page' => 1])) ?>" aria-pressed="<?= $isSelected ? 'true' : 'false' ?>" class="rounded-full px-gutter-md py-2 font-body text-label-md <?= $isSelected ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface' ?>">
							<?= e($category['nom']) ?>
						</a>
					<?php endforeach; ?>
				</div>
			</section>

			<?php if ($items === []): ?>
				<section class="flex min-h-64 flex-col items-center justify-center gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-low px-gutter-xl py-section text-center">
					<span class="material-symbols-outlined text-[36px] text-light-secondary" aria-hidden="true">spa</span>
					<h2 class="font-headline text-headline-sm text-light-on-surface">Aucun soin trouvé</h2>
					<p class="max-w-prose font-body text-body-md text-light-on-surface-variant">Essaie de modifier tes filtres ou affiche à nouveau toute la sélection.</p>
					<a href="/produits" class="rounded-full bg-light-primary px-gutter-lg py-2.5 font-body text-label-md text-light-on-primary">Voir tous les soins</a>
				</section>
			<?php else: ?>
				<?php if (count($items) > 1): ?>
					<section aria-label="Sélection de soins" class="grid grid-cols-1 items-stretch gap-gutter-lg md:grid-cols-2">
						<?php foreach (array_slice($items, 0, 2) as $product): ?>
							<?php
							$productId = (int) $product['id'];
							$remaining = max(0, (int) ($product['stock'] ?? 0) - (int) ($cart[$productId] ?? 0));
							$productUrl = '/produits/' . rawurlencode((string) $productId) . '?' . http_build_query($filters);
							?>
							<article class="grid grid-cols-1 overflow-hidden rounded-lg border border-light-outline-variant bg-light-surface-container-lowest sm:grid-cols-12">
								<a href="<?= e($productUrl) ?>" class="block min-h-64 bg-light-surface-container-low sm:col-span-6">
									<?php if (!empty($product['image_path'])): ?>
										<img src="<?= e($product['image_path']) ?>" alt="<?= e($product['nom']) ?>" class="h-full min-h-64 w-full object-cover">
									<?php else: ?>
										<span class="flex h-full min-h-64 items-center justify-center font-headline text-headline-sm text-light-secondary"><?= e($product['categorie']) ?></span>
									<?php endif; ?>
								</a>
								<div class="flex flex-col justify-between gap-gutter-md p-gutter-lg sm:col-span-6">
									<div class="flex flex-col gap-gutter-sm">
										<span class="font-body text-label-md text-light-secondary"><?= e($product['categorie']) ?></span>
										<h2 class="font-headline text-title-lg text-light-on-surface"><a href="<?= e($productUrl) ?>"><?= e($product['nom']) ?></a></h2>
										<p class="line-clamp-3 font-body text-body-md text-light-on-surface-variant"><?= e($product['description'] ?? '') ?></p>
									</div>
									<div class="flex items-center justify-between gap-gutter-sm border-t border-light-outline-variant pt-gutter-md">
										<span class="font-body text-title-lg text-light-on-surface"><?= $product['prix_actuel'] !== null ? e(number_format((float) $product['prix_actuel'], 0, ',', ' ') . ' Ar') : 'Prix indisponible' ?></span>
										<?php if ($remaining > 0 && $product['prix_actuel'] !== null): ?>
											<form method="post" action="/panier/ajouter" class="flex items-center gap-gutter-xs" data-cart-add>
												<?= csrf_field($csrf) ?>
												<input type="hidden" name="id_produit" value="<?= e($productId) ?>">
												<label class="sr-only" for="featured-quantity-<?= e($productId) ?>">Quantité</label>
												<input id="featured-quantity-<?= e($productId) ?>" type="number" name="quantite" value="1" min="1" max="<?= e($remaining) ?>" required class="w-16 rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-2 py-2 text-center font-mono text-mono-sm text-light-on-surface">
												<button type="submit" class="rounded-full bg-light-primary px-gutter-md py-2.5 font-body text-label-md text-light-on-primary hover:bg-light-primary-container">Ajouter</button>
											</form>
										<?php else: ?>
											<span class="font-body text-label-md text-light-on-surface-variant">Indisponible</span>
										<?php endif; ?>
									</div>
								</div>
							</article>
						<?php endforeach; ?>
					</section>
				<?php endif; ?>

				<section aria-label="Catalogue complet" class="flex flex-col gap-gutter-lg">
					<div class="grid grid-cols-1 items-stretch gap-gutter-lg sm:grid-cols-2 lg:grid-cols-4">
						<?php foreach ($gridItems as $product): ?>
							<?php
							$productId = (int) $product['id'];
							$remaining = max(0, (int) ($product['stock'] ?? 0) - (int) ($cart[$productId] ?? 0));
							$productUrl = '/produits/' . rawurlencode((string) $productId) . '?' . http_build_query($filters);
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
										<h2 class="font-headline text-title-lg text-light-on-surface"><a href="<?= e($productUrl) ?>"><?= e($product['nom']) ?></a></h2>
										<p class="line-clamp-2 font-body text-body-sm text-light-on-surface-variant"><?= e($product['description'] ?? '') ?></p>
									</div>
								</div>
								<footer class="flex items-center justify-between gap-gutter-sm border-t border-light-outline-variant pt-gutter-sm">
									<span class="font-body text-title-md text-light-on-surface"><?= $product['prix_actuel'] !== null ? e(number_format((float) $product['prix_actuel'], 0, ',', ' ') . ' Ar') : 'Indisponible' ?></span>
									<?php if ($remaining > 0 && $product['prix_actuel'] !== null): ?>
										<form method="post" action="/panier/ajouter" data-cart-add>
											<?= csrf_field($csrf) ?>
											<input type="hidden" name="id_produit" value="<?= e($productId) ?>">
											  <label class="sr-only" for="quantity-<?= e($productId) ?>">Quantité</label>
											  <input id="quantity-<?= e($productId) ?>" type="number" name="quantite" value="1" min="1" max="<?= e($remaining) ?>" required class="w-14 rounded-md border border-light-outline-variant bg-light-surface-container-lowest px-1 py-2 text-center font-mono text-mono-sm text-light-on-surface">
											<button type="submit" aria-label="Ajouter <?= e($product['nom']) ?> au panier" class="rounded-full bg-light-primary px-gutter-md py-2 font-body text-label-md text-light-on-primary hover:bg-light-primary-container">Ajouter</button>
										</form>
									<?php else: ?>
										<span class="font-body text-label-sm text-light-on-surface-variant">Indisponible</span>
									<?php endif; ?>
								</footer>
							</article>
						<?php endforeach; ?>
					</div>
				</section>

				<?php if ($pages > 1): ?>
					<nav aria-label="Pagination" class="flex flex-wrap items-center justify-center gap-gutter-sm">
						<?php for ($n = 1; $n <= $pages; $n++): ?>
							<a href="/produits?<?= e($filterQuery(['page' => $n])) ?>" <?= $n === (int) $page ? 'aria-current="page"' : '' ?> class="inline-flex h-10 min-w-10 items-center justify-center rounded-full px-gutter-md font-mono text-mono-md <?= $n === (int) $page ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface' ?>"><?= e($n) ?></a>
						<?php endfor; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</main>

		<footer class="mt-auto border-t border-light-outline-variant bg-light-surface-container-low">
			<div class="mx-auto flex w-full max-w-[1280px] flex-col justify-between gap-gutter-md px-gutter-md py-gutter-xl md:flex-row md:items-center md:px-page-margin">
				<div>
					<span class="font-headline text-headline-sm text-light-primary">Aesthettica</span>
					<p class="font-body text-body-sm text-light-on-surface-variant">Soins botaniques formulés en France · Livraison offerte dès 60 000 Ar</p>
				</div>
				<nav aria-label="Informations" class="flex flex-wrap gap-gutter-lg font-body text-label-md text-light-on-surface-variant">
					<a href="#contact">Contact</a>
					<a href="#livraison">Livraison et retours</a>
				</nav>
			</div>
		</footer>
	</div>
	<script src="/js/cart.js" defer></script>
</body>
</html>
