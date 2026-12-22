<?php

function normalizeAvailabilityQuestion(string $text): string {
    return normalizeVietnameseText($text);
}

function chatAvailabilityDate(string $question, DateTimeImmutable $today): ?DateTimeImmutable {
    if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $question, $match)) {
        return parseAppointmentDate($match[1]);
    }
    if (preg_match('~\b(\d{1,2})/(\d{1,2})(?:/(\d{4}))?\b~', $question, $match)) {
        return parseAppointmentDate(sprintf('%04d-%02d-%02d', $match[3] ?? $today->format('Y'), $match[2], $match[1]));
    }
    if (preg_match('/\b(ngay kia|ngay mot)\b/', $question)) {
        return $today->modify('+2 days');
    }
    if (preg_match('/\b(ngay mai|hom mai|sang mai|chieu mai|toi mai|mai)\b/', $question)) {
        return $today->modify('+1 day');
    }
    return preg_match('/\bhom nay\b/', $question) ? $today : null;
}

function chatAvailabilityReply(PDO $pdo, string $message, array $history, array $services): ?string {
    $question = normalizeAvailabilityQuestion($message);
    $prompt = 'Để kiểm tra lịch trống,';
    $bookingUrl = SITE_URL . '/trang/dat-lich.php';
    $asksBooking = preg_match('/\b(?:dat lich|dat hen|giu lich|giu cho|giu khung gio)\b/', $question) === 1;
    $mentionsStaff = preg_match('/\b(chuyen vien|nhan vien|ky thuat vien|ai (?:con )?trong)\b/', $question) === 1;
    $asksSlots = preg_match('/\b(lich trong|khung gio|gio trong|khung trong|con gio nao|con lich|co lich|con cho|co cho|slot|co trong|trong luc|trong khong)\b/', $question) === 1;
    $last = end($history);
    $awaitingDetails = ($last['sender'] ?? '') === 'ai' && str_starts_with($last['message'], $prompt);
    $followsAvailability = ($mentionsStaff || $asksBooking) && ($last['sender'] ?? '') === 'ai'
        && str_ends_with($last['message'], $bookingUrl . '.')
        && preg_match('/ngày \d{2}\/\d{2}\/\d{4}.*: (?:đang trống|hiện không có|có \d+\/\d+ chuyên viên)/u', $last['message']);
    $asksStaff = $mentionsStaff && ($asksSlots || $followsAvailability
        || preg_match('/\b(trong|ranh|san sang|con gio|con ai)\b/', $question));

    if (!$asksSlots && !$awaitingDetails && !$followsAvailability && !$asksStaff && !$asksBooking) {
        return null;
    }

    if ($awaitingDetails) {
        for ($i = count($history) - 2; $i >= 0; $i--) {
            if ($history[$i]['sender'] === 'ai' && !str_starts_with($history[$i]['message'], $prompt)) {
                break;
            }
            if ($history[$i]['sender'] === 'user') {
                $question .= ' ' . normalizeAvailabilityQuestion($history[$i]['message']);
            }
        }
        $asksStaff = $asksStaff || preg_match('/\b(chuyen vien|nhan vien|ky thuat vien)\b/', $question);
        $asksBooking = $asksBooking || preg_match('/\b(?:dat lich|dat hen|giu lich|giu cho|giu khung gio)\b/', $question);
    }

    $today = new DateTimeImmutable('today');
    $staffQuestion = $question;
    $matches = array_values(array_filter($services, static function (array $service) use ($question): bool {
        $name = preg_quote(normalizeAvailabilityQuestion($service['name']), '/');
        return preg_match('/(?<!\w)' . $name . '(?!\w)/', $question) === 1;
    }));
    if ($followsAvailability && preg_match('/^(.+) ngày (\d{2}\/\d{2}\/\d{4})(.*?): /u', $last['message'], $previous)) {
        if (!$matches) {
            $matches = array_values(array_filter($services, static fn(array $service): bool => $service['name'] === $previous[1]));
        }
        if (!preg_match('/\b(?:ngay mai|ngay kia|ngay mot|hom nay|hom mai|mai)\b|\d[\/-]\d/', $question)) {
            $question .= ' ' . $previous[2] . ' ' . normalizeAvailabilityQuestion($previous[3]);
        }
    }
    $date = chatAvailabilityDate($question, $today);

    if (!$date || count($matches) !== 1) {
        $choices = implode('; ', array_column(array_slice($matches ?: $services, 0, 5), 'name'));
        $reply = $prompt . ' bạn cho mình biết tên liệu trình và ngày cụ thể nhé. '
            . 'Bạn có thể dùng “hôm nay”, “ngày mai” hoặc DD/MM/YYYY.';
        return $choices === '' ? $reply : $reply . "\nMột số liệu trình: {$choices}.";
    }

    $service = $matches[0];
    $label = $service['name'] . ' ngày ' . $date->format('d/m/Y');
    if ($date < $today) {
        return "{$label}: ngày này đã qua. Bạn hãy chọn một ngày khác.";
    }

    if (!$asksBooking && preg_match('/\b(?:voi|cua) (?:chuyen vien|chi|anh) (?!nao\b|bat ky\b|trong\b|do\b)\w/', $staffQuestion)) {
        return "Bạn có thể chọn chuyên viên và xem lịch riêng của họ tại {$bookingUrl}.";
    }

    $slotMap = getAggregatedAvailableSlots($pdo, (int) $service['id'], $date->format('Y-m-d'), (int) $service['duration_minutes']);
    $slots = array_keys($slotMap);
    $requestedTime = null;
    $periods = ['sang' => [0, 12], 'chieu' => [12, 18], 'toi' => [18, 24]];
    if (preg_match('/\b(?:luc |vao )?(\d{1,2})(?::(\d{2})|h(\d{2})?| gio(?: (\d{2}))?)(?: (sang|chieu|toi))?\b/', $question, $time)) {
        $hour = (int) $time[1];
        $minute = (int) ((($time[2] ?? '') ?: ($time[3] ?? '')) ?: ($time[4] ?? 0));
        $period = $time[5] ?? '';
        if (in_array($period, ['chieu', 'toi'], true) && $hour < 12) {
            $hour += 12;
        }
        if ($hour > 23 || $minute > 59) {
            return "{$prompt} bạn nhập giờ theo định dạng HH:MM, ví dụ 15:30.";
        }
        $requestedTime = sprintf('%02d:%02d', $hour, $minute);
        $slots = array_values(array_intersect($slots, [$requestedTime]));
        $label .= " lúc {$requestedTime}";
    } elseif (preg_match('/\b(sang|chieu|toi)(?=\s+(?:mai|nay|ngay|hom)\b)|\bbuoi (sang|chieu|toi)\b/', $question, $periodMatch)) {
        [$start, $end] = $periods[$periodMatch[1] ?: $periodMatch[2]];
        $slots = array_values(array_filter($slots, static function (string $slot) use ($start, $end): bool {
            $hour = (int) substr($slot, 0, 2);
            return $hour >= $start && $hour < $end;
        }));
        $label .= ' buổi ' . ['sang' => 'sáng', 'chieu' => 'chiều', 'toi' => 'tối'][$periodMatch[1] ?: $periodMatch[2]];
    }

    if (!$slots) {
        return "{$label}: hiện không có khung giờ trống phù hợp. Bạn có thể chọn giờ hoặc ngày khác tại {$bookingUrl}.";
    }

    if ($asksBooking) {
        $params = ['service_id' => $service['id'], 'date' => $date->format('Y-m-d')];
        $finish = 'Bạn chọn giờ và chuyên viên (hoặc để hệ thống chọn), rồi xác nhận trên trang Đặt lịch.';
        if ($requestedTime !== null) {
            $params['time'] = $requestedTime;
            $finish = 'Mình đã điền sẵn liệu trình, ngày và giờ. Bạn kiểm tra thông tin và xác nhận trên trang Đặt lịch.';
        }
        return "{$label}. {$finish}\n" . $bookingUrl . '?' . http_build_query($params);
    }

    if ($asksStaff || $requestedTime !== null) {
        $staff = array_column(getEligibleStaffForService($pdo, (int) $service['id']), 'full_name', 'id');
        if ($requestedTime !== null) {
            $availableStaff = array_intersect_key($staff, array_flip($slotMap[$requestedTime]));
            if (!$availableStaff) {
                return "{$label}: hiện không có chuyên viên phù hợp còn trống. Bạn có thể chọn khung giờ khác tại {$bookingUrl}.";
            }
            return "{$label}: có " . count($availableStaff) . "/" . count($staff) . " chuyên viên phụ trách còn trống:\n- "
                . implode("\n- ", $availableStaff) . "\nĐặt lịch tại {$bookingUrl}.";
        }
        $timesByStaff = [];
        foreach ($slots as $slot) {
            foreach ($slotMap[$slot] as $staffId) {
                $timesByStaff[$staffId][] = $slot;
            }
        }
        $lines = [];
        foreach ($timesByStaff as $staffId => $times) {
            if (isset($staff[$staffId])) {
                $lines[] = $staff[$staffId] . ' — ' . implode(', ', array_slice($times, 0, 6))
                    . (count($times) > 6 ? ' (còn giờ khác)' : '');
            }
        }
        if ($lines) {
            return "{$label}: đang trống với " . count($lines) . "/" . count($staff) . " chuyên viên phụ trách:\n"
                . implode("\n", $lines) . "\nĐặt lịch tại {$bookingUrl}.";
        }
    }

    $times = implode(', ', array_slice($slots, 0, 8));
    $more = count($slots) > 8 ? ' Xem thêm khung giờ trên trang Đặt lịch.' : '';
    return "{$label}: đang trống {$times} với ít nhất một chuyên viên phù hợp.{$more} Đặt lịch tại {$bookingUrl}.";
}
