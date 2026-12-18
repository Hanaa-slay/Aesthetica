<?php

use App\Model\CommandeModel;
use flight\Engine;
require_once __DIR__ . '/CommandePresenterV2.php';

class CommandeControllerV2
{
    public function __construct(private Engine $app) {
    }

public static function lister(): void
{
    $query = Flight::request()->query;

    $pageParam = filter_var($query->page ?? null, FILTER_VALIDATE_INT);
    $page = max(1, $pageParam === false ? 1 : $pageParam);

    $limiteParam = filter_var($query->limite ?? null, FILTER_VALIDATE_INT);
    $limite = max(1, min(100, $limiteParam === false ? 10 : $limiteParam));

    $statutParam = $query->statut ?? null;
    $statut = is_string($statutParam) && trim($statutParam) !== ''
        ? trim($statutParam)
        : null;

    $decalage = ($page - 1) * $limite;
    $commandes = CommandeModel::lister($statut, $limite, $decalage);
    $total = CommandeModel::compter($statut);
    $resultat = array_map(
        [CommandePresenterV2::class, 'presenter'],
        $commandes
    );

    Reponse::ok([
        'data' => $resultat,
        'meta' => [
            'page' => $page,
            'limite' => $limite,
            'total' => $total,
        ]
    ]);
}

    public static function lire(string $id): void{
        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }
        Reponse::ok($commande);
    }
    private static function lireCorps(): ?array {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2(
                'VALIDATION',
                'Corps JSON invalide.',
                ['_corps' => 'JSON invalide'],
                400
            );
            return null;
        }
        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreurV2(
                'VALIDATION',
                'Les donnees fournies sont invalides.',
                $erreurs,
                400
            );
            return null;
        }
        return $data;
    }

    public static function creer(): void {
        $data = self::lireCorps();
        if ($data === null) {
            return;
        }
        $id = CommandeModel::creerApi($data);
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(CommandeModel::trouver($id), 201);
    }

    public static function modifier(string $id): void {
        if (CommandeModel::trouver((int) $id) === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }
        $data = self::lireCorps();
        if ($data === null) {
            return;
        }
        CommandeModel::modifierApi((int) $id, $data);
        Reponse::ok(CommandeModel::trouver((int) $id));
    }

    public static function supprimer(string $id): void {
        if (CommandeModel::trouver((int) $id) === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }
        CommandeModel::supprimerApi((int) $id);
        Flight::response()->status(204);
    }
}
