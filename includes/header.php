<?php
// Set a safe default page title when a page does not provide one.
$page_title = isset($page_title) ? $page_title : 'OJT & Career Bridge';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | OJT &amp; Career Bridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<!-- Shared site header and navigation keep page layouts consistent. -->
<header class="site-header">
    <a class="brand" href="index.php">OJT &amp; Career Bridge</a>
    <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="site-nav">
        <span></span><span></span><span></span>
    </button>
    <nav class="site-nav" id="site-nav" aria-label="Main navigation">
        <a href="index.php">Home</a>
        <a href="student-directory.php">OJT Slots</a>
        <a href="alumni.php">Alumni Mentors</a>
        <a href="employer-auth.php">Employer Portal</a>
        <a href="tracker.html">Requirements Tracker</a>
    </nav>
</header>
<!-- Clearly identify preloaded mock content and discourage unapproved use of real personal data. -->
<aside class="demo-notice" role="note">
    </aside>
<script>
// Expand and collapse the navigation links on small screens.
document.querySelector('.nav-toggle').addEventListener('click', function () {
    var navigation = document.getElementById('site-nav');
    var isOpen = navigation.classList.toggle('is-open');
    this.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
});
</script>