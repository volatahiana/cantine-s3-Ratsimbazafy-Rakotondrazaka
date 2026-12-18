<?php

declare(strict_types=1);

namespace App;

final class Tarification
{
    public static function calculer(
        int $couvertsParJour,
        int $nombreJours,
        int $prixParCouvert,
        int $ecartJours
    ): int {
        $repas = $couvertsParJour * $nombreJours;

        // R5 : prix de base, puis majoration de 10 % si l'écart est de 2 à 4 jours.
        $montant = $repas * $prixParCouvert;

        if ($ecartJours >= 2 && $ecartJours <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        // R6 : remise de 10 % si la commande contient au moins 100 repas.
        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        // // R7 : arrondi à la centaine supérieure.
        return intdiv($montant + 99, 100) * 100;

    }
}