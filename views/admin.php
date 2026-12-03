<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102f5e">
    <title><?= h(match ($adminPage) { 'admin-users.php' => 'Users', 'admin-port-turnover.php' => 'Port Turnover', 'admin-schedules.php' => 'Schedules', 'admin-vessels.php' => 'Vessels', 'admin-bookings.php' => 'Bookings', default => 'Dashboard' }) ?> | Admin Console | E-tawid</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-ui.css?v=22">
    <link rel="stylesheet" href="login-ui.css?v=2">
</head>
<body data-admin-page="<?= h($adminPage) ?>">
<?php if (!$isAdmin): ?>
    <main class="login-page auth-layout">
        <section class="auth-welcome"><h1>Welcome<br>Back</h1><p>Sign in to manage E-tawid bookings, ferry schedules, and passenger services.</p></section>
        <section class="login-card auth-panel">
            <a class="auth-ship-brand" href="admin.php"><img src="assets/etawid-ship.svg" alt=""><span><strong>E-tawid</strong><small>ADMIN CONSOLE</small></span></a>
            <div class="eyebrow" style="margin-top:22px">SECURE ADMIN ACCESS</div>
            <h2>Sign in</h2>
            <p>Use an account that has been granted the admin role.</p>
            <?php if ($error !== ''): ?><div class="flash error" role="alert"><?= h($error) ?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <label>Email<input class="field" type="email" name="email" autocomplete="username" required></label>
                <label>Password<input class="field" type="password" name="password" autocomplete="current-password" required></label>
                <button class="btn" type="submit" name="admin_login">Sign in to admin</button>
            </form>
        </section>
    </main>
<?php else: ?>
    <div class="layout">
        <aside class="sidebar">
            <div class="brand"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" focusable="false"><path d="M5 19.5h22l-3.1 5.2a3.1 3.1 0 0 1-2.7 1.5H10.8a3.1 3.1 0 0 1-2.7-1.5L5 19.5Z"/><path d="M9 17V9.5h10V17m0-4h4l3 6.5M13 13h3m-3 3h3M4 28c1.7-1.3 3.3-1.3 5 0s3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0"/></svg></span><span class="brand-wordmark">E-tawid</span><small>ADMIN CONSOLE</small></div>
            <div class="nav-label">WORKSPACE</div>
            <nav aria-label="Admin sections">
                <a class="nav-link<?= $adminPage === 'admin.php' ? ' is-active' : '' ?>" href="admin.php" <?= $adminPage === 'admin.php' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 11 9-8 9 8M5.5 10v10h13V10M9 20v-6h6v6"/></svg></span>Dashboard</a>
                <a class="nav-link<?= $adminPage === 'admin-users.php' ? ' is-active' : '' ?>" href="admin-users.php" <?= $adminPage === 'admin-users.php' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20c.4-3.5 2.4-5.3 6-5.3s5.6 1.8 6 5.3m1.5-12a3 3 0 0 1 0 5.7m.5 2.1c2.2.7 3.5 2.1 4 4.2"/></svg></span>Users</a>
                <a class="nav-link<?= $adminPage === 'admin-port-turnover.php' ? ' is-active' : '' ?>" href="admin-port-turnover.php" <?= $adminPage === 'admin-port-turnover.php' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h15l-3-3m4 13H5l3 3M19 7l-3 3M5 17l3-3"/></svg></span>Port Turnover</a>
                <a class="nav-link<?= $adminPage === 'admin-schedules.php' ? ' is-active' : '' ?>" href="admin-schedules.php" <?= $adminPage === 'admin-schedules.php' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h3m-3 3h7"/></svg></span>Schedules</a>
                <a class="nav-link<?= $adminPage === 'admin-vessels.php' ? ' is-active' : '' ?>" href="admin-vessels.php" <?= $adminPage === 'admin-vessels.php' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 15h18l-3 5H7l-4-5Zm2-2 2-6h10l3 6M10 7V4h4v3M2 21c2 1 4 1 6 0s4-1 6 0 4 1 8 0"/></svg></span>Vessels</a>
                <a class="nav-link<?= $adminPage === 'admin-bookings.php' ? ' is-active' : '' ?>" href="admin-bookings.php" <?= $adminPage === 'admin-bookings.php' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5zM8 9h8m-8 3h5m-5 3h7"/></svg></span>Bookings</a>
            </nav>
            <div class="sidebar-bottom users-sidebar-bottom">
                <form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><button class="logout" type="submit" name="admin_logout" value="1"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5m4-4 4-4-4-4m4 4H9"/></svg>Sign out</button></form>
            </div>
        </aside>
        <main class="main">
            <div class="content">
                <?php if ($flash): ?><div class="flash<?= $flash['type'] === 'error' ? ' error' : '' ?> admin-global-message" role="status"><?= h($flash['text']) ?></div><?php endif; ?>
                <?php if ($loadError !== ''): ?><div class="flash error admin-global-message" role="alert"><?= h($loadError) ?></div><?php endif; ?>
                <?php if ($analyticsFilterNotice !== ''): ?><div class="flash error admin-global-message admin-overview-message" role="alert"><?= h($analyticsFilterNotice) ?></div><?php endif; ?>
                <div class="admin-overview-view">
                <header class="page-head" id="overview">
                    <div>
                        <h1>Dashboard</h1><p class="muted dashboard-subtitle">Bookings and ferry operations at a glance.</p>
                    </div>
                </header>

                <section class="panel dashboard-filter" aria-label="Dashboard analytics filters">
                    <form method="get" action="admin.php#overview" id="analytics-filter-form">
                        <input type="hidden" name="weekday" value="<?= h($analyticsWeekday) ?>">
                        <?php foreach (['date_to' => $analyticsTo, 'route' => $analyticsRoute, 'status' => $analyticsStatus, 'classification' => $analyticsClassification] as $filterName => $filterValue): ?>
                            <?php if ($filterValue !== ''): ?><input type="hidden" name="<?= h($filterName) ?>" value="<?= h($filterValue) ?>"><?php endif; ?>
                        <?php endforeach; ?>
                        <label>Date from<input class="field" type="date" name="date_from" value="<?= h($analyticsFrom) ?>"></label>
                        <label>Trend view
                            <select class="field" name="trend_interval">
                                <?php foreach (['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly', 'year' => 'Yearly'] as $interval => $intervalLabel): ?>
                                    <option value="<?= h($interval) ?>" <?= $trendInterval === $interval ? 'selected' : '' ?>><?= h($intervalLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                                            
                        <a class="btn btn-quiet" href="admin.php#overview">Reset filters</a>
                    </form>
                </section>
                <?php if ($analyticsWeekday !== ''): ?>
                    <p class="active-filter">Activity weekday: <strong><?= h(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][(int) $analyticsWeekday]) ?></strong> <a href="<?= h('admin.php?' . http_build_query(array_filter([
                        'date_from' => $analyticsFrom,
                        'date_to' => $analyticsTo,
                        'route' => $analyticsRoute,
                        'status' => $analyticsStatus,
                        'classification' => $analyticsClassification,
                        'trend_interval' => $trendInterval,
                    ])) . '#overview') ?>">Clear weekday filter</a></p>
                <?php endif; ?>

                <section class="summary-grid analytics-summary-grid" aria-label="Filtered dashboard metrics">
                    <?php
                    $summaryCards = [
                        ['Bookings', $dashboardMetrics['total'] ?? 0, '▤', 'Filtered bookings'],
                        ['Registered passengers', $totalPassengerAccounts, '♙', 'All passenger accounts'],
                        ['Confirmed bookings', $dashboardMetrics['confirmed'] ?? 0, '✓', 'Verified and on board'],
                        ['Pending approvals', $dashboardMetrics['pending'] ?? 0, '◷', 'Awaiting review'],
                        ['Cancelled bookings', $dashboardMetrics['cancelled'] ?? 0, '×', 'Cancelled reservations'],
                        
                        ['Expired tickets', $dashboardMetrics['expired_tickets'] ?? 0, '⌛', 'Passenger tickets marked expired'],
                    ];
                    foreach ($summaryCards as $cardIndex => [$cardLabel, $cardValue, , $cardHint]):
                    ?>
                        <article class="summary-card analytics-summary-card">
                            <div class="summary-icon summary-icon-<?= $cardIndex ?>" aria-hidden="true">
                                <?php if ($cardIndex === 0): ?>
                                    <svg viewBox="0 0 24 24"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5z"/><path d="M8 9h8m-8 3h5m-5 3h7"/></svg>
                                <?php elseif ($cardIndex === 1): ?>
                                    <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c.4-3.4 2.4-5.2 6-5.2s5.6 1.8 6 5.2m1.5-11.8a3.1 3.1 0 0 1 0 5.9m1 2c2.1.7 3.2 2 3.5 3.9"/></svg>
                                <?php elseif ($cardIndex === 2): ?>
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m7.8 12.2 2.8 2.8 5.8-6"/></svg>
                                <?php elseif ($cardIndex === 3): ?>
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/></svg>
                                <?php elseif ($cardIndex === 4): ?>
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2M4.5 4.5l15 15"/></svg>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h2><?= h($cardLabel) ?></h2>
                                <div class="summary-value"><?= number_format((int) $cardValue) ?></div>
                                <p><?= h($cardHint) ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <script type="application/json" id="dashboard-chart-data"><?= json_encode($analyticsData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
                <section class="analytics-grid analytics-dashboard-grid" aria-label="Booking analytics charts">
                    <article class="analytics-card analytics-card-wide">
                        <header class="chart-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 18h18M4 15l5-5 4 3 7-8"/><path d="M15 5h5v5"/></svg><div><h2>Booking trends over time</h2><p>Bookings grouped by travel date. Select a point to narrow the date range.</p></div></header>
                        <div class="chart-canvas" data-chart-container="trends" role="group" aria-label="Line chart of booking counts over time"></div>
                    </article>
                    <article class="analytics-card">
                        <header class="chart-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 15h18l-3 5H7l-4-5Zm2-2 2-6h10l3 6M10 7V4h4v3M2 21c2 1 4 1 6 0s4-1 6 0 4 1 8 0"/></svg><div><h2>Bookings by route</h2><p>Reservations by direction. Select a route to filter the dashboard.</p></div></header>
                        <div class="chart-canvas" data-chart-container="routes" role="group" aria-label="Horizontal bar chart of bookings by route"></div>
                    </article>
                    <article class="analytics-card">
                        <header class="chart-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9h-9V3Z"/><path d="M15 3.5A8.7 8.7 0 0 1 20.5 9H15V3.5Z"/></svg><div><h2>Booking status</h2><p>Expired includes bookings not boarded by their scheduled departure.</p></div></header>
                        <div class="chart-canvas donut-chart-canvas" data-chart-container="statuses" role="group" aria-label="Doughnut chart of booking status distribution"></div>
                    </article>
                    <article class="analytics-card">
                        <header class="chart-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20c.4-3.5 2.4-5.3 6-5.3s5.6 1.8 6 5.3m1.5-12a3 3 0 0 1 0 5.7m.5 2.1c2.2.7 3.5 2.1 4 4.2"/></svg><div><h2>Passenger classification</h2><p>Passengers attached to bookings matching these filters.</p></div></header>
                        <div class="chart-canvas" data-chart-container="classifications" role="group" aria-label="Bar chart of passenger classification"></div>
                    </article>
                    <article class="analytics-card analytics-card-wide">
                        <header class="chart-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h3m-3 3h7"/></svg><div><h2>Popular departure schedules</h2><p>Booked sailing legs by departure time; round-trip return legs are included.</p></div></header>
                        <div class="chart-canvas" data-chart-container="schedules" role="group" aria-label="Grouped bar chart of booked departure times by route"></div>
                        <div class="chart-legend" data-chart-legend="schedules"></div>
                    </article>
                    <article class="analytics-card analytics-card-wide">
                        <header class="chart-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h3m-3 3h7"/></svg><div><h2>Booking activity by day</h2><p>Booking records grouped by the weekday they were created.</p></div></header>
                        <div class="chart-canvas" data-chart-container="weekdays" role="group" aria-label="Bar chart of booking activity by weekday"></div>
                    </article>
                </section>

                <section class="recommendations-panel" aria-labelledby="recommendationsTitle">
                    <header class="recommendations-heading">
                        <div><div class="eyebrow">AUTOMATIC INSIGHTS</div><h2 id="recommendationsTitle">Recommendations from these results</h2><p>Suggestions update with the current date and chart filters.</p></div>
                    </header>
                    <div class="recommendations-grid" id="analyticsRecommendations" aria-live="polite"></div>
                    <p class="recommendations-note">Levels are relative signals from the selected data. Neutral means no strong shift; low volume can mean there is not enough data to draw a firm conclusion.</p>
                </section>

                <?php if (false): ?>
                <div class="legacy-dashboard" hidden>
                <?php
                $dashboardMonthLabel = $dashboardMonthStart->format('F Y');
                $dashboardStatusValues = array_values($dashboardStatusDistribution);
                $classificationValues = array_values($dashboardClassifications);
                $weekdayMaximum = max(1, ...array_values($dashboardWeekdays));
                $weeklyMaximum = max(1, ...array_values($dashboardWeeklyBookings));
                $dailyPassengerMaximum = max([1, ...array_values($dashboardDailyPassengers)]);
                $dailyPassengerCount = 7;
                $dailyPassengerPoints = [];
                $dailyPassengerLabels = [];
                for ($dayOffset = 0; $dayOffset < $dailyPassengerCount; $dayOffset++) {
                    $day = $dashboardWeekStart->modify('+' . $dayOffset . ' days');
                    $date = $day->format('Y-m-d');
                    $x = 48 + ($dayOffset / 6 * 590);
                    $inSelectedMonth = $date >= $dashboardStartDate && $date < $dashboardEndDate;
                    $dailyPassengerLabels[] = [
                        'x' => number_format($x, 2, '.', ''),
                        'date' => $day->format('M j'),
                        'in_month' => $inSelectedMonth,
                    ];
                    if ($inSelectedMonth) {
                        $count = $dashboardDailyPassengers[$date] ?? 0;
                        $y = 190 - ($count / $dailyPassengerMaximum * 160);
                        $dailyPassengerPoints[] = [
                            'x' => number_format($x, 2, '.', ''),
                            'y' => number_format($y, 2, '.', ''),
                            'date' => $day->format('M j'),
                            'count' => $count,
                        ];
                    }
                }
                $departureDemandValues = array_map(
                    static fn (array $row): int => (int) $row['passengers'],
                    $dashboardDepartureDemand
                );
                $departureDemandMaximum = max([1, ...$departureDemandValues]);
                $routeBookingMaximum = max([1, ...array_values($dashboardRoutes)]);
                ?>
                <section class="panel dashboard-filter" aria-label="Dashboard month filter">
                    <p>Dashboard statistics use the sailing date. Cancelled bookings are excluded from passenger totals.</p>
                    <form method="get" action="admin.php#overview">
                        <?php foreach (['q', 'user_q', 'booking_status'] as $filterName): ?>
                            <?php if (isset($_GET[$filterName]) && is_string($_GET[$filterName])): ?>
                                <input type="hidden" name="<?= h($filterName) ?>" value="<?= h($_GET[$filterName]) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <label for="dashboard-month">Month
                            <input class="field" id="dashboard-month" type="month" name="dashboard_month" value="<?= h($dashboardMonth) ?>">
                        </label>
                        <label for="dashboard-week">Passenger trend week
                            <select class="field" id="dashboard-week" name="dashboard_week">
                                <?php for ($weekOption = 1; $weekOption <= $dashboardWeekCount; $weekOption++): ?>
                                    <?php
                                    $weekFirstDate = $dashboardMonthStart->modify('+' . (($weekOption - 1) * 7) . ' days');
                                    $weekLastDate = $weekFirstDate->modify('+6 days');
                                    ?>
                                    <option value="<?= $weekOption ?>" <?= $dashboardWeek === $weekOption ? 'selected' : '' ?>>
                                        Week <?= $weekOption ?> (<?= h($weekFirstDate->format('j M')) ?>–<?= h($weekLastDate->format('j M')) ?>)
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </label>
                        <button class="btn" type="submit">Apply filters</button>
                    </form>
                </section>

                <section class="summary-grid" aria-label="<?= h($dashboardMonthLabel) ?> dashboard summary">
                    <article class="summary-card">
                        <h2>Total bookings</h2>
                        <div class="summary-value" data-admin-count="bookings"><?= number_format($dashboardMetrics['bookings']) ?></div>
                    </article>
                    <article class="summary-card">
                        <h2>Number of passengers</h2>
                        <div class="summary-value" data-admin-count="passengers"><?= number_format($dashboardMetrics['passengers']) ?></div>
                    </article>
                    <article class="summary-card">
                        <h2>On-board passengers</h2>
                        <div class="summary-value" data-admin-count="on_board"><?= number_format($dashboardMetrics['on_board']) ?></div><div class="summary-value" data-admin-count="on_board"><?= number_format($dashboardMetrics['on_board']) ?></div>
                    </article>
                </section>

                <section class="analytics-grid" aria-label="<?= h($dashboardMonthLabel) ?> booking analytics">
                    <article class="analytics-card">
                        <h2>Passengers by classification</h2>
                        <p>Passenger tickets in active bookings for <?= h($dashboardMonthLabel) ?>.</p>
                        <div class="chart-body">
                            <div class="chart-circle" role="img" aria-label="Pie chart showing passengers by classification" style="--chart-gradient:<?= h(adminChartGradient($classificationValues, $dashboardColors)) ?>"></div>
                            <div class="chart-legend">
                                <?php foreach ($dashboardClassifications as $index => $total): ?>
                                    <?php $sliceColor = $dashboardClassificationColors[$index]; ?>
                                    <button class="chart-legend-item" type="button" data-chart-toggle data-chart-slice data-chart-value="<?= $total ?>" data-chart-color="<?= h($sliceColor) ?>" aria-pressed="true" title="<?= h($index . ': ' . number_format($total) . ' passengers. Toggle slice.') ?>">
                                        <span class="chart-key" style="background:<?= h($sliceColor) ?>"></span>
                                        <span><?= h($index) ?></span>
                                        <strong><?= number_format($total) ?></strong>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </article>
                    <article class="analytics-card">
                        <h2>Booking Status Distribution</h2>
                        <p>Confirmed combines verified and on-board bookings.</p>
                        <div class="chart-body">
                            <div class="chart-circle doughnut" role="img" aria-label="Doughnut chart showing pending, confirmed, cancelled, and expired booking counts" style="--chart-gradient:<?= h(adminChartGradient($dashboardStatusValues, array_values($dashboardStatusDistributionColors))) ?>">
                                <span class="chart-center"><span class="chart-center-value"><?= number_format(array_sum($dashboardStatusDistribution)) ?></span><small>Records</small></span>
                            </div>
                            <div class="chart-legend">
                                <?php foreach ($dashboardStatusDistributionLabels as $status => $label): ?>
                                    <button class="chart-legend-item" type="button" data-chart-toggle data-chart-slice data-chart-value="<?= $dashboardStatusDistribution[$status] ?>" data-chart-color="<?= h($dashboardStatusDistributionColors[$status]) ?>" aria-pressed="true" title="<?= h($label . ': ' . number_format($dashboardStatusDistribution[$status]) . '. Toggle slice.') ?>">
                                        <span class="chart-key" style="background:<?= h($dashboardStatusDistributionColors[$status]) ?>"></span>
                                        <span><?= h($label) ?></span>
                                        <strong><?= number_format($dashboardStatusDistribution[$status]) ?></strong>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </article>
                    <article class="analytics-card">
                        <h2>Bookings by route</h2>
                        <p>Booking totals by sailing direction in <?= h($dashboardMonthLabel) ?>.</p>
                        <div class="route-bar-list" role="group" aria-label="Horizontal bar chart comparing bookings by route. Activate a row to hide or show its bar.">
                            <?php foreach ($dashboardRoutes as $route => $total): ?>
                                <button class="chart-interactive-item route-bar-row" type="button" data-chart-toggle aria-pressed="true" title="<?= h(routeName($route, $anilaoOrigin) . ': ' . number_format($total) . ' bookings. Toggle bar.') ?>">
                                    <span class="route-bar-label"><?= h(routeName($route, $anilaoOrigin)) ?></span>
                                    <span class="route-bar-track"><span class="route-bar-fill" data-chart-fill style="width:<?= number_format($total * 100 / $routeBookingMaximum, 1, '.', '') ?>%"></span></span>
                                    <span class="bar-value"><?= number_format($total) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </article>
                </section>

                <section class="analytics-grid additional-analytics-grid" aria-label="<?= h($dashboardMonthLabel) ?> additional booking analytics">
                    <article class="analytics-card">
                        <h2>Daily passenger booking trends</h2>
                        <p>Passengers by sailing date for week <?= $dashboardWeek ?> of <?= h($dashboardMonthLabel) ?>. Return sailings are included; days outside the selected month are blank.</p>
                        <?php if ($dailyPassengerPoints): ?>
                            <svg class="daily-passenger-chart" viewBox="0 0 660 230" role="img" aria-label="Line chart showing daily passenger bookings for a seven-day period">
                                <?php foreach ([30, 70, 110, 150, 190] as $gridY): ?>
                                    <?php $gridValue = (int) round($dailyPassengerMaximum * (190 - $gridY) / 160); ?>
                                    <line class="gridline" x1="48" y1="<?= $gridY ?>" x2="638" y2="<?= $gridY ?>"></line>
                                    <text x="40" y="<?= $gridY + 3 ?>" text-anchor="end"><?= $gridValue ?></text>
                                <?php endforeach; ?>
                                <line class="axis" x1="48" y1="30" x2="48" y2="190"></line>
                                <line class="axis" x1="48" y1="190" x2="638" y2="190"></line>
                                <?php if (count($dailyPassengerPoints) > 1): ?>
                                    <polyline class="line" data-chart-series="passengers" points="<?= h(implode(' ', array_map(
                                        static fn (array $point): string => $point['x'] . ',' . $point['y'],
                                        $dailyPassengerPoints
                                    ))) ?>"></polyline>
                                <?php endif; ?>
                                <?php foreach ($dailyPassengerPoints as $point): ?>
                                    <circle class="point" data-chart-series="passengers" cx="<?= h($point['x']) ?>" cy="<?= h($point['y']) ?>" r="4">
                                        <title><?= h($point['date'] . ': ' . number_format($point['count']) . ' passengers') ?></title>
                                    </circle>
                                <?php endforeach; ?>
                                <?php foreach ($dailyPassengerLabels as $label): ?>
                                    <text class="<?= $label['in_month'] ? '' : 'outside-month' ?>" x="<?= h($label['x']) ?>" y="210" text-anchor="middle"><?= h($label['date']) ?></text>
                                <?php endforeach; ?>
                            </svg>
                            <div class="chart-legend">
                                <button class="chart-legend-item" type="button" data-chart-toggle data-chart-toggle-series="passengers" aria-pressed="true" title="Toggle passenger trend line">
                                    <span class="chart-key" style="background:#14539b"></span>
                                    <span>Passengers</span>
                                </button>
                            </div>
                        <?php else: ?>
                            <p class="chart-empty">No passenger booking data for this week.</p>
                        <?php endif; ?>
                    </article>
                    <article class="analytics-card">
                        <h2>Bookings across weekdays</h2>
                        <p>Bookings by sailing weekday in <?= h($dashboardMonthLabel) ?>.</p>
                        <div class="weekday-bars" role="group" aria-label="Bar chart comparing bookings across weekdays. Activate a row to hide or show its bar.">
                            <?php foreach ($dashboardWeekdays as $weekday => $total): ?>
                                <button class="chart-interactive-item weekday-bar-row" type="button" data-chart-toggle aria-pressed="true" title="<?= h($weekday . ': ' . number_format($total) . ' bookings. Toggle bar.') ?>">
                                    <span class="bar-label"><?= h($weekday) ?></span>
                                    <span class="weekday-bar-track"><span class="weekday-bar-fill" data-chart-fill style="display:block;width:<?= number_format($total * 100 / $weekdayMaximum, 1, '.', '') ?>%"></span></span>
                                    <span class="bar-value"><?= number_format($total) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </article>
                    <article class="analytics-card">
                        <h2>Weekly booking distribution</h2>
                        <p>Bookings by seven-day period of the sailing date in <?= h($dashboardMonthLabel) ?>.</p>
                        <div class="weekly-columns" role="group" aria-label="Column chart showing weekly booking distribution. Activate a column to hide or show it.">
                            <?php foreach ($dashboardWeeklyBookings as $week => $total): ?>
                                <button class="chart-interactive-item weekly-column" type="button" data-chart-toggle aria-pressed="true" title="<?= h('Week ' . $week . ': ' . $total . ' bookings. Toggle column.') ?>">
                                    <span class="weekly-column-value"><?= number_format($total) ?></span>
                                    <span class="weekly-column-track"><span class="weekly-column-fill" data-chart-fill style="height:<?= $total === 0 ? 0 : number_format(max(2, $total * 100 / $weeklyMaximum), 1, '.', '') ?>%"></span></span>
                                    <span class="weekly-column-label">Week <?= $week ?><br><?= ($week - 1) * 7 + 1 ?>–<?= min($week * 7, (int) $dashboardMonthStart->format('t')) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </article>
                    <article class="analytics-card">
                        <h2>Relationship between departure schedules and booking demand</h2>
                        <p>Passenger demand by ferry departure schedule in <?= h($dashboardMonthLabel) ?>. Includes active return sailings.</p>
                        <?php if ($dashboardDepartureDemand): ?>
                            <div class="departure-demand-list" role="group" aria-label="Horizontal bar chart ranking ferry departure schedules by passenger demand. Activate a row to hide or show its bar.">
                                <?php foreach ($dashboardDepartureDemand as $departure): ?>
                                    <?php $demand = (int) $departure['passengers']; ?>
                                    <button class="chart-interactive-item departure-demand-row" type="button" data-chart-toggle aria-pressed="true" title="<?= h($departure['departure_time'] . ' · ' . routeName($departure['route_code'], $anilaoOrigin) . ': ' . number_format($demand) . ' passengers. Toggle bar.') ?>">
                                        <span class="departure-demand-label">
                                            <?= h($departure['departure_time']) ?>
                                            <small><?= h(routeName($departure['route_code'], $anilaoOrigin)) ?></small>
                                        </span>
                                        <span class="departure-demand-track">
                                            <span class="departure-demand-fill" data-chart-fill style="display:block;width:<?= number_format($demand * 100 / $departureDemandMaximum, 1, '.', '') ?>%"></span>
                                        </span>
                                        <span class="bar-value"><?= number_format($demand) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="chart-empty">No passenger demand for this month's departure schedules.</p>
                        <?php endif; ?>
                    </article>
                </section>

                </div>
                <?php endif; ?>
                </div>
                <header class="users-page-hero turnover-page-hero">
                    <div><h1>Port Turnover</h1><p>Temporarily change the origin port when Anilao is not passable.</p></div>
                </header>
                <nav class="users-breadcrumb turnover-page-breadcrumb" aria-label="Breadcrumb"><a href="admin.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8M5.5 10v10h13V10M9 20v-6h6v6"/></svg>Dashboard</a><span aria-hidden="true">/</span><strong>Port Turnover</strong></nav>

                <section class="panel users-management-card turnover-management-card" id="port-turnover">
                    <header class="turnover-heading">
                        <span class="turnover-heading-mark" aria-hidden="true"></span>
                        <div><div class="eyebrow">PORT OPERATIONS</div><h2>Origin port configuration</h2><p>Temporarily use Talaga as the origin when Anilao is not passable. This changes the displayed port location only; route codes, sailing times, and schedules stay unchanged.</p></div>
                    </header>
                    <?php if ($portTurnoverLoadError !== ''): ?>
                        <div class="flash error" role="alert"><?= h($portTurnoverLoadError) ?></div>
                    <?php else: ?>
                        <form class="turnover-current-route" method="post">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="admin_action" value="set_port_turnover">
                            <input type="hidden" name="anilao_origin" value="<?= $anilaoOrigin === 'Anilao' ? 'Talaga' : 'Anilao' ?>">
                            <div class="turnover-route-copy"><span>Current route</span><strong><?= h($anilaoOrigin) ?> <span aria-hidden="true">→</span> Tingloy</strong></div>
                            <span class="turnover-current-status"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m7 12 3.2 3.2L17.5 8"/></svg><?= h(strtoupper($anilaoOrigin)) ?> ORIGIN ACTIVE</span>
                            <button class="btn turnover-switch-button" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h15l-3-3m4 13H5l3 3M19 7l-3 3M5 17l3-3"/></svg><?= $anilaoOrigin === 'Anilao' ? 'Turn over Anilao port to Talaga' : 'Restore origin port to Anilao' ?></button>
                        </form>
                        <?php $alternateOrigin = $anilaoOrigin === 'Anilao' ? 'Talaga' : 'Anilao'; ?>
                        <div class="turnover-origin-flow" aria-label="Current and alternate origin ports">
                            <div class="turnover-origin-card"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M5 19.5h22l-3.1 5.2a3.1 3.1 0 0 1-2.7 1.5H10.8a3.1 3.1 0 0 1-2.7-1.5L5 19.5Z"/><path d="M9 17V9.5h10V17m0-4h4l3 6.5M13 13h3m-3 3h3M4 28c1.7-1.3 3.3-1.3 5 0s3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0"/></svg><span><strong><?= h(strtoupper($anilaoOrigin)) ?></strong><small>Current Origin</small></span></div>
                            <svg class="turnover-flow-arrow" viewBox="0 0 48 32" aria-hidden="true"><path d="M2 16h35M25 4l13 12-13 12"/></svg>
                            <div class="turnover-origin-card"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M5 19.5h22l-3.1 5.2a3.1 3.1 0 0 1-2.7 1.5H10.8a3.1 3.1 0 0 1-2.7-1.5L5 19.5Z"/><path d="M9 17V9.5h10V17m0-4h4l3 6.5M13 13h3m-3 3h3M4 28c1.7-1.3 3.3-1.3 5 0s3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0"/></svg><span><strong><?= h(strtoupper($alternateOrigin)) ?></strong><small>Alternate Origin</small></span></div>
                        </div>
                        <div class="turnover-notice turnover-email-notice"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/></svg><span><strong>Passenger notification</strong><small>Registered passengers will be notified by email when the origin port changes.</small></span></div>
                        <div class="turnover-notice turnover-warning"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 7v6m0 4h.01"/></svg><span>Route codes, sailing times, and existing schedules remain unchanged.</span></div>
                        <section class="disruption-panel" aria-labelledby="disruptionTitle">
                            <header class="disruption-heading"><div><span class="eyebrow">SERVICE INTERRUPTION</span><h2 id="disruptionTitle">Postpone sailings</h2><p>Suspend every route and departure on a date, cancel affected bookings, and notify booking contacts by email.</p></div></header>
                            <?php if ($serviceDisruptionLoadError !== ''): ?>
                                <div class="disruption-migration-note" role="alert"><?= h($serviceDisruptionLoadError) ?></div>
                            <?php else: ?>
                                <form class="disruption-form" method="post">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="admin_action" value="suspend_sailings">
                                    <label>Travel date<input class="field" type="date" name="travel_date" min="<?= h(date('Y-m-d')) ?>" required></label>
                                    <label class="disruption-reason">Notice reason<textarea class="field" name="reason" maxlength="500" rows="2" placeholder="For example: Sailings postponed due to an approaching typhoon." required></textarea></label>
                                    <button class="btn disruption-submit" type="submit">Postpone sailings and cancel bookings</button>
                                </form>
                                <p class="disruption-explainer">Applies to all routes for the selected date. Affected round-trip bookings are cancelled in full and seats are released for both legs. Notices go to the email saved on the booking (or the account email). Reopening a date will not restore cancelled bookings.</p>
                                <div class="disruption-list-title"><h3>Postponement history</h3><span>Most recent 30 records</span></div>
                                <?php if (!$serviceDisruptions): ?>
                                    <div class="empty disruption-empty">No sailing postponements have been recorded.</div>
                                <?php else: ?>
                                    <div class="disruption-records">
                                        <?php foreach ($serviceDisruptions as $disruption): ?>
                                            <article class="disruption-record">
                                                <div class="disruption-record-copy"><div class="disruption-record-top"><strong><?= h((new DateTimeImmutable((string) $disruption['travel_date']))->format('F j, Y')) ?></strong><span class="disruption-status <?= (int) $disruption['is_active'] === 1 ? 'is-active' : 'is-inactive' ?>"><?= (int) $disruption['is_active'] === 1 ? 'Bookings suspended' : 'Reopened' ?></span></div><p><?= h($disruption['reason']) ?></p><small><?= (int) $disruption['cancelled_bookings'] ?> cancelled booking(s) · <?= (int) $disruption['emails_submitted'] ?> email(s) submitted · <?= (int) $disruption['emails_failed'] ?> failed</small></div>
                                                <div class="disruption-record-actions">
                                                    <?php if ((int) $disruption['emails_failed'] > 0): ?><form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="admin_action" value="retry_disruption_emails"><input type="hidden" name="disruption_id" value="<?= (int) $disruption['id'] ?>"><button class="btn disruption-retry" type="submit">Retry failed emails</button></form><?php endif; ?>
                                                    <?php if ((int) $disruption['is_active'] === 1): ?><form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="admin_action" value="resume_sailings"><input type="hidden" name="disruption_id" value="<?= (int) $disruption['id'] ?>"><button class="btn disruption-resume" type="submit">Reopen date</button></form><?php endif; ?>
                                                </div>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                </section>
                <header class="users-page-hero users-management-page-hero">
                    <div><h1>User Management</h1><p>Manage E-tawid accounts and assign system roles.</p></div>
                </header>
                <nav class="users-breadcrumb users-management-breadcrumb" aria-label="Breadcrumb"><a href="admin.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8M5.5 10v10h13V10M9 20v-6h6v6"/></svg>Dashboard</a><span aria-hidden="true">/</span><strong>Users</strong></nav>

                <section class="panel users-management-card" id="users">
                    <header class="panel-head">
                        <div class="users-panel-title"><span class="users-panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.2"/><path d="M2.8 20c.5-3.6 2.5-5.4 6.2-5.4s5.7 1.8 6.2 5.4m1.2-11.8a3.2 3.2 0 0 1 0 6.1m.8 1.8c2.3.7 3.8 2.3 4.1 4.1"/></svg></span><div><h2>User management</h2><p>Change account roles. User accounts and passwords are not deleted or changed here.</p></div></div>
                        <span class="users-count"><?= count($users) ?> shown / <?= $totalUsers ?> total</span>
                    </header>
                    <form class="users-search" method="get" action="#users">
                        <label class="sr-only" for="users-query">Search by user name, email, or phone</label>
                        <span class="users-search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg><input class="field" id="users-query" name="user_q" value="<?= h($userSearch) ?>" placeholder="Name, email or phone"></span>
                        <button class="btn users-search-button" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>Search users</button>
                    </form>
                    <?php if (!$users): ?><div class="empty">No user accounts to display.</div><?php else: ?>
                        <div class="table-wrap users-table-wrap">
                            <table>
                                <thead><tr><th>User</th><th>Email</th><th>Phone</th><th>Role</th><th>Update role</th></tr></thead>
                                <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><span class="user-name-cell"><span class="user-avatar" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c.6-4.4 3.2-6.5 8-6.5s7.4 2.1 8 6.5"/></svg></span><strong><?= h($user['full_name']) ?></strong></span></td>
                                        <td><?= h($user['email']) ?></td>
                                        <td><?= h($user['phone']) ?></td>
                                        <td><span class="users-role-badge role-<?= h(strtolower(str_replace('_', '-', $user['role']))) ?>"><?= h(ucwords(str_replace('_', ' ', $user['role']))) ?></span></td>
                                        <td>
                                            <form class="table-form" method="post">
                                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                                <input type="hidden" name="admin_action" value="change_role">
                                                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                                <select class="field" name="role" aria-label="Role for <?= h($user['full_name']) ?>">
                                                    <?php foreach (['passenger', 'port_staff', 'management', 'admin'] as $role): ?>
                                                        <option value="<?= h($role) ?>" <?= $user['role'] === $role ? 'selected' : '' ?>><?= h(ucwords(str_replace('_', ' ', $role))) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button class="btn users-save-button" type="submit">Save</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($totalUsers > count($users)): ?><p class="hint" style="margin-top:10px">Showing the first 500 users.</p><?php endif; ?>
                    <?php endif; ?>
                    <div class="users-info-note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg><span>This page only updates account roles. It does not delete accounts or change passwords.</span></div>
                </section>

                <header class="users-page-hero schedules-page-hero">
                    <div><h1>Schedules</h1><p>Manage daily ferry departure routes and sailing times.</p></div>
                </header>
                <nav class="users-breadcrumb schedules-page-breadcrumb" aria-label="Breadcrumb"><a href="admin.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8M5.5 10v10h13V10M9 20v-6h6v6"/></svg>Dashboard</a><span aria-hidden="true">/</span><strong>Schedules</strong></nav>

                <section class="panel users-management-card schedules-management-card" id="schedules">
                    <header class="schedules-heading">
                        <span class="turnover-heading-mark" aria-hidden="true"></span>
                        <div><div class="eyebrow">ROUTE PLANNING</div><h2>Trip schedules</h2><p>Schedules repeat daily. Upcoming bookings block edits and deletion.</p></div>
                    </header>
                    <section class="schedule-add-panel" aria-labelledby="scheduleAddTitle">
                        <h3 id="scheduleAddTitle"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-8 4h5m-2.5-2.5v5"/></svg>Add daily schedule</h3>
                        <form class="schedule-add-form" method="post">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="admin_action" value="save_schedule">
                            <label>Route<select class="field" name="route"><option value="anilao-tingloy"><?= h($anilaoOrigin) ?> → Tingloy</option><option value="tingloy-anilao">Tingloy → <?= h($anilaoOrigin) ?></option></select></label>
                            <label>Departure time<span class="schedule-time-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><input class="field" type="time" name="departure_time" required></span></label>
                            <label>Assigned vessel<select class="field" name="vessel_name" required><?php foreach ($vessels as $vessel): ?><?php if ((int) $vessel['is_active'] === 1): ?><option value="<?= h($vessel['vessel_name']) ?>"><?= h($vessel['vessel_name']) ?></option><?php endif; ?><?php endforeach; ?></select></label>
                            <button class="btn schedule-add-button" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m-7-7h14"/></svg>Add schedule</button>
                        </form>
                    </section>
                    <div class="schedules-list-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h3m-3 3h7"/></svg><h3>Configured daily departures</h3></div>
                    <?php if (!$schedules): ?>
                        <div class="empty">No schedules configured.</div>
                    <?php else: ?>
                        <div class="table-wrap schedules-table-wrap"><table class="schedules-table">
                            <thead><tr><th>Route</th><th>Assigned vessel</th><th>Current time</th><th>Update route, time, and vessel</th><th colspan="2">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($schedules as $scheduleIndex => $schedule): ?>
                                <?php $scheduleCanEdit = (int) ($schedule['active_booking_count'] ?? 0) === 0; ?>
                                <?php $assignedVesselName = (string) ($schedule['assigned_vessel'] ?? ''); ?>
                                <?php $scheduleFormId = 'schedule-edit-' . (int) $scheduleIndex; ?>
                                <tr>
                                    <td><?= h(routeName($schedule['route_code'], $anilaoOrigin)) ?></td>
                                    <td><?= h($assignedVesselName !== '' ? $assignedVesselName : 'Unassigned') ?></td>
                                    <td><?= h($schedule['departure_time']) ?><?php if (!$scheduleCanEdit): ?><small class="schedule-booking-lock-note"><?= (int) $schedule['active_booking_count'] ?> future booking<?= (int) $schedule['active_booking_count'] === 1 ? '' : 's' ?> still active</small><?php endif; ?></td>
                                    <td>
                                        <form class="schedule-edit-form" id="<?= h($scheduleFormId) ?>" method="post">
                                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                            <input type="hidden" name="admin_action" value="save_schedule">
                                            <input type="hidden" name="old_route" value="<?= h($schedule['route_code']) ?>">
                                            <input type="hidden" name="old_time" value="<?= h($schedule['departure_time']) ?>">
                                            <select class="field" name="route" aria-label="New route for <?= h(routeName($schedule['route_code'], $anilaoOrigin) . ' at ' . $schedule['departure_time']) ?>" <?= !$scheduleCanEdit ? 'disabled' : '' ?>><option value="anilao-tingloy" <?= $schedule['route_code'] === 'anilao-tingloy' ? 'selected' : '' ?>><?= h($anilaoOrigin) ?> → Tingloy</option><option value="tingloy-anilao" <?= $schedule['route_code'] === 'tingloy-anilao' ? 'selected' : '' ?>>Tingloy → <?= h($anilaoOrigin) ?></option></select>
                                            <span class="schedule-time-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><input class="field" type="time" name="departure_time" value="<?= h(date('H:i', strtotime($schedule['departure_time']))) ?>" required aria-label="New departure time" <?= !$scheduleCanEdit ? 'disabled' : '' ?>></span>
                                            <select class="field" name="vessel_name" aria-label="Assigned vessel for <?= h(routeName($schedule['route_code'], $anilaoOrigin) . ' at ' . $schedule['departure_time']) ?>" required <?= !$scheduleCanEdit ? 'disabled' : '' ?>><?php foreach ($vessels as $vessel): ?><?php if ((int) $vessel['is_active'] === 1): ?><option value="<?= h($vessel['vessel_name']) ?>" <?= $assignedVesselName === $vessel['vessel_name'] ? 'selected' : '' ?>><?= h($vessel['vessel_name']) ?></option><?php endif; ?><?php endforeach; ?></select>
                                        </form>
                                    </td>
                                    <td><button class="btn schedule-row-save" type="submit" form="<?= h($scheduleFormId) ?>" <?= !$scheduleCanEdit ? 'disabled title="A future booking uses this departure."' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12l4 4v14H3V3h2Zm2 0v6h10V3M7 21v-7h10v7"/></svg>Save</button></td>
                                    <td>
                                        <form class="schedule-delete-form" method="post">
                                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                            <input type="hidden" name="admin_action" value="delete_schedule">
                                            <input type="hidden" name="route" value="<?= h($schedule['route_code']) ?>">
                                            <input type="hidden" name="departure_time" value="<?= h($schedule['departure_time']) ?>">
                                            <button class="btn schedule-delete-button" type="submit" <?= !$scheduleCanEdit ? 'disabled title="A future booking uses this departure."' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16m-14 0 1 14h10l1-14M9 7V4h6v3m-5 4v6m4-6v6"/></svg>Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    <?php endif; ?>
                    <div class="schedules-warning"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 7v6m0 4h.01"/></svg><span>A departure with a future pending or verified booking cannot be edited or deleted. Past bookings do not lock the daily schedule.</span></div>
                </section>
                <header class="users-page-hero vessels-page-hero">
                    <div><h1>Vessels</h1><p>Manage vessel information, seating capacity, and availability.</p></div>
                </header>
                <nav class="users-breadcrumb vessels-page-breadcrumb" aria-label="Breadcrumb"><a href="admin.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8M5.5 10v10h13V10M9 20v-6h6v6"/></svg>Dashboard</a><span aria-hidden="true">/</span><strong>Vessels</strong></nav>

                <section class="panel users-management-card vessels-management-card" id="vessels">
                    <header class="vessels-heading">
                        <span class="turnover-heading-mark" aria-hidden="true"></span>
                        <div><div class="eyebrow">FLEET MANAGEMENT</div><h2>Vessel management</h2><p>Active vessels appear in passenger booking options. Capacity changes preserve existing reservations.</p></div>
                    </header>
                    <section class="vessel-add-panel" aria-labelledby="vesselAddTitle">
                        <h3 id="vesselAddTitle"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 14h18l-3 5H7l-4-5Zm2-2 2-6h10l3 6M10 6V3h4v3M2 21c2 1 4 1 6 0s4-1 6 0 4-1 6 0"/></svg>Add vessel</h3>
                        <form class="vessel-add-form" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="admin_action" value="save_vessel">
                            <input type="hidden" name="is_active" value="1">
                            <label>Vessel name<input class="field" name="vessel_name" maxlength="50" required placeholder="Enter vessel name..."></label>
                            <label>Seat capacity<input class="field" type="number" name="seat_capacity" min="1" max="1000" required placeholder="Enter capacity..."></label>
                            <label class="vessel-photo-upload">Vessel photo<input class="field" type="file" name="vessel_image" accept="image/jpeg,image/png,image/webp" required><small>JPG, PNG, or WebP &middot; up to 5 MB</small></label>
                            <button class="btn vessel-add-button" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m-7-7h14"/></svg>Add vessel</button>
                        </form>
                    </section>
                    <div class="vessels-list-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 14h18l-3 5H7l-4-5Zm2-2 2-6h10l3 6M10 6V3h4v3M2 21c2 1 4 1 6 0s4-1 6 0 4-1 6 0"/></svg><h3>Registered vessels</h3></div>
                    <?php if (!$vessels): ?>
                        <div class="empty">No vessels found. Add one above.</div>
                    <?php else: ?>
                        <div class="table-wrap vessels-table-wrap"><table class="vessels-table">
                            <thead><tr><th>Vessel</th><th>Photo</th><th>Seat capacity</th><th>Status</th><th>Update</th></tr></thead>
                            <tbody>
                            <?php foreach ($vessels as $vessel): ?>
                                <?php $vesselFormId = 'vessel-update-' . (int) $vessel['id']; ?>
                                <?php $vesselHasUpcomingBookings = (int) ($vessel['upcoming_booking_count'] ?? 0) > 0; ?>
                                <?php $vesselReservedFloor = max(1, (int) ($vessel['reserved_seat_floor'] ?? 0)); ?>
                                <tr>
                                    <td><form class="vessel-row-anchor" id="<?= h($vesselFormId) ?>" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="admin_action" value="save_vessel"><input type="hidden" name="vessel_id" value="<?= (int) $vessel['id'] ?>"><input class="field" name="vessel_name" value="<?= h($vessel['vessel_name']) ?>" maxlength="50" required aria-label="Vessel name"></form></td>
                                    <td><div class="vessel-photo-control"><img src="<?= h(($vessel['image_path'] ?? '') !== '' ? $vessel['image_path'] : 'assets/bg4.jpg') ?>" alt="<?= h($vessel['vessel_name']) ?> photo" loading="lazy"><label class="vessel-photo-picker">Change photo<input id="<?= h($vesselFormId) ?>-photo" type="file" name="vessel_image" form="<?= h($vesselFormId) ?>" accept="image/jpeg,image/png,image/webp" aria-label="Choose a new photo for <?= h($vessel['vessel_name']) ?>"></label></div></td>
                                    <td><input class="field vessel-capacity-input" type="number" name="seat_capacity" form="<?= h($vesselFormId) ?>" value="<?= (int) $vessel['seat_capacity'] ?>" min="<?= $vesselReservedFloor ?>" max="1000" required aria-label="Seat capacity" title="Capacity cannot be reduced below seats already reserved."></td>
                                    <td><select class="field vessel-status-select<?= $vessel['is_active'] ? ' is-active' : ' is-inactive' ?>" name="is_active" form="<?= h($vesselFormId) ?>" aria-label="Vessel status"><option value="1" <?= $vessel['is_active'] ? 'selected' : '' ?>>Active</option><option value="0" <?= !$vessel['is_active'] ? 'selected' : '' ?> <?= $vesselHasUpcomingBookings ? 'disabled title="This vessel has upcoming bookings."' : '' ?>>Inactive</option></select></td>
                                    <td><button class="btn vessel-save-button" type="submit" form="<?= h($vesselFormId) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12l4 4v14H3V3h2Zm2 0v6h10V3M7 21v-7h10v7"/></svg>Save</button></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    <?php endif; ?>
                    <div class="vessels-warning"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 7v6m0 4h.01"/></svg><span>Vessels with upcoming bookings cannot be deactivated, and capacity cannot be reduced below seats already reserved.</span></div>
                </section>
                <header class="users-page-hero bookings-page-hero">
                    <div><h1>Bookings</h1><p>Review reservations and passenger booking requests.</p></div>
                </header>
                <nav class="users-breadcrumb bookings-page-breadcrumb" aria-label="Breadcrumb"><a href="admin.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8M5.5 10v10h13V10M9 20v-6h6v6"/></svg>Dashboard</a><span aria-hidden="true">/</span><strong>Bookings</strong></nav>

                <section class="panel users-management-card bookings-management-card" id="bookings">
                    <header class="bookings-heading">
                        <span class="turnover-heading-mark" aria-hidden="true"></span>
                        <div><div class="eyebrow">RECORDS</div><h2>Booking records</h2><p>Search the latest booking matches and review their trip details and status.</p></div>
                    </header>
                    <form class="bookings-search-form" method="get" action="#bookings">
                        <label class="sr-only" for="booking-search-query">Reference, passenger, phone or email</label>
                        <span class="bookings-search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg><input class="field" id="booking-search-query" name="q" value="<?= h($search) ?>" placeholder="Reference, passenger, phone or email"></span>
                        <label class="sr-only" for="booking-status-filter">Filter by status</label>
                        <span class="bookings-status-field"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18l-7 8v6l-4 2v-8L3 4Z"/></svg><select class="field" id="booking-status-filter" name="booking_status"><option value="">All statuses</option><?php foreach ($allowedBookingStatuses as $statusOption): ?><option value="<?= h($statusOption) ?>" <?= $bookingStatus === $statusOption ? 'selected' : '' ?>><?= h(ucwords(str_replace('_', ' ', $statusOption))) ?></option><?php endforeach; ?></select></span>
                        <button class="btn bookings-search-button" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>Search</button>
                    </form>
                    <?php if (!$bookings): ?>
                        <div class="empty">No matching booking records.</div>
                    <?php else: ?>
                        <div class="table-wrap bookings-table-wrap"><table class="bookings-table">
                            <thead><tr><th>Reference / passenger</th><th>Trip</th><th>Contact</th><th>Seats</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($bookings as $booking): ?>
                                <?php $bookingStatusClass = strtolower(str_replace('_', '-', $booking['status'])); ?>
                                <tr>
                                    <td><span class="booking-reference-cell"><strong><?= h($booking['booking_code']) ?></strong><span><?= h($booking['lead_name']) ?></span></span></td>
                                    <td><span class="booking-trip-cell"><strong><?= h(routeName($booking['route_code'], $anilaoOrigin)) ?></strong><span><?= h(date('M j, Y', strtotime($booking['travel_date']))) ?> · <?= h($booking['departure_time']) ?> · <?= h($booking['vessel_name']) ?></span><?php if (($booking['trip_type'] ?? '') === 'round_trip'): ?><span>Return: <?= h(date('M j, Y', strtotime($booking['return_date']))) ?> · <?= h($booking['return_departure_time']) ?> · <?= h($booking['return_vessel_name']) ?></span><?php endif; ?></span></td>
                                    <td><span class="booking-contact-cell"><strong><?= h($booking['phone']) ?></strong><span><?= h($booking['email'] ?? '') ?></span></span></td>
                                    <td><?= (int) $booking['passenger_count'] ?></td>
                                    <td><span class="booking-status-badge status-<?= h($bookingStatusClass) ?>"><?= h(ucwords(str_replace('_', ' ', $booking['status']))) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    <?php endif; ?>
                    <div class="bookings-info-note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg><span>Showing up to 500 latest matches. Please refine your search for older records.</span></div>
                </section>
            </div>
        </main>
    </div>
<?php endif; ?>
<script>
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') {
            return;
        }

        const action = form.querySelector('[name="admin_action"]')?.value;
        const confirmations = {
            set_port_turnover: `Are you sure you want to change the active origin port to ${form.querySelector('[name="anilao_origin"]')?.value}? Sailing schedules will remain unchanged.`,
            suspend_sailings: `Postpone all sailings on ${form.querySelector('[name="travel_date"]')?.value || 'the selected date'}? All pending and verified bookings that include this date will be cancelled, and a notice email will be submitted to each booking contact. This cannot automatically restore the bookings.`,
            resume_sailings: 'Reopen this date for new bookings? Previously cancelled bookings will remain cancelled.',
            retry_disruption_emails: 'Retry sending the failed postponement notice emails?',
            change_role: `Are you sure you want to change this user's role to ${form.querySelector('[name="role"] option:checked')?.textContent.trim()}?`,
            save_schedule: form.querySelector('[name="old_route"]')
                ? 'Are you sure you want to save these schedule changes?'
                : 'Are you sure you want to add this schedule?',
            delete_schedule: 'Are you sure you want to delete this daily schedule?',
            save_vessel: form.querySelector('[name="vessel_id"]')
                ? 'Are you sure you want to save these vessel changes?'
                : 'Are you sure you want to add this vessel?',
        
        };
        const message = action ? confirmations[action] : (
            form.querySelector('[name="admin_logout"]')
                ? 'Are you sure you want to sign out?'
                : null
        );

        if (message && !window.confirm(message)) {
            event.preventDefault();
            form.reset();
        }
    });

    document.querySelectorAll('[data-chart-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const isActive = toggle.getAttribute('aria-pressed') !== 'true';
            toggle.setAttribute('aria-pressed', String(isActive));
            toggle.classList.toggle('is-muted', !isActive);

            const chartCard = toggle.closest('.analytics-card');
            if (!chartCard) {
                return;
            }

            if (toggle.hasAttribute('data-chart-slice')) {
                const chart = chartCard.querySelector('.chart-circle');
                const slices = [...chartCard.querySelectorAll('[data-chart-slice]')];
                if (!chart || slices.length === 0) {
                    return;
                }

                let degrees = 0;
                let visibleTotal = 0;
                const stops = [];
                slices.forEach((slice) => {
                    if (slice.getAttribute('aria-pressed') !== 'true') {
                        return;
                    }
                    const value = Number(slice.dataset.chartValue);
                    if (!Number.isFinite(value) || value <= 0) {
                        return;
                    }
                    const end = degrees + value;
                    stops.push(`${slice.dataset.chartColor} ${degrees}deg ${end}deg`);
                    degrees = end;
                    visibleTotal += value;
                });

                const gradient = visibleTotal > 0
                    ? `conic-gradient(${stops.map((stop) => {
                        const [color, start, end] = stop.split(' ');
                        return `${color} ${Number.parseFloat(start) / visibleTotal * 100}% ${Number.parseFloat(end) / visibleTotal * 100}%`;
                    }).join(', ')})`
                    : 'conic-gradient(#e5edf7 0deg 360deg)';
                chart.style.setProperty('--chart-gradient', gradient);

                const centerValue = chart.querySelector('.chart-center-value');
                if (centerValue) {
                    centerValue.textContent = visibleTotal.toLocaleString();
                }
                return;
            }

            const series = toggle.dataset.chartToggleSeries;
            if (series) {
                chartCard.querySelectorAll('[data-chart-series]').forEach((item) => {
                    if (item.dataset.chartSeries === series) {
                        item.style.visibility = isActive ? '' : 'hidden';
                    }
                });
            }
        });
    });

    const chartDataElement = document.getElementById('dashboard-chart-data');
    const filterForm = document.getElementById('analytics-filter-form');
    if (chartDataElement && filterForm) {
        filterForm.querySelectorAll('input[type="date"], select').forEach((filter) => {
            filter.addEventListener('change', () => filterForm.requestSubmit());
        });

        const chartData = JSON.parse(chartDataElement.textContent);
        const svgNamespace = 'http://www.w3.org/2000/svg';
        const chartColors = ['#102f5e', '#00c8ff', '#28a67a', '#f0a642', '#7b69c5'];
        const numberFormat = new Intl.NumberFormat();
        const makeSvg = (container, width, height) => {
            container.replaceChildren();
            const svg = document.createElementNS(svgNamespace, 'svg');
            svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
            svg.setAttribute('aria-hidden', 'false');
            container.append(svg);
            return svg;
        };
        const addShape = (parent, name, attributes, title, action) => {
            const shape = document.createElementNS(svgNamespace, name);
            Object.entries(attributes).forEach(([key, value]) => shape.setAttribute(key, String(value)));
            if (title) {
                const titleNode = document.createElementNS(svgNamespace, 'title');
                titleNode.textContent = title;
                shape.append(titleNode);
                shape.setAttribute('aria-label', title);
            }
            if (action) {
                shape.setAttribute('tabindex', '0');
                shape.setAttribute('role', 'button');
                shape.addEventListener('click', action);
                shape.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        action();
                    }
                });
            }
            parent.append(shape);
            return shape;
        };
        const addText = (parent, x, y, value, anchor = 'middle') => {
            const text = document.createElementNS(svgNamespace, 'text');
            text.setAttribute('x', String(x));
            text.setAttribute('y', String(y));
            text.setAttribute('text-anchor', anchor);
            text.textContent = value;
            parent.append(text);
            return text;
        };
        const addEmpty = (container) => {
            container.innerHTML = '<div class="chart-empty-state">No booking records for the selected filters.</div>';
        };
        const setFilters = (values) => {
            Object.entries(values).forEach(([name, value]) => {
                let field = filterForm.elements.namedItem(name);
                if (!field) {
                    field = document.createElement('input');
                    field.type = 'hidden';
                    field.name = name;
                    filterForm.append(field);
                }
                field.value = value;
            });
            filterForm.requestSubmit();
        };
        const setFilter = (name, value) => {
            setFilters({[name]: value});
        };
        const maximum = (items) => Math.max(1, ...items.map((item) => Number(item.value) || 0));
        const drawLine = (container, points) => {
            if (!points.length) return addEmpty(container);
            const width = 780, height = 320, left = 54, right = 18, top = 22, bottom = 58;
            const svg = makeSvg(container, width, height);
            const max = maximum(points);
            for (let tick = 0; tick <= 4; tick++) {
                const y = top + (height - top - bottom) * tick / 4;
                const value = Math.round(max * (4 - tick) / 4);
                addShape(svg, 'line', {x1: left, y1: y, x2: width - right, y2: y, class: 'chart-gridline'});
                addText(svg, left - 10, y + 4, numberFormat.format(value), 'end');
            }
            const coords = points.map((point, index) => ({
                x: points.length === 1 ? (left + width - right) / 2 : left + index * (width - left - right) / (points.length - 1),
                y: top + (height - top - bottom) * (1 - Number(point.value) / max),
            }));
            addShape(svg, 'polyline', {
                points: coords.map((point) => `${point.x},${point.y}`).join(' '),
                class: 'chart-line',
            });
            const labelStep = Math.max(1, Math.ceil(points.length / 7));
            points.forEach((point, index) => {
                const coord = coords[index];
                addShape(svg, 'circle', {
                    cx: coord.x, cy: coord.y, r: 5, class: 'chart-point',
                }, `${point.label}: ${numberFormat.format(point.value)} bookings. Select to filter this period.`, () => {
                    setFilters({date_from: point.start, date_to: point.end, weekday: ''});
                });
                if (index % labelStep === 0 || index === points.length - 1) {
                    addText(svg, coord.x, height - 19, point.label);
                }
            });
        };
        const drawHorizontalBars = (container, items, filterName) => {
            if (!items.length) return addEmpty(container);
            const rowHeight = 78, height = Math.max(240, items.length * rowHeight + 20);
            const width = 700, left = 165, right = 42;
            const svg = makeSvg(container, width, height);
            const max = maximum(items);
            items.forEach((item, index) => {
                const y = 16 + index * rowHeight;
                addText(svg, left - 12, y + 31, item.label, 'end');
                addShape(svg, 'rect', {
                    x: left, y: y + 8, width: Math.max(1, (width - left - right) * item.value / max),
                    height: 40, rx: 7, fill: chartColors[index % chartColors.length],
                }, `${item.label}: ${numberFormat.format(item.value)} bookings. Select to filter by route.`, () => setFilter(filterName, item.key));
                addText(svg, Math.min(width - 6, left + (width - left - right) * item.value / max + 8), y + 35, numberFormat.format(item.value), 'start');
            });
        };
        const addLegendItem = (legend, label, color, value, action) => {
            const item = document.createElement('span');
            item.className = 'chart-legend-item';
            const button = document.createElement('button');
            button.type = 'button';
            button.title = `${label}: ${numberFormat.format(value)}. Select to filter.`;
            button.addEventListener('click', action);
            const key = document.createElement('span');
            key.className = 'chart-key';
            key.style.background = color;
            const text = document.createElement('span');
            text.textContent = label;
            const count = document.createElement('strong');
            count.textContent = numberFormat.format(value);
            button.append(key, text, count);
            item.append(button);
            legend.append(item);
        };
        const drawDonut = (container, items) => {
            if (!items.some((item) => item.value > 0)) return addEmpty(container);
            const svg = makeSvg(container, 230, 230);
            const total = items.reduce((sum, item) => sum + Number(item.value), 0);
            const centerX = 115, centerY = 115, radius = 92, inner = 56;
            let angle = -Math.PI / 2;
            items.forEach((item, index) => {
                const slice = Number(item.value) / total * Math.PI * 2;
                if (slice <= 0) return;
                const end = angle + slice;
                if (slice >= Math.PI * 2 - 0.0001) {
                    addShape(svg, 'circle', {cx: centerX, cy: centerY, r: radius, fill: chartColors[index % chartColors.length]},
                        `${item.label}: ${numberFormat.format(item.value)} bookings. Select to filter by status.`,
                        () => setFilter('status', item.key));
                    addShape(svg, 'circle', {cx: centerX, cy: centerY, r: inner, fill: '#fff'});
                    angle = end;
                    return;
                }
                const point = (r, a) => [centerX + r * Math.cos(a), centerY + r * Math.sin(a)];
                const outerStart = point(radius, angle), outerEnd = point(radius, end);
                const innerEnd = point(inner, end), innerStart = point(inner, angle);
                const large = slice > Math.PI ? 1 : 0;
                const path = `M ${outerStart.join(' ')} A ${radius} ${radius} 0 ${large} 1 ${outerEnd.join(' ')} L ${innerEnd.join(' ')} A ${inner} ${inner} 0 ${large} 0 ${innerStart.join(' ')} Z`;
                addShape(svg, 'path', {d: path, fill: chartColors[index % chartColors.length], stroke: '#fff', 'stroke-width': 2},
                    `${item.label}: ${numberFormat.format(item.value)} bookings. Select to filter by status.`,
                    () => setFilter('status', item.key));
                angle = end;
            });
            addText(svg, centerX, centerY - 2, numberFormat.format(total)).setAttribute('class', 'donut-center-value');
            addText(svg, centerX, centerY + 17, 'Bookings').setAttribute('class', 'donut-center-label');
            const legend = document.createElement('div');
            legend.className = 'chart-legend';
            items.forEach((item, index) => addLegendItem(legend, item.label, chartColors[index % chartColors.length], item.value, () => setFilter('status', item.key)));
            container.append(legend);
        };
        const drawColumns = (container, items, filterName) => {
            if (!items.length) return addEmpty(container);
            const width = 760, height = 320, left = 50, right = 18, top = 22, bottom = 64;
            const svg = makeSvg(container, width, height);
            const max = maximum(items);
            for (let tick = 0; tick <= 4; tick++) {
                const y = top + (height - top - bottom) * tick / 4;
                addShape(svg, 'line', {x1: left, y1: y, x2: width - right, y2: y, class: 'chart-gridline'});
                addText(svg, left - 9, y + 4, numberFormat.format(Math.round(max * (4 - tick) / 4)), 'end');
            }
            const slot = (width - left - right) / items.length;
            const barWidth = Math.min(50, slot * .58);
            items.forEach((item, index) => {
                const barHeight = (height - top - bottom) * item.value / max;
                const x = left + slot * index + (slot - barWidth) / 2;
                const y = height - bottom - barHeight;
                const action = filterName === 'weekday'
                    ? () => setFilter('weekday', String(index))
                    : () => setFilter(filterName, item.key);
                const description = filterName === 'weekday'
                    ? `${item.label}: ${numberFormat.format(item.value)} bookings. Select to filter by weekday.`
                    : `${item.label}: ${numberFormat.format(item.value)} passengers. Select to filter by classification.`;
                addShape(svg, 'rect', {x, y, width: barWidth, height: Math.max(1, barHeight), rx: 4, fill: chartColors[index % chartColors.length]}, description, action);
                addText(svg, x + barWidth / 2, y - 7, numberFormat.format(item.value));
                addText(svg, x + barWidth / 2, height - 25, item.label.length > 12 ? item.label.slice(0, 11) + '…' : item.label);
            });
        };
        const drawSchedules = (container, items, legend) => {
            if (!items.length) return addEmpty(container);
            const times = [...new Set(items.map((item) => item.label))];
            const routes = [...new Set(items.map((item) => item.route))];
            const routeLabels = Object.fromEntries(items.map((item) => [item.route, item.routeLabel]));
            const width = 780, height = 330, left = 48, right = 16, top = 22, bottom = 66;
            const svg = makeSvg(container, width, height);
            const max = maximum(items);
            for (let tick = 0; tick <= 4; tick++) {
                const y = top + (height - top - bottom) * tick / 4;
                addShape(svg, 'line', {x1: left, y1: y, x2: width - right, y2: y, class: 'chart-gridline'});
                addText(svg, left - 8, y + 4, numberFormat.format(Math.round(max * (4 - tick) / 4)), 'end');
            }
            const slot = (width - left - right) / times.length;
            const barWidth = Math.min(32, slot * .32);
            times.forEach((time, timeIndex) => {
                routes.forEach((route, routeIndex) => {
                    const item = items.find((entry) => entry.label === time && entry.route === route);
                    if (!item) return;
                    const barHeight = (height - top - bottom) * item.value / max;
                    const groupWidth = barWidth * routes.length + 4 * (routes.length - 1);
                    const x = left + slot * timeIndex + (slot - groupWidth) / 2 + routeIndex * (barWidth + 4);
                    const y = height - bottom - barHeight;
                    addShape(svg, 'rect', {x, y, width: barWidth, height: Math.max(1, barHeight), rx: 3, fill: chartColors[routeIndex % chartColors.length]},
                        `${time} · ${routeLabels[route]}: ${numberFormat.format(item.value)} booked sailings. Select to filter by route.`,
                        () => setFilter('route', route));
                });
                addText(svg, left + slot * timeIndex + slot / 2, height - 25, time);
            });
            legend.replaceChildren();
            routes.forEach((route, index) => {
                const value = items.filter((item) => item.route === route).reduce((sum, item) => sum + Number(item.value), 0);
                addLegendItem(legend, routeLabels[route], chartColors[index % chartColors.length], value, () => setFilter('route', route));
            });
        };

        drawLine(document.querySelector('[data-chart-container="trends"]'), chartData.trends);
        drawHorizontalBars(document.querySelector('[data-chart-container="routes"]'), chartData.routes, 'route');
        drawDonut(document.querySelector('[data-chart-container="statuses"]'), chartData.statuses);
        drawColumns(document.querySelector('[data-chart-container="classifications"]'), chartData.classifications, 'classification');
        drawSchedules(document.querySelector('[data-chart-container="schedules"]'), chartData.schedules, document.querySelector('[data-chart-legend="schedules"]'));
        drawColumns(document.querySelector('[data-chart-container="weekdays"]'), chartData.weekdays, 'weekday');

        const recommendationGrid = document.getElementById('analyticsRecommendations');
        if (recommendationGrid) {
            const valueOf = (item) => Number(item?.value) || 0;
            const totalOf = (items) => items.reduce((total, item) => total + valueOf(item), 0);
            const peakOf = (items) => items.reduce((peak, item) => valueOf(item) > valueOf(peak) ? item : peak, items[0] || {label: 'No period', value: 0});
            const recommendation = (title, level, message, context) => {
                const card = document.createElement('article');
                card.className = 'recommendation-card';
                const top = document.createElement('div');
                top.className = 'recommendation-top';
                const heading = document.createElement('h3');
                heading.textContent = title;
                const badge = document.createElement('span');
                badge.className = `recommendation-level is-${level}`;
                badge.textContent = level.charAt(0).toUpperCase() + level.slice(1);
                const copy = document.createElement('p');
                copy.textContent = message;
                const detail = document.createElement('small');
                detail.textContent = context;
                top.append(heading, badge);
                card.append(top, copy, detail);
                recommendationGrid.append(card);
            };

            const trends = chartData.trends || [];
            if (trends.length < 2) {
                recommendation('Booking trend', 'neutral', 'There is not enough period-to-period data to identify a direction. Keep the current plan and review again after another period.', `${trends.length} period(s) available`);
            } else {
                const previous = trends.slice(0, -1).map(valueOf);
                const baseline = previous.reduce((sum, value) => sum + value, 0) / previous.length;
                const latest = trends[trends.length - 1];
                const ratio = baseline > 0 ? valueOf(latest) / baseline : (valueOf(latest) > 0 ? 2 : 1);
                const level = ratio >= 1.5 ? 'high' : ratio >= 1.15 ? 'mid' : ratio <= .65 ? 'low' : 'neutral';
                const message = level === 'high'
                    ? 'Recent bookings are well above the earlier-period average. Review vessel capacity and staff coverage for the next period.'
                    : level === 'mid'
                        ? 'Bookings are trending upward. Monitor reservations and keep capacity adjustments flexible.'
                        : level === 'low'
                            ? 'Recent bookings are below the earlier-period average. Check for schedule changes or booking friction before changing capacity.'
                            : 'Booking volume is close to its earlier-period average. Keep the current operating plan.';
                recommendation('Booking trend', level, message, `${latest.label}: ${numberFormat.format(valueOf(latest))} bookings; earlier-period average ${numberFormat.format(baseline)}.`);
            }

            const routes = chartData.routes || [];
            const routeTotal = totalOf(routes);
            if (!routeTotal) {
                recommendation('Route demand', 'neutral', 'There are no route bookings in this selection. Keep route capacity balanced until more data is available.', 'No bookings in the selected filters');
            } else {
                const leadingRoute = peakOf(routes);
                const share = valueOf(leadingRoute) / routeTotal;
                const level = share >= .75 ? 'high' : share >= .6 ? 'mid' : 'neutral';
                const message = level === 'high'
                    ? `Demand is concentrated on ${leadingRoute.label}. Prioritize vessel capacity and staff coverage for this route.`
                    : level === 'mid'
                        ? `${leadingRoute.label} is drawing more bookings. Keep some flexible capacity available on both routes.`
                        : 'Demand is balanced across routes. Keep current capacity allocation in place.';
                recommendation('Route demand', level, message, `${leadingRoute.label} accounts for ${Math.round(share * 100)}% of filtered bookings.`);
            }

            const statuses = chartData.statuses || [];
            const statusTotal = totalOf(statuses);
            const pendingCount = valueOf(statuses.find((item) => item.key === 'pending'));
            if (!statusTotal) {
                recommendation('Approval workload', 'neutral', 'There are no bookings in this selection. No review workload recommendation is available yet.', 'No bookings in the selected filters');
            } else {
                const pendingShare = pendingCount / statusTotal;
                const level = pendingShare >= .3 ? 'high' : pendingShare >= .15 ? 'mid' : 'low';
                const message = level === 'high'
                    ? 'Pending approvals make up a large share of bookings. Prioritize the review queue and confirm trip capacity before departure.'
                    : level === 'mid'
                        ? 'Pending requests are building. Keep reviews moving so passengers receive timely confirmation.'
                        : 'The pending share is low. Continue the normal review cadence and watch for new requests.';
                recommendation('Approval workload', level, message, `${numberFormat.format(pendingCount)} of ${numberFormat.format(statusTotal)} bookings are pending (${Math.round(pendingShare * 100)}%).`);
            }

            const classifications = chartData.classifications || [];
            const classificationTotal = totalOf(classifications);
            if (!classificationTotal) {
                recommendation('Passenger mix', 'neutral', 'There are no passenger records in this selection. Wait for more bookings before comparing passenger groups.', 'No passengers in the selected filters');
            } else if (classificationTotal < 10) {
                recommendation('Passenger mix', 'low', 'The passenger sample is small. Avoid making service or fare changes based on this mix alone.', `${numberFormat.format(classificationTotal)} passenger(s) in the selected filters`);
            } else {
                const leadingGroup = peakOf(classifications);
                const share = valueOf(leadingGroup) / classificationTotal;
                const level = share >= .65 ? 'high' : share >= .45 ? 'mid' : 'neutral';
                const message = level === 'high'
                    ? `${leadingGroup.label} is the largest passenger group. Make sure the related fare and boarding information is clear.`
                    : level === 'mid'
                        ? `${leadingGroup.label} leads the passenger mix. Keep its needs in view while maintaining service for all groups.`
                        : 'No single passenger group dominates. Keep service information accessible to every group.';
                recommendation('Passenger mix', level, message, `${leadingGroup.label}: ${Math.round(share * 100)}% of passengers.`);
            }

            const schedules = chartData.schedules || [];
            const scheduleTotal = totalOf(schedules);
            if (!scheduleTotal) {
                recommendation('Departure demand', 'neutral', 'There are no booked sailing legs in this selection. Keep the published schedule and review again when bookings arrive.', 'No booked sailing legs in the selected filters');
            } else if (scheduleTotal < 10) {
                recommendation('Departure demand', 'low', 'Departure data is limited. Keep the published schedule steady and review demand as more bookings arrive.', `${numberFormat.format(scheduleTotal)} booked sailing leg(s) in the selected filters`);
            } else {
                const leadingSailing = peakOf(schedules);
                const average = scheduleTotal / schedules.length;
                const ratio = average > 0 ? valueOf(leadingSailing) / average : 0;
                const level = ratio >= 1.75 ? 'high' : ratio >= 1.25 ? 'mid' : 'neutral';
                const message = level === 'high'
                    ? `${leadingSailing.label} has much higher demand than the average departure. Review capacity or additional sailings for this time.`
                    : level === 'mid'
                        ? `${leadingSailing.label} is busier than average. Monitor seat availability and keep alternatives visible to passengers.`
                        : 'Demand is spread fairly evenly across departures. Keep the current sailing distribution.';
                recommendation('Departure demand', level, message, `${leadingSailing.label}: ${numberFormat.format(valueOf(leadingSailing))} booked leg(s); average ${numberFormat.format(average)} per route and departure.`);
            }

            const weekdays = chartData.weekdays || [];
            const weekdayTotal = totalOf(weekdays);
            if (!weekdayTotal) {
                recommendation('Booking activity by weekday', 'neutral', 'There are no booking records in this selection. No weekday pattern can be identified yet.', 'No bookings in the selected filters');
            } else if (weekdayTotal < 10) {
                recommendation('Booking activity by weekday', 'low', 'There is not enough activity to identify a reliable busy day. Keep weekday staffing balanced for now.', `${numberFormat.format(weekdayTotal)} booking(s) in the selected filters`);
            } else {
                const leadingDay = peakOf(weekdays);
                const average = weekdayTotal / weekdays.length;
                const ratio = average > 0 ? valueOf(leadingDay) / average : 0;
                const level = ratio >= 1.75 ? 'high' : ratio >= 1.25 ? 'mid' : 'neutral';
                const message = level === 'high'
                    ? `${leadingDay.label} has a strong booking peak. Consider extra review coverage and passenger support on that day.`
                    : level === 'mid'
                        ? `${leadingDay.label} is busier than average. Keep staff coverage flexible around that day.`
                        : 'Booking activity is spread across weekdays. Keep the current staffing pattern.';
                recommendation('Booking activity by weekday', level, message, `${leadingDay.label}: ${numberFormat.format(valueOf(leadingDay))} bookings; average ${numberFormat.format(average)} per weekday.`);
            }
        }
    }

    const adminNavLinks = document.querySelectorAll('.nav-link');
    const updateAdminNavigation = () => {
        const currentPage = document.body.dataset.adminPage || 'admin.php';
        adminNavLinks.forEach((link) => {
            const linkPage = new URL(link.href, window.location.href).pathname.split('/').pop();
            if (linkPage === currentPage) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };
    updateAdminNavigation();
        const adminCountElements = new Map(Array.from(document.querySelectorAll('[data-admin-count]'), (element) => [element.dataset.adminCount, element]));
let adminCountPollInProgress = false;
const pollAdminCounts = async () => {
    if (adminCountPollInProgress || document.visibilityState !== 'visible' || document.body.dataset.adminPage !== 'admin.php') return;

    adminCountPollInProgress = true;
    try {
        const params = new URLSearchParams({dashboard_counts: '1'});
        const dashboardMonth = new URLSearchParams(window.location.search).get('dashboard_month');
        if (dashboardMonth) params.set('dashboard_month', dashboardMonth);

        const response = await fetch('admin.php?' + params.toString(), {
            headers: {Accept: 'application/json'},
            cache: 'no-store'
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Unable to refresh dashboard counts.');

        ['bookings', 'passengers', 'on_board'].forEach((key) => {
            const element = adminCountElements.get(key);
            const value = Number(data[key]);
            if (element && Number.isFinite(value)) element.textContent = new Intl.NumberFormat().format(value);
        });
    } catch (error) {
        console.error('Admin dashboard count refresh failed:', error);
    } finally {
        adminCountPollInProgress = false;
    }
};
if (adminCountElements.size > 0) {
    pollAdminCounts();
    window.setInterval(pollAdminCounts, 1000);
}
</script>
<script defer src="live-sync.js?v=1"></script>
</body>
<script>
(() => {
    const summaryKeys = {
        'Bookings': 'total',
        'Registered passengers': 'passengers',
        'Confirmed bookings': 'confirmed',
        'Pending approvals': 'pending',
        'Cancelled bookings': 'cancelled',
        'Expired tickets': 'expired_tickets',
        'Schedules': 'schedules'
    };
    const cards = [...document.querySelectorAll('.analytics-summary-card')];
    if (!cards.length) return;

    const refreshSummary = async () => {
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('action', 'summary');
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) return;
            const summary = await response.json();
            cards.forEach((card) => {
                const label = card.querySelector('h2')?.textContent.trim();
                const value = card.querySelector('.summary-value');
                const key = summaryKeys[label];
                if (value && key && Number.isFinite(Number(summary[key]))) {
                    value.textContent = new Intl.NumberFormat().format(Number(summary[key]));
                }
            });
        } catch (error) {
            console.error('Admin summary refresh failed:', error);
        }
    };

    refreshSummary();
    window.setInterval(refreshSummary, 5000);
})();
</script>

</html>
