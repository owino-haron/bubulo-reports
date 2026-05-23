<?php
function getNotifications($pdo, $user_id, $limit = 10) {
    // We use bindValue with PDO::PARAM_INT to avoid the "Unknown column '200'" or syntax error
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT :lim");
    $stmt->bindValue(':uid', (int)$user_id, PDO::PARAM_INT);
    $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function addNotification($pdo, $user_id, $title, $message) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    return $stmt->execute([(int)$user_id, $title, $message]);
}
?>