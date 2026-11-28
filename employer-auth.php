<?php
session_start();
require_once 'includes/db.php';

$form_error = '';

// Process employer registration or login before sending page HTML to the browser.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $safe_email = mysqli_real_escape_string($conn, $email);

    if ($action === 'signup') {
        $company_name = isset($_POST['company_name']) ? trim($_POST['company_name']) : '';
        $permit = isset($_POST['mayor_permit_num']) ? trim($_POST['mayor_permit_num']) : '';
        $tin = isset($_POST['bir_tin']) ? trim($_POST['bir_tin']) : '';

        if ($company_name === '' || $permit === '' || $tin === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $form_error = 'Complete every field, enter a valid email, and use a password with at least 8 characters.';
        } else {
            $existing = mysqli_query($conn, "SELECT id FROM employers WHERE contact_email = '$safe_email'");
            if (mysqli_num_rows($existing) > 0) {
                $form_error = 'That email is already registered. Please use the login form.';
            } else {
                // Store a one-way password hash and mark new registrations Pending.
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $safe_company = mysqli_real_escape_string($conn, $company_name);
                $safe_permit = mysqli_real_escape_string($conn, $permit);
                $safe_tin = mysqli_real_escape_string($conn, $tin);
                $safe_hash = mysqli_real_escape_string($conn, $hashed_password);
                $insert_sql = "INSERT INTO employers (company_name, mayor_permit_num, bir_tin, contact_email, password, verification_status)
                               VALUES ('$safe_company', '$safe_permit', '$safe_tin', '$safe_email', '$safe_hash', 'Pending')";

                if (mysqli_query($conn, $insert_sql)) {
                    session_regenerate_id(true);
                    $_SESSION['employer_id'] = mysqli_insert_id($conn);
                    header('Location: employer-dashboard.php');
                    exit();
                }
                $form_error = 'Registration could not be saved. Check the entered details and try again.';
            }
        }
    } elseif ($action === 'login') {
        $login_result = mysqli_query($conn, "SELECT id, password FROM employers WHERE contact_email = '$safe_email' LIMIT 1");
        $employer = mysqli_fetch_assoc($login_result);
        if ($employer && password_verify($password, $employer['password'])) {
            session_regenerate_id(true);
            $_SESSION['employer_id'] = (int) $employer['id'];
            header('Location: employer-dashboard.php');
            exit();
        }
        $form_error = 'Email or password was not recognized.';
    }
}

$page_title = 'Employer Portal';
require 'includes/header.php';
?>
<main>
    <section class="section">
        <!-- Explain the anti-scam policy without claiming this prototype is legal advice. -->
        <div class="legal-banner"><strong>Anti-scam reminder:</strong> Do not pay anyone to obtain an OJT placement or employer approval. Report suspicious online activity to the proper authorities; cybercrime matters may be covered by the Cybercrime Prevention Act of 2012 (R.A. 10175).</div>
        <p class="eyebrow">Employer portal</p>
        <h1 class="section-heading">Partner with the community</h1>
        <p class="section-intro">Create an employer account or sign in to manage OJT openings. New accounts need coordinator verification before posting.</p>
        <?php if ($form_error !== '') { ?><p class="notice error" role="alert"><?php echo htmlspecialchars($form_error); ?></p><?php } ?>

        <div class="portal-grid">
            <section class="form-card">
                <h2>Employer sign up</h2>
                <form method="post" action="employer-auth.php">
                    <input type="hidden" name="action" value="signup">
                    <div class="field"><label for="company-name">Company name</label><input id="company-name" name="company_name" type="text" maxlength="150" required></div>
                    <div class="field"><label for="permit">Mayor's permit number</label><input id="permit" name="mayor_permit_num" type="text" maxlength="100" required></div>
                    <div class="field"><label for="tin">BIR TIN</label><input id="tin" name="bir_tin" type="text" maxlength="100" required></div>
                    <div class="field"><label for="signup-email">Contact email</label><input id="signup-email" name="email" type="email" maxlength="150" required></div>
                    <div class="field"><label for="signup-password">Password (at least 8 characters)</label><input id="signup-password" name="password" type="password" minlength="8" required></div>
                    <button class="button button-gold" type="submit">Create account</button>
                </form>
            </section>

            <section class="form-card">
                <h2>Employer login</h2>
                <form method="post" action="employer-auth.php">
                    <input type="hidden" name="action" value="login">
                    <div class="field"><label for="login-email">Contact email</label><input id="login-email" name="email" type="email" required></div>
                    <div class="field"><label for="login-password">Password</label><input id="login-password" name="password" type="password" required></div>
                    <button class="button" type="submit">Sign in</button>
                </form>
                <p class="section-intro">Demo accounts from the sample database use password <strong>password123</strong>.</p>
            </section>
        </div>
    </section>
</main>
<?php require 'includes/footer.php'; ?>
