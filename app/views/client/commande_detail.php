<?php
$commandeBrute = $commande ?? null;
$commande = $commandeBrute instanceof \flight\util\Collection
	? $commandeBrute->getData()
	: (is_array($commandeBrute) ? $commandeBrute : []);
$lines = is_array($lines ?? null) ? $lines : [];
$history = is_array($history ?? null) ? $history : [];
$csrf = is_string($csrf ?? null) ? $csrf : '';
$title = 'Commande #' . e($commande['id']) . " — Aesthettica";
require __DIR__ . '/_header.php';
?>
<section class="flex flex-col gap-gutter-lg">
	<a href="/mes-commandes" class="font-body text-label-md text-light-primary hover:underline">← Retour à mes
		commandes</a>
	<div class="flex flex-wrap items-end justify-between gap-gutter-md">
		<div class="flex flex-col gap-gutter-xs"><span
				class="font-mono text-mono-sm uppercase tracking-wide text-light-secondary">Récapitulatif de
				commande</span>
			<h1 class="font-headline text-display-lg-mobile text-light-on-surface md:text-display-lg">Commande
				#<?= e($commande['id']) ?></h1>
		</div><span
			class="rounded-full bg-light-surface-container-low px-gutter-md py-2 font-body text-label-md text-light-secondary"><?= e($commande['statut'] ?? 'Inconnu') ?></span>
	</div>
	<div class="grid grid-cols-1 items-start gap-gutter-xl lg:grid-cols-[minmax(0,1fr)_320px]">
		<div class="flex flex-col gap-gutter-xl">
			<section class="flex flex-col gap-gutter-md" aria-labelledby="order-lines-title">
				<h2 id="order-lines-title" class="font-headline text-headline-sm">Articles</h2>
				<div class="flex flex-col divide-y divide-light-outline-variant border-y border-light-outline-variant">
					<?php foreach ($lines as $line): ?>
						<article class="flex flex-wrap items-center justify-between gap-gutter-md py-gutter-md">
							<div>
								<h3 class="font-headline text-title-md text-light-on-surface"><?= e($line['nom']) ?></h3>
								<p class="font-body text-body-sm text-light-on-surface-variant"><?= e($line['qte']) ?> ×
									<?= e(number_format((float) $line['prix'], 0, ',', ' ')) ?> Ar</p>
							</div><span
								class="font-body text-title-md text-light-on-surface"><?= e(number_format((float) $line['sous_total'], 0, ',', ' ')) ?>
								Ar</span>
						</article><?php endforeach; ?>
				</div>
			</section>
			<section class="flex flex-col gap-gutter-md" aria-labelledby="order-history-title">
				<h2 id="order-history-title" class="font-headline text-headline-sm">Historique des statuts</h2>
				<?php if ($history === []): ?>
					<p class="font-body text-body-md text-light-on-surface-variant">Aucun événement à afficher.</p>
				<?php else: ?>
					<ol class="flex flex-col border-l border-light-outline-variant pl-gutter-lg">
						<?php foreach ($history as $entry): ?>
							<li
								class="relative flex flex-col gap-1 border-b border-light-outline-variant py-gutter-sm before:absolute before:-left-[25px] before:top-5 before:h-2 before:w-2 before:rounded-full before:bg-light-secondary">
								<span
									class="font-body text-label-md text-light-on-surface"><?php if (!empty($entry['ancien_statut'])): ?><?= e($entry['ancien_statut']) ?> → <?php endif; ?><?= e($entry['nouveau_statut']) ?></span><span
									class="font-body text-body-sm text-light-on-surface-variant"><?= e($entry['date']) ?> ·
									<?= e($entry['auteur']) ?></span></li><?php endforeach; ?>
					</ol><?php endif; ?>
			</section>
		</div>
		<aside
			class="flex flex-col gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-low p-gutter-lg">
			<div><span class="font-body text-label-sm text-light-on-surface-variant">Date de commande</span>
				<p class="font-body text-body-md text-light-on-surface"><?= e($commande['date']) ?></p>
			</div>
			<div
				class="flex items-center justify-between border-t border-light-outline-variant pt-gutter-md font-body text-title-md">
				<span>Total</span><strong><?= e(number_format((float) $commande['total'], 0, ',', ' ')) ?> Ar</strong>
			</div><?php if (($commande['statut'] ?? '') === 'commandé'): ?>
				<form method="post" action="/mes-commandes/<?= e($commande['id']) ?>/annuler">
					<?= csrf_field($csrf) ?><button type="submit"
						class="w-full rounded-full border border-light-outline-variant px-gutter-lg py-2.5 font-body text-label-md text-light-on-surface hover:border-light-outline">Annuler
						la commande</button></form><?php endif; ?>
		</aside>
	</div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
