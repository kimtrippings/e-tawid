<?php
declare(strict_types=1);

/** Expire unboarded trips after their outbound sailing departs and release seats on future legs. */
function expirePastUnboardedBookings(PDO $pdo): int
{
    // Booking departure values are stored as local ferry time in Asia/Manila.
    date_default_timezone_set('Asia/Manila');
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
    $nowTimestamp = $now->getTimestamp();
    $departedCandidates = $pdo->query(
        "SELECT id, route_code, travel_date, departure_time, vessel_name,
                trip_type, return_date, return_departure_time, return_vessel_name,
                passenger_count
         FROM bookings
         WHERE status IN ('pending', 'verified')
         ORDER BY travel_date, id"
    )->fetchAll(PDO::FETCH_ASSOC);

    $updateBookingStatus = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ? AND status IN ('pending', 'verified')");
    $countBoardedTickets = $pdo->prepare("SELECT COUNT(*) FROM booking_passengers WHERE booking_id = ? AND ticket_status = 'on_board'");
    $expireTickets = $pdo->prepare(
        "UPDATE booking_passengers SET ticket_status = 'expired'
         WHERE booking_id = ? AND ticket_status IN ('pending', 'verified')"
    );
    $restoreSeats = $pdo->prepare(
        'UPDATE trip_inventory
         SET seats_available = LEAST(seat_capacity, seats_available + :passengers)
         WHERE route_code = :route AND travel_date = :travel_date
           AND departure_time = :departure AND vessel_name = :vessel'
    );
    $expiredCount = 0;

    foreach ($departedCandidates as $candidate) {
        $departureTimestamp = strtotime((string) $candidate['travel_date'] . ' ' . (string) $candidate['departure_time']);
        if ($departureTimestamp === false || $departureTimestamp > $nowTimestamp) {
            continue;
        }

        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare(
                'SELECT id, route_code, travel_date, departure_time, vessel_name,
                        trip_type, return_date, return_departure_time, return_vessel_name,
                        passenger_count, status
                 FROM bookings WHERE id = ? FOR UPDATE'
            );
            $lock->execute([(int) $candidate['id']]);
            $booking = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$booking || !in_array($booking['status'], ['pending', 'verified'], true)) {
                $pdo->commit();
                continue;
            }

            $lockedDeparture = strtotime((string) $booking['travel_date'] . ' ' . (string) $booking['departure_time']);
            if ($lockedDeparture === false || $lockedDeparture > $nowTimestamp) {
                $pdo->commit();
                continue;
            }

            $countBoardedTickets->execute([(int) $booking['id']]);
            $boardedTicketCount = (int) $countBoardedTickets->fetchColumn();
            $expireTickets->execute([(int) $booking['id']]);
            $expiredTicketCount = $expireTickets->rowCount();

            // Keep partially boarded group bookings marked on board; unscanned passenger tickets expire.
            $newBookingStatus = $boardedTicketCount > 0 ? 'on_board' : 'expired';
            $updateBookingStatus->execute([$newBookingStatus, (int) $booking['id']]);
            if ($updateBookingStatus->rowCount() !== 1) {
                $pdo->rollBack();
                continue;
            }
            $seatsToRelease = $expiredTicketCount;
            if ($seatsToRelease === 0 && $boardedTicketCount === 0) {
                // Older bookings may not have individual passenger-ticket rows.
                $seatsToRelease = (int) $booking['passenger_count'];
            }

            $legs = [[
                'route' => $booking['route_code'],
                'date' => $booking['travel_date'],
                'departure' => $booking['departure_time'],
                'vessel' => $booking['vessel_name'],
            ]];
            if ($booking['trip_type'] === 'round_trip' && $booking['return_date'] !== null) {
                $legs[] = [
                    'route' => $booking['route_code'] === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy',
                    'date' => $booking['return_date'],
                    'departure' => $booking['return_departure_time'],
                    'vessel' => $booking['return_vessel_name'],
                ];
            }
            foreach ($legs as $leg) {
                if (!$leg['route'] || !$leg['date'] || !$leg['departure'] || !$leg['vessel']) {
                    continue;
                }
                $legTimestamp = strtotime((string) $leg['date'] . ' ' . (string) $leg['departure']);
                if ($legTimestamp === false || $legTimestamp <= $nowTimestamp) {
                    continue;
                }
                $restoreSeats->execute([
                    ':passengers' => $seatsToRelease,
                    ':route' => $leg['route'],
                    ':travel_date' => $leg['date'],
                    ':departure' => $leg['departure'],
                    ':vessel' => $leg['vessel'],
                ]);
            }
            $pdo->commit();
            if ($newBookingStatus === 'expired') {
                $expiredCount++;
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('E-tawid automatic booking expiration failed for booking ' . $candidate['id'] . ': ' . $exception->getMessage());
        }
    }

    return $expiredCount;
}
