<?php
session_start();
require_once 'includes/db.php';

// Count only verified employers so this total reflects approved local partners.
$partner_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM employers WHERE verification_status = 'Verified'");
$partner_row = mysqli_fetch_assoc($partner_result);
$active_partners = (int) $partner_row['total'];

// Add open positions from verified employers for the live directory statistic.
$slot_result = mysqli_query($conn, "SELECT COALESCE(SUM(s.slots_available), 0) AS total FROM ojt_slots s INNER JOIN employers e ON s.employer_id = e.id WHERE e.verification_status = 'Verified'");
$slot_row = mysqli_fetch_assoc($slot_result);
$available_slots = (int) $slot_row['total'];

$page_title = 'Home';
require 'includes/header.php';
?>
<main>
    <!-- Introduce the local placement program and direct visitors to key actions. -->
    <section class="hero">
        <p class="eyebrow">Internships. Experience. Careers.</p>
        <h1>OJT &amp; <span>Career Bridge</span></h1>
        <p>Find verified placement opportunities, connect with experienced graduates, and build a stronger bridge between students and employers.</p>
        <a class="button button-gold" href="student-directory.php">Browse OJT slots</a>
    </section>

    <!-- These three cards are the main public portal links for the prototype. -->
    <section class="section" aria-labelledby="portals-title">
        <h2 class="section-heading" id="portals-title">Choose a portal</h2>
        <p class="section-intro">Select the area that matches what you need to do.</p>
        <div class="portal-grid">
            <a class="portal-card" href="student-directory.php"><span><h3>Student OJT Directory</h3><p>Browse approved placements and filter them by course.</p></span><span class="portal-arrow">View available slots &rarr;</span></a>
            <a class="portal-card" href="alumni.php"><span><h3>Alumni Mentors</h3><p>Meet graduates and learn about their expertise.</p></span><span class="portal-arrow">Explore mentors &rarr;</span></a>
            <a class="portal-card" href="employer-auth.php"><span><h3>Employer Portal</h3><p>Register a business or manage your OJT openings.</p></span><span class="portal-arrow">Employer sign in &rarr;</span></a>
        </div>
    </section>

    <!-- These totals are calculated from live database query results above. -->
    <section class="section" aria-labelledby="snapshot-title">
        <h2 class="section-heading" id="snapshot-title">Placement snapshot</h2>
        <div class="stats-grid">
            <div class="stat"><strong><?php echo $active_partners; ?></strong><span>Active Partners</span></div>
            <div class="stat"><strong><?php echo $available_slots; ?></strong><span>Available Slots</span></div>
        </div>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
