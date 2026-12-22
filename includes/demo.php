<?php

function findDemoCustomer(PDO $pdo, int $adminId): ?array {
    $stmt = $pdo->prepare('SELECT id, email, password, status FROM customers WHERE email = ?');
    $stmt->execute([demoCustomerEmail($adminId)]);
    $customer = $stmt->fetch();
    if ($customer && $customer['password'] !== DEMO_CUSTOMER_MARKER) {
        throw new DomainException('Địa chỉ dành cho khách demo đang được một tài khoản khác sử dụng.');
    }
    return $customer ?: null;
}

function createDemoScenario(PDO $pdo, int $adminId): void {
    $services = $pdo->query("SELECT id, price, duration_minutes FROM services
        WHERE status = 'active' AND price > 0 AND duration_minutes > 0 ORDER BY id")->fetchAll();
    if (!$services) {
        throw new DomainException('Cần ít nhất một dịch vụ đang hoạt động có giá và thời lượng hợp lệ.');
    }

    // Cùng thứ tự khóa theo ID khi hai quản trị viên tạo mẫu đồng thời.
    $pdo->query("SELECT id FROM staff WHERE status = 'active' ORDER BY id FOR UPDATE")->fetchAll();
    $assignments = $pdo->query("SELECT st.id AS staff_id, s.id AS service_id, s.duration_minutes
        FROM staff st
        JOIN staff_services ss ON ss.staff_id = st.id
        JOIN services s ON s.id = ss.service_id
        WHERE st.status = 'active' AND s.status = 'active' AND s.price > 0 AND s.duration_minutes > 0
        ORDER BY s.id, st.id")->fetchAll();
    if (!$assignments) {
        throw new DomainException('Cần gán ít nhất một dịch vụ có giá cho chuyên viên đang hoạt động.');
    }

    $demoPhone = sprintf('0000%06d', $adminId % 1000000);
    $stmt = $pdo->prepare("INSERT INTO customers (full_name, email, phone, password)
        VALUES ('Khách Demo Lotus', ?, ?, ?)");
    $stmt->execute([demoCustomerEmail($adminId), $demoPhone, DEMO_CUSTOMER_MARKER]);
    $customerId = (int) $pdo->lastInsertId();

    $book = $pdo->prepare("INSERT INTO appointments
        (customer_id, service_id, staff_id, appointment_date, appointment_time,
         duration_minutes, note, status, payment_status, reminder_sent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $today = new DateTimeImmutable('today');
    $upcoming = [
        ['status' => 'pending', 'name' => 'Demo · thử thanh toán VNPay'],
        ['status' => 'confirmed', 'name' => 'Demo · thử xem và dời lịch'],
    ];

    for ($offset = 0; $offset < 14 && $upcoming; $offset++) {
        $date = $today->modify("+$offset days")->format('Y-m-d');
        foreach ($assignments as $assignment) {
            while ($upcoming) {
                $slots = getAvailableSlots($pdo, $assignment['staff_id'], $date, $assignment['duration_minutes']);
                if (!$slots) {
                    break;
                }
                $item = array_shift($upcoming);
                $book->execute([$customerId, $assignment['service_id'], $assignment['staff_id'], $date, $slots[0],
                    $assignment['duration_minutes'], $item['name'], $item['status'], 'unpaid']);
            }
            if (!$upcoming) {
                break;
            }
        }
    }
    if ($upcoming) {
        throw new DomainException('Cần hai khung giờ trống trong 14 ngày tới. Hãy kiểm tra ca làm và lịch hiện có.');
    }

    $pay = $pdo->prepare("INSERT INTO payments (appointment_id, amount, method, transaction_code, status, paid_at)
        VALUES (?, ?, 'cash', ?, 'success', ?)");
    // Các lịch đã qua tạo doanh thu mẫu và quyền đánh giá.
    foreach (array_slice($services, 0, 2) as $index => $service) {
        $date = $today->modify('-' . ($index + 1) . ' days')->format('Y-m-d');
        $book->execute([$customerId, $service['id'], null, $date, '09:00', $service['duration_minutes'],
            'Demo · thử đánh giá dịch vụ', 'completed', 'paid']);
        $appointmentId = $pdo->lastInsertId();
        $paidAt = $index === 0 ? date('Y-m-d H:i:s') : $date . ' 10:00:00';
        $pay->execute([$appointmentId, $service['price'], 'DEMO-' . $appointmentId, $paidAt]);
    }
}

function deleteDemoScenario(PDO $pdo, array $customer): array {
    $customerId = (int) $customer['id'];
    $lock = $pdo->prepare('SELECT avatar FROM customers WHERE id = ? AND email = ? AND password = ? FOR UPDATE');
    $lock->execute([$customerId, $customer['email'], DEMO_CUSTOMER_MARKER]);
    $avatar = $lock->fetchColumn();
    $files = [];
    if (is_string($avatar) && preg_match('/^avatar_' . $customerId . '_[0-9]+(?:_[0-9a-f]+)?\.[a-z0-9]+$/iD', $avatar)) {
        $files[] = BASE_PATH . '/uploads/avatars/' . $avatar;
    }
    $stmt = $pdo->prepare("SELECT r.id, i.image_path FROM service_reviews r
        JOIN review_images i ON i.review_id = r.id WHERE r.customer_id = ?");
    $stmt->execute([$customerId]);
    foreach ($stmt->fetchAll() as $row) {
        if (preg_match('/^review_' . (int) $row['id'] . '_[0-9]+_[0-9]+(?:_[0-9a-f]+)?\.(jpg|jpeg|png|webp)$/iD', $row['image_path'])) {
            $files[] = BASE_PATH . '/uploads/reviews/' . $row['image_path'];
        }
    }

    $pdo->prepare('DELETE FROM email_logs WHERE customer_id = ? AND to_email = ?')
        ->execute([$customerId, $customer['email']]);
    $pdo->prepare('DELETE FROM chat_logs WHERE customer_id = ?')->execute([$customerId]);
    // Khóa ngoại xóa lịch hẹn, giao dịch, đánh giá và ảnh thuộc khách demo.
    $pdo->prepare('DELETE FROM customers WHERE id = ? AND email = ? AND password = ?')
        ->execute([$customerId, $customer['email'], DEMO_CUSTOMER_MARKER]);
    return $files;
}

