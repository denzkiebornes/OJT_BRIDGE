<?php
session_start();
require_once 'includes/db.php';

// Require an employer session; never trust an employer ID submitted by a form.
if (!isset($_SESSION['employer_id'])) {
    header('Location: employer-auth.php');
    exit();
}
$employer_id = (int) $_SESSION['employer_id'];
$employer_result = mysqli_query($conn, "SELECT id, company_name, verification_status FROM employers WHERE id = $employer_id LIMIT 1");
$employer = mysqli_fetch_assoc($employer_result);
if (!$employer) {
    session_destroy();
    header('Location: employer-auth.php');
    exit();
}

$message = isset($_SESSION['slot_message']) ? $_SESSION['slot_message'] : '';
unset($_SESSION['slot_message']);
$error_message = '';
$edit_slot = null;
$show_add_form = false;
$valid_courses = array(
    'BSIT', 'BSCS', 'BSIS',
    'BSBA', 'BSA', 'BSHRM', 'BSTM',
    'BSED', 'BEED',
    'BSN',
    'BSCE', 'BSME', 'BSEE', 'BSCPE', 'BSARCH',
    'BSCRIM',
    'AB COMMUNICATION', 'BS PSYCHOLOGY', 'AB PSYCHOLOGY'
);
$valid_application_statuses = array('Pending', 'Reviewing', 'Accepted', 'Declined');

// Only verified employers can reach slot create, update, or delete handlers.
if ($employer['verification_status'] === 'Verified' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    if ($action === 'show_add') {
        $show_add_form = true;
    } elseif ($action === 'edit_slot') {
        $slot_id = isset($_POST['slot_id']) ? (int) $_POST['slot_id'] : 0;
        $edit_result = mysqli_query($conn, "SELECT * FROM ojt_slots WHERE slot_id = $slot_id AND employer_id = $employer_id LIMIT 1");
        $edit_slot = mysqli_fetch_assoc($edit_result);
        if (!$edit_slot) {
            $error_message = 'That slot could not be found in your account.';
        }
    } elseif ($action === 'update_application') {
        // Only update an application connected to a slot owned by this verified employer.
        $application_id = isset($_POST['application_id']) ? (int) $_POST['application_id'] : 0;
        $new_status = isset($_POST['application_status']) ? $_POST['application_status'] : '';
        if (in_array($new_status, $valid_application_statuses, true)) {
            $safe_status = mysqli_real_escape_string($conn, $new_status);
            $update_application = "UPDATE ojt_applications a
                                   INNER JOIN ojt_slots s ON a.slot_id = s.slot_id
                                   SET a.application_status = '$safe_status'
                                   WHERE a.application_id = $application_id AND s.employer_id = $employer_id";
            if (mysqli_query($conn, $update_application) && mysqli_affected_rows($conn) > 0) {
                $_SESSION['slot_message'] = 'The student application status was updated.';
            } else {
                $_SESSION['slot_message'] = 'No application was updated. It may already have that status.';
            }
        } else {
            $_SESSION['slot_message'] = 'Choose a valid application status.';
        }
        header('Location: employer-dashboard.php');
        exit();
    } elseif ($action === 'delete_application') {
        // Only delete an application attached to a slot owned by this employer.
        $application_id = isset($_POST['application_id']) ? (int) $_POST['application_id'] : 0;
        $delete_application = "DELETE a FROM ojt_applications a
                               INNER JOIN ojt_slots s ON a.slot_id = s.slot_id
                               WHERE a.application_id = $application_id AND s.employer_id = $employer_id";
        if (mysqli_query($conn, $delete_application) && mysqli_affected_rows($conn) > 0) {
            $_SESSION['slot_message'] = 'The application record was deleted.';
        } else {
            $_SESSION['slot_message'] = 'No application was deleted.';
        }
        header('Location: employer-dashboard.php');
        exit();
    } elseif ($action === 'add_slot' || $action === 'update_slot') {
        $job_title = isset($_POST['job_title']) ? trim($_POST['job_title']) : '';
        $target_course = isset($_POST['target_course']) ? $_POST['target_course'] : '';
        $required_hours = isset($_POST['required_hours']) ? (int) $_POST['required_hours'] : 0;
        $slots_available = isset($_POST['slots_available']) ? (int) $_POST['slots_available'] : 0;

        if ($job_title === '' || !in_array($target_course, $valid_courses, true) || $required_hours < 1 || $slots_available < 1) {
            $error_message = 'Enter a job title, select a course, and use positive numbers for hours and slots.';
            $show_add_form = ($action === 'add_slot');
        } else {
            $safe_title = mysqli_real_escape_string($conn, $job_title);
            $safe_course = mysqli_real_escape_string($conn, $target_course);
            if ($action === 'add_slot') {
                $save_sql = "INSERT INTO ojt_slots (employer_id, job_title, target_course, required_hours, slots_available)
                             VALUES ($employer_id, '$safe_title', '$safe_course', $required_hours, $slots_available)";
                $success_text = 'Your new OJT slot was added.';
            } else {
                $slot_id = isset($_POST['slot_id']) ? (int) $_POST['slot_id'] : 0;
                $save_sql = "UPDATE ojt_slots SET job_title = '$safe_title', target_course = '$safe_course', required_hours = $required_hours, slots_available = $slots_available
                             WHERE slot_id = $slot_id AND employer_id = $employer_id";
                $success_text = 'Your OJT slot was updated.';
            }
            if (mysqli_query($conn, $save_sql)) {
                $_SESSION['slot_message'] = $success_text;
                header('Location: employer-dashboard.php');
                exit();
            }
            $error_message = 'The slot could not be saved. Please try again.';
        }
    } elseif ($action === 'delete_slot') {
        $slot_id = isset($_POST['slot_id']) ? (int) $_POST['slot_id'] : 0;
        mysqli_query($conn, "DELETE FROM ojt_slots WHERE slot_id = $slot_id AND employer_id = $employer_id");
        $_SESSION['slot_message'] = mysqli_affected_rows($conn) > 0 ? 'The OJT slot was deleted.' : 'That slot was not found in your account.';
        header('Location: employer-dashboard.php');
        exit();
    }
}

// Fetch only this employer's records for the management table.
$slots_result = null;
$applications_result = null;
if ($employer['verification_status'] === 'Verified') {
    $slots_result = mysqli_query($conn, "SELECT * FROM ojt_slots WHERE employer_id = $employer_id ORDER BY slot_id DESC");
    // Do not expose student contact details from another employer's applications.
    $applications_result = mysqli_query($conn, "SELECT a.application_id, a.student_name, a.student_number, a.course, a.email, a.phone, a.application_status, a.submitted_at, s.job_title
                                                  FROM ojt_applications a
                                                  INNER JOIN ojt_slots s ON a.slot_id = s.slot_id
                                                  WHERE s.employer_id = $employer_id
                                                  ORDER BY a.submitted_at DESC");
}

$page_title = 'Employer Dashboard';
require 'includes/header.php';
?>
<main>
    <section class="section">
        <p class="eyebrow">Employer dashboard</p>
        <h1 class="section-heading"><?php echo htmlspecialchars($employer['company_name']); ?></h1>
        <p class="section-intro">Account status: <span class="status <?php echo $employer['verification_status'] === 'Verified' ? 'verified' : ''; ?>"><?php echo htmlspecialchars($employer['verification_status']); ?></span></p>

        <?php if ($message !== '') { ?><p class="notice success"><?php echo htmlspecialchars($message); ?></p><?php } ?>
        <?php if ($error_message !== '') { ?><p class="notice error" role="alert"><?php echo htmlspecialchars($error_message); ?></p><?php } ?>

        <?php if ($employer['verification_status'] !== 'Verified') { ?>
            <!-- Pending accounts have no slot forms or mutation controls. -->
            <div class="panel notice"><h2>Posting is locked</h2><p>Your employer application is under administrative vetting. The coordinator must verify your business before you can create or manage OJT slots.</p></div>
        <?php } else { ?>
            <div class="button-row dashboard-actions"><form method="post"><input type="hidden" name="action" value="show_add"><button class="button button-gold" type="submit">Add New Slot</button></form><a class="button button-light" href="logout.php">Log out</a></div>

            <?php if ($show_add_form || $edit_slot) { ?>
                <!-- The first Edit POST selects a record; this form submits the actual UPDATE. -->
                <section class="form-card">
                    <h2><?php echo $edit_slot ? 'Edit OJT Slot' : 'Add New OJT Slot'; ?></h2>
                    <form method="post" action="employer-dashboard.php">
                        <input type="hidden" name="action" value="<?php echo $edit_slot ? 'update_slot' : 'add_slot'; ?>">
                        <?php if ($edit_slot) { ?><input type="hidden" name="slot_id" value="<?php echo (int) $edit_slot['slot_id']; ?>"><?php } ?>
                        <div class="field"><label for="job-title">Job title</label><input id="job-title" name="job_title" type="text" maxlength="120" value="<?php echo $edit_slot ? htmlspecialchars($edit_slot['job_title']) : ''; ?>" required></div>
                        <div class="field"><label for="target-course">Target course</label><select id="target-course" name="target_course" required>
                            <?php foreach ($valid_courses as $course) { ?><option value="<?php echo $course; ?>" <?php echo $edit_slot && $edit_slot['target_course'] === $course ? 'selected' : ''; ?>><?php echo $course; ?></option><?php } ?>
                        </select></div>
                        <div class="form-row">
                            <div class="field"><label for="hours">Required hours</label><input id="hours" name="required_hours" type="number" min="1" value="<?php echo $edit_slot ? (int) $edit_slot['required_hours'] : '486'; ?>" required></div>
                            <div class="field"><label for="slots">Available positions</label><input id="slots" name="slots_available" type="number" min="1" value="<?php echo $edit_slot ? (int) $edit_slot['slots_available'] : '1'; ?>" required></div>
                        </div>
                        <div class="button-row"><button class="button button-gold" type="submit"><?php echo $edit_slot ? 'Save Changes' : 'Create Slot'; ?></button><a class="button button-light" href="employer-dashboard.php">Cancel</a></div>
                    </form>
                </section>
            <?php } ?>

            <h2 class="section-heading">Your active slots</h2>
            <?php if (mysqli_num_rows($slots_result) === 0) { ?>
                <p class="empty-state">You have not posted any OJT slots yet.</p>
            <?php } else { ?>
                <div class="table-wrap"><table>
                    <thead><tr><th>Job title</th><th>Course</th><th>Hours</th><th>Openings</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while ($slot = mysqli_fetch_assoc($slots_result)) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($slot['job_title']); ?></td>
                                <td><?php echo htmlspecialchars($slot['target_course']); ?></td>
                                <td><?php echo (int) $slot['required_hours']; ?></td>
                                <td><?php echo (int) $slot['slots_available']; ?></td>
                                <td><div class="button-row">
                                    <form method="post"><input type="hidden" name="action" value="edit_slot"><input type="hidden" name="slot_id" value="<?php echo (int) $slot['slot_id']; ?>"><button class="button button-small" type="submit">Edit</button></form>
                                    <form method="post" onsubmit="return confirm('Delete this OJT slot?');"><input type="hidden" name="action" value="delete_slot"><input type="hidden" name="slot_id" value="<?php echo (int) $slot['slot_id']; ?>"><button class="button button-danger button-small" type="submit">Delete</button></form>
                                </div></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table></div>
            <?php } ?>

            <section class="section" aria-labelledby="applications-title">
                <h2 class="section-heading" id="applications-title">Student Applications</h2>
                <?php if (mysqli_num_rows($applications_result) === 0) { ?>
                    <p class="empty-state">No students have applied to your slots yet.</p>
                <?php } else { ?>
                    <!-- Review each submission and save a new status with a normal POST form. -->
                    <div class="table-wrap"><table>
                        <thead><tr><th>Student</th><th>Course</th><th>Contact</th><th>OJT role</th><th>Submitted</th><th>Status</th><th>Update</th><th>Delete</th></tr></thead>
                        <tbody>
                            <?php while ($application = mysqli_fetch_assoc($applications_result)) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($application['student_name']); ?><br><small><?php echo htmlspecialchars($application['student_number']); ?></small></td>
                                    <td><?php echo htmlspecialchars($application['course']); ?></td>
                                    <td><?php echo htmlspecialchars($application['email']); ?><br><?php echo htmlspecialchars($application['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($application['job_title']); ?></td>
                                    <td><?php echo htmlspecialchars($application['submitted_at']); ?></td>
                                    <td><span class="status"><?php echo htmlspecialchars($application['application_status']); ?></span></td>
                                    <td><form class="application-status-form" method="post">
                                        <input type="hidden" name="action" value="update_application">
                                        <input type="hidden" name="application_id" value="<?php echo (int) $application['application_id']; ?>">
                                        <select name="application_status" aria-label="Application status for <?php echo htmlspecialchars($application['student_name']); ?>">
                                            <?php foreach ($valid_application_statuses as $status) { ?><option value="<?php echo htmlspecialchars($status); ?>" <?php echo $application['application_status'] === $status ? 'selected' : ''; ?>><?php echo htmlspecialchars($status); ?></option><?php } ?>
                                        </select>
                                        <button class="button button-small" type="submit">Save</button>
                                    </form></td>
                                    <td><form method="post" onsubmit="return confirm('Permanently delete this application record?');">
                                        <input type="hidden" name="action" value="delete_application">
                                        <input type="hidden" name="application_id" value="<?php echo (int) $application['application_id']; ?>">
                                        <button class="button button-danger button-small" type="submit">Delete</button>
                                    </form></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table></div>
                <?php } ?>
            </section>
        <?php } ?>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
