<?php 

class CommandePresenterV2
{
    public static function presenter(array $c): array
    {
        return [
            'id'            => (int) $c['id'],
            'client'        => $c['nom'],
            'montant'       => ['valeur' => (int) $c['total'], 'devise' => 'MGA'],
            'statut'        => $c['statut'],
            'date_commande' => $c['date'],
        ];
    }
}