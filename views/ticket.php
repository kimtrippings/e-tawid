<?php
/** @var array<string, mixed>|null $ticket */
$ticket = $ticket ?? null;
/** @var array{name: string, email: string, phone: string} $passenger */
$passenger = $passenger ?? ['name' => '', 'email' => '', 'phone' => ''];
/** @var list<array<string, mixed>> $travelers */
$travelers = $travelers ?? [];
/** @var string $csrf */
$csrf = $csrf ?? '';
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#123f7a"><title><?= $ticket ? 'Ticket ' . e($ticket['booking_code']) : 'Ticket unavailable' ?> — E-tawid</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="styles.css?v=93"></head>
<body class="ticket-page">
<header class="topbar ticket-topbar"><a class="brand ticket-logo" href="index.php" aria-label="E-tawid home"><svg class="ticket-logo-icon" viewBox="0 0 42 42" aria-hidden="true"><path d="M5 25h31l-4.2 7H10.2L5 25Z"/><path d="M11 22V12h14v10m0-6h7l4 6M15 16h5m-5 3h5"/><path d="M3 35c2.2-1.7 4.4-1.7 6.6 0s4.4 1.7 6.6 0 4.4-1.7 6.6 0 4.4 1.7 6.6 0 4.4-1.7 6.6 0 4.4 1.7 6.6 0"/></svg><span class="ticket-logo-copy"><strong>E-TAWID</strong><small>BATANGAS • PHILIPPINES<br>ANILAO • TINGLOY</small></span></a><div class="ticket-header-actions"><a class="ticket-exit" href="index.php"><span aria-hidden="true">←</span> Exit</a><details class="profile-menu"><summary aria-label="Open account menu"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.4"></circle><path d="M5.5 20c.5-3.2 2.7-5 6.5-5s6 1.8 6.5 5"></path></svg><span class="profile-menu-name"><?= e($passenger['name']) ?></span><span class="profile-chevron">⌄</span></summary><div class="profile-panel"><div class="profile-panel-heading"><span class="profile-avatar"><?= e(mb_strtoupper(mb_substr($passenger['name'], 0, 1))) ?></span><span><strong><?= e($passenger['name']) ?></strong><small>Passenger account</small></span></div><div class="profile-info"><span>Email</span><strong><?= e($passenger['email']) ?></strong><span>Mobile</span><strong><?= e($passenger['phone']) ?></strong></div><a class="profile-link" href="index.php#travel-info">My bookings <span>→</span></a><button class="profile-logout" type="button" data-open-logout>Log out</button></div></details></div></header>
<main class="ticket-main ticket-reference-main">
  <section class="ticket-reference-heading">
    <span>E-TAWID &bull; <?= e(mb_strtoupper($anilaoOrigin)) ?> &ndash; TINGLOY FERRY SERVICE</span>
    <h1>Your ferry boarding pass</h1>
    <div class="ticket-reference-actions"><a href="manage-bookings.php">&larr; My bookings</a><button type="button" onclick="window.print()">Print / Save PDF</button></div>
  </section>
  <?php if (!$ticket): ?>
    <section class="ticket-reference-unavailable"><span aria-hidden="true">?</span><h2>Ticket unavailable</h2><p>We couldn&rsquo;t find a ticket for this account. Open My bookings and select one of your own bookings.</p><a href="manage-bookings.php">Go to My bookings</a></section>
  <?php elseif (!$travelers): ?>
    <article class="boarding-pass legacy-pass">
      <header class="ticket-pass-header">
        <a class="ticket-pass-brand" href="index.php"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M5 19.5h22l-3.1 5.2a3.1 3.1 0 0 1-2.7 1.5H10.8a3.1 3.1 0 0 1-2.7-1.5L5 19.5Z" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="1.8"/><path d="M9 17V9.5h10V17m0-4h4l3 6.5M13 13h3m-3 3h3M4 28c1.7-1.3 3.3-1.3 5 0s3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg><span>E-TAWID<small>BATANGAS &bull; PHILIPPINES<br>ANILAO &bull; TINGLOY</small></span></a>
        <div class="ticket-pass-title"><strong>FERRY BOARDING PASS</strong><span>KEEP THIS PASS READY AT THE PORT</span></div>
        <span class="ticket-confirmed-pill"><i></i><?= e($statusLabels[$ticket['status']] ?? 'Status unavailable') ?></span>
      </header>
      <div class="ticket-pass-body legacy-pass-body">
        <span class="ticket-code-tab"><?= e($ticket['booking_code']) ?></span>
        <div class="legacy-pass-content">
          <div class="ticket-passenger-name"><small>PASSENGER NAME</small><strong><?= e($ticket['lead_name']) ?></strong></div>
          <div class="ticket-pass-route"><small>ROUTE</small><strong><?= e($ticket['from']) ?><span>&rarr;</span><?= e($ticket['to']) ?></strong></div>
          <div class="ticket-pass-data">
            <div><small>TRAVEL DATE</small><strong><?= e(date('l, F j, Y', strtotime($ticket['travel_date']))) ?></strong></div>
            <div><small>DEPARTURE</small><strong><?= e($ticket['departure_time']) ?></strong></div>
            <div><small>VESSEL</small><strong><?= e($ticket['vessel_name']) ?></strong></div>
            <div><small>BOOKING REFERENCE</small><strong><?= e($ticket['booking_code']) ?></strong></div>
            <?php if ($ticket['trip_type'] === 'round_trip'): ?><div class="ticket-return-data"><small>RETURN TRIP</small><strong><?= e($ticket['to']) ?> &rarr; <?= e($ticket['from']) ?> &bull; <?= e(date('D, M j, Y', strtotime($ticket['return_date']))) ?> &bull; <?= e($ticket['return_departure_time']) ?> &bull; <?= e($ticket['return_vessel_name']) ?></strong></div><?php endif; ?>
          </div>
          <div class="legacy-ticket-note">This booking was created before individual passenger tickets were added. It has no individual QR pass; show this booking reference to port staff.</div>
        </div>
        <aside class="ticket-copy-panel legacy-copy"><span class="ticket-copy-kicker">BOOKING COPY</span><strong><?= e($ticket['booking_code']) ?></strong><span class="ticket-status-copy"><?= e($statusLabels[$ticket['status']] ?? 'Status unavailable') ?></span></aside>
      </div>
      <div class="ticket-pass-footer" aria-hidden="true"></div>
    </article>
  <?php else: ?>
    <?php foreach ($travelers as $index => $traveler):
      $ticketIsExpired = $ticket['status'] === 'expired' || $traveler['ticket_status'] === 'expired';
      $ticketDisplayStatus = $traveler['ticket_status'] === 'expired' ? 'expired' : $ticket['status'];
      $isBookingCancelled = $ticket['status'] === 'cancelled';
      $ticketIsBoarded = $traveler['ticket_status'] === 'on_board';
      $ticketIsVerified = $traveler['ticket_status'] === 'verified';
      $ticketNoticeTitle = $ticketIsExpired ? ($ticket['status'] === 'expired' ? 'This booking has expired.' : 'This passenger ticket has expired.') : ($isBookingCancelled ? 'This booking has been cancelled.' : ($ticketIsBoarded ? 'This passenger is on board.' : ($ticketIsVerified ? 'This passenger is verified.' : 'Awaiting port staff confirmation.')));
      $ticketNoticeText = $ticketIsExpired ? 'This pass could not be scanned for boarding before the scheduled departure.' : ($isBookingCancelled ? 'This pass cannot be used.' : ($ticketIsBoarded ? 'Boarding complete for this passenger.' : ($ticketIsVerified ? 'Present this individual pass to port staff.' : 'This pass is not valid for boarding until port staff confirm the booking.')));
    ?>
      <article class="boarding-pass" aria-label="Boarding pass for <?= e($traveler['passenger_name']) ?>">
        <header class="ticket-pass-header">
          <a class="ticket-pass-brand" href="index.php"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M5 19.5h22l-3.1 5.2a3.1 3.1 0 0 1-2.7 1.5H10.8a3.1 3.1 0 0 1-2.7-1.5L5 19.5Z" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="1.8"/><path d="M9 17V9.5h10V17m0-4h4l3 6.5M13 13h3m-3 3h3M4 28c1.7-1.3 3.3-1.3 5 0s3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg><span>E-TAWID<small>BATANGAS &bull; PHILIPPINES<br>ANILAO &bull; TINGLOY</small></span></a>
          <div class="ticket-pass-title"><strong>FERRY BOARDING PASS</strong><span>KEEP THIS PASS READY AT THE PORT</span></div>
          <span class="ticket-confirmed-pill <?= $ticketIsVerified || $ticketIsBoarded ? 'is-confirmed' : '' ?>"><i></i><?= e($statusLabels[$ticketDisplayStatus] ?? 'Status unavailable') ?></span>
        </header>
        <div class="ticket-pass-body">
          <span class="ticket-code-tab"><?= e($ticket['booking_code']) ?></span>
          <section class="ticket-trip-content">
            <div class="ticket-passenger-name"><small>PASSENGER NAME</small><strong><?= e($traveler['passenger_name']) ?></strong></div>
            <div class="ticket-pass-route"><small>ROUTE</small><strong><?= e($ticket['from']) ?><span>&rarr;</span><?= e($ticket['to']) ?></strong></div>
            <div class="ticket-pass-data">
              <div><small>TRAVEL DATE</small><strong><?= e(date('l, F j, Y', strtotime($ticket['travel_date']))) ?></strong></div>
              <div><small>DEPARTURE</small><strong><?= e($ticket['departure_time']) ?></strong></div>
              <div><small>VESSEL</small><strong><?= e($ticket['vessel_name']) ?></strong></div>
              <div><small>BOOKING REFERENCE</small><strong><?= e($ticket['booking_code']) ?></strong></div>
              <?php if ($ticket['trip_type'] === 'round_trip'): ?><div class="ticket-return-data"><small>RETURN TRIP</small><strong><?= e($ticket['to']) ?> &rarr; <?= e($ticket['from']) ?> &bull; <?= e(date('D, M j, Y', strtotime($ticket['return_date']))) ?> &bull; <?= e($ticket['return_departure_time']) ?> &bull; <?= e($ticket['return_vessel_name']) ?></strong></div><?php endif; ?>
            </div>
            <div class="ticket-status-note <?= $ticketIsVerified || $ticketIsBoarded ? 'is-confirmed' : '' ?>"><strong><?= e($ticketNoticeTitle) ?></strong><span><?= e($ticketNoticeText) ?></span></div>
          </section>
          <div class="ticket-primary-qr"><img src="qr_image.php?ticket=<?= rawurlencode($traveler['ticket_code']) ?>" width="148" height="148" alt="Individual boarding QR for <?= e($traveler['passenger_name']) ?>"><span>BOARDING QR</span><small>Unique to this passenger</small></div>
          <span class="ticket-perforation" aria-hidden="true"></span>
          <aside class="ticket-copy-panel">
            <span class="ticket-copy-kicker">PASSENGER COPY</span>
            <div class="ticket-copy-name"><small>PASSENGER</small><strong><?= e($traveler['passenger_name']) ?></strong></div>
            <div class="ticket-copy-class"><small>SEAT / CLASS</small><strong><?= e($classLabels[$traveler['classification']] ?? 'Regular') ?> passenger</strong></div>
            <div class="ticket-copy-status"><small>BOARDING STATUS</small><span class="ticket-status-copy <?= $ticketIsVerified || $ticketIsBoarded ? 'is-confirmed' : '' ?>"><i></i><?= e($ticketNoticeTitle) ?></span></div>
            <img src="qr_image.php?ticket=<?= rawurlencode($traveler['ticket_code']) ?>" width="92" height="92" alt="Passenger copy verification QR for <?= e($traveler['passenger_name']) ?>">
            <span class="ticket-copy-scan">SCAN TO VERIFY</span>
            <div class="ticket-copy-code"><small>TICKET CODE</small><strong><?= e($traveler['ticket_code']) ?></strong></div>
          </aside>
        </div>
        <div class="ticket-pass-footer" aria-hidden="true"></div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
  <p class="ticket-reference-note">PLEASE PRESENT YOUR PASS FOR PORT VERIFICATION</p>
  <p class="ticket-reference-fine">Each passenger has an individual ticket code and QR. Present the pass only after port staff confirm your booking.</p>
</main>
<dialog class="modal logout-modal" id="logoutDialog" aria-labelledby="logoutTitle"><form method="dialog"><button class="modal-close" aria-label="Close">×</button></form><div class="logout-mark">↪</div><div class="eyebrow dark">SIGN OUT</div><h2 id="logoutTitle">Are you sure you want to log out?</h2><p class="modal-lead">You can sign back in any time to view your bookings and tickets.</p><div class="logout-actions"><button class="secondary-button" type="button" data-close-logout>Cancel</button><button class="primary-button" type="button" data-confirm-logout>Log out</button></div></dialog><form id="logoutForm" method="post" action="account.php" hidden><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"></form><script defer src="header.js?v=5"></script></body></html>
