<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;


Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = trim($donnees['client'] ?? '');           // '' si le champ est absent
    $couverts = $donnees['couverts'] ?? '';
    $menu = $donnees['menu'] ?? '';

    $pdo = Database::connexion();


    $requete = $pdo->prepare('SELECT 1 FROM menus WHERE code = :menu');
    $requete->execute([':menu' => $menu]);

    $menuExiste = $requete->fetchColumn() !== false;

    $nomValide = mb_strlen($client, 'UTF-8') >= 1 && mb_strlen($client, 'UTF-8') <= 40;


    $couvertsValides = false;
    $nbCouverts = filter_var($couverts, FILTER_VALIDATE_INT);
    if ($nbCouverts !== false) {
        if ($nbCouverts >= 1) {
            if ($nbCouverts <= 50) {
                $couvertsValides = true;
            }
        }
    }

    if (!$nomValide || !$couvertsValides || !$menuExiste) {
        Flight::render('accueil', [
            'reservations' => $pdo->query(
                'SELECT * FROM reservations ORDER BY date_debut, id'
            )->fetchAll(),
            'menus' => $pdo->query(
                'SELECT code, libelle, prix FROM menus ORDER BY prix'
            )->fetchAll(),
            'message' => 'R1 : nom, couverts ou menu invalide.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour'] ?? '2026-03-02',
        ]);
        return;
    }

    $dateDebutTexte = (string) ($donnees['date_debut'] ?? '');
    $dateFinTexte = (string) ($donnees['date_fin'] ?? '');
    echo $dateDebutTexte;
    echo $dateFinTexte;

    $convertDate = static function (string $texte): ?DateTimeImmutable {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);

        if ($date === false) {
            return null;
        }

        $erreurs = DateTimeImmutable::getLastErrors();

        if ($erreurs !== false) {
            if ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0) {
                return null;
            }
        }

        if ($date->format('Y-m-d') !== $texte) {
            return null;
        }

        return $date;
    };

    $dateDebut = $convertDate($dateDebutTexte);
    $dateFin = $convertDate($dateFinTexte);
    $erreurR2 = false;

    if ($dateDebut === null || $dateFin === null) {
        $erreurR2 = true;
    } else {
        if ($dateFin < $dateDebut) {
            $erreurR2 = true;
        } else {
            $duree = $dateDebut->diff($dateFin)->days + 1;

            if ($duree > 5) {
                $erreurR2 = true;
            }
        }
    }

    if ($erreurR2) {
        Flight::render('accueil', [
            'reservations' => $pdo->query(
                'SELECT * FROM reservations ORDER BY date_debut, id'
            )->fetchAll(),
            'menus' => $pdo->query(
                'SELECT code, libelle, prix FROM menus ORDER BY prix'
            )->fetchAll(),
            'message' => 'R2 : dates invalides ou durée supérieure à 5 jours.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour'] ?? '2026-03-02',
        ]);
        return;
    }


    $dateJourTexte = (string) ($donnees['date_jour'] ?? '');
    $dateJour = $convertDate($dateJourTexte);
    $erreurR3 = false;

    if ($dateJour === null) {
        $erreurR3 = true;
    } else {
        $dateMinimum = $dateJour->modify('+2 days');

        if ($dateDebut < $dateMinimum) {
            $erreurR3 = true;
        }
    }

    if ($erreurR3) {
        Flight::render('accueil', [
            'reservations' => $pdo->query(
                'SELECT * FROM reservations ORDER BY date_debut, id'
            )->fetchAll(),
            'menus' => $pdo->query(
                'SELECT code, libelle, prix FROM menus ORDER BY prix'
            )->fetchAll(),
             'message' => 'R3 : le premier jour doit être au moins deux jours après la date du jour.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour'] ?? '2026-03-02',
        ]);
        return;
    }

    $requeteCapacite = $pdo->prepare(
    "SELECT COALESCE(SUM(couverts), 0)
     FROM reservations
     WHERE statut = 'confirmee'
       AND date_debut <= ?
       AND date_fin >= ?"
);

$erreurR4 = null;

for (
    $jour = $dateDebut;
    $jour <= $dateFin;
    $jour = $jour->modify('+1 day')
) {
    $jourTexte = $jour->format('Y-m-d');

    // La réservation existante doit inclure le jour vérifié.
    $requeteCapacite->execute([$jourTexte, $jourTexte]);
    $couvertsDejaReserves = (int) $requeteCapacite->fetchColumn();

    // 120 est accepté; on refuse seulement si le total dépasse 120.
    if ($couvertsDejaReserves + $nbCouverts > 120) {
        $erreurR4 = 'R4 : la capacité de 120 couverts serait dépassée le '
            . $jourTexte . '.';
        break;
    }
}

if ($erreurR4 !== null) {
    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),
        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),
        'message' => $erreurR4,
        'type' => 'erreur',
        'saisie' => $donnees,
        'dateJour' => $dateJourTexte,
    ]);
    return;
}







    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});


// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
