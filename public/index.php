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


$requete = $pdo->prepare(
    'SELECT prix FROM menus WHERE code = :menu'
);
$requete->execute([':menu' => $menu]);

$menuRow = $requete->fetch();
$menuExiste = $menuRow !== false;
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
            'message' => 'R3 : le premier doit être au moins deux jours après la date du jour.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour'] ?? '2026-03-02',
        ]);
        return;
    }

    $requeteR4 = $pdo->prepare(
        "SELECT COALESCE(SUM(couverts), 0)
     FROM reservations
     WHERE statut = 'confirmee'
       AND date_debut <= :jour
       AND date_fin >= :jour"
    );

    $capaciteDepassee = false;
    $jour = $dateDebut;

    while ($jour <= $dateFin) {
        $requeteR4->execute([
            ':jour' => $jour->format('Y-m-d'),
        ]);

        $couvertsDejaReserves = (int) $requeteR4->fetchColumn();

        if ($couvertsDejaReserves + $nbCouverts > 120) {
            $capaciteDepassee = true;
            break;
        }

        $jour = $jour->modify('+1 day');
    }

    if ($capaciteDepassee) {
        Flight::render('accueil', [
            'reservations' => $pdo->query(
                'SELECT * FROM reservations ORDER BY date_debut, id'
            )->fetchAll(),
            'menus' => $pdo->query(
                'SELECT code, libelle, prix FROM menus ORDER BY prix'
            )->fetchAll(),
            'message' => 'R4 : la capacité de 120 couverts par jour serait dépassée.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour'] ?? '2026-03-02',
        ]);
        return;
    }
    $inserer = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, 0, 'confirmee', :date_reservation)"
    );
    $inserer->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $nbCouverts,
        ':date_debut' => $dateDebutTexte,
        ':date_fin' => $dateFinTexte,
        ':date_reservation' => $dateJourTexte,
    ]);

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),
        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),
        'message' => 'Réservation confirmée.',
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => $dateJourTexte,
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});


// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
