<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Produit introuvable — Aesthettica</title>
	<link rel="stylesheet" href="/css/global.css">
	<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@400;500;600&amp;family=Inter:wght@400;500;600&amp;family=IBM+Plex+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
</head>
<body class="min-h-screen bg-light-surface text-light-on-surface font-body antialiased">
	<div class="flex min-h-screen flex-col">
		<header class="border-b border-light-outline-variant bg-light-surface">
			<div class="mx-auto flex h-20 w-full max-w-[1280px] items-center justify-between gap-gutter-lg px-gutter-md md:px-page-margin">
				<a href="/" class="flex items-center gap-gutter-sm text-light-primary">
					<span class="material-symbols-outlined text-[24px]" aria-hidden="true">spa</span>
					<span class="font-headline text-headline-sm">Aesthettica</span>
				</a>
				<!-- <a href="/produits" class="font-body text-label-md text-light-on-surface-variant transition-colors hover:text-light-primary">Tous les soins</a> -->
			</div>
		</header>

		<main class="mx-auto grid w-full max-w-[1280px] flex-1 items-center gap-gutter-xl px-gutter-md py-section md:grid-cols-2 md:px-page-margin">
			<section class="flex flex-col items-start gap-gutter-md">
				<p class="inline-flex items-center gap-gutter-xs rounded-full border border-light-outline-variant bg-light-surface-container-low px-gutter-md py-2 font-mono text-mono-sm uppercase text-light-secondary"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">search_off</span>Erreur 404 · Produit introuvable</p>
				<h1 class="max-w-prose font-headline text-display-lg-mobile text-light-on-surface md:text-display-lg">La ressource demandée est introuvable.</h1>
				<p class="max-w-prose font-body text-body-lg text-light-on-surface-variant">Le produit demandé est indisponible ou son adresse a changé. Parcourez le catalogue pour découvrir les soins botaniques disponibles.</p>
				<div class="mt-gutter-sm flex flex-wrap items-center gap-gutter-sm">
					<a href="/produits" class="inline-flex items-center gap-gutter-xs rounded-full border border-light-outline-variant bg-light-surface-container-lowest px-gutter-lg py-3 font-body text-label-md text-light-on-surface transition-colors hover:border-light-outline">
						<span class="material-symbols-outlined text-[18px]" aria-hidden="true">spa</span>
						Découvrir les soins
						<span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
					</a>
					<a href="/produits" class="font-body text-label-md text-light-on-surface-variant underline underline-offset-4 transition-colors hover:text-light-primary">Retour au catalogue</a>
				</div>
			</section>

			<aside aria-label="Aesthettica, une parenthèse botanique" class="relative flex min-h-64 flex-col items-center justify-center gap-gutter-md overflow-hidden rounded-lg border border-light-outline-variant bg-light-primary px-gutter-lg py-section text-light-on-primary">
				<div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-light-secondary-container/60 blur-2xl" aria-hidden="true"></div>
				<div class="pointer-events-none absolute -bottom-16 -left-10 h-48 w-48 rounded-full bg-light-primary-container blur-2xl" aria-hidden="true"></div>
				<div class="relative flex flex-col items-center gap-gutter-md text-center">
					<span class="font-mono text-mono-sm uppercase tracking-wide text-light-on-primary">Aesthettica · soins botaniques</span>
					<span class="material-symbols-outlined text-[40px]" aria-hidden="true">spa</span>
					<span class="font-headline text-display-lg-mobile md:text-display-lg" aria-hidden="true">404</span>
					<span class="max-w-prose border-t border-light-on-primary/30 pt-gutter-md font-body text-body-md">Votre prochaine découverte vous attend dans le catalogue.</span>
				</div>
			</aside>
		</main>

		<footer class="border-t border-light-outline-variant bg-light-surface-container-low">
			<div class="mx-auto flex w-full max-w-[1280px] flex-col gap-gutter-xs px-gutter-md py-gutter-lg md:px-page-margin">
				<span class="font-headline text-headline-sm text-light-primary">Aesthettica</span>
				<p class="font-body text-body-sm text-light-on-surface-variant">Soins botaniques formulés en France · Livraison offerte dès 60 000 Ar</p>
			</div>
		</footer>
	</div>
</body>
</html>
