<?php
$pageTitle = 'Admin Dashboard - Glitterhaus Cinema';
require __DIR__ . '/../partials/header.php';
?>
<section class="admin-dashboard">
    <p class="eyebrow">Administration</p>
    <h1>Admin dashboard</h1>
    <div class="admin-dashboard__actions">
        <a class="button" href="index.php?page=adminAbout">Manage About sections</a>
        <a class="button" href="index.php?page=adminNews">Manage News</a>
        <a class="button" href="index.php?page=adminMovie">Manage Movies</a>
    </div>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>