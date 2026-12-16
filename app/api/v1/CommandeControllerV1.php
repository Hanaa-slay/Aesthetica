<?php

use App\Model\CommandeModel;
use flight\Engine;

class CommandeControllerV1
{
    public function __construct(private Engine $app)
    {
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

    public static function lister(): void {
        Reponse::ok(CommandeModel::lister());
    }

    public static function lire(string $id): void{
        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        Reponse::ok($commande);
    }
    public static function creer(array $data): int
    {
        // TODO : INSERT, retourne l'id créé
        $id = CommandeModel::creer2($data);
        // Flight::json($id);
        return $id;
    }

    public static function modifier(int $id, array $data): bool
    {
        // TODO : UPDATE, retourne false si aucune ligne modifiée
    }

    public static function supprimer(int $id): bool
    {
        // TODO : DELETE
    }
}
