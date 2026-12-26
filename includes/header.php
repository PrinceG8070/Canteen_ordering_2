<?php
/**
 * Global Header View Template
 * College Canteen Ordering & Management System
 */

// Establish db connection and sessions
require_once __DIR__ . '/auth_helper.php';

// Prepare title
$pageTitle = isset($pageTitle) ? $pageTitle . " - College Canteen" : "College Canteen System";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function() {
            let savedTheme = 'light';
            try {
                savedTheme = localStorage.getItem('theme') || 'light';
            } catch (e) {
                // Safely handle disabled localStorage/private browsing modes
            }
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitize($pageTitle); ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet" crossorigin="anonymous">
    <!-- Google Fonts: Poppins & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Core Custom Styles -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=1.8">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dark-mode.css?v=1.8">
    <!-- Chart.js (Loaded dynamically from CDN when requested) -->
    <?php if (isset($loadCharts) && $loadCharts): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js" crossorigin="anonymous"></script>
    <?php endif; ?>
</head>
<body>
