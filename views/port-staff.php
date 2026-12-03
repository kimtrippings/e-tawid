<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102f5e">
    <title><?= h(match ($staffPage) { 'port-staff-bookings.php' => 'Booking Verification', 'port-staff-schedules.php' => 'Trip Schedules', 'port-staff-capacity.php' => 'Vessel Capacity', default => 'Overview' }) ?> | Port Staff | E-tawid</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="port-staff-ui.css?v=13">
    <link rel="stylesheet" href="login-ui.css?v=2">
</head>
<body data-staff-page="<?= h($staffPage) ?>">
<?php if (!$isStaffSignedIn): ?>
    <main class="login-layout auth-layout">
        <section class="auth-welcome"><h1>Welcome<br>Back</h1><p>Sign in to review daily sailings, manage vessel capacity, and verify passenger boarding.</p></section>
        <section class="card login-card auth-panel">
            <a class="auth-ship-brand" href="index.php"><img src="assets/etawid-ship.svg" alt=""><span><strong>E-tawid</strong><small>BATANGAS | PHILIPPINES</small></span></a>
            <div class="eyebrow">PORT STAFF</div>
            <h2>Sign in</h2>
            <p class="muted">
                Review daily schedules, check vessel capacity, and verify bookings.
            </p>

            <?php if ($error !== ''): ?>
                <p class="login-error"><?= h($error) ?></p>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

                <label>
                    Email
                    <input class="field" type="email" name="email" autocomplete="username" required>
                </label>

                <label>
                    Password
                    <input class="field" type="password" name="password" autocomplete="current-password" required>
                </label>

                <button class="btn" type="submit" name="login">Sign in</button>
            </form>
        </section>
    </main>
<?php else: ?>
    <div class="staff-layout">
        <aside class="staff-sidebar" aria-label="Port staff navigation">
            <div class="brand">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" focusable="false"><path d="M5 19.5h22l-3.1 5.2a3.1 3.1 0 0 1-2.7 1.5H10.8a3.1 3.1 0 0 1-2.7-1.5L5 19.5Z"/><path d="M9 17V9.5h10V17m0-4h4l3 6.5M13 13h3m-3 3h3M4 28c1.7-1.3 3.3-1.3 5 0s3.3 1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0"/></svg></span>
                <span class="brand-wordmark">E-tawid</span>
                <small>ADMIN CONSOLE</small>
            </div>
            <div class="sidebar-label">PORT STAFF</div>
            <a href="port-staff.php" class="<?= $staffPage === 'port-staff.php' ? 'is-active' : '' ?>" <?= $staffPage === 'port-staff.php' ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8v9h-6v-6H9v6H3z"/></svg>Overview</a>
            <a href="port-staff-bookings.php" class="<?= $staffPage === 'port-staff-bookings.php' ? 'is-active' : '' ?>" <?= $staffPage === 'port-staff-bookings.php' ? 'aria-current="page"' : '' ?> aria-label="Open the full booking verification list"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v17H5zM9 2v5m6-5v5M8 12l2.5 2.5L16 9"/></svg>Booking Verification</a>
            <a href="port-staff-schedules.php" class="<?= $staffPage === 'port-staff-schedules.php' ? 'is-active' : '' ?>" <?= $staffPage === 'port-staff-schedules.php' ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4m8-4v4M3 9h18m-13 4h2m4 0h2m-8 4h2"/></svg>Trip Schedules</a>
            <a href="port-staff-capacity.php" class="<?= $staffPage === 'port-staff-capacity.php' ? 'is-active' : '' ?>" <?= $staffPage === 'port-staff-capacity.php' ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 16h18l-3 4H6zM5 16l2-7h10l2 7M12 9V4m0 0 4 3h-4"/></svg>Vessel Capacity</a>

            <div class="sidebar-bottom">
                <a href="#top">← &nbsp; Back to top</a>
                <form method="post" onsubmit="return confirm('Are you sure you want to sign out?');">
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <button class="sidebar-signout" type="submit" name="logout">Sign Out</button>
                </form>
            </div>
        </aside>

        <main
            class="staff-main"
            id="top"
            data-today="<?= h($today) ?>"
            data-current-date="<?= h($date) ?>"
            data-current-route="<?= h($route) ?>"
            data-schedule-route-filter="<?= h($scheduleRouteFilter) ?>"
            data-anilao-origin="<?= h($anilaoOrigin) ?>"
        >
            <div class="content-wrap">
                <?php if ($staffPage === 'port-staff-bookings.php'): ?>
                    <header class="staff-page-banner" aria-labelledby="bookingPageTitle">
                        <div>
                            <h1 id="bookingPageTitle">Booking Verification</h1>
                            <p>Review and verify passenger bookings for upcoming trips.</p>
                        </div>
                        <div class="staff-page-user"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21c.5-4 2.8-6 7-6s6.5 2 7 6"/></svg>Port Staff <span aria-hidden="true"></span></div>
                    </header>
                <?php endif; ?>
                <?php if ($staffPage === 'port-staff-schedules.php'): ?>
                    <header class="staff-page-banner" aria-labelledby="schedulePageTitle">
                        <div>
                            <h1 id="schedulePageTitle">Trip Schedules</h1>
                            <p>Review daily ferry departures, active vessels, and seat availability.</p>
                        </div>
                        <div class="staff-page-user"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21c.5-4 2.8-6 7-6s6.5 2 7 6"/></svg>Port Staff <span aria-hidden="true"></span></div>
                    </header>
                <?php endif; ?>
                <section id="overview" aria-labelledby="overview-title">
                    <div class="overview-heading">
                        <div>
                            <div class="eyebrow">PORT OPERATIONS</div>
                            <h2 id="overview-title">Port Operations – Dashboard</h2>
                            <p class="overview-intro">Monitor bookings, schedules, and port activities in real time.</p>
                        </div>
                        <div class="overview-actions"><span class="overview-period">Reporting month · <?= h($currentMonthStart->format('F Y')) ?></span><span class="live-update-status" id="liveUpdateStatus" role="status" aria-live="polite"><i aria-hidden="true"></i><span id="liveUpdateMessage">Connecting</span></span><button class="dashboard-refresh" id="refreshDashboard" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M6.1 9a6.5 6.5 0 0 1 11-2L20 12M4 12l2.9 5a6.5 6.5 0 0 0 11-2"/></svg>Refresh</button></div>
                    </div>

                    <div class="stats">
                    <article class="card stat-pending">
                        <div class="stat-heading">
                            <span class="stat-label">Pending verification</span>
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"></circle><path d="M12 7v5l3 2"></path></svg>
                            </span>
                        </div>
                        <div>
                            <strong class="stat-value" id="pendingCount"><?= $pending ?></strong>
                            <span class="stat-footnote">Awaiting staff review</span>
                        </div>
                    </article>

                    <article class="card stat-verified">
                        <div class="stat-heading">
                            <span class="stat-label">Verified bookings</span>
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="m5 12 4.2 4.2L19 6.5"></path><circle cx="12" cy="12" r="9"></circle></svg>
                            </span>
                        </div>
                        <div>
                            <strong class="stat-value" id="verifiedCount"><?= $verified ?></strong>
                            <span class="stat-footnote">Confirmed for travel</span>
                        </div>
                    </article>

                    <article class="card stat-onboard">
                        <div class="stat-heading">
                            <span class="stat-label">On board</span>
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M3 16.5h18l-2.2 3H5.2l-2.2-3Z"></path><path d="M5 16.5 7 9h10l2 7.5M12 9V4m0 0 4 3h-4"></path></svg>
                            </span>
                        </div>
                        <strong class="stat-value" id="onBoardCount"><?= $onBoard ?></strong>
                    </article>

                    <article class="card stat-today">
                        <div class="stat-heading">
                            <span class="stat-label">Total bookings</span>
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"></circle><path d="M3.5 19c.4-3 2.2-4.5 5.5-4.5s5.1 1.5 5.5 4.5M16 5.5a3 3 0 0 1 0 5.8M17 14.5c2.2.4 3.4 1.9 3.5 4.5"></path></svg>
                            </span>
                        </div>
                        <div>
                            <strong class="stat-value" id="todayCount"><?= $totalBookingCount ?></strong>
                            <span class="stat-footnote">All booking requests</span>
                        </div>
                    </article>
                    </div>

                    <div class="overview-panels">
                        <section class="card overview-panel" aria-labelledby="overviewSailingsTitle">
                            <div class="overview-panel-heading">
                                <div>
                                    <div class="eyebrow">TODAY</div>
                                    <h3 id="overviewSailingsTitle">Upcoming Trip Schedules</h3>
                                </div>
                                <a class="overview-panel-link" href="port-staff-schedules.php">View schedules <span aria-hidden="true">→</span></a>
                            </div>
                            <div class="overview-sailing-list" id="overviewSailingItems">
                                <?php foreach ($overviewSailings as $sailing): ?>
                                    <?php $sailingAvailability = $sailing['available'] === 0 ? 'Full' : ($sailing['available'] <= (int) ceil($sailing['capacity'] * .15) ? 'Limited seats' : 'Open'); ?>
                                    <article class="overview-sailing-row" data-overview-sailing data-route-code="<?= h($sailing['route_code']) ?>" data-departure-time="<?= h($sailing['departure_time']) ?>" data-date="<?= h($today) ?>" data-capacity="<?= (int) $sailing['capacity'] ?>">
                                        <span class="overview-sailing-photos" aria-label="Vessel photos for this departure">
                                            <?php foreach (array_slice($vesselImages, 0, 2, true) as $overviewVesselName => $overviewVesselImage): ?>
                                                <img src="<?= h($overviewVesselImage !== '' ? $overviewVesselImage : 'assets/bg4.jpg') ?>" alt="<?= h($overviewVesselName) ?>" loading="lazy">
                                            <?php endforeach; ?>
                                        </span>
                                        <div class="overview-sailing-trip"><strong><?= h($sailing['departure_time']) ?></strong><span><?= h($sailing['route_label']) ?></span></div>
                                        <div class="overview-sailing-load"><span data-overview-sailing-summary><?= (int) $sailing['booking_count'] ?> booking(s) · <?= (int) $sailing['seats_booked'] ?> booked · <?= (int) $sailing['available'] ?> available</span><b class="overview-sailing-status<?= $sailing['available'] === 0 ? ' is-full' : '' ?>" data-overview-sailing-status><?= h($sailingAvailability) ?></b></div>
                                    </article>
                                <?php endforeach; ?>
                                <?php if (!$overviewSailings): ?>
                                    <p class="overview-empty" data-overview-sailing-empty>No more sailings are scheduled for today.</p>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="card overview-panel" aria-labelledby="overviewReviewTitle">
                            <div class="overview-panel-heading">
                                <div>
                                    <div class="eyebrow">OLDEST REQUESTS FIRST</div>
                                    <h3 id="overviewReviewTitle">Bookings to Review <span class="overview-queue-count" id="overviewQueueCount"><?= count($pendingReviewQueue) ?></span></h3>
                                </div>
                                <a href="port-staff-bookings.php?status=pending">Open queue <span aria-hidden="true">→</span></a>
                            </div>
                            <div class="overview-review-list" id="overviewReviewItems">
                                <?php foreach ($pendingReviewQueue as $pendingBooking): ?>
                                    <?php $pendingRouteLabel = ($pendingBooking['route_code'] ?? '') === 'anilao-tingloy' ? $anilaoOrigin . ' → Tingloy' : 'Tingloy → ' . $anilaoOrigin; ?>
                                    <a class="overview-review-row" href="<?= h('port-staff-bookings.php?' . http_build_query(['q' => $pendingBooking['booking_code'], 'status' => 'pending'])) ?>">
                                        <span class="overview-review-code"><?= h($pendingBooking['booking_code']) ?></span>
                                        <strong><?= h($pendingBooking['lead_name']) ?></strong>
                                        <small><?= h($pendingRouteLabel) ?> · <?= h($pendingBooking['travel_date']) ?> · <?= h($pendingBooking['departure_time']) ?></small>
                                        <span class="overview-review-action">Review <b aria-hidden="true">→</b></span>
                                    </a>
                                <?php endforeach; ?>
                                <?php if (!$pendingReviewQueue): ?>
                                    <p class="overview-empty" data-overview-review-empty>No bookings are waiting for review.</p>
                                <?php endif; ?>
                            </div>
                        </section>
                    </div>
                </section>

                <section class="card" id="bookings">
                    <div class="eyebrow">BOOKING VERIFICATION</div>
                    <h2 class="booking-section-title">Booking requests</h2>
                    <p class="booking-list-intro">Search bookings, review passenger details, and verify requests before departure.</p>
                    <?php if ($verificationNotice): ?>
                        <p
                            class="<?= $verificationNotice['type'] === 'success' ? 'notice' : 'notice-warning' ?>"
                            role="status"
                        >
                            <?= h($verificationNotice['text']) ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($verificationError !== ''): ?>
                        <p class="login-error" role="alert"><?= h($verificationError) ?></p>
                    <?php endif; ?>

                    <form class="booking-filters" method="get" action="port-staff-bookings.php" role="search">
                        <label class="booking-search-field">
                            <span class="sr-only">Search by booking code, passenger name, or phone number</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.5"/><path d="m16 16 5 5"/></svg>
                            <input type="search" name="q" value="<?= h($search) ?>" placeholder="Search by booking code, passenger name, or phone number...">
                        </label>
                        <label class="booking-filter-select">
                            <span class="sr-only">Filter by status</span>
                            <select name="status">
                                <option value="" <?= $status === '' ? 'selected' : '' ?>>All Statuses</option>
                                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="verified" <?= $status === 'verified' ? 'selected' : '' ?>>Verified</option>
                                <option value="on_board" <?= $status === 'on_board' ? 'selected' : '' ?>>On Board</option>
                                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Expired</option>
                            </select>
                        </label>
                        <label class="booking-filter-select">
                            <span class="sr-only">Filter by route</span>
                            <select name="booking_route">
                                <option value="" <?= $bookingRouteFilter === '' ? 'selected' : '' ?>>All Routes</option>
                                <option value="anilao-tingloy" <?= $bookingRouteFilter === 'anilao-tingloy' ? 'selected' : '' ?>><?= h($anilaoOrigin) ?> to Tingloy</option>
                                <option value="tingloy-anilao" <?= $bookingRouteFilter === 'tingloy-anilao' ? 'selected' : '' ?>>Tingloy to <?= h($anilaoOrigin) ?></option>
                            </select>
                        </label>
                        <button class="booking-search-button" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.5"/><path d="m16 16 5 5"/></svg>Search</button>
                    </form>

                    <nav class="booking-list-nav" aria-label="Booking status filters">
                        <?php
                        $bookingListViews = [
                            'pending' => 'Pending',
                            'verified' => 'Verified',
                            'on_board' => 'On board',
                            'cancelled' => 'Cancelled',
                            'expired' => 'Expired',
                        ];
                        foreach ($bookingListViews as $listStatus => $listLabel):
                            $listCount = (int) ($bookingStatusCounts[$listStatus] ?? 0);
                            $listUrl = 'port-staff-bookings.php?' . http_build_query(array_filter([
                                'q' => $search,
                                'status' => $listStatus,
                                'booking_route' => $bookingRouteFilter,
                            ], static fn ($value) => $value !== '')) . '#bookings';
                            $isCurrentListView = $status === $listStatus;
                        ?>
                            <a class="booking-list-nav-link<?= $isCurrentListView ? ' is-active' : '' ?>" data-status="<?= h($listStatus) ?>" href="<?= h($listUrl) ?>" <?= $isCurrentListView ? 'aria-current="page"' : '' ?>>
                                <span><?= h($listLabel) ?></span><?php if ($listStatus === 'pending'): ?><b aria-label="<?= number_format($listCount) ?> pending bookings"<?= $listCount < 1 ? ' hidden' : '' ?>><?= number_format($listCount) ?></b><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>

                    <p class="booking-review-hint">Bookings are ordered by departure time. Open a booking to inspect its passenger manifest and sailing checks before verification.</p>
                    <div
                        class="table booking-table-scroll"
                        tabindex="0"
                        aria-label="Booking verification results; scroll to view more bookings"
                    >
                        <table>
                            <thead>
                                <tr>
                                    <th>Booking Code</th>
                                    <th>Passenger Name</th>
                                    <th>Route</th>
                                    <th>Departure</th>
                                    <th>Passengers</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="liveBookingRows">
                                <?php foreach ($filtered as $booking): ?>
                                    <?php $bookingStatus = $booking['status'] ?? 'pending'; ?>
                                    <?php $bookingRouteLabel = ($booking['route_code'] ?? '') === 'anilao-tingloy' ? $anilaoOrigin . ' to Tingloy' : 'Tingloy to ' . $anilaoOrigin; ?>
                                    <tr>
                                        <td><strong><?= h($booking['booking_code'] ?? '') ?></strong></td>
                                        <td><?= h($booking['lead_name'] ?? '') ?><span class="muted"><?= h($booking['phone'] ?? '') ?></span></td>
                                        <td><?= h($bookingRouteLabel) ?></td>
                                        <td><span class="booking-departure-time"><?= h($booking['departure_time'] ?? '') ?></span><small class="booking-departure-date"><?= h($booking['travel_date'] ?? '') ?></small></td>
                                        <td class="booking-passenger-count"><?= h($booking['passenger_count'] ?? 0) ?></td>
                                        <td><span class="badge <?= h($bookingStatus) ?>"><?= h($bookingStatus === 'pending' ? 'Pending Review' : ucwords(str_replace('_', ' ', $bookingStatus))) ?></span></td>
                                        <td><div class="booking-actions">
                                            <?php if ($bookingStatus === 'pending'): ?>
                                                <form method="post" data-review-booking>
                                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                                    <input type="hidden" name="date" value="<?= h($date) ?>">
                                                    <input type="hidden" name="route" value="<?= h($route) ?>">
                                                    <input type="hidden" name="q" value="<?= h($search) ?>">
                                                    <input type="hidden" name="status" value="<?= h($status) ?>">
                                                    <input type="hidden" name="booking_route" value="<?= h($bookingRouteFilter) ?>">
                                                    <button class="booking-verify-button" type="submit" name="verify">Verify</button>
                                                </form>
                                            <?php endif; ?>
                                        </div></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="booking-table-footer">
                        <p id="bookingResultSummary" role="status">Showing <?= count($filtered) ? '1-' . min(5, count($filtered)) . ' of ' . count($filtered) : '0' ?> <?= h($status !== '' ? str_replace('_', ' ', $status) : 'all') ?> booking<?= count($filtered) === 1 ? '' : 's' ?></p>
                        <nav class="booking-pagination" aria-label="Booking result pages">
                            <button type="button" data-page-previous aria-label="Previous page" disabled>&lsaquo;</button>
                            <span data-page-current aria-current="page">1</span>
                            <button type="button" data-page-next aria-label="Next page" disabled>&rsaquo;</button>
                        </nav>
                    </div>
                    <p class="hint">
                        Scan a ticket QR with the separate scanner, then search for its booking reference here.
                    </p>
                    <dialog class="booking-review-dialog" id="bookingReviewDialog" aria-labelledby="reviewDialogTitle">
                        <div class="booking-review-shell">
                            <header class="booking-review-header">
                                <div><div class="eyebrow">BOOKING REVIEW</div><h2 id="reviewDialogTitle">Review before approval</h2></div>
                                <button class="booking-review-close" type="button" data-close-review aria-label="Close booking review">&times;</button>
                            </header>
                            <p class="booking-review-error" id="reviewError" role="alert" hidden></p>
                            <div class="booking-review-loading" id="reviewLoading" role="status">Loading booking details...</div>
                            <div id="reviewContent" hidden>
                                <div class="booking-review-summary">
                                    <div><span>BOOKING REFERENCE</span><strong id="reviewBookingCode"></strong></div>
                                    <div><span>LEAD PASSENGER</span><strong id="reviewLeadName"></strong></div>
                                    <div><span>CONTACT</span><strong id="reviewContact"></strong></div>
                                    <div><span>PASSENGERS</span><strong id="reviewPassengerCount"></strong></div>
                                </div>
                                <section class="booking-review-block" aria-labelledby="reviewManifestTitle">
                                    <div class="booking-review-block-heading"><h3 id="reviewManifestTitle">Passenger manifest</h3><span id="reviewManifestStatus" class="review-check-badge"></span></div>
                                    <ol class="booking-review-passengers" id="reviewPassengers"></ol>
                                </section>
                                <section class="booking-review-block" aria-labelledby="reviewTripTitle">
                                    <h3 id="reviewTripTitle">Trip and availability checks</h3>
                                    <div class="booking-review-legs" id="reviewLegs"></div>
                                </section>
                                <form class="booking-review-approve" id="reviewApproveForm" method="post">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="booking_id" id="reviewBookingId" value="">
                                    <input type="hidden" name="date" id="reviewFilterDate" value="">
                                    <input type="hidden" name="route" id="reviewFilterRoute" value="">
                                    <input type="hidden" name="q" id="reviewFilterQuery" value="">
                                    <input type="hidden" name="status" id="reviewFilterStatus" value="">
                                    <input type="hidden" name="booking_route" id="reviewFilterBookingRoute" value="">
                                    <label class="booking-review-confirm"><input type="checkbox" id="reviewConfirmCheck" required> I've reviewed the passenger and trip details.</label>
                                    <button class="btn" type="submit" name="verify" id="reviewApproveButton" disabled>Approve booking and send confirmation</button>
                                </form>
                            </div>
                        </div>
                    </dialog>
                </section>

                                <section class="staff-schedules-page" id="schedules">
                    <?php
                    $scheduleCalendarRoutes = [$scheduleRouteFilter];
                    $scheduleRouteOrigins = [
                        'anilao-tingloy' => [$anilaoOrigin, 'Tingloy'],
                        'tingloy-anilao' => ['Tingloy', $anilaoOrigin],
                    ];
                    $scheduleVesselList = $vessels;
                    ?>
                    <div class="schedule-dashboard-grid">
                        <section class="card schedule-calendar-panel" aria-labelledby="sailingCalendarTitle">
                            <div class="schedule-panel-title"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4m8-4v4M3 9h18m-13 4h2m4 0h2m-8 4h2"/></svg><h2 id="sailingCalendarTitle">Sailing Calendar</h2></div>
                            <div class="schedule-calendar-head">
                                <h3><?= h($calendarStart->format('F Y')) ?></h3>
                                <nav aria-label="Calendar month">
                                    <a class="schedule-month-button" href="<?= h($staffPage . '?' . http_build_query(['month' => $calendarPreviousMonth, 'date' => $calendarPreviousMonth . '-01', 'route' => $route, 'schedule_route' => $scheduleRouteFilter, 'schedule_status' => $scheduleStatus])) ?>">&lsaquo; Previous</a>
                                    <a class="schedule-month-button is-today" href="<?= h($staffPage . '?' . http_build_query(['month' => date('Y-m'), 'date' => $today, 'route' => $route, 'schedule_route' => $scheduleRouteFilter, 'schedule_status' => $scheduleStatus])) ?>">Today</a>
                                    <a class="schedule-month-button" href="<?= h($staffPage . '?' . http_build_query(['month' => $calendarNextMonth, 'date' => $calendarNextMonth . '-01', 'route' => $route, 'schedule_route' => $scheduleRouteFilter, 'schedule_status' => $scheduleStatus])) ?>">Next &rsaquo;</a>
                                </nav>
                            </div>
                            <div class="schedule-calendar-weekdays" aria-hidden="true">
                                <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday): ?><span><?= h($weekday) ?></span><?php endforeach; ?>
                            </div>
                            <div class="schedule-calendar" aria-label="Sailing calendar for <?= h($calendarStart->format('F Y')) ?>">
                                <?php for ($blankDay = 0; $blankDay < $calendarStartOffset; $blankDay++): ?><span class="calendar-empty" aria-hidden="true"></span><?php endfor; ?>
                                <?php for ($dayNumber = 1; $dayNumber <= $calendarDaysInMonth; $dayNumber++): ?>
                                    <?php
                                    $calendarDate = $calendarStart->setDate((int) $calendarStart->format('Y'), (int) $calendarStart->format('m'), $dayNumber);
                                    $calendarDateValue = $calendarDate->format('Y-m-d');
                                    $calendarDepartureCount = 0;
                                    $calendarDayStatuses = ['scheduled' => 0, 'departing_soon' => 0, 'departed' => 0];
                                    foreach ($scheduleCalendarRoutes as $calendarRouteCode) {
                                        foreach ($times[$calendarRouteCode] as $calendarTime) {
                                            $calendarTimestamp = strtotime($calendarDateValue . ' ' . $calendarTime);
                                            $calendarStatus = $calendarTimestamp === false || $calendarTimestamp <= time()
                                                ? 'departed'
                                                : ($calendarTimestamp <= time() + 7200 ? 'departing_soon' : 'scheduled');
                                            $calendarDayStatuses[$calendarStatus]++;
                                            $calendarDepartureCount++;
                                        }
                                    }
                                    $dateBookingCount = 0;
                                    foreach ($scheduleCalendarRoutes as $calendarRouteCode) {
                                        $dateBookingCount += (int) ($calendarBookingCounts[$calendarDateValue][$calendarRouteCode] ?? 0);
                                    }
                                    $isSelectedCalendarDay = $calendarDateValue === $date;
                                    ?>
                                    <a class="calendar-day<?= $isSelectedCalendarDay ? ' is-selected' : '' ?><?= $calendarDateValue === $today ? ' is-today' : '' ?><?= $dateBookingCount > 0 ? ' has-bookings' : '' ?>" href="<?= h($staffPage . '?' . http_build_query(['date' => $calendarDateValue, 'month' => $calendarMonth, 'route' => $route, 'schedule_route' => $scheduleRouteFilter, 'schedule_status' => $scheduleStatus]) . '#selected-departures') ?>" aria-label="<?= h($calendarDate->format('l, F j')) ?>: <?= $calendarDepartureCount ?> departures, <?= $dateBookingCount ?> booked trip legs">
                                        <strong><?= $dayNumber ?></strong>
                                        <?php if ($dateBookingCount > 0): ?><i class="calendar-booking-dot" aria-hidden="true"></i><?php endif; ?>
                                    </a>
                                <?php endfor; ?>
                            </div>
                        </section>

                        <section class="card selected-departures-panel" id="selected-departures" aria-labelledby="selectedDeparturesTitle">
                            <div class="selected-departures-header">
                                <div class="schedule-panel-title"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><h2 id="selectedDeparturesTitle">Selected Day Departures</h2></div>
                            </div>
                            <div class="selected-date-title"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4m8-4v4M3 9h18"/></svg><h3><?= h(date('l, F j, Y', strtotime($date))) ?></h3></div>
                            <nav class="departure-origin-tabs" role="tablist" aria-label="Choose departure origin">
                                <?php foreach ($scheduleRouteOrigins as $originRouteCode => [$originName, $destinationName]): ?>
                                    <?php $originTabActive = $scheduleRouteFilter === $originRouteCode; ?>
                                    <a class="departure-origin-tab<?= $originTabActive ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $originTabActive ? 'true' : 'false' ?>" href="<?= h($staffPage . '?' . http_build_query(['date' => $date, 'month' => $calendarMonth, 'route' => $route, 'schedule_route' => $originRouteCode, 'schedule_status' => $scheduleStatus]) . '#selected-departures') ?>">
                                        <span class="departure-origin-tab-icon" aria-hidden="true">↗</span>
                                        <span><strong><?= h($originName) ?></strong><small>to <?= h($destinationName) ?></small></span>
                                        <span class="departure-origin-tab-arrow" aria-hidden="true">›</span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                            <div class="route-departure-groups">
                                <?php foreach ($scheduleCalendarRoutes as $scheduleDisplayRoute): ?>
                                    <section class="route-departure-group" aria-label="Departures from <?= h($scheduleRouteOrigins[$scheduleDisplayRoute][0]) ?> to <?= h($scheduleRouteOrigins[$scheduleDisplayRoute][1]) ?>">
                                        <h3><span>From <?= h($scheduleRouteOrigins[$scheduleDisplayRoute][0]) ?></span><small>to <?= h($scheduleRouteOrigins[$scheduleDisplayRoute][1]) ?></small></h3>
                                        <div class="schedule-departure-table-wrap">
                                            <table class="schedule-departure-table">
                                                <thead><tr><th>Departure</th><th>Assigned vessel</th><th>Available seats</th><th>Status</th></tr></thead>
                                                <tbody>
                                                    <?php $routeDepartureRows = 0; ?>
                                                    <?php foreach ($times[$scheduleDisplayRoute] as $scheduleDepartureTime): ?>
                                                        <?php
                                                        $scheduleDepartureTimestamp = strtotime($date . ' ' . $scheduleDepartureTime);
                                                        $scheduleDepartureStatus = $scheduleDepartureTimestamp === false || $scheduleDepartureTimestamp <= time()
                                                            ? 'departed'
                                                            : ($scheduleDepartureTimestamp <= time() + 7200 ? 'departing_soon' : 'scheduled');
                                                        if ($scheduleStatus !== 'all' && $scheduleStatus !== $scheduleDepartureStatus) continue;
                                                        $assignedVesselName = (string) ($scheduleVesselByRouteTime[$scheduleDisplayRoute][$scheduleDepartureTime] ?? '');
                                                        $scheduleDefaultCapacity = $assignedVesselName !== ''
                                                            ? (int) $scheduleVesselList[$assignedVesselName]
                                                            : 0;
                                                        $scheduleKey = $scheduleDepartureTime . '|' . strtolower($assignedVesselName);
                                                        $scheduleInventoryKey = $scheduleDisplayRoute . '|' . $scheduleKey;
                                                        $scheduleInventory = $assignedVesselName !== ''
                                                            ? ($scheduleInventoryBySailing[$scheduleInventoryKey] ?? null)
                                                            : null;
                                                        $scheduleCapacity = $scheduleInventory
                                                            ? (int) $scheduleInventory['seat_capacity']
                                                            : $scheduleDefaultCapacity;
                                                        $scheduleAvailableSeats = $scheduleInventory
                                                            ? (int) $scheduleInventory['seats_available']
                                                            : $scheduleCapacity;
                                                        $routeDepartureRows++;
                                                        ?>
                                                        <tr data-schedule-departure data-route-code="<?= h($scheduleDisplayRoute) ?>" data-departure-time="<?= h($scheduleDepartureTime) ?>" data-travel-date="<?= h($date) ?>" data-vessel="<?= h($assignedVesselName) ?>" data-capacity="<?= $scheduleCapacity ?>">
                                                            <td><strong><?= h($scheduleDepartureTime) ?></strong></td>
                                                            <td>
                                                                <?php if ($assignedVesselName !== ''): ?>
                                                                    <span class="schedule-vessel-cell"><img src="<?= h(($vesselImages[$assignedVesselName] ?? '') !== '' ? $vesselImages[$assignedVesselName] : 'assets/bg4.jpg') ?>" alt="" loading="lazy"><?= h($assignedVesselName) ?></span>
                                                                <?php else: ?>
                                                                    <span class="schedule-vessel-empty">No active vessels</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><strong data-schedule-seat-summary><?= $scheduleAvailableSeats ?> / <?= $scheduleCapacity ?></strong> available</td>
                                                            <td><span class="schedule-departure-status status-<?= h($scheduleDepartureStatus) ?>" data-schedule-status><i aria-hidden="true"></i><?= h(match ($scheduleDepartureStatus) { 'departed' => 'Departed', 'departing_soon' => 'Departing Soon', default => 'Scheduled' }) ?></span></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    <?php if ($routeDepartureRows === 0): ?><tr><td colspan="4" class="schedule-empty-row">No departures for this origin on the selected day.</td></tr><?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </section>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>

                </section>

                <section class="card" id="capacity">
                    <div class="capacity-filters-wrap">
                        <form class="capacity-filters" method="get" action="port-staff-capacity.php">
                            <label><span>Select Date</span><input type="date" name="date" value="<?= h($date) ?>"></label>
                            <label><span>Route</span><select name="capacity_route"><option value="all" <?= $capacityRouteFilter === 'all' ? 'selected' : '' ?>>All Routes</option><option value="anilao-tingloy" <?= $capacityRouteFilter === 'anilao-tingloy' ? 'selected' : '' ?>><?= h($anilaoOrigin) ?> to Tingloy</option><option value="tingloy-anilao" <?= $capacityRouteFilter === 'tingloy-anilao' ? 'selected' : '' ?>>Tingloy to <?= h($anilaoOrigin) ?></option></select></label>
                            <label><span>Vessel</span><select name="capacity_vessel"><option value="all" <?= $capacityVesselFilter === 'all' ? 'selected' : '' ?>>All Vessels</option><?php foreach ($vessels as $capacityVesselName => $_capacityVesselSeats): ?><option value="<?= h($capacityVesselName) ?>" <?= $capacityVesselFilter === $capacityVesselName ? 'selected' : '' ?>><?= h($capacityVesselName) ?></option><?php endforeach; ?></select></label>
                            <button type="submit">Show Capacity</button>
                        </form>
                    </div>
                    <div class="capacity-page-title"><span class="eyebrow">VESSEL CAPACITY</span><h2>Seat availability</h2><p>Monitor bookings and available seats by departure and vessel.</p></div>
                    <div class="eyebrow">VESSEL CAPACITY</div>
                    <h2>
                        <?= h(date('M j, Y', strtotime($date))) ?>
                        · <?= h($routeLabel) ?>
                    </h2>
                    <p class="hint">
                        Seat availability by departure and vessel. Full sailings cannot be booked.
                    </p>

                    <?php if (count($times[$route]) > 4): ?>
                        <p class="hint">Scroll inside the schedule list to see more departures.</p>
                    <?php endif; ?>
                    <div
                        class="capacity-sailings"
                        tabindex="0"
                        aria-label="Vessel capacity by departure; scroll to view more"
                    >
                        <?php foreach ($capacityRoutes as $capacityDisplayRoute): ?>
                        <?php foreach (($capacityDeparturesByRoute[$capacityDisplayRoute] ?? []) as $departureTime => $capacityDepartureInventoryRows): ?>
                            <article
                                class="capacity-sailing"
                                data-capacity-sailing
                                data-departure="<?= h($departureTime) ?>"
                                data-route-code="<?= h($capacityDisplayRoute) ?>"
                            >
                                <header class="capacity-sailing-heading">
                                    <div>
                                        <div class="capacity-sailing-route"><?= h($capacityRouteOrigins[$capacityDisplayRoute][0]) ?> &rarr; <?= h($capacityRouteOrigins[$capacityDisplayRoute][1]) ?></div>
                                        <strong class="capacity-sailing-time"><?= h(date('h:i A', strtotime($departureTime))) ?></strong>
                                    </div>
                                    <span class="capacity-sailing-date"><?= h(date('M j', strtotime($date))) ?></span>
                                </header>

                                <div class="capacity-vessels">
                                    <?php foreach ($capacityDepartureInventoryRows as $inventory): ?>
                                        <?php
                                        $vesselName = (string) $inventory['vessel_name'];
                                        $vesselImagePath = $vesselImages[$vesselName] ?? '';
                                        $capacity = max(0, (int) $inventory['seat_capacity']);
                                        $available = max(0, min($capacity, (int) $inventory['seats_available']));
                                        $used = max(0, $capacity - $available);
                                        $percentageUsed = $capacity > 0
                                            ? min(100, (int) round(($used / $capacity) * 100))
                                            : 0;
                                        $isFull = $available === 0;
                                        $availabilityLabel = $isFull
                                            ? 'Full'
                                            : ($available <= (int) ceil($capacity * 0.15) ? 'Limited' : 'Available');
                                        ?>
                                        <article
                                            class="capacity-vessel<?= $isFull ? ' is-full' : '' ?>"
                                            data-capacity-vessel
                                            data-departure="<?= h($departureTime) ?>"
                                            data-route-code="<?= h($capacityDisplayRoute) ?>"
                                            data-vessel="<?= h($vesselName) ?>"
                                            data-capacity="<?= $capacity ?>"
                                        >
                                            <div class="capacity-vessel-top">
                                                <img class="capacity-vessel-photo" src="<?= h($vesselImagePath !== '' ? $vesselImagePath : 'assets/bg4.jpg') ?>" alt="" loading="lazy">
                                                <span class="capacity-vessel-name"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 15h18l-3 5H7l-4-5Zm2-2 2-6h10l3 6M10 7V4h4v3M2 21c2 1 4 1 6 0s4-1 6 0 4 1 8 0"/></svg><?= h($vesselName) ?></span>
                                                <span class="capacity-status<?= $isFull ? ' is-full' : (!$isFull && $available <= (int) ceil($capacity * 0.15) ? ' is-limited' : '') ?>" data-capacity-status>
                                                    <?= h($availabilityLabel) ?>
                                                </span>
                                            </div>
                                            <div class="capacity-vessel-numbers">
                                                <span>Seats Booked: <strong data-capacity-booked><?= $used ?></strong></span>
                                                <span>Seats Available: <strong data-capacity-available><?= $available ?></strong></span>
                                                <span>Total: <strong data-capacity-total><?= $capacity ?></strong></span>
                                            </div>
                                            <div
                                                class="bar"
                                                role="progressbar"
                                                aria-label="<?= h($vesselName) ?> seats booked for <?= h($departureTime) ?>"
                                                aria-valuemin="0"
                                                aria-valuemax="<?= $capacity ?>"
                                                aria-valuenow="<?= $used ?>"
                                            >
                                                <i style="width: <?= $percentageUsed ?>%"></i>
                                            </div>
                                            <div class="capacity-utilization"><strong data-capacity-percentage><?= $percentageUsed ?></strong>% occupied</div>
                                            <div class="hint" data-capacity-seat-summary><?= $used ?> booked &middot; <?= $available ?> available</div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($capacityInventoryBySailing === []): ?>
                        <p class="capacity-empty-state">No vessel inventory records were found for the selected date and filters.</p>
                    <?php endif; ?>
                    <div class="capacity-legend"><span><i class="available"></i>Available</span><span><i class="limited"></i>Limited</span><span><i class="full"></i>Full</span></div>
                </section>

                <script>
                    const verifiedNotice = document.querySelector('[data-auto-dismiss]');
                    if (verifiedNotice) {
                        window.setTimeout(() => {
                            verifiedNotice.classList.add('is-hiding');
                            window.setTimeout(() => verifiedNotice.remove(), 200);
                        }, 500);
                    }

                    const staffMain = document.querySelector('.staff-main');
                    const bookingRows = document.querySelector('#liveBookingRows');
                    const bookingListParams = new URLSearchParams(window.location.search);
                    const bookingSearchTerm = bookingListParams.get('q') || '';
                    const bookingStatusFilter = bookingListParams.has('status')
                        ? (bookingListParams.get('status') || '')
                        : (document.body.dataset.staffPage === 'port-staff-bookings.php' ? 'pending' : '');
                    const bookingRouteFilter = bookingListParams.get('booking_route') || '';
                    const bookingPageSize = 5;
                    let currentBookingPage = 1;
                    const bookingPagePrevious = document.querySelector('[data-page-previous]');
                    const bookingPageNext = document.querySelector('[data-page-next]');
                    const bookingPageCurrent = document.querySelector('[data-page-current]');
                    const bookingResultSummary = document.querySelector('#bookingResultSummary');
                    const bookingEndpoint = new URL(window.location.href);
                    bookingEndpoint.search = 'live_bookings=1';
                    bookingEndpoint.searchParams.set('date', staffMain.dataset.currentDate);
                    bookingEndpoint.searchParams.set('route', staffMain.dataset.currentRoute);
                    bookingEndpoint.searchParams.set('schedule_route', staffMain.dataset.scheduleRouteFilter || 'all');
                    let bookingSnapshot = '';
                    let pollInProgress = false;
                    let latestBookings = <?= json_encode(
                        $rows,
                        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
                    ) ?>;
                    let latestCsrf = <?= json_encode(
                        $csrf,
                        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
                    ) ?>;

                    function renderOverviewPendingQueue(bookings) {
                        const list = document.querySelector('#overviewReviewItems');
                        const count = document.querySelector('#overviewQueueCount');
                        if (!list) return;
                        const pending = bookings
                            .filter((booking) => (booking.status || 'pending') === 'pending')
                            .sort((a, b) => Date.parse(String(a.created_at || '').replace(' ', 'T')) - Date.parse(String(b.created_at || '').replace(' ', 'T')))
                            .slice(0, 5);
                        if (count) count.textContent = String(pending.length);
                        const fragment = document.createDocumentFragment();
                        if (!pending.length) {
                            const empty = document.createElement('p');
                            empty.className = 'overview-empty';
                            empty.textContent = 'No bookings are waiting for review.';
                            fragment.append(empty);
                        }
                        pending.forEach((booking) => {
                            const origin = staffMain.dataset.anilaoOrigin || 'Anilao';
                            const routeLabel = booking.route_code === 'anilao-tingloy' ? `${origin} to Tingloy` : `Tingloy to ${origin}`;
                            const link = document.createElement('a');
                            link.className = 'overview-review-row';
                            link.href = `port-staff-bookings.php?${new URLSearchParams({ q: booking.booking_code || '', status: 'pending' })}`;
                            const code = document.createElement('span');
                            code.className = 'overview-review-code';
                            code.textContent = booking.booking_code || 'Booking';
                            const name = document.createElement('strong');
                            name.textContent = booking.lead_name || 'Passenger';
                            const details = document.createElement('small');
                            details.textContent = `${routeLabel} · ${booking.travel_date || ''} · ${booking.departure_time || ''}`;
                            const action = document.createElement('span');
                            action.className = 'overview-review-action';
                            action.textContent = 'Review →';
                            link.append(code, name, details, action);
                            fragment.append(link);
                        });
                        list.replaceChildren(fragment);
                    }

                    function renderOverviewSailingCounts(bookings) {
                        document.querySelectorAll('[data-overview-sailing]').forEach((card) => {
                            const routeCode = card.dataset.routeCode;
                            const departureTime = card.dataset.departureTime;
                            const date = card.dataset.date;
                            let seatsBooked = 0;
                            let bookingCount = 0;
                            bookings.forEach((booking) => {
                                if (['cancelled', 'expired'].includes(booking.status || 'pending')) return;
                                if (booking.travel_date === date && booking.route_code === routeCode && booking.departure_time === departureTime) {
                                    seatsBooked += Number(booking.passenger_count) || 0;
                                    bookingCount++;
                                }
                                if (booking.trip_type === 'round_trip' && booking.return_date === date && booking.return_departure_time === departureTime) {
                                    const returnRoute = booking.route_code === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy';
                                    if (returnRoute === routeCode) {
                                        seatsBooked += Number(booking.passenger_count) || 0;
                                        bookingCount++;
                                    }
                                }
                            });
                            const capacity = Number(card.dataset.capacity) || 0;
                            const available = Math.max(0, capacity - seatsBooked);
                            const summary = card.querySelector('[data-overview-sailing-summary]');
                            const status = card.querySelector('[data-overview-sailing-status]');
                            if (summary) summary.textContent = `${bookingCount} booking(s) · ${seatsBooked} booked · ${available} available`;
                            if (status) {
                                status.textContent = capacity === 0 ? 'No active vessels' : (available === 0 ? 'Full' : (available <= Math.ceil(capacity * .15) ? 'Limited seats' : 'Open'));
                                status.classList.toggle('is-full', capacity > 0 && available === 0);
                            }
                        });
                    }

                    const reviewDialog = document.querySelector('#bookingReviewDialog');
                    const reviewConfirmCheck = document.querySelector('#reviewConfirmCheck');
                    const reviewApproveButton = document.querySelector('#reviewApproveButton');
                    const reviewContent = document.querySelector('#reviewContent');
                    const reviewLoading = document.querySelector('#reviewLoading');
                    const reviewError = document.querySelector('#reviewError');

                    function appendReviewCheck(container, check) {
                        const row = document.createElement('li');
                        row.className = `review-check${check.ok ? ' is-ok' : ' is-warning'}`;
                        const icon = document.createElement('span');
                        icon.setAttribute('aria-hidden', 'true');
                        icon.textContent = check.ok ? String.fromCharCode(0x2713) : '!';
                        const label = document.createElement('span');
                        label.textContent = check.label;
                        row.append(icon, label);
                        container.append(row);
                    }

                    function renderBookingReview(data) {
                        const booking = data.booking;
                        document.querySelector('#reviewBookingCode').textContent = booking.booking_code || '';
                        document.querySelector('#reviewLeadName').textContent = booking.lead_name || '';
                        document.querySelector('#reviewContact').textContent = [booking.phone, booking.email].filter(Boolean).join(' / ') || 'No contact details';
                        document.querySelector('#reviewPassengerCount').textContent = `${booking.passenger_count} passenger(s)`;
                        document.querySelector('#reviewBookingId').value = booking.id;
                        document.querySelector('#reviewFilterDate').value = staffMain.dataset.currentDate;
                        document.querySelector('#reviewFilterRoute').value = staffMain.dataset.currentRoute;
                        document.querySelector('#reviewFilterQuery').value = bookingSearchTerm.trim();
                        document.querySelector('#reviewFilterStatus').value = bookingStatusFilter;
                        document.querySelector('#reviewFilterBookingRoute').value = bookingRouteFilter;
                        document.querySelector('#reviewApproveForm').hidden = booking.status !== 'pending';

                        const passengersList = document.querySelector('#reviewPassengers');
                        passengersList.replaceChildren();
                        (data.passengers || []).forEach((passenger) => {
                            const item = document.createElement('li');
                            const name = document.createElement('strong');
                            name.textContent = passenger.passenger_name || 'Name missing';
                            const details = document.createElement('span');
                            details.textContent = `${passenger.classification || 'Classification missing'} / ${passenger.age === null ? 'Age not recorded' : `Age ${passenger.age}`}`;
                            item.append(name, details);
                            passengersList.append(item);
                        });
                        const manifestStatus = document.querySelector('#reviewManifestStatus');
                        manifestStatus.textContent = data.manifest.label;
                        manifestStatus.className = `review-check-badge${data.manifest.ok ? ' is-ok' : ' is-warning'}`;

                        const legsContainer = document.querySelector('#reviewLegs');
                        legsContainer.replaceChildren();
                        (data.legs || []).forEach((leg) => {
                            const card = document.createElement('article');
                            card.className = 'booking-review-leg';
                            const heading = document.createElement('h4');
                            heading.textContent = leg.label;
                            const trip = document.createElement('p');
                            trip.textContent = `${leg.route} | ${leg.date} | ${leg.departure}`;
                            const vessel = document.createElement('p');
                            vessel.textContent = `Vessel: ${leg.vessel || 'Not assigned'}`;
                            const checks = document.createElement('ul');
                            checks.className = 'booking-review-checks';
                            (leg.checks || []).forEach((check) => appendReviewCheck(checks, check));
                            card.append(heading, trip, vessel, checks);
                            legsContainer.append(card);
                        });
                    }

                    async function openBookingReview(bookingId) {
                        reviewError.hidden = true;
                        reviewError.textContent = '';
                        reviewContent.hidden = true;
                        reviewLoading.hidden = false;
                        reviewConfirmCheck.checked = false;
                        reviewApproveButton.disabled = true;
                        reviewDialog.showModal();
                        try {
                            const detailUrl = new URL(window.location.href);
                            detailUrl.searchParams.delete('live_bookings');
                            detailUrl.searchParams.set('booking_detail', bookingId);
                            const response = await fetch(detailUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                            const data = await response.json();
                            if (!response.ok) throw new Error(data.error || 'Could not load booking details.');
                            renderBookingReview(data);
                            reviewLoading.hidden = true;
                            reviewContent.hidden = false;
                        } catch (error) {
                            reviewLoading.hidden = true;
                            reviewError.textContent = error.message || 'Could not load booking details.';
                            reviewError.hidden = false;
                        }
                    }

                    reviewConfirmCheck.addEventListener('change', () => {
                        reviewApproveButton.disabled = !reviewConfirmCheck.checked;
                    });
                    document.querySelector('[data-close-review]').addEventListener('click', () => reviewDialog.close());
                    bookingRows.addEventListener('submit', (event) => {
                        const reviewForm = event.target.closest('form[data-review-booking]');
                        if (!reviewForm) return;
                        event.preventDefault();
                        openBookingReview(reviewForm.elements.booking_id.value);
                    });
                    bookingRows.addEventListener('click', (event) => {
                        const viewButton = event.target.closest('[data-open-booking]');
                        if (viewButton) openBookingReview(viewButton.dataset.bookingId);
                    });
                    bookingPagePrevious.addEventListener('click', () => {
                        currentBookingPage = Math.max(1, currentBookingPage - 1);
                        renderBookingRows(latestBookings, latestCsrf);
                    });
                    bookingPageNext.addEventListener('click', () => {
                        currentBookingPage += 1;
                        renderBookingRows(latestBookings, latestCsrf);
                    });

                    function addCell(row, value, strong = false) {
                        const cell = document.createElement('td');
                        if (strong) {
                            const text = document.createElement('strong');
                            text.textContent = value;
                            cell.append(text);
                        } else {
                            cell.textContent = value;
                        }
                        row.append(cell);
                        return cell;
                    }

                    function renderBookingRows(bookings, csrf) {
                        const searchTerm = bookingSearchTerm.trim().toLocaleLowerCase();
                        const statusFilter = bookingStatusFilter;
                        const routeFilter = bookingRouteFilter;
                        const now = Date.now();
                        const today = staffMain.dataset.today || '';
                        const visibleBookings = bookings.filter((booking) => {
                            const status = booking.status || 'pending';
                            const searchable = [booking.booking_code, booking.lead_name, booking.phone].join(' ').toLocaleLowerCase();
                            return (!searchTerm || searchable.includes(searchTerm))
                                && (!statusFilter || status === statusFilter)
                                && (!routeFilter || booking.route_code === routeFilter);
                        }).sort((a, b) => {
                            const aDeparture = Date.parse(`${a.travel_date || ''} ${a.departure_time || ''}`);
                            const bDeparture = Date.parse(`${b.travel_date || ''} ${b.departure_time || ''}`);
                            const aUpcoming = Number.isFinite(aDeparture) ? aDeparture >= now : String(a.travel_date || '') >= today;
                            const bUpcoming = Number.isFinite(bDeparture) ? bDeparture >= now : String(b.travel_date || '') >= today;
                            if (aUpcoming !== bUpcoming) return aUpcoming ? -1 : 1;
                            if (Number.isFinite(aDeparture) && Number.isFinite(bDeparture) && aDeparture !== bDeparture) return aUpcoming ? aDeparture - bDeparture : bDeparture - aDeparture;
                            const dateOrder = String(a.travel_date || '').localeCompare(String(b.travel_date || ''));
                            if (dateOrder) return aUpcoming ? dateOrder : -dateOrder;
                            const pendingOrder = (a.status === 'pending' ? 0 : 1) - (b.status === 'pending' ? 0 : 1);
                            if (pendingOrder) return pendingOrder;
                            return String(b.created_at || '').localeCompare(String(a.created_at || ''));
                        });
                        const pageCount = Math.max(1, Math.ceil(visibleBookings.length / bookingPageSize));
                        currentBookingPage = Math.min(currentBookingPage, pageCount);
                        const pageStart = (currentBookingPage - 1) * bookingPageSize;
                        const pageBookings = visibleBookings.slice(pageStart, pageStart + bookingPageSize);
                        const fragment = document.createDocumentFragment();

                        if (!pageBookings.length) {
                            const row = document.createElement('tr');
                            const cell = addCell(row, 'No bookings found.');
                            cell.colSpan = 7;
                            fragment.append(row);
                        }

                        pageBookings.forEach((booking) => {
                            const row = document.createElement('tr');
                            const bookingStatus = booking.status || 'pending';
                            const origin = staffMain.dataset.anilaoOrigin || 'Anilao';
                            const routeLabel = booking.route_code === 'anilao-tingloy' ? `${origin} to Tingloy` : `Tingloy to ${origin}`;
                            addCell(row, booking.booking_code || '', true);
                            const passengerCell = document.createElement('td');
                            passengerCell.append(document.createTextNode(booking.lead_name || ''));
                            const phone = document.createElement('span');
                            phone.className = 'muted';
                            phone.textContent = booking.phone || '';
                            passengerCell.append(phone);
                            row.append(passengerCell);
                            addCell(row, routeLabel);
                            const departureCell = document.createElement('td');
                            const departureTime = document.createElement('span');
                            departureTime.className = 'booking-departure-time';
                            departureTime.textContent = booking.departure_time || '';
                            const departureDate = document.createElement('small');
                            departureDate.className = 'booking-departure-date';
                            departureDate.textContent = booking.travel_date || '';
                            departureCell.append(departureTime, departureDate);
                            row.append(departureCell);
                            const passengerCount = addCell(row, String(booking.passenger_count || 0));
                            passengerCount.className = 'booking-passenger-count';
                            const statusCell = document.createElement('td');
                            const badge = document.createElement('span');
                            badge.className = `badge ${bookingStatus}`;
                            badge.textContent = (bookingStatus === 'pending' ? 'Pending Review' : bookingStatus.replace(/_/g, ' ')).replace(/\b\w/g, (letter) => letter.toLocaleUpperCase());
                            statusCell.append(badge);
                            row.append(statusCell);
                            const actionCell = document.createElement('td');
                            const actions = document.createElement('div');
                            actions.className = 'booking-actions';
                            if (bookingStatus === 'pending') {
                                const form = document.createElement('form');
                                form.method = 'post';
                                form.dataset.reviewBooking = 'true';
                                const fields = { csrf, booking_id: booking.id, date: staffMain.dataset.currentDate, route: staffMain.dataset.currentRoute, q: searchTerm, status: statusFilter, booking_route: routeFilter };
                                Object.entries(fields).forEach(([name, value]) => {
                                    const input = document.createElement('input');
                                    input.type = 'hidden'; input.name = name; input.value = value;
                                    form.append(input);
                                });
                                const verifyButton = document.createElement('button');
                                verifyButton.className = 'booking-verify-button';
                                verifyButton.type = 'submit';
                                verifyButton.name = 'verify';
                                verifyButton.textContent = 'Verify';
                                form.append(verifyButton);
                                actions.append(form);
                            }
                            actionCell.append(actions);
                            row.append(actionCell);
                            fragment.append(row);
                        });

                        bookingRows.replaceChildren(fragment);
                        bookingPageCurrent.textContent = String(currentBookingPage);
                        bookingPagePrevious.disabled = currentBookingPage <= 1;
                        bookingPageNext.disabled = currentBookingPage >= pageCount;
                        const firstShown = visibleBookings.length ? pageStart + 1 : 0;
                        const lastShown = Math.min(pageStart + bookingPageSize, visibleBookings.length);
                        const statusLabel = statusFilter ? statusFilter.replace(/_/g, ' ') : 'all';
                        bookingResultSummary.textContent = `Showing ${firstShown}${firstShown ? `-${lastShown}` : ''} of ${visibleBookings.length} ${statusLabel} booking${visibleBookings.length === 1 ? '' : 's'}`;
                    }

                    function updateLiveDashboard(data) {
                        document.querySelector('#pendingCount').textContent = data.stats.pending;
                        document.querySelector('#verifiedCount').textContent = data.stats.verified;
                        document.querySelector('#onBoardCount').textContent = data.stats.on_board;
                        document.querySelector('#todayCount').textContent = data.stats.total;

                        const scheduleInventory = new Map((data.scheduleInventory || []).map((inventory) => [
                            `${inventory.route_code}|${inventory.departure_time}|${String(inventory.vessel_name || '').toLocaleLowerCase()}`,
                            inventory,
                        ]));
                        document.querySelectorAll('[data-schedule-departure]').forEach((row) => {
                            const routeCode = row.dataset.routeCode;
                            const departure = row.dataset.departureTime;
                            const vesselName = row.dataset.vessel || '';
                            const inventory = scheduleInventory.get(`${routeCode}|${departure}|${vesselName.toLocaleLowerCase()}`);
                            const capacity = Number(row.dataset.capacity) || 0;
                            const available = inventory
                                ? Number(inventory.seats_available)
                                : capacity;
                            const seatSummary = row.querySelector('[data-schedule-seat-summary]');
                            if (seatSummary) seatSummary.textContent = `${available} / ${capacity}`;
                            const departureTimestamp = Date.parse(`${row.dataset.travelDate || ''} ${departure}`);
                            const status = !Number.isFinite(departureTimestamp) || departureTimestamp <= Date.now()
                                ? 'departed'
                                : (departureTimestamp <= Date.now() + 7200000 ? 'departing_soon' : 'scheduled');
                            const statusBadge = row.querySelector('[data-schedule-status]');
                            if (statusBadge) {
                                statusBadge.className = `schedule-departure-status status-${status}`;
                                statusBadge.lastChild.textContent = status === 'departing_soon'
                                    ? 'Departing Soon'
                                    : (status === 'departed' ? 'Departed' : 'Scheduled');
                            }
                        });

                        document.querySelectorAll('.time[data-departure-time]').forEach((schedule) => {
                            const departure = schedule.dataset.departureTime;
                            const sailingStats = Object.entries(data.sailingStats)
                                .filter(([key]) => key.startsWith(`${departure}|`))
                                .map(([, stats]) => stats);
                            const bookingCount = sailingStats.reduce(
                                (total, stats) => total + Number(stats.booking_count),
                                0
                            );
                            const seats = sailingStats.reduce(
                                (total, stats) => total + Number(stats.seats_booked),
                                0
                            );
                            schedule.querySelector('.schedule-booking-summary').textContent =
                                `${bookingCount} booking(s) · ${seats} seats reserved`;
                        });

                        const inventoryByKey = new Map(
                            data.inventory.map((inventory) => [
                                `${inventory.route_code ? `${inventory.route_code}|` : ''}${inventory.departure_time}|${inventory.vessel_name.toLocaleLowerCase()}`,
                                inventory,
                            ])
                        );

                        document.querySelectorAll('[data-capacity-vessel]').forEach((vessel) => {
                            const vesselName = vessel.dataset.vessel.toLocaleLowerCase();
                            const departure = vessel.dataset.departure;
                            const capacityPage = document.body.dataset.staffPage === 'port-staff-capacity.php';
                            const routeCode = capacityPage ? (vessel.dataset.routeCode || '') : '';
                            const key = `${routeCode ? `${routeCode}|` : ''}${departure}|${vesselName}`;
                            const inventory = inventoryByKey.get(key);
                            const stats = (capacityPage && routeCode && data.sailingStats[routeCode]
                                ? data.sailingStats[routeCode][`${departure}|${vesselName}`]
                                : data.sailingStats[key]) || {
                                booking_count: 0,
                                seats_booked: 0,
                            };
                            const capacity = inventory
                                ? Number(inventory.seat_capacity)
                                : Number(vessel.dataset.capacity);
                            const available = inventory
                                ? Math.max(0, Math.min(capacity, Number(inventory.seats_available)))
                                : Math.max(0, capacity - Number(stats.seats_booked));
                            const used = capacityPage && inventory
                                ? Math.max(0, Math.min(capacity, capacity - available))
                                : Number(stats.seats_booked);
                            const percentageUsed = capacity > 0
                                ? Math.min(100, Math.round((used / capacity) * 100))
                                : 0;
                            const isFull = available === 0;
                            const isLimited = !isFull && available <= Math.ceil(capacity * 0.15);
                            const status = vessel.querySelector('[data-capacity-status]');
                            const bar = vessel.querySelector('.bar');

                            vessel.dataset.capacity = String(capacity);
                            vessel.classList.toggle('is-full', isFull);
                            status.classList.toggle('is-full', isFull);
                            status.classList.toggle('is-limited', isLimited);
                            status.textContent = isFull ? 'Full' : (isLimited ? 'Limited' : 'Available');
                            vessel.querySelector('[data-capacity-booked]').textContent = String(used);
                            vessel.querySelector('[data-capacity-available]').textContent =
                                String(available);
                            vessel.querySelector('[data-capacity-total]').textContent = String(capacity);
                            vessel.querySelector('[data-capacity-percentage]').textContent = String(percentageUsed);
                            vessel.querySelector('[data-capacity-seat-summary]').textContent =
                                `${used} booked · ${available} available`;
                            bar.setAttribute('aria-valuemax', String(capacity));
                            bar.setAttribute('aria-valuenow', String(used));
                            bar.querySelector('i').style.width = `${percentageUsed}%`;
                        });
                    }

                    const liveUpdateStatus = document.querySelector('#liveUpdateMessage');
                    const refreshDashboardButton = document.querySelector('#refreshDashboard');

                    async function pollBookings() {
                        if (pollInProgress || document.visibilityState !== 'visible') return;
                        pollInProgress = true;
                        refreshDashboardButton.disabled = true;
                        refreshDashboardButton.setAttribute('aria-busy', 'true');
                        document.querySelector('#liveUpdateStatus').classList.remove('is-error');

                        try {
                            const response = await fetch(bookingEndpoint, {
                                headers: { Accept: 'application/json' },
                                cache: 'no-store',
                            });
                            const data = await response.json();
                            if (!response.ok) {
                                throw new Error(data.error || 'Live booking update failed.');
                            }

                            latestBookings = data.bookings;
                            latestCsrf = data.csrf;
                        const pendingCountBadge = document.querySelector('.booking-list-nav-link[data-status="pending"] b');
                        if (pendingCountBadge && data.statusCounts && Number.isFinite(Number(data.statusCounts.pending))) {
                            const pendingCount = Number(data.statusCounts.pending);
                            pendingCountBadge.textContent = new Intl.NumberFormat().format(pendingCount);
                            pendingCountBadge.setAttribute('aria-label', `${new Intl.NumberFormat().format(pendingCount)} pending bookings`);
                            pendingCountBadge.hidden = pendingCount < 1;
                        }
                            renderOverviewPendingQueue(data.bookings);
                            renderOverviewSailingCounts(data.bookings);
                            const snapshot = JSON.stringify(data.bookings);
                            if (snapshot !== bookingSnapshot) {
                                renderBookingRows(data.bookings, data.csrf);
                                bookingSnapshot = snapshot;
                            }
                            updateLiveDashboard(data);
                            liveUpdateStatus.textContent = `Updated ${new Intl.DateTimeFormat([], { hour: 'numeric', minute: '2-digit' }).format(new Date())}`;
                        } catch (error) {
                            console.error('Could not update the staff booking list:', error);
                            liveUpdateStatus.textContent = 'Update unavailable';
                            document.querySelector('#liveUpdateStatus').classList.add('is-error');
                        } finally {
                            pollInProgress = false;
                            refreshDashboardButton.disabled = false;
                            refreshDashboardButton.setAttribute('aria-busy', 'false');
                        }
                    }

                    refreshDashboardButton.addEventListener('click', pollBookings);
                    document.addEventListener('visibilitychange', () => {
                        if (document.visibilityState === 'visible') pollBookings();
                    });

                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.delete('verified');
                    window.history.replaceState({}, '', currentUrl);

                    pollBookings();
                    window.setInterval(pollBookings, 15000);
                </script>
            </div>
        </main>
    </div>
<?php endif; ?>
<script defer src="live-sync.js?v=1"></script>
</body>
</html>
