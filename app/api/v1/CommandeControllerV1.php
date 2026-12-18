<?php

use App\Model\CommandeModel;
use flight\Engine;
require_once __DIR__ . '/CommandePresenterV1.php';

class CommandeControllerV1
{
    public function __construct(private Engine $app) {
    }

    // public static function lister(): void
    // {
    //     $liste = CommandeModel::lister();
    //     Flight::json($liste);
    // }

    // public static function lire(int $id): void
    // {
    //     // TODO : trouver la commande, répondre 200 avec l'objet
    //     //        ou 404 si elle n'existe pas (voir partie 3)
    //     $commande = CommandeModel::trouver($id);
    //     if ($commande === null) {
    //         Flight::json(['erreur' => 'Commande introuvable'], 404);
    //         return;
    //     }
    //     Flight::json($commande, 200);
    // }

public static function lister(): void
{
    $commandes = CommandeModel::lister();
    $resultat = array_map(
        [CommandePresenterV1::class, 'presenter'],
        $commandes
    );

    Reponse::ok($resultat);
}

    public static function lire(string $id): void{
        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        Reponse::ok($commande);
    }
    private static function lireCorps(): ?array {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Reponse::erreur("$champ : {$erreurs[$champ]}", 400);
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
            Reponse::erreur('Commande introuvable', 404);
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
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        CommandeModel::supprimerApi((int) $id);
        Flight::response()->status(204);
    }
}
