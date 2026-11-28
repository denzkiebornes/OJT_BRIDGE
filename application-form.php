<?php
session_start();
require_once 'includes/db.php';

// Keep the form tied to one open slot, whether it was reached by GET or POST.
$slot_id = isset($_POST['slot_id']) ? (int) $_POST['slot_id'] : (isset($_GET['slot_id']) ? (int) $_GET['slot_id'] : 0);
$safe_slot_id = (int) $slot_id;
$slot_result = mysqli_query($conn, "SELECT s.slot_id, s.job_title, s.target_course, s.required_hours, s.slots_available, e.company_name
                                     FROM ojt_slots s INNER JOIN employers e ON s.employer_id = e.id
                                     WHERE s.slot_id = $safe_slot_id AND e.verification_status = 'Verified' AND s.slots_available > 0 LIMIT 1");
$slot = mysqli_fetch_assoc($slot_result);

// Create a session token to reject application posts from unrelated pages.
if (!isset($_SESSION['application_token'])) {
    $_SESSION['application_token'] = bin2hex(random_bytes(32));
}
$form_error = '';
$submitted = isset($_GET['submitted']) && $_GET['submitted'] === '1';

// Validate the student's details and save one application for the selected opening.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $slot) {
    $token = isset($_POST['application_token']) ? $_POST['application_token'] : '';
    $student_name = isset($_POST['student_name']) ? trim($_POST['student_name']) : '';
    $student_number = isset($_POST['student_number']) ? strtoupper(trim($_POST['student_number'])) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

    if (!hash_equals($_SESSION['application_token'], $token)) {
        $form_error = 'This form expired. Reload it and submit again.';
    } elseif ($student_name === '' || $student_number === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+() -]{7,30}$/', $phone) || !isset($_POST['privacy_consent'])) {
        $form_error = 'Complete the form with valid contact details and confirm the privacy notice.';
    } else {
        $safe_name = mysqli_real_escape_string($conn, $student_name);
        $safe_student_number = mysqli_real_escape_string($conn, $student_number);
        $safe_email = mysqli_real_escape_string($conn, $email);
        $safe_phone = mysqli_real_escape_string($conn, $phone);
        $safe_course = mysqli_real_escape_string($conn, $slot['target_course']);
        $duplicate_result = mysqli_query($conn, "SELECT application_id FROM ojt_applications WHERE slot_id = $safe_slot_id AND student_number = '$safe_student_number' LIMIT 1");

        if (mysqli_num_rows($duplicate_result) > 0) {
            $form_error = 'An application using this student number already exists for this opening.';
        } else {
            $insert_sql = "INSERT INTO ojt_applications (slot_id, student_name, student_number, course, email, phone, application_status, privacy_consent_at)
                           VALUES ($safe_slot_id, '$safe_name', '$safe_student_number', '$safe_course', '$safe_email', '$safe_phone', 'Pending', NOW())";
            if (mysqli_query($conn, $insert_sql)) {
                unset($_SESSION['application_token']);
                header('Location: application-form.php?slot_id=' . $safe_slot_id . '&submitted=1');
                exit();
            }
            $form_error = 'The application could not be saved. Please try again.';
        }
    }
}

$page_title = 'Apply for an OJT Slot';
require 'includes/header.php';
?>
<main>
    <section class="section">
        <p class="eyebrow">Student application</p>
        <h1 class="section-heading">Apply for an OJT Slot</h1>
        <?php if ($submitted) { ?>
            <p class="notice success" role="status">Your application was submitted. The employer can review it from their dashboard.</p>
            <a class="button" href="student-directory.php">Return to OJT slots</a>
        <?php } elseif (!$slot) { ?>
            <p class="empty-state">This opening is unavailable or is no longer accepting applications.</p>
            <a class="button" href="student-directory.php">Browse current slots</a>
        <?php } else { ?>
            <p class="section-intro"><strong><?php echo htmlspecialchars($slot['job_title']); ?></strong> at <?php echo htmlspecialchars($slot['company_name']); ?>, for <?php echo htmlspecialchars($slot['target_course']); ?> students.</p>
            <p class="notice">Privacy: Provide only information needed for this application. This prototype stores your details for the employer to review. Use fictional data when testing; do not submit real student records without approval from your institution.</p>
            <?php if ($form_error !== '') { ?><p class="notice error" role="alert"><?php echo htmlspecialchars($form_error); ?></p><?php } ?>

            <section class="form-card">
                <h2>Student details</h2>
                <form method="post" action="application-form.php?slot_id=<?php echo (int) $slot['slot_id']; ?>">
                    <input type="hidden" name="slot_id" value="<?php echo (int) $slot['slot_id']; ?>">
                    <input type="hidden" name="application_token" value="<?php echo htmlspecialchars($_SESSION['application_token']); ?>">
                    <div class="field"><label for="student-name">Full name</label><input id="student-name" name="student_name" type="text" maxlength="120" autocomplete="name" required></div>
                    <div class="field"><label for="student-number">Student number</label><input id="student-number" name="student_number" type="text" maxlength="50" required></div>
                    <div class="field"><label for="student-email">Email</label><input id="student-email" name="email" type="email" maxlength="150" autocomplete="email" required></div>
                    <div class="field"><label for="student-phone">Phone number</label><input id="student-phone" name="phone" type="tel" maxlength="30" autocomplete="tel" required></div>
                    <div class="field consent-field"><label><input type="checkbox" name="privacy_consent" value="1" required> I agree to share these application details with this employer for OJT placement review.</label></div>
                    <button class="button button-gold" type="submit">Submit Application</button>
                </form>
            </section>
        <?php } ?>
    </section>
</main>
<?php require 'includes/footer.php'; ?>