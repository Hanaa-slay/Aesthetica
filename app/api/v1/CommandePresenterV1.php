<?php
// api/v1/CommandePresenterV1.php
class CommandePresenterV1
{
    public static function presenter(array $c): array
    {
        return $c; // la v1 renvoie les champs tels que la base les fournit
    }
}