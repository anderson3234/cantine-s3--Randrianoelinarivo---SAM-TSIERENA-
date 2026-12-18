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

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    $client = trim($_POST['client'] ?? '');
    $menu = $_POST['menu'] ?? '';
    $couverts = $_POST['couverts'] ?? '';
    $debut = $_POST['date_debut'] ?? '';
    $fin = $_POST['date_fin'] ?? '';

    $erreur = null;

    //  vérifier le nom
    if (strlen($client) < 1 || strlen($client) > 40) {
        $erreur = 'Refusé-R1.';
    }
    //  vérifier les couverts
    elseif (!ctype_digit($couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
        $erreur = 'Refusé-R1.';
    }
    //  vérifier le menu
    else {
        $requete = $pdo->prepare('SELECT code FROM menus WHERE code = ?');
        $requete->execute([$menu]);

        if (!$requete->fetch()) {
            $erreur = '';
        }
    }

    //  vérifier les dates
   if ($erreur === null) {
    $dateDebut = DateTime::createFromFormat('!Y-m-d', $debut);
    $dateFin   = DateTime::createFromFormat('!Y-m-d', $fin);

    $debutValide = $dateDebut !== false && $dateDebut->format('Y-m-d') === $debut;
    $finValide   = $dateFin !== false && $dateFin->format('Y-m-d') === $fin;

    if (!$debutValide || !$finValide) {
        $erreur = 'Refusé-R2.';
    } else {
        $ecart = (int) $dateDebut->diff($dateFin)->format('%r%a');

        if ($ecart < 0) {
            $erreur = 'Refusé-R2.';
        } elseif ($ecart + 1 > 5) {
            $erreur = 'Refusé-R2.';
        }
    }
}

    if ($erreur === null) {
        $requete = $pdo->prepare('INSERT INTO reservations
        (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)');

        $requete->execute([
            $client,
            $menu,
            (int) $couverts,
            $debut,
            $fin,
            0,
            'confirmee',
            $_POST['date_jour']
        ]);
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT * FROM menus ORDER BY prix')->fetchAll(),
        'message' => $erreur ?? 'Accepté.',
        'type' => $erreur === null ? 'succes' : 'erreur',
        'saisie' => $_POST,
        'dateJour' => $_POST['date_jour'] ?? '2026-03-02'
    ]);
});

Flight::start();
