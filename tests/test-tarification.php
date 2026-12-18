<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$montant = \App\Tarification::calculer(
    couvertsParJour: 21,
    nombreJours: 5,
    prixParCouvert: 4500,
    ecartJours: 2
);

if ($montant !== 467800) {
    echo "ÉCHEC : montant obtenu = $montant Ar\n";
    exit(1);
}

echo "OK : montant calculé = $montant Ar\n";