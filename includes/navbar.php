<?php
/**
 * Global Navigation Bar Template
 * College Canteen Ordering & Management System
 */

// Safety check
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

require_once __DIR__ . '/auth_helper.php';

// Fetch user wallet balance if logged in
$balance = 0.00;
if (isLoggedIn()) {
    try {
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student') {
            $stmt = $pdo->prepare("SELECT wallet_balance FROM students WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $uData = $stmt->fetch();
            $balance = $uData ? $uData['wallet_balance'] : 0.00;
        } elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'teacher') {
            $stmt = $pdo->prepare("SELECT wallet_balance FROM teachers WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $uData = $stmt->fetch();
            $balance = $uData ? $uData['wallet_balance'] : 0.00;
        } else {
            $balance = 0.00;
        }
    } catch (PDOException $e) {
        $balance = 0.00;
    }
}
?>
<nav class="navbar navbar-expand navbar-glass sticky-top py-2 mb-4">
    <div class="container-fluid px-3 d-flex align-items-center justify-content-between">
        
        <!-- ═══════════ DESKTOP & TABLET HEADER (Screens >= 768px) ═══════════ -->
        <div class="d-none d-md-flex align-items-center justify-content-between w-100">
            <!-- Left Side: Menu Trigger + Logo -->
            <div class="d-flex align-items-center gap-3">
                <button class="menu-trigger-btn" onclick="toggleSidebar(true)" aria-label="Open Menu">
                    <svg class="animated-list-svg" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                        <path d="M9 6l11 0" class="list-line-1" style="transform-origin: 9px 6px;" />
                        <path d="M9 12l11 0" class="list-line-2" style="transform-origin: 9px 12px;" />
                        <path d="M9 18l11 0" class="list-line-3" style="transform-origin: 9px 18px;" />
                        <g class="list-bullets" style="transform-origin: 5px 12px;">
                            <circle cx="5" cy="6" r="1.2" fill="currentColor" stroke="none" />
                            <circle cx="5" cy="12" r="1.2" fill="currentColor" stroke="none" />
                            <circle cx="5" cy="18" r="1.2" fill="currentColor" stroke="none" />
                        </g>
                    </svg>
                </button>
                <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none m-0" href="<?php echo BASE_URL; ?>index.php">
                    <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="YummyGo Logo" class="brand-logo-svg" style="width:32px;height:32px;object-fit:contain;flex-shrink:0;border-radius:50%;">
                    <div class="d-flex flex-column lh-1">
                        <span class="brand-name font-poppins fw-bold" style="font-size: 20px; color: var(--text-primary); line-height: 1.1;">YummyGo</span>
                        <span class="brand-tagline font-poppins d-none d-sm-inline" style="font-size: 11px; font-weight: 500; color: var(--text-secondary); margin-top: 2px;">Your Favorite Snack Stop</span>
                    </div>
                </a>
            </div>

            <!-- Right Side: Wallet, Cart, Dropdown -->
            <div class="d-flex align-items-center gap-3">
                <!-- 1. Cart Icon (Only for logged-in students/teachers) -->
                <?php if (isLoggedIn() && $_SESSION['user_role'] !== 'admin'): ?>
                    <?php
                    $cartCount = 0;
                    if (isset($_SESSION['cart'])) {
                        foreach ($_SESSION['cart'] as $qty) {
                            $cartCount += $qty;
                        }
                    }
                    ?>
                    <a href="<?php echo BASE_URL; ?><?php echo $_SESSION['user_role']; ?>/cart.php" class="position-relative p-2 text-secondary hover-primary me-1" aria-label="View shopping cart">
                        <i class="bi bi-cart3 text-secondary" style="font-size: 1.35rem;"></i>
                        <span id="cart-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?php echo $cartCount > 0 ? '' : 'd-none'; ?>">
                            <?php echo $cartCount; ?>
                        </span>
                    </a>
                <?php endif; ?>

                <!-- 2. Order Now Button (Only for students/teachers, or when logged out) -->
                <?php if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin'): ?>
                    <?php $orderNowUrl = isLoggedIn() ? BASE_URL . $_SESSION['user_role'] . '/browse.php' : BASE_URL . 'login.php'; ?>
                    <a href="<?php echo $orderNowUrl; ?>" class="btn-order-now-header d-none d-md-flex align-items-center justify-content-center">
                        Order Now
                    </a>
                <?php endif; ?>

                <!-- 3. Theme Toggle -->
                <button id="theme-toggle" class="theme-toggle-btn" aria-label="Toggle Theme">
                    <i class="bi bi-moon-stars"></i>
                </button>

                <!-- 4. Wallet Balance (Only for logged-in students/teachers) -->
                <?php if (isLoggedIn() && $_SESSION['user_role'] !== 'admin'): ?>
                    <div class="d-flex align-items-center gap-1 text-success fw-bold px-3 py-1 bg-success-subtle rounded border border-success-subtle d-none d-sm-flex">
                        <i class="bi bi-wallet2"></i>
                        <span>Wallet: ₹<?php echo number_format($balance, 2); ?></span>
                    </div>
                <?php endif; ?>

                <!-- 5. User profile dropdown or Login button -->
                <?php if (isLoggedIn()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-md-inline"><?php echo sanitize($_SESSION['username']); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userMenuDropdown">
                            <?php if ($_SESSION['user_role'] !== 'admin'): ?>
                                <li class="dropdown-item d-flex align-items-center gap-2 d-sm-none text-success fw-semibold">
                                    <i class="bi bi-wallet2"></i> Wallet: ₹<?php echo number_format($balance, 2); ?>
                                </li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══════════ COMPACT MOBILE HEADER (Screens < 768px) ═══════════ -->
        <div class="mobile-header-wrapper">
            <!-- Left: Menu Trigger Icon -->
            <button class="menu-trigger-btn" onclick="toggleSidebar(true)" aria-label="Open Menu">
                <svg class="animated-list-svg" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                    <path d="M9 6l11 0" class="list-line-1" style="transform-origin: 9px 6px;" />
                    <path d="M9 12l11 0" class="list-line-2" style="transform-origin: 9px 12px;" />
                    <path d="M9 18l11 0" class="list-line-3" style="transform-origin: 9px 18px;" />
                    <g class="list-bullets" style="transform-origin: 5px 12px;">
                        <circle cx="5" cy="6" r="1.2" fill="currentColor" stroke="none" />
                        <circle cx="5" cy="12" r="1.2" fill="currentColor" stroke="none" />
                        <circle cx="5" cy="18" r="1.2" fill="currentColor" stroke="none" />
                    </g>
                </svg>
            </button>

            <!-- Center: Logo + Name -->
            <a class="mobile-header-brand" href="<?php echo BASE_URL; ?>index.php">
                <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="YummyGo Logo" style="width:28px;height:28px;object-fit:contain;border-radius:50%;">
                <span class="brand-name font-poppins fw-bold" style="color: var(--text-primary);">YummyGo</span>
            </a>

            <!-- Right: Cart, Theme, Profile -->
            <div class="mobile-header-controls">
                <!-- Cart Icon -->
                <?php if (isLoggedIn() && $_SESSION['user_role'] !== 'admin'): ?>
                    <?php
                    $cartCount = 0;
                    if (isset($_SESSION['cart'])) {
                        foreach ($_SESSION['cart'] as $qty) {
                            $cartCount += $qty;
                        }
                    }
                    ?>
                    <a href="<?php echo BASE_URL; ?><?php echo $_SESSION['user_role']; ?>/cart.php" class="mobile-header-cart text-secondary hover-primary" aria-label="View shopping cart">
                        <i class="bi bi-cart3 text-secondary" style="font-size: 1.25rem;"></i>
                        <span id="m-cart-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?php echo $cartCount > 0 ? '' : 'd-none'; ?>">
                            <?php echo $cartCount; ?>
                        </span>
                    </a>
                <?php endif; ?>

                <!-- Theme Toggle -->
                <button id="theme-toggle-mobile" class="theme-toggle-btn" aria-label="Toggle Theme" onclick="document.getElementById('theme-toggle').click()">
                    <i class="bi bi-moon-stars" style="font-size: 1.15rem;"></i>
                </button>

                <!-- Profile Dropdown or Login -->
                <?php if (isLoggedIn()): ?>
                    <div class="dropdown mobile-header-profile">
                        <button class="btn btn-sm btn-outline-secondary p-1 border-0" type="button" id="userMenuDropdownMobile" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userMenuDropdownMobile">
                            <?php if ($_SESSION['user_role'] !== 'admin'): ?>
                                <li class="dropdown-item d-flex align-items-center gap-2 text-success fw-semibold">
                                    <i class="bi bi-wallet2"></i> Wallet: ₹<?php echo number_format($balance, 2); ?>
                                </li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-sm btn-primary">Login</a>
                <?php endif; ?>
            </div>
        </div>

    </div>
</nav>

<!-- Left Sidebar Drawer -->
<div class="canteen-sidebar" id="canteenSidebar">
    <div class="d-flex align-items-center justify-content-between">
        <a class="d-flex align-items-center gap-2 text-decoration-none m-0" href="<?php echo BASE_URL; ?>index.php">
            <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="YummyGo Logo" class="brand-logo-svg" style="width:28px;height:28px;object-fit:contain;flex-shrink:0;border-radius:50%;">
            <span class="brand-name font-poppins fw-bold" style="font-size: 18px; color: var(--text-primary);">YummyGo</span>
        </a>
        <button class="sidebar-close-btn" onclick="toggleSidebar(false)" aria-label="Close sidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Navigation List -->
    <ul class="sidebar-nav-list">
        <?php if (isLoggedIn()): ?>
            <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>admin/dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>admin/menu.php">
                        <i class="bi bi-egg-fried"></i> Menus
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>admin/inventory.php">
                        <i class="bi bi-box-seam"></i> Inventory
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>admin/users.php">
                        <i class="bi bi-people"></i> Users
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>admin/transactions.php">
                        <i class="bi bi-wallet2"></i> Wallets & Logs
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>admin/queue_settings.php">
                        <i class="bi bi-sliders"></i> Settings
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>admin/reports.php">
                        <i class="bi bi-graph-up-arrow"></i> Reports
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>admin/support.php">
                        <i class="bi bi-chat-left-heart"></i> Feedback & Support
                    </a>
                </li>
            <?php else: ?>
                <?php $role = $_SESSION['user_role']; ?>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?><?php echo $role; ?>/dashboard.php">
                        <i class="bi bi-grid-fill"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?><?php echo $role; ?>/browse.php">
                        <i class="bi bi-search"></i> Browse Menu
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?><?php echo $role; ?>/favorites.php">
                        <i class="bi bi-star-fill text-warning"></i> Favorites
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?><?php echo $role; ?>/history.php">
                        <i class="bi bi-clock-history"></i> My Orders
                    </a>
                </li>
                <li>
                    <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?><?php echo $role; ?>/track.php">
                        <i class="bi bi-geo-alt"></i> Live Track
                    </a>
                </li>
                <li class="d-md-none mt-2 pt-2 border-top border-secondary border-opacity-15">
                    <button class="sidebar-nav-link w-100 border-0 bg-transparent text-start d-flex align-items-center gap-2" style="color: var(--text-primary);" onclick="document.getElementById('theme-toggle').click()">
                        <i class="bi bi-moon-stars"></i> Toggle Theme
                    </button>
                </li>
            <?php endif; ?>
        <?php else: ?>
            <li>
                <a class="sidebar-nav-link" href="<?php echo BASE_URL; ?>login.php">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <!-- Sidebar Profile Details (Bottom) -->
    <?php if (isLoggedIn()): ?>
        <div class="border-top border-secondary border-opacity-15 pt-3 mt-auto d-flex flex-column gap-2">
            <div class="d-flex align-items-center gap-2 px-2">
                <i class="bi bi-person-circle fs-3 text-secondary"></i>
                <div class="overflow-hidden">
                    <h6 class="mb-0 text-truncate fw-semibold" style="font-size: 14px; color: var(--text-primary);"><?php echo sanitize($_SESSION['username']); ?></h6>
                    <small class="text-secondary text-capitalize" style="font-size: 11px;"><?php echo $_SESSION['user_role']; ?></small>
                </div>
            </div>
            <a class="sidebar-nav-link text-danger mt-2" href="<?php echo BASE_URL; ?>auth/logout.php" style="background: rgba(239, 68, 68, 0.05) !important; border-color: rgba(239, 68, 68, 0.1) !important;">
                <i class="bi bi-box-arrow-right text-danger"></i> Sign Out
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Sidebar Backdrop Overlay -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>

<?php if (isLoggedIn() && $_SESSION['user_role'] !== 'admin'): ?>
    <?php $role = $_SESSION['user_role']; ?>
    <div class="mobile-bottom-nav">
        <a href="<?php echo BASE_URL . $role; ?>/dashboard.php" class="mobile-bottom-nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'dashboard.php') !== false ? 'active' : ''; ?>">
            <i class="bi bi-grid-fill"></i>
            <span>Dashboard</span>
        </a>
        <a href="<?php echo BASE_URL . $role; ?>/browse.php" class="mobile-bottom-nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'browse.php') !== false ? 'active' : ''; ?>">
            <i class="bi bi-search"></i>
            <span>Browse</span>
        </a>
        <a href="<?php echo BASE_URL . $role; ?>/cart.php" class="mobile-bottom-nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'cart.php') !== false ? 'active' : ''; ?>">
            <i class="bi bi-cart3"></i>
            <span>Cart</span>
        </a>
        <a href="<?php echo BASE_URL . $role; ?>/favorites.php" class="mobile-bottom-nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'favorites.php') !== false ? 'active' : ''; ?>">
            <i class="bi bi-star-fill"></i>
            <span>Favorites</span>
        </a>
        <a href="<?php echo BASE_URL . $role; ?>/history.php" class="mobile-bottom-nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'history.php') !== false ? 'active' : ''; ?>">
            <i class="bi bi-clock-history"></i>
            <span>Orders</span>
        </a>
    </div>
<?php endif; ?>

<script>
function toggleSidebar(show) {
    const sidebar = document.getElementById('canteenSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar && backdrop) {
        if (show) {
            sidebar.classList.add('show');
            backdrop.classList.add('show');
        } else {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        }
    }
}

// Auto active page links based on current path
document.addEventListener('DOMContentLoaded', () => {
    const currentPath = window.location.pathname;
    const links = document.querySelectorAll('.sidebar-nav-link');
    links.forEach(link => {
        const href = link.getAttribute('href');
        if (href && currentPath.endsWith(href)) {
            link.classList.add('active');
        }
    });
});
</script>

<main class="d-flex flex-column flex-grow-1">