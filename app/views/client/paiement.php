<?php
$lines = is_array($lines ?? null) ? $lines : [];
$total = max(0, (int) ($total ?? 0));
$csrf = is_string($csrf ?? null) ? $csrf : '';
$title = "Paiement — Aesthettica";
require __DIR__ . '/_header.php';
?>
<section class="flex flex-col gap-gutter-lg">
	<a href="/panier" class="font-body text-label-md text-light-primary hover:underline">← Retour au panier</a>
	<div class="flex flex-col gap-gutter-xs"><span
			class="font-mono text-mono-sm uppercase tracking-wide text-light-secondary">Dernière étape</span>
		<h1 class="font-headline text-display-lg-mobile text-light-on-surface md:text-display-lg">Finaliser ma commande
		</h1>
		<p class="font-body text-body-md text-light-on-surface-variant">Paiement de démonstration : aucun débit réel ne
			sera effectué.</p>
	</div>
	<div class="grid grid-cols-1 items-start gap-gutter-xl lg:grid-cols-[minmax(0,1fr)_360px]">
		<form method="post" action="/panier/valider"
			class="flex flex-col gap-gutter-lg rounded-lg border border-light-outline-variant bg-light-surface-container-lowest p-gutter-lg">
			<?= csrf_field($csrf) ?>
			<fieldset class="flex flex-col gap-gutter-sm">
				<legend class="mb-gutter-sm font-headline text-headline-sm">Mode de paiement</legend>
				<label
					class="flex cursor-pointer items-center gap-gutter-sm rounded-md border border-light-outline-variant bg-light-surface px-gutter-md py-gutter-md font-body text-body-md"><input
						type="radio" name="mode_paiement" value="mobile_money" required class="accent-light-primary">
					Mobile money</label>
				<label
					class="flex cursor-pointer items-center gap-gutter-sm rounded-md border border-light-outline-variant bg-light-surface px-gutter-md py-gutter-md font-body text-body-md"><input
						type="radio" name="mode_paiement" value="carte" class="accent-light-primary"> Carte bancaire
					(simulation)</label>
				<label
					class="flex cursor-pointer items-center gap-gutter-sm rounded-md border border-light-outline-variant bg-light-surface px-gutter-md py-gutter-md font-body text-body-md"><input
						type="radio" name="mode_paiement" value="livraison" class="accent-light-primary"> Paiement à la
					livraison</label>
			</fieldset>
			<label for="adresse_livraison"
				class="flex flex-col gap-gutter-xs font-body text-label-md text-light-on-surface">
				Adresse de livraison
				<input type="text" id="adresse_livraison" name="adresse_livraison" required
					class="rounded-md border border-light-outline-variant bg-light-surface px-gutter-md py-gutter-sm font-body text-body-md">
			</label>
			<button type="submit"
				class="inline-flex items-center justify-center gap-gutter-xs rounded-full bg-light-primary px-gutter-lg py-3 font-body text-label-md text-light-on-primary hover:bg-light-primary-container"><span
					class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span>Confirmer la
				commande</button>
		</form>
		<aside
			class="flex flex-col gap-gutter-md rounded-lg border border-light-outline-variant bg-light-surface-container-low p-gutter-lg">
			<h2 class="font-headline text-headline-sm">Récapitulatif</h2>
			<div class="flex flex-col divide-y divide-light-outline-variant border-y border-light-outline-variant">
				<?php foreach ($lines as $line): ?>
					<div class="flex items-start justify-between gap-gutter-sm py-gutter-sm">
						<div>
							<h3 class="font-body text-label-md text-light-on-surface"><?= e($line['produit']['nom']) ?></h3>
							<p class="font-body text-body-sm text-light-on-surface-variant"><?= e($line['quantite']) ?> ×
								<?= e(number_format($line['prix'], 0, ',', ' ')) ?> Ar</p>
						</div><span
							class="font-body text-label-md"><?= e(number_format($line['sous_total'], 0, ',', ' ')) ?>
							Ar</span>
					</div><?php endforeach; ?>
			</div>
			<div class="flex items-center justify-between font-body text-title-md">
				<span>Total</span><strong><?= e(number_format($total, 0, ',', ' ')) ?> Ar</strong></div>
		</aside>
	</div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>