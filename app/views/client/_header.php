<?php
$user = is_array($user ?? null) ? $user : null;
$categories = is_array($categories ?? null) ? $categories : [];
$cartCount = isset($cartCount)
	? max(0, (int) $cartCount)
	: array_sum(array_map('intval', is_array($cart ?? null) ? $cart : []));
$currentPath = (string) ($currentPath ?? '');
$pageTitle = isset($title) && $title !== '' ? (string) $title : "Jardin d'Oranger";
$isProduits = strpos($currentPath, '/produits') === 0;
$isCommandes = strpos($currentPath, '/mes-commandes') === 0;
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($pageTitle) ?></title>
	<link rel="stylesheet" href="/css/global.css">
	<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@400;500;600&amp;family=Inter:wght@400;500;600&amp;family=IBM+Plex+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
</head>
<body class="min-h-screen bg-light-surface text-light-on-surface font-body antialiased">
	<div class="min-h-screen flex flex-col">
		<header class="sticky top-0 z-30 border-b border-light-outline-variant bg-light-surface">
			<div class="mx-auto flex h-20 w-full max-w-[1280px] items-center justify-between gap-gutter-lg px-gutter-md md:px-page-margin">
				<a href="/" class="flex items-center gap-gutter-sm text-light-primary">
					<span class="material-symbols-outlined text-[24px]" aria-hidden="true">spa</span>
					<span class="font-headline text-headline-sm">Jardin d'Oranger</span>
				</a>
				<nav aria-label="Navigation principale" class="hidden items-center gap-gutter-xl md:flex">
					<a href="/produits" <?= $isProduits ? 'aria-current="page"' : '' ?> class="<?= $isProduits ? 'border-b-2 border-light-primary py-1 font-body text-label-lg text-light-primary' : 'py-1 font-body text-label-lg text-light-on-surface-variant transition-colors hover:text-light-on-surface' ?>">Tous les soins</a>
					<?php foreach ($categories as $category): ?>
						<a href="/produits?<?= e(http_build_query(['categorie' => (string) $category['id'], 'page' => 1])) ?>" class="py-1 font-body text-label-lg text-light-on-surface-variant transition-colors hover:text-light-on-surface">
							<?= e($category['nom']) ?>
						</a>
					<?php endforeach; ?>
				</nav>
				<div class="flex items-center gap-gutter-sm">
					<?php if ($user !== null): ?>
						<a href="/mes-commandes" class="hidden rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 text-label-md sm:inline-flex <?= $isCommandes ? 'text-light-primary' : 'text-light-on-surface' ?>">Mes commandes</a>
						<a href="/logout" class="rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 text-label-md text-light-on-surface">Déconnexion</a>
					<?php else: ?>
						<a href="/login" class="rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 text-label-md text-light-on-surface">Connexion</a>
					<?php endif; ?>
					<a href="/panier" aria-label="Panier, <?= e($cartCount) ?> article(s)" class="inline-flex items-center gap-gutter-xs rounded-full bg-light-primary px-gutter-md py-2 text-light-on-primary transition-colors hover:bg-light-primary-container">
						<span class="material-symbols-outlined text-[18px]" aria-hidden="true">shopping_bag</span>
						<span class="font-body text-label-md">Panier</span>
						<span data-cart-count class="rounded-full bg-light-surface-container-lowest px-1.5 py-0.5 font-mono text-mono-sm text-light-primary"><?= e($cartCount) ?></span>
					</a>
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
