<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#102f5e">
<title>REPORTS | E-tawid</title>
<link rel="stylesheet" href="management-ui.css?v=4">
<link rel="stylesheet" href="login-ui.css?v=2">
<script defer src="live-sync.js?v=1"></script>
</head>
<body>
<?php if (!$admin): ?><main class="login-shell auth-layout"><section class="auth-welcome"><h1>Welcome<br>Back</h1><p>Sign in to view E-tawid bookings, ferry schedules, and passenger reports.</p></section><section class="login-card auth-panel"><a class="auth-ship-brand" href="management.php"><img src="assets/etawid-ship.svg" alt=""><span><strong>E-tawid</strong><small>REPORTS CONSOLE</small></span></a><div class="eyebrow">SECURE MANAGEMENT ACCESS</div><h2>Sign in</h2><p class="subtitle">Sign in with your management account to view booking, schedule, and passenger reports.</p><?php if ($loginError !== ''): ?><div class="login-error" role="alert"><?= reportEscape($loginError) ?></div><?php endif; ?><form method="post" action="management.php"><input type="hidden" name="action" value="management_login"><input type="hidden" name="csrf" value="<?= reportEscape($csrf) ?>"><label>Email<input class="field" type="email" name="email" autocomplete="username" required></label><label>Password<input class="field" type="password" name="password" autocomplete="current-password" required></label><button class="btn btn-primary" type="submit">Sign in</button></form></section></main><?php else: ?><div class="report-page"><main class="shell report-shell">
<div class="report-toolbar"><a class="report-workspace-label" href="management.php"><span>E-TAWID REPORTS</span><strong>Management reports</strong></a><div class="top-actions"><a class="btn" href="management.php?<?= reportEscape(http_build_query($exportParams)) ?>">Export Excel</a><button class="btn btn-primary" type="button" onclick="window.print()">Print / Save PDF</button><form method="post" action="management.php" onsubmit="return confirm('Are you sure you want to log out?');"><input type="hidden" name="action" value="management_logout"><input type="hidden" name="csrf" value="<?= reportEscape($csrf) ?>"><button class="btn report-toolbar-logout" type="submit">Sign out</button></form></div></div>
<header class="report-hero" id="report-overview"><div class="report-hero-copy"><span>OPERATIONS ANALYTICS</span><h1>Management Reports</h1><p>Bookings, passengers, and sailing performance at a glance.</p></div><div class="report-hero-mark" aria-hidden="true">E-TAWID <small>BATANGAS | PHILIPPINES</small></div></header>
<section class="panel filters" id="report-filters" aria-label="Report filters">
<form method="get" action="management.php" id="reportFilterForm">
  <header class="filter-heading"><div class="filter-title-group"><span class="filter-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h16l-6.2 7.1v5.2l-3.6 1.8v-7L4 5Z"/></svg></span><div><span class="filter-kicker">REFINE YOUR REPORT</span><h2>Report filters</h2></div></div><span class="filter-applied" id="filterAppliedSummary" role="status"><i></i>Showing all dates, routes and statuses</span></header>
  <div class="filter-content">
    <div class="filter-presets" role="group" aria-label="Quick date range"><label>Quick range</label><div class="filter-segment"><button type="button" data-report-range="7" aria-pressed="false">Last 7 days</button><button type="button" data-report-range="30" aria-pressed="false">Last 30 days</button><button type="button" data-report-range="month" aria-pressed="false">This month</button><button type="button" data-report-range="all" aria-pressed="false">Any date</button></div></div>
    <div class="filter-custom-dates"><label class="filter-field-label">Custom dates</label><div class="filter-date-group"><label class="filter-date-input"><span class="sr-only">Date from</span><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4m8-4v4M3 10h18"/></svg><input id="reportDateFrom" type="date" name="date_from" value="<?= reportEscape($from) ?>" aria-label="Date from"></label><span class="filter-date-arrow" aria-hidden="true">&rarr;</span><label class="filter-date-input"><span class="sr-only">Date to</span><input id="reportDateTo" type="date" name="date_to" value="<?= reportEscape($to) ?>" aria-label="Date to"></label></div></div>
    <label class="filter-select-field"><span>Route</span><span class="filter-select-wrap"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.2"/></svg><select id="reportRoute" name="route"><option value="">All routes</option><?php foreach (['anilao-tingloy', 'tingloy-anilao'] as $routeOption): ?><option value="<?= reportEscape($routeOption) ?>" <?= $route === $routeOption ? 'selected' : '' ?>><?= reportEscape(reportRouteName($routeOption)) ?></option><?php endforeach; ?></select></span></label>
    <label class="filter-select-field"><span>Status</span><span class="filter-select-wrap"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg><select id="reportStatus" name="status"><option value="">All statuses</option><?php foreach (['pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled', 'expired' => 'Expired'] as $statusOption => $statusLabel): ?><option value="<?= reportEscape($statusOption) ?>" <?= $status === $statusOption ? 'selected' : '' ?>><?= reportEscape($statusLabel) ?></option><?php endforeach; ?></select></span></label>
  </div>
  <footer class="filter-footer"><div class="filter-active-list"><span>Active:</span><div id="activeFilterChips"></div></div><p id="filterDateError" role="alert" hidden>Date from must be on or before Date to.</p><div class="filter-actions"><a class="btn filter-reset" href="management.php"><span aria-hidden="true">&#8634;</span>Reset</a><button class="btn btn-primary filter-apply" type="submit">Apply filters <span aria-hidden="true">&rarr;</span></button></div></footer>
</form>
</section>
<?php if ($loadError !== ''): ?><div class="notice" role="alert"><?= reportEscape($loadError) ?></div><?php else: ?>
<section class="metrics" aria-label="Report summary"><article class="metric"><div class="metric-label">Total bookings</div><div class="metric-value"><?= number_format($metrics['total']) ?></div><div class="metric-note">Matching report records</div></article><article class="metric"><div class="metric-label">Passengers</div><div class="metric-value"><?= number_format($metrics['passengers']) ?></div><div class="metric-note">Seats booked across trips</div></article><article class="metric"><div class="metric-label">Confirmed</div><div class="metric-value"><?= number_format($metrics['confirmed']) ?></div><div class="metric-note">Verified or on board</div></article><article class="metric"><div class="metric-label">Pending</div><div class="metric-value"><?= number_format($metrics['pending']) ?></div><div class="metric-note">Awaiting port review</div></article></section>
<section class="grid" id="booking-insights"><article class="panel"><h2>Bookings by route</h2><p class="panel-desc">Share of filtered bookings for each crossing direction.</p><div class="bar-list"><?php $routeMax = max(1, ...array_map(static fn($row) => (int) $row['total'], $routes ?: [['total' => 0]])); foreach ($routes as $row): ?><div class="bar-row"><span class="bar-label"><?= reportEscape(reportRouteName((string) $row['label'])) ?></span><span class="track"><span class="fill" style="display:block;width:<?= round((int) $row['total'] / $routeMax * 100) ?>%"></span></span><strong class="bar-value"><?= number_format((int) $row['total']) ?></strong></div><?php endforeach; ?><?php if (!$routes): ?><div class="empty">No route records for these filters.</div><?php endif; ?></div></article><article class="panel"><h2>Booking status</h2><p class="panel-desc">Current status across the selected travel dates.</p><div class="bar-list"><?php $statusMax = max(1, ...array_map(static fn($row) => (int) $row['total'], $statuses ?: [['total' => 0]])); foreach ($statuses as $row): $statusKey = (string) $row['label']; ?><div class="bar-row"><span class="bar-label"><?= reportEscape(ucfirst($statusKey)) ?></span><span class="track"><span class="fill" style="display:block;width:<?= round((int) $row['total'] / $statusMax * 100) ?>%"></span></span><strong class="bar-value"><?= number_format((int) $row['total']) ?></strong></div><?php endforeach; ?><?php if (!$statuses): ?><div class="empty">No status records for these filters.</div><?php endif; ?></div></article><article class="panel" style="grid-column:1/-1"><h2>Passenger data by classification</h2><p class="panel-desc">Ticketed passengers attached to bookings matching the selected filters.</p><div class="bar-list"><?php $classMax = max(1, ...array_map(static fn($row) => (int) $row['total'], $classifications ?: [['total' => 0]])); foreach ($classifications as $row): ?><div class="bar-row"><span class="bar-label"><?= reportEscape(ucwords(str_replace('_', ' ', (string) $row['label']))) ?></span><span class="track"><span class="fill" style="display:block;width:<?= round((int) $row['total'] / $classMax * 100) ?>%"></span></span><strong class="bar-value"><?= number_format((int) $row['total']) ?></strong></div><?php endforeach; ?><?php if (!$classifications): ?><div class="empty">No passenger records for these filters.</div><?php endif; ?></div><div class="bar-total"><span>Total passengers</span><strong><?= number_format(array_sum(array_map(static fn($row) => (int) $row['total'], $classifications))) ?></strong></div></article></section>
<section class="panel report-panel" id="schedule-performance" style="margin-bottom:16px" aria-labelledby="schedule-performance-title"><header class="panel-head"><div><div class="eyebrow">SCHEDULE PERFORMANCE</div><h2 id="schedule-performance-title">Booked trips by departure schedule</h2></div><strong><?= number_format(array_sum(array_map(static fn($row) => (int) $row['trips'], $sailings))) ?> sailing legs</strong></header><div class="report-meta"><span>Outbound trips and round-trip returns are counted as separate sailing legs.</span><span>Passenger total reflects seats booked per sailing.</span></div><?php if (!$sailings): ?><div class="empty">No sailing activity matches these filters.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Route</th><th>Departure</th><th>Booked trips</th><th>Passengers booked</th><th>Avg. passengers / trip</th></tr></thead><tbody><?php foreach ($sailings as $sailing): $tripCount = (int) $sailing['trips']; $sailingPassengers = (int) $sailing['passengers']; ?><tr><td><?= reportEscape(reportRouteName((string) $sailing['route_code'])) ?></td><td><?= reportEscape($sailing['departure_time']) ?></td><td><?= number_format($tripCount) ?></td><td><?= number_format($sailingPassengers) ?></td><td><?= number_format($tripCount > 0 ? $sailingPassengers / $tripCount : 0, 1) ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><th colspan="2">Totals</th><td><?= number_format(array_sum(array_map(static fn($row) => (int) $row['trips'], $sailings))) ?></td><td><?= number_format(array_sum(array_map(static fn($row) => (int) $row['passengers'], $sailings))) ?></td><td><?= number_format(array_sum(array_map(static fn($row) => (int) $row['trips'], $sailings)) > 0 ? array_sum(array_map(static fn($row) => (int) $row['passengers'], $sailings)) / array_sum(array_map(static fn($row) => (int) $row['trips'], $sailings)) : 0, 1) ?></td></tr></tfoot></table></div><?php endif; ?></section>
<section class="panel report-panel" id="booking-records"><header class="panel-head"><div><div class="eyebrow">BOOKING REPORT</div><h2>Booking records</h2></div><strong><?= number_format(count($bookings)) ?> records</strong></header><div class="report-meta"><span>Generated <?= reportEscape($reportDate) ?></span><span>Travel period: <?= $from !== '' ? reportEscape($from) : 'Any date' ?> - <?= $to !== '' ? reportEscape($to) : 'Any date' ?></span><span>Route: <?= $route !== '' ? reportEscape(reportRouteName($route)) : 'All routes' ?></span><span>Status: <?= $status !== '' ? reportEscape(ucfirst($status)) : 'All statuses' ?></span><span>Data reflects current filters.</span></div><?php if (!$bookings): ?><div class="empty">No bookings match the selected report filters.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Booking reference</th><th>Lead passenger</th><th>Route</th><th>Travel date</th><th>Departure</th><th>Passengers</th><th>Status</th><th>Created</th></tr></thead><tbody><?php foreach ($bookings as $booking): $bookingStatus = (string) $booking['report_status']; ?><tr><td><strong><?= reportEscape($booking['booking_code']) ?></strong></td><td><?= reportEscape($booking['lead_name']) ?></td><td><?= reportEscape(reportRouteName((string) $booking['route_code'])) ?></td><td><?= reportEscape(date('M j, Y', strtotime((string) $booking['travel_date']))) ?></td><td><?= reportEscape($booking['departure_time']) ?></td><td><?= number_format((int) $booking['passenger_count']) ?></td><td><span class="badge <?= reportEscape($bookingStatus) ?>"><?= reportEscape(ucfirst($bookingStatus)) ?></span></td><td><?= reportEscape(date('M j, Y g:i A', strtotime((string) $booking['created_at']))) ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><th colspan="5">Totals - <?= number_format(count($bookings)) ?> bookings</th><td><?= number_format(array_sum(array_map(static fn($row) => (int) $row['passenger_count'], $bookings))) ?></td><td colspan="2"></td></tr></tfoot></table></div><?php if (count($bookings) === 1000): ?><div class="report-meta"><span>Showing the latest 1,000 matching records. Narrow the date range for a smaller report.</span></div><?php endif; ?><?php endif; ?></section>
<div class="print-footer">E-tawid management report | <?= reportEscape($reportDate) ?> | Confidential internal report</div>
<?php endif; ?>
</main></div><?php endif; ?>
<script>
(() => {
  const form = document.querySelector('#reportFilterForm');
  if (!form) return;
  const from = form.querySelector('#reportDateFrom');
  const to = form.querySelector('#reportDateTo');
  const route = form.querySelector('#reportRoute');
  const status = form.querySelector('#reportStatus');
  const summary = form.querySelector('#filterAppliedSummary');
  const chips = form.querySelector('#activeFilterChips');
  const error = form.querySelector('#filterDateError');
  const pad = value => String(value).padStart(2, '0');
  const dateValue = date => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
  const valuesForRange = range => {
    const today = new Date();
    const end = dateValue(today);
    if (range === 'all') return ['', ''];
    if (range === 'month') return [`${today.getFullYear()}-${pad(today.getMonth() + 1)}-01`, end];
    const start = new Date(today.getFullYear(), today.getMonth(), today.getDate() - (Number(range) - 1));
    return [dateValue(start), end];
  };
  const detectedRange = () => {
    for (const range of ['7', '30', 'month', 'all']) {
      const [start, end] = valuesForRange(range);
      if (from.value === start && to.value === end) return range;
    }
    return '';
  };
  const addChip = (label, clear) => {
    const chip = document.createElement('button');
    chip.type = 'button';
    chip.className = 'active-filter-chip';
    chip.setAttribute('aria-label', `Remove ${label} filter`);
    const text = document.createElement('span');
    text.textContent = label;
    const close = document.createElement('b');
    close.setAttribute('aria-hidden', 'true');
    close.textContent = '\u00D7';
    chip.append(text, close);
    chip.addEventListener('click', () => { clear(); updateFilters(); });
    chips.append(chip);
  };
  const updateFilters = () => {
    const selectedRange = detectedRange();
    form.querySelectorAll('[data-report-range]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.reportRange === selectedRange)));
    chips.replaceChildren();
    const active = [];
    if (from.value || to.value) {
      const preset = form.querySelector(`[data-report-range="${selectedRange}"]`);
      const label = preset && selectedRange !== 'all' ? preset.textContent.trim() : `${from.value || 'Any date'} to ${to.value || 'Any date'}`;
      active.push(label);
      addChip(label, () => { from.value = ''; to.value = ''; });
    }
    if (route.value) { const label = route.options[route.selectedIndex].text; active.push(label); addChip(label, () => { route.value = ''; }); }
    if (status.value) { const label = status.options[status.selectedIndex].text; active.push(label); addChip(label, () => { status.value = ''; }); }
    const summaryText = active.length ? `Showing ${active.join(', ')}` : 'Showing all dates, routes and statuses';
    const indicator = summary.querySelector('i');
    summary.textContent = summaryText;
    if (indicator) summary.prepend(indicator);
    error.hidden = !(from.value && to.value && from.value > to.value);
  };
  form.querySelectorAll('[data-report-range]').forEach(button => button.addEventListener('click', () => {
    const [start, end] = valuesForRange(button.dataset.reportRange);
    from.value = start; to.value = end; updateFilters();
  }));
  form.addEventListener('input', updateFilters);
  form.addEventListener('change', updateFilters);
  form.addEventListener('submit', event => {
    updateFilters();
    if (from.value && to.value && from.value > to.value) { event.preventDefault(); to.focus(); }
  });
  updateFilters();
})();
</script>
</body></html>
