<?php
/**
 * notif_helper.php
 * Inclure ce fichier pour envoyer des notifications facilement.
 * Usage : sendNotif($pdo, $user_id, $email, $titre, $message, $type);
 */

function sendNotif($pdo, $user_id, $email, $titre, $message, $type = 'reservation') {
    try {
        $pdo->prepare("
            INSERT INTO notifications (user_id, email, titre, message, type, lu)
            VALUES (:uid, :email, :titre, :message, :type, 0)
        ")->execute([
            ':uid'     => $user_id,
            ':email'   => $email,
            ':titre'   => $titre,
            ':message' => $message,
            ':type'    => $type,
        ]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function countUnreadNotifs($pdo, $user_id, $email) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM notifications
        WHERE (user_id=:uid OR email=:email) AND lu=0
    ");
    $stmt->execute([':uid'=>$user_id, ':email'=>$email]);
    return (int)$stmt->fetchColumn();
}