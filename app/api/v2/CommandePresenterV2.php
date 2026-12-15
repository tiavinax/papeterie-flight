<?php

class CommandePresenterV2
{
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'client' => $commande['client'],
            'montant' => [
                'valeur' => (int) $commande['total'],
                'devise' => 'MGA',
            ],
            'statut' => $commande['statut'],
            'date_commande' => substr($commande['cree_le'], 0, 10),
        ];
    }
}
