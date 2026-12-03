<?php
$todayForBookings = strtotime('today');
$upcomingBookingCount = 0;
$pastBookingCount = 0;
foreach ($myBookings as $booking) {
    $tripTimestamp = strtotime((string) $booking['travel_date']);
    $isPastBooking = $tripTimestamp === false
        || $tripTimestamp < $todayForBookings
        || in_array((string) $booking['status'], ['cancelled', 'expired'], true);
    if ($isPastBooking) $pastBookingCount++;
    else $upcomingBookingCount++;
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#123f7a"><meta name="description" content="View and manage your E-tawid passenger bookings."><title>Manage bookings &mdash; E-tawid</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="styles.css?v=93"><script defer src="booking.js?v=24"></script><script defer src="header.js?v=5"></script></head>
<body class="manage-page"><header class="topbar"><a class="brand" href="index.php" aria-label="E-tawid home"><span class="brand-mark"><svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="M5 19.5h22l-3.1 5.2a3.1 3.1 0 0 1-2.7 1.5H10.8a3.1 3.1 0 0 1-2.7-1.5L5 19.5Z" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="1.8"/><path d="M9 17V9.5h10V17m0-4h4l3 6.5M13 13h3m-3 3h3M4 28c1.7-1.3 3.3-1.3 5 0s3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0 3.3-1.3 5 0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg></span><span>e-tawid<small>BATANGAS &bull; PHILIPPINES<br>ANILAO &bull; TINGLOY</small></span></a><nav class="nav-links" aria-label="Main navigation"><a href="index.php">Home</a><a href="index.php#destinations">Destinations</a><a href="index.php#routes">Routes</a><a href="index.php#about">About Us</a><a href="manage-bookings.php" aria-current="page">Manage bookings</a></nav><details class="mobile-nav"><summary aria-label="Open navigation menu"><span></span><span></span><span></span><b>Menu</b></summary><nav aria-label="Mobile navigation"><a href="index.php">Home</a><a href="index.php#destinations">Destinations</a><a href="index.php#routes">Routes</a><a href="index.php#about">About Us</a><a href="manage-bookings.php" aria-current="page">Manage bookings</a></nav></details><div class="header-actions"><details class="profile-menu manage-profile-menu"><summary class="manage-profile-chip" aria-label="Open your account menu"><span class="manage-avatar" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20c.5-3.2 2.7-5 6.5-5s6 1.8 6.5 5"/></svg></span><span><?= e($passenger['name']) ?></span><span class="manage-profile-chevron" aria-hidden="true">&#8964;</span></summary><div class="profile-panel manage-profile-panel"><div class="profile-panel-heading"><span class="profile-avatar"><?= e(mb_strtoupper(mb_substr((string) $passenger['name'], 0, 1))) ?></span><span><strong><?= e($passenger['name']) ?></strong><small>Passenger account</small></span></div><div class="profile-info"><span>Email</span><strong><?= e($passenger['email']) ?></strong><span>Mobile</span><strong><?= e($passenger['phone']) ?></strong></div><a class="profile-link" href="manage-bookings.php">My bookings <span aria-hidden="true">&rarr;</span></a><form method="post" action="account.php" onsubmit="return confirm('Are you sure you want to log out?');"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="logout"><input type="hidden" name="return_to" value="manage-bookings.php"><button class="profile-logout" type="submit">Log out</button></form></div></details></div></header>

<main class="manage-page-main">
  <section class="manage-hero" aria-labelledby="manageHeroTitle">
    <div class="manage-hero-copy">
      <span class="manage-hero-kicker">YOUR TRAVEL DESK</span>
      <h1 id="manageHeroTitle">Manage your bookings.</h1>
      <p>Every trip, all in one place. Check your details and travel status.</p>
      <a class="manage-book-cta" href="index.php#home"><span aria-hidden="true">+</span>Book a new trip<b aria-hidden="true">&rarr;</b></a>
    </div>
    <div class="manage-hero-orbit" aria-hidden="true"></div>
    <svg class="manage-hero-waves" viewBox="0 0 1500 140" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 48 C180 3 310 35 490 68 S850 112 1050 65 S1320 18 1500 64 V140 H0Z" fill="#0874d0" opacity=".48"/>
      <path d="M0 85 C190 42 300 48 490 88 S845 132 1050 84 S1320 39 1500 82" fill="none" stroke="#39c5f5" stroke-width="4" opacity=".75"/>
    </svg>
    <img class="manage-hero-photo" src="assets/bg4.jpg" alt="Passenger ferries travelling across the sea">
  </section>

  <section class="manage-bookings-section" id="manage-bookings" aria-labelledby="myBookingsTitle">
    <div class="manage-bookings-heading">
      <div><span class="manage-section-kicker">MY TRAVEL DESK</span><h2 id="myBookingsTitle">My bookings</h2><p>Review your trip information, status, and ticket details.</p></div>
      <label class="manage-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="7.3"/><path d="m16.2 16.2 5 5"/></svg><input id="bookingSearch" type="search" placeholder="Search bookings" aria-label="Search bookings"></label>
    </div>
    <?php if ($bookingLoadError !== ''): ?><p class="manage-flash manage-flash-error" role="alert"><?= e($bookingLoadError) ?></p><?php endif; ?>

    <div class="manage-booking-filters" role="group" aria-label="Filter bookings">
      <div class="manage-filter-buttons">
        <button type="button" class="manage-filter is-active" data-booking-filter="all" aria-pressed="true">All bookings <span><?= count($myBookings) ?></span></button>
        <button type="button" class="manage-filter" data-booking-filter="upcoming" aria-pressed="false">Upcoming <span><?= $upcomingBookingCount ?></span></button>
        <button type="button" class="manage-filter" data-booking-filter="past" aria-pressed="false">Past trips <span><?= $pastBookingCount ?></span></button>
      </div>
      <span class="manage-bookings-count" id="bookingResultCount"><?= count($myBookings) ?> <?= count($myBookings) === 1 ? 'booking' : 'bookings' ?></span>
    </div>

    <?php if ($bookingLoadError === '' && !$myBookings): ?>
      <div class="manage-empty-bookings"><span class="manage-empty-icon" aria-hidden="true"><svg viewBox="0 0 48 48" focusable="false"><path d="M8 15h32v24H8zM8 20l16 11 16-11M16 15v-4h16v4" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/></svg></span><strong>No bookings yet</strong><p>Your trip requests will appear here after you submit one.</p><a href="index.php#home">Start a booking <b aria-hidden="true">&rarr;</b></a></div>
    <?php elseif ($bookingLoadError === ''): ?>
      <?php $statusLabels = ['pending' => 'Pending', 'verified' => 'Confirmed', 'on_board' => 'On Board', 'cancelled' => 'Cancelled', 'expired' => 'Expired']; ?>
      <div class="manage-booking-list" id="manageBookingList">
        <?php foreach ($myBookings as $booking):
          $route = $routes[$booking['route_code']];
          $bookingStatus = (string) $booking['status'];
          $tripTimestamp = strtotime((string) $booking['travel_date']);
          $isPastBooking = $tripTimestamp === false || $tripTimestamp < $todayForBookings || in_array($bookingStatus, ['cancelled', 'expired'], true);
          $tripGroup = $isPastBooking ? 'past' : 'upcoming';
          $departureTimestamp = strtotime((string) $booking['departure_time']);
          $searchIndex = $booking['booking_code'] . ' ' . $route['from'] . ' ' . $route['to'];
          if ($tripTimestamp === false) $tripTimestamp = $todayForBookings;
        ?>
        <article class="manage-booking-row" data-booking-row data-booking-group="<?= e($tripGroup) ?>" data-search-index="<?= e(mb_strtolower($searchIndex)) ?>">
          <div class="manage-date-badge"><span><?= e(mb_strtoupper(date('M', $tripTimestamp))) ?></span><strong><?= e(date('d', $tripTimestamp)) ?></strong></div>
          <div class="manage-booking-cell"><span class="manage-cell-label">BOOKING ID</span><strong><?= e($booking['booking_code']) ?></strong><small><?= e(date('l, F j, Y', $tripTimestamp)) ?></small></div>
          <div class="manage-booking-cell"><span class="manage-cell-label">ROUTE</span><strong><?= e($route['from']) ?> <i aria-hidden="true">&rarr;</i> <?= e($route['to']) ?></strong><small>Passenger ferry</small></div>
          <div class="manage-booking-cell"><span class="manage-cell-label">DEPARTURE</span><strong><?= e($departureTimestamp === false ? (string) $booking['departure_time'] : date('g:i A', $departureTimestamp)) ?></strong><small><?= e((string) $booking['passenger_count']) ?> <?= (int) $booking['passenger_count'] === 1 ? 'passenger' : 'passengers' ?></small></div>
          <div class="manage-booking-status"><span class="manage-status status-<?= e($bookingStatus) ?>"><i aria-hidden="true"></i><?= e($statusLabels[$bookingStatus] ?? 'Status unavailable') ?></span></div>
          <div class="manage-booking-action"><?php if ($bookingStatus !== 'expired'): ?><a class="manage-view-details" href="ticket.php?code=<?= rawurlencode($booking['booking_code']) ?>">View details <b aria-hidden="true">&rarr;</b></a><?php else: ?><span class="manage-view-disabled">Ticket unavailable</span><?php endif; ?></div>
        </article>
        <?php endforeach; ?>
        <p class="manage-no-results" id="manageNoResults" hidden>No bookings match your search or filter.</p>
      </div>
    <?php endif; ?>
    <p class="manage-page-note">Booking requests remain pending until staff review them or the departure time passes. Cancellation requests do not cancel a trip until staff approve them.</p>
  </section>
</main>
<script>
  (() => {
    const rows = [...document.querySelectorAll('[data-booking-row]')];
    const filters = [...document.querySelectorAll('[data-booking-filter]')];
    const search = document.getElementById('bookingSearch');
    const noResults = document.getElementById('manageNoResults');
    const resultCount = document.getElementById('bookingResultCount');
    const bookingList = document.getElementById('manageBookingList');
    let activeFilter = 'all';
    const updateBookings = () => {
      const term = (search?.value || '').trim().toLocaleLowerCase();
      let visible = 0;
      rows.forEach((row) => {
        const show = (activeFilter === 'all' || row.dataset.bookingGroup === activeFilter) && (row.dataset.searchIndex || '').includes(term);
        row.hidden = !show;
        if (show) visible++;
      });
      if (noResults) noResults.hidden = visible > 0;
      if (resultCount) resultCount.textContent = visible + ' ' + (visible === 1 ? 'booking' : 'bookings');
      if (bookingList) {
        const visibleRows = rows.filter((row) => !row.hidden);
        if (visibleRows.length > 5) {
          const listStyle = getComputedStyle(bookingList);
          const rowGap = Number.parseFloat(listStyle.rowGap) || 0;
          const listPadding = (Number.parseFloat(listStyle.paddingTop) || 0) + (Number.parseFloat(listStyle.paddingBottom) || 0);
          const height = visibleRows.slice(0, 5).reduce((total, row) => total + row.getBoundingClientRect().height, 0) + rowGap * 4 + listPadding;
          bookingList.style.maxHeight = `${height}px`;
          bookingList.style.overflowY = 'auto';
        } else {
          bookingList.style.maxHeight = 'none';
          bookingList.style.overflowY = 'visible';
        }
      }
    };
    filters.forEach((button) => button.addEventListener('click', () => {
      activeFilter = button.dataset.bookingFilter || 'all';
      filters.forEach((filter) => {
        const selected = filter === button;
        filter.classList.toggle('is-active', selected);
        filter.setAttribute('aria-pressed', String(selected));
      });
      updateBookings();
    }));
    search?.addEventListener('input', updateBookings);
    window.addEventListener('resize', updateBookings);
    updateBookings();
  })();
</script><footer class="manage-footer"><span>E-TAWID &bull; <?= e(mb_strtoupper($anilaoOrigin)) ?> &ndash; TINGLOY FERRY BOOKING</span><span>Safe travels, <?= e(explode(' ', trim((string) $passenger['name']))[0]) ?>.</span></footer></body></html>
