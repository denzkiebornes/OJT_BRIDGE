<?php
require_once 'includes/db.php';

// Keep the directory filter aligned with the broader course catalog used in Negros Occidental schools.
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

// Read all mentors or just the course selected in the URL.
$sql = 'SELECT * FROM alumni_mentors';
if ($filter_course !== 'ALL') {
    $safe_course = mysqli_real_escape_string($conn, $filter_course);
    $sql .= " WHERE course_graduated = '$safe_course'";
}
$sql .= ' ORDER BY year_graduated DESC';
$mentors_result = mysqli_query($conn, $sql);
$mentor_count = mysqli_num_rows($mentors_result);

$page_title = 'Alumni Mentors';
require 'includes/header.php';
?>
<main>
    <section class="section">
        <p class="eyebrow">Alumni network</p>
        <h1 class="section-heading">Alumni Mentors</h1>
        <p class="section-intro">Explore the paths and expertise of graduates.</p>

        <!-- The course selection is stored in the URL so it can be bookmarked or shared. -->
        <form class="filter-bar" method="get" action="alumni.php">
            <div class="field">
                <label for="course">Filter by Course</label>
                <select name="course" id="course" onchange="this.form.submit()">
                    <option value="ALL" <?php echo $filter_course === 'ALL' ? 'selected' : ''; ?>>All courses</option>
                    <?php foreach ($valid_courses as $course) { ?>
                        <option value="<?php echo htmlspecialchars($course); ?>" <?php echo $filter_course === $course ? 'selected' : ''; ?>><?php echo htmlspecialchars($course); ?></option>
                    <?php } ?>
                </select>
            </div>
            <p><?php echo $mentor_count; ?> mentor(s) found</p>
        </form>

        <?php if ($mentor_count === 0) { ?>
            <p class="empty-state">There are no alumni profiles for this course yet.</p>
        <?php } else { ?>
            <!-- Each fetched database row becomes one graduate profile card. -->
            <div class="card-grid">
                <?php while ($mentor = mysqli_fetch_assoc($mentors_result)) { ?>
                    <article class="card">
                        <p class="eyebrow"><?php echo htmlspecialchars($mentor['course_graduated']); ?> &middot; Class of <?php echo (int) $mentor['year_graduated']; ?></p>
                        <h2><?php echo htmlspecialchars($mentor['name']); ?></h2>
                        <p><span class="card-label">Expertise</span><br><?php echo htmlspecialchars($mentor['current_expertise']); ?></p>
                        <p><span class="card-label">Current company</span><br><?php echo htmlspecialchars($mentor['current_company']); ?></p>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
