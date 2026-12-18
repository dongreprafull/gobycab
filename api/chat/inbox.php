<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
ensureChatTables();

// Every booking the current user is a party to (as passenger or as the ride's driver)
// that has at least one chat message or a phone-share request, newest activity first.
$stmt = $pdo->prepare(
    "SELECT b.id AS booking_id, b.status AS booking_status,
            r.from_city, r.to_city, r.ride_date,
            b.passenger_id, r.driver_id,
            (SELECT message FROM chat_messages m WHERE m.booking_id = b.id ORDER BY m.id DESC LIMIT 1) AS last_message,
            (SELECT kind FROM chat_messages m WHERE m.booking_id = b.id ORDER BY m.id DESC LIMIT 1) AS last_kind,
            (SELECT created_at FROM chat_messages m WHERE m.booking_id = b.id ORDER BY m.id DESC LIMIT 1) AS last_at,
            (SELECT sender_id FROM chat_messages m WHERE m.booking_id = b.id ORDER BY m.id DESC LIMIT 1) AS last_sender_id,
            pu.name AS passenger_name, pu.mobile AS passenger_mobile,
            du.name AS driver_name, du.mobile AS driver_mobile
     FROM bookings b
     JOIN rides r ON r.id = b.ride_id
     JOIN users pu ON pu.id = b.passenger_id
     JOIN users du ON du.id = r.driver_id
     WHERE (b.passenger_id = ? OR r.driver_id = ?)
       AND (
            EXISTS (SELECT 1 FROM chat_messages m WHERE m.booking_id = b.id)
            OR EXISTS (SELECT 1 FROM phone_share p WHERE p.booking_id = b.id AND p.status != 'none')
       )
     ORDER BY last_at IS NULL, last_at DESC, b.created_at DESC
     LIMIT 100"
);
$stmt->execute([$userId, $userId]);
$rows = $stmt->fetchAll();

$unreadByBooking = unreadCountsForBookings(array_column($rows, 'booking_id'), $userId);

$threads = array_map(function ($row) use ($userId, $unreadByBooking) {
    $isDriver = (int) $row['driver_id'] === $userId;
    return [
        'booking_id' => (int) $row['booking_id'],
        'booking_status' => $row['booking_status'],
        'from_city' => $row['from_city'],
        'to_city' => $row['to_city'],
        'ride_date' => $row['ride_date'],
        'other_name' => $isDriver ? ($row['passenger_name'] ?: $row['passenger_mobile']) : ($row['driver_name'] ?: $row['driver_mobile']),
        'last_message' => $row['last_kind'] === 'text' ? $row['last_message'] : match ($row['last_kind']) {
            'phone_request' => 'Phone number request sent.',
            'phone_approved' => 'Phone number shared.',
            'phone_declined' => 'Phone number request declined.',
            default => null,
        },
        'last_at' => $row['last_at'],
        'from_me' => $row['last_sender_id'] !== null && (int) $row['last_sender_id'] === $userId,
        'unread_count' => $unreadByBooking[(int) $row['booking_id']] ?? 0,
    ];
}, $rows);

jsonOut(['ok' => true, 'threads' => $threads, 'total_unread' => array_sum($unreadByBooking)]);
