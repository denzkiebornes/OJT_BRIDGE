<?php
require_once 'includes/db.php';

// Accept only the common academic programs used across Negros Occidental schools.
$valid_courses = array(
    'BSIT', 'BSCS', 'BSIS',
    'BSBA', 'BSA', 'BSHRM', 'BSTM',
    'BSED', 'BEED',
    'BSN',
    'BSCE', 'BSME', 'BSEE', 'BSCPE', 'BSARCH',
    'BSCRIM',
    'AB COMMUNICATION', 'BS PSYCHOLOGY', 'AB PSYCHOLOGY'
);
$filter_course = isset($_GET['course']) ? strtoupper(trim($_GET['course'])) : 'ALL';
if ($filter_course !== 'ALL' && !in_array($filter_course, $valid_courses, true)) {
    $filter_course = 'ALL';
}

// Show verified employer openings and optionally match the selected course.
$sql = "SELECT s.slot_id, s.job_title, s.target_course, s.required_hours, s.slots_available, e.company_name
        FROM ojt_slots s INNER JOIN employers e ON s.employer_id = e.id
        WHERE e.verification_status = 'Verified'";
if ($filter_course !== 'ALL') {
    $safe_course = mysqli_real_escape_string($conn, $filter_course);
    $sql .= " AND s.target_course = '$safe_course'";
}
$sql .= ' ORDER BY s.slot_id DESC';
$slots_result = mysqli_query($conn, $sql);
$slot_count = mysqli_num_rows($slots_result);

$page_title = 'Student OJT Directory';
require 'includes/header.php';
?>
<main>
    <section class="section">
        <p class="eyebrow">Student portal</p>
        <h1 class="section-heading">Open OJT Slots</h1>
        <p class="section-intro">Browse openings posted by verified employers.</p>

        <!-- Selecting a course reloads this page with a simple GET query parameter. -->
        <form class="filter-bar" method="get" action="student-directory.php">
            <div class="field">
                <label for="course">Filter by course</label>
                <select name="course" id="course" onchange="this.form.submit()">
                    <option value="ALL" <?php echo $filter_course === 'ALL' ? 'selected' : ''; ?>>All courses</option>
                    <?php foreach ($valid_courses as $course) { ?>
                        <option value="<?php echo htmlspecialchars($course); ?>" <?php echo $filter_course === $course ? 'selected' : ''; ?>><?php echo htmlspecialchars($course); ?></option>
                    <?php } ?>
                </select>
            </div>
            <p><?php echo $slot_count; ?> opening(s) found</p>
        </form>

        <?php if ($slot_count === 0) { ?>
            <p class="empty-state">No open placements match this course right now.</p>
        <?php } else { ?>
            <!-- This while loop prints one card for each matching database record. -->
            <div class="card-grid">
                <?php while ($slot = mysqli_fetch_assoc($slots_result)) { ?>
                    <article class="card">
                        <p class="eyebrow"><?php echo htmlspecialchars($slot['target_course']); ?></p>
                        <h2><?php echo htmlspecialchars($slot['job_title']); ?></h2>
                        <p><span class="card-label">Employer</span><br><?php echo htmlspecialchars($slot['company_name']); ?></p>
                        <p><span class="card-label">Required hours</span><br><?php echo (int) $slot['required_hours']; ?> hours</p>
                        <p><span class="card-label">Open positions</span><br><?php echo (int) $slot['slots_available']; ?></p>
                        <div class="card-actions"><a class="button button-gold" href="application-form.php?slot_id=<?php echo (int) $slot['slot_id']; ?>">Apply</a></div>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
