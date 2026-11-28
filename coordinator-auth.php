<?php
session_start();
require_once 'includes/db.php';

if (isset($_SESSION['coordinator_logged_in']) && $_SESSION['coordinator_logged_in'] === true) {
    header('Location: admin-dashboard.php');
    exit();
}

$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $error_message = 'Enter both the coordinator email and password.';
    } else {
        $safe_email = mysqli_real_escape_string($conn, $email);
        $coordinator_result = mysqli_query($conn, "SELECT id, full_name, password_hash FROM coordinators WHERE email = '$safe_email' LIMIT 1");
        $coordinator = mysqli_fetch_assoc($coordinator_result);

        if ($coordinator && password_verify($password, $coordinator['password_hash'])) {
            $_SESSION['coordinator_logged_in'] = true;
            $_SESSION['coordinator_id'] = (int) $coordinator['id'];
            $_SESSION['coordinator_name'] = $coordinator['full_name'];
            header('Location: admin-dashboard.php');
            exit();
        }

        $error_message = 'Invalid coordinator email or password.';
    }
}

$page_title = 'Coordinator Login';
require 'includes/header.php';
?>
<main>
    <section class="section">
        <p class="eyebrow">Restricted access</p>
        <h1 class="section-heading">Coordinator Login</h1>
        <p class="section-intro">Only approved program coordinators can review employer registrations and approve pending businesses.</p>

        <?php if ($error_message !== '') { ?>
            <p class="notice error" role="alert"><?php echo htmlspecialchars($error_message); ?></p>
        <?php } ?>

        <section class="form-card">
            <h2>Sign in</h2>
            <form method="post" action="coordinator-auth.php">
                <input type="hidden" name="action" value="login">
                <div class="field">
                    <label for="coordinator-email">Email</label>
                    <input id="coordinator-email" name="email" type="email" required>
                </div>
                <div class="field">
                    <label for="coordinator-password">Password</label>
                    <input id="coordinator-password" name="password" type="password" required>
                </div>
                <div class="button-row">
                    <button class="button button-gold" type="submit">Log in</button>
                    <a class="button button-light" href="index.php">Back to home</a>
                </div>
            </form>
        </section>

    </section>
</main>
<?php require 'includes/footer.php'; ?>
