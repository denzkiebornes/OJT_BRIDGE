<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['coordinator_logged_in']) || $_SESSION['coordinator_logged_in'] !== true) {
    header('Location: coordinator-auth.php');
    exit();
}

$notice = '';

// Approve only a pending record and only when its numeric ID arrives through POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_id'])) {
    $approve_id = (int) $_POST['approve_id'];
    $approve_sql = "UPDATE employers SET verification_status = 'Verified' WHERE id = $approve_id AND verification_status = 'Pending'";
    if (mysqli_query($conn, $approve_sql) && mysqli_affected_rows($conn) > 0) {
        $notice = 'Employer #' . $approve_id . ' was approved.';
    } else {
        $notice = 'No pending employer matched that request.';
    }
}

// Only businesses that still need coordinator action appear in this table.
$pending_result = mysqli_query($conn, "SELECT id, company_name, mayor_permit_num, bir_tin, contact_email FROM employers WHERE verification_status = 'Pending' ORDER BY id DESC");
$page_title = 'Coordinator Verification';
require 'includes/header.php';
?>
<main>
    <section class="section">
        <p class="eyebrow">Program coordinator</p>
        <h1 class="section-heading">Employer Verification</h1>
        <p class="section-intro">Review pending business registrations before allowing them to post OJT placements.</p>
        <div class="button-row dashboard-actions">
            <a class="button button-light" href="logout.php">Log out</a>
        </div>
        <?php if ($notice !== '') { ?><p class="notice success" role="status"><?php echo htmlspecialchars($notice); ?></p><?php } ?>
        <?php if (mysqli_num_rows($pending_result) === 0) { ?>
            <p class="empty-state">There are no pending employer applications.</p>
        <?php } else { ?>
            <!-- Each approval control submits a POST request for one pending employer. -->
            <div class="table-wrap"><table>
                <thead><tr><th>Business</th><th>Mayor's permit</th><th>BIR TIN</th><th>Contact email</th><th>Action</th></tr></thead>
                <tbody>
                    <?php while ($employer = mysqli_fetch_assoc($pending_result)) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($employer['company_name']); ?></td>
                            <td><?php echo htmlspecialchars($employer['mayor_permit_num']); ?></td>
                            <td><?php echo htmlspecialchars($employer['bir_tin']); ?></td>
                            <td><?php echo htmlspecialchars($employer['contact_email']); ?></td>
                            <td><form method="post" action="admin-dashboard.php" onsubmit="return confirm('Approve this employer?');"><input type="hidden" name="approve_id" value="<?php echo (int) $employer['id']; ?>"><button class="button button-gold button-small" type="submit">Approve Business</button></form></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table></div>
        <?php } ?>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
