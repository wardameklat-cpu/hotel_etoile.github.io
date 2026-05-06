<?php

require_once(__DIR__ . '/database.php');

$today = date('Y-m-d');

// récupérer réservations expirées
$stmt = $pdo->prepare("
    SELECT room_id
    FROM bookings
    WHERE date_depart < :today
");

$stmt->execute([
    ':today' => $today
]);

$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// libérer chambres
foreach ($rooms as $r) {

    // chambre disponible
    $pdo->prepare("
        UPDATE rooms
        SET statut='disponible'
        WHERE id=:id
    ")->execute([
        ':id' => $r['room_id']
    ]);

    // réservation supprimée
    $pdo->prepare("
        DELETE FROM bookings
        WHERE room_id=:id
        AND date_depart < :today
    ")->execute([
        ':id' => $r['room_id'],
        ':today' => $today
    ]);
}

echo "success";