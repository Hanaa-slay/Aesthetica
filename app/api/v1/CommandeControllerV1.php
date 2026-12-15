<?php

use App\Model\CommandeModel;
class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        Flight::json($liste);
    }

    public static function lire(string $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
        $commande = CommandeModel::trouver($id);
        Flight::json($commande);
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
