<?php
require_once __DIR__ . '/../config/config.php';

$stmt = $pdo->query("SELECT a.id, a.appointment_date, a.appointment_time, a.customer_id,
        c.full_name, c.email, s.name AS service_name
    FROM appointments a
    JOIN customers c ON c.id = a.customer_id
    JOIN services s ON s.id = a.service_id
    WHERE a.reminder_sent = 0
      AND a.status IN ('pending','confirmed')
      AND CONCAT(a.appointment_date, ' ', a.appointment_time) BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)");
$appointments = $stmt->fetchAll();

if (!$appointments) {
    echo "Không có lịch hẹn nào cần nhắc.\n";
    exit;
}

foreach ($appointments as $a) {
    if (notifyReminder($a)) {
        $pdo->prepare("UPDATE appointments SET reminder_sent = 1 WHERE id = ?")->execute([$a['id']]);
        echo "Đã nhắc: {$a['email']} — {$a['service_name']} {$a['appointment_date']} {$a['appointment_time']}\n";
    } else {
        echo "LỖI gửi nhắc: {$a['email']}\n";
    }
}
