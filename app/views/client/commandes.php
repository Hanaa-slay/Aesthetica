<?php
$items = is_array($items ?? null) ? $items : [];
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$title = "Mes commandes — Jardin d'Oranger";
require __DIR__ . '/_header.php';
?>
<section class="flex flex-col gap-gutter-lg">
	<div class="flex flex-col gap-gutter-xs"><span
			class="font-mono text-mono-sm uppercase tracking-wide text-light-secondary">Votre espace</span>
		<h1 class="font-headline text-display-lg-mobile text-light-on-surface md:text-display-lg">Mes commandes</h1>
		<p class="font-body text-body-md text-light-on-surface-variant">Retrouvez ici le suivi de vos commandes et leur
			récapitulatif.</p>
	</div>
	<?php if ($items === []): ?>
		<div
			class="flex min-h-64 flex-col items-center justify-center gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-low px-gutter-xl py-section text-center">
			<span class="material-symbols-outlined text-[36px] text-light-secondary" aria-hidden="true">receipt_long</span>
			<h2 class="font-headline text-headline-sm">Pas encore de commande</h2>
			<p class="font-body text-body-md text-light-on-surface-variant">Vos prochaines commandes apparaîtront ici.</p><a
				href="/produits"
				class="rounded-full bg-light-primary px-gutter-lg py-2.5 font-body text-label-md text-light-on-primary">Découvrir
				les soins</a>
		</div>
	<?php else: ?>
		<div class="grid grid-cols-1 gap-gutter-md md:grid-cols-2">
			<?php foreach ($items as $commande): ?>
				<article
					class="flex flex-col gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-lowest p-gutter-lg">
					<div class="flex flex-wrap items-start justify-between gap-gutter-sm">
						<div><span class="font-mono text-mono-sm text-light-on-surface-variant">Commande</span>
							<h2 class="font-headline text-title-lg text-light-on-surface">#<?= e($commande['id']) ?></h2>
						</div><span
							class="rounded-full bg-light-surface-container-low px-gutter-md py-1.5 font-body text-label-sm text-light-secondary"><?= e($commande['statut'] ?? 'Inconnu') ?></span>
					</div>
					<div
						class="flex items-end justify-between gap-gutter-sm border-t border-light-outline-variant pt-gutter-md">
						<div>
							<p class="font-body text-label-sm text-light-on-surface-variant">Passée le
								<?= e($commande['date']) ?></p>
							<p class="font-body text-title-md text-light-on-surface">
								<?= e(number_format((float) $commande['total'], 0, ',', ' ')) ?> Ar</p>
						</div><a href="/mes-commandes/<?= e($commande['id']) ?>"
							class="inline-flex items-center gap-gutter-xs rounded-full bg-light-primary px-gutter-md py-2.5 font-body text-label-md text-light-on-primary">Détail
							<span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span></a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<?php if ($pages > 1): ?>
			<nav aria-label="Pagination commandes" class="flex flex-wrap items-center justify-center gap-gutter-sm">
				<?php for ($number = 1; $number <= $pages; $number++): ?><a href="/mes-commandes?page=<?= e($number) ?>"
						<?= $number === $page ? 'aria-current="page"' : '' ?>
						class="inline-flex h-10 min-w-10 items-center justify-center rounded-full px-gutter-md font-mono text-mono-md <?= $number === $page ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface' ?>"><?= e($number) ?></a><?php endfor; ?>
			</nav><?php endif; ?>
	<?php endif; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>