<?php

function renderLayoutStart()
{
    // Expose the page title to the accessible <h1> rendered below.
    global $pageTitle;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    include __DIR__ . '/../config/db.php';
    $currentPage = basename($_SERVER['PHP_SELF']);
    $currentUri  = $_SERVER['REQUEST_URI'] ?? '';

    // Which sidebar entry belongs to the page being viewed
    $navActive = [
        'dashboard'     => $currentPage === 'dashboard.php',
        'residents'     => $currentPage === 'residents.php' || strpos($currentUri, 'resident') !== false,
        'skills'        => strpos($currentUri, '/admin/skills/') !== false,
        'training'      => strpos($currentUri, '/admin/training/') !== false,
        'evaluation'    => strpos($currentUri, '/admin/evaluation/') !== false,
        'officials'     => strpos($currentUri, '/admin/barangay_official/') !== false,
        'notifications' => strpos($currentUri, '/admin/notification/') !== false,
        'password'      => $currentPage === 'change_password.php',
    ];

    // Class attribute for a nav link ('active' marks the current page)
    $navClass = function (string $key) use ($navActive): string {
        return $navActive[$key] ? 'active' : '';
    };
?>
        <!-- Paint the page background before any stylesheet loads so navigation
         never flashes the browser's default white. Admin pages share the dark
         navy canvas their page stylesheets use, not the light gray shell. -->
    <style>html,body{background-color:#0b1220}</style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
            :root {
                --primary-violet: #8b5cf6;
                --sidebar-width: 260px;
                --sidebar-min-width: 80px;
                --transition-speed: 0.4s;

                /* Fixed Colors */
                --nav-bg: rgba(17, 24, 39, 0.95);
                --page-bg: #0b1220;
                --text-main: #1f2937;
                --nav-text: #9ca3af;
            }

            /* Base styles */
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                background-color: var(--page-bg);
                font-family: "Segoe UI", system-ui, sans-serif;
                color: var(--text-main);
                overflow-x: hidden;
                /* No transition on body: it caused a visible flash/fade on every
                   page navigation. Theme toggle is instant instead. */
            }

            body.light-mode {
                --nav-bg: rgba(255, 255, 255, 0.95);
                --page-bg: #f4f7f6;
                --text-main: #333333;
                --nav-text: #555555;
            }

            body.light-mode .sidebar {
                border: 1px solid rgba(0, 0, 0, 0.1);
                box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.1);
            }

            body.light-mode .sidebar-header {
                color: #333333;
            }

            body.light-mode .sidebar a {
                color: var(--nav-text);
            }

            body.light-mode .sidebar a:not(.logout-btn):hover {
                color: #4c1d95;
                background: linear-gradient(90deg, rgba(76, 29, 149, 0.16), rgba(76, 29, 149, 0.03));
                box-shadow: inset 3px 0 0 0 #6d28d9;
                padding-left: 20px;
                transform: translateX(4px);
            }

            /* Current-page highlight: see the .active rules further down */

            body.light-mode .toggle-btn {
                background: #6d28d9;
                border-color: #6d28d9;
                color: #ffffff;
            }

            body.light-mode .toggle-btn:hover {
                background: #4c1d95;
                border-color: #4c1d95;
                color: #ffffff;
            }

            body.light-mode .mobile-header {
                background: var(--nav-bg);
                color: #333333;
                border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            }

            body.light-mode .mobile-toggle {
                background: rgba(0, 0, 0, 0.08);
                color: #333333;
            }

            /* Glass Sidebar */
            .sidebar {
                position: fixed;
                top: 10px;
                left: 10px;
                bottom: 10px;
                width: var(--sidebar-width);
                background-color: var(--nav-bg);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                border: 1px solid rgba(255, 255, 255, 0.1);
                border-radius: 20px;
                padding: 25px 15px;
                display: flex;
                flex-direction: column;
                z-index: 1000;
                transition: width var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);
                overflow: hidden;
                box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
            }

            /* Shining Light Animation Overlay */
            .sidebar::before {
                content: "";
                position: absolute;
                top: 0;
                left: -150%;
                width: 50%;
                height: 100%;
                background: linear-gradient(to right,
                        transparent,
                        rgba(255, 255, 255, 0.05),
                        transparent);
                transform: skewX(-25deg);
                transition: 0.8s;
                pointer-events: none;
            }

            .sidebar:hover::before {
                left: 150%;
                transition: 0.8s;
            }

            .sidebar.minimized {
                width: var(--sidebar-min-width);
            }

            .sidebar-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 40px;
                padding: 0 10px;
                color: #ffffff;
            }

            .sidebar-logo {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                object-fit: cover;
                margin-right: 0;
                flex-shrink: 0;
            }

            .sidebar-header h2 {
                font-size: 20px;
                font-weight: 800;
                margin: 0;
                white-space: nowrap;
                transition: opacity 0.3s;
                display: none;
            }

            /* The sidebar brand text stays visually hidden; the logo stands in for it */
            .sidebar-header .brand-name {
                display: none;
            }

            .sidebar.minimized .brand-name,
            .sidebar.minimized .nav-text {
                display: none;
            }

            /* Collapsed rail: keep the expand control visible and centred */
            .sidebar.minimized .sidebar-header {
                justify-content: center;
                padding: 0;
            }

            .sidebar.minimized .toggle-btn {
                margin-left: 0;
            }

            .toggle-btn {
                cursor: pointer;
                width: 36px;
                height: 36px;
                flex: 0 0 36px;
                margin-left: auto;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 1px solid rgba(255, 255, 255, 0.30);
                border-radius: 10px;
                background: var(--primary-violet);
                color: #ffffff;
                font-size: 14px;
                transition: 0.3s;
            }

            .toggle-btn:hover {
                background: #7c3aed;
                border-color: #a78bfa;
                transform: scale(1.1);
            }

            /* Nav List */
            .nav-list {
                list-style: none;
                padding: 0;
                margin: 0;
                flex-grow: 1;
            }

            .sidebar a {
                display: flex;
                align-items: center;
                padding: 14px 15px;
                margin-bottom: 8px;
                color: var(--nav-text);
                text-decoration: none;
                border-radius: 12px;
                transition: all 0.3s ease;
                white-space: nowrap;
            }

            .sidebar a i {
                min-width: 25px;
                font-size: 18px;
                margin-right: 15px;
                color: var(--primary-violet);
                transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            }

            .sidebar a:not(.logout-btn):hover i {
                transform: scale(1.3) rotate(-5deg);
                color: #ffffff;
                text-shadow: 0 0 10px var(--primary-violet);
            }

            body.light-mode .sidebar a:not(.logout-btn):hover i {
                color: #4c1d95;
                text-shadow: 0 0 10px rgba(109, 40, 217, 0.4);
            }

            .sidebar a:not(.logout-btn):hover {
                color: #ffffff;
                background: linear-gradient(90deg, rgba(139, 92, 246, 0.34), rgba(139, 92, 246, 0.06));
                box-shadow: inset 3px 0 0 0 #8b5cf6;
                padding-left: 20px;
                transform: translateX(4px);
            }

            /* ---- Current page highlight ----
               The link for the page you are on keeps its highlight after the
               click, so the sidebar always shows where you are. Declared after
               the hover rule (and repeated for :hover) so it wins there too. */
            .sidebar a.active,
            .sidebar a.active:hover {
                color: #ffffff;
                background: linear-gradient(90deg, rgba(139, 92, 246, 0.45), rgba(139, 92, 246, 0.08));
                box-shadow: inset 4px 0 0 0 var(--primary-violet), inset 0 0 0 1px rgba(139, 92, 246, 0.40);
                font-weight: 700;
                padding-left: 20px;
                transform: none;
            }

            .sidebar a.active i,
            .sidebar a.active:hover i {
                color: #ffffff;
                text-shadow: 0 0 10px var(--primary-violet);
                transform: none;
            }

            /* Light mode: deep violet text on a violet tint, 4px accent bar */
            body.light-mode .sidebar a.active,
            body.light-mode .sidebar a.active:hover {
                color: #4c1d95;
                background: linear-gradient(90deg, rgba(109, 40, 217, 0.22), rgba(109, 40, 217, 0.05));
                box-shadow: inset 4px 0 0 0 #6d28d9, inset 0 0 0 1px rgba(109, 40, 217, 0.35);
                font-weight: 700;
                padding-left: 20px;
                transform: none;
            }

            body.light-mode .sidebar a.active i,
            body.light-mode .sidebar a.active:hover i {
                color: #4c1d95;
                text-shadow: none;
                transform: none;
            }

            /* ---- Sidebar control visibility in light mode ----
               Pages restyle every button with
               body.light-mode button[type="button"]:not(td button) and
               !important, which flattens the collapse/open controls into a
               5% grey wash on the white sidebar. Win on specificity. */
            body.light-mode .sidebar .toggle-btn,
            body.light-mode .mobile-header .mobile-toggle {
                background: #6d28d9 !important;
                border: 1px solid #6d28d9 !important;
                color: #ffffff !important;
            }

            body.light-mode .sidebar .toggle-btn:hover,
            body.light-mode .mobile-header .mobile-toggle:hover {
                background: #4c1d95 !important;
                border-color: #4c1d95 !important;
                color: #ffffff !important;
            }

            body.light-mode .sidebar .toggle-btn i,
            body.light-mode .mobile-header .mobile-toggle i {
                color: inherit !important;
            }

            /* ---- Sidebar mouse hover ring (parity with keyboard focus) ----
               Hovering a nav item draws the same inset ring the keyboard
               focus state uses, so pointer and keyboard read as one state. */
            .sidebar a:hover,
            .sidebar .toggle-btn:hover,
            .mobile-toggle:hover {
                outline: 3px solid #c4b5fd;
                outline-offset: -3px;
            }

            body.light-mode .sidebar a:hover,
            body.light-mode .sidebar .toggle-btn:hover,
            body.light-mode .mobile-toggle:hover {
                outline: 3px solid #4c1d95;
                outline-offset: -3px;
            }

            /* ---- Calm pointer feedback ----
               Browsers paint a tap/click highlight over every link and
               button, and the old focus rules also fired on a plain mouse
               click, flashing over the item just pressed. The tap highlight
               is off and the ring below is keyboard-only (:focus-visible). */
            a,
            button,
            [role="button"],
            input,
            select,
            textarea,
            summary,
            label {
                -webkit-tap-highlight-color: transparent;
            }

            /* ---- Sidebar keyboard focus (WCAG 2.4.7 Focus Visible) ----
               .sidebar has overflow:hidden, which clips any outward
               outline/box-shadow, so the ring is drawn INSIDE the item. */
            .sidebar a:focus-visible,
            .sidebar .toggle-btn:focus-visible,
            .mobile-toggle:focus-visible {
                outline: 3px solid #c4b5fd !important;
                outline-offset: -3px !important;
                box-shadow: inset 0 0 0 6px rgba(139, 92, 246, 0.45) !important;
                background-color: rgba(139, 92, 246, 0.28) !important;
                color: #ffffff !important;
                border-radius: 12px;
            }

            .sidebar a:focus-visible i,
            .sidebar .toggle-btn:focus-visible i {
                color: #ffffff !important;
            }

            /* Light mode: deep violet ring on the white sidebar (8.5:1) */
            body.light-mode .sidebar a:focus-visible,
            body.light-mode .sidebar .toggle-btn:focus-visible,
            body.light-mode .mobile-toggle:focus-visible {
                outline: 3px solid #4c1d95 !important;
                outline-offset: -3px !important;
                box-shadow: inset 0 0 0 6px rgba(76, 29, 149, 0.22) !important;
                background-color: rgba(76, 29, 149, 0.12) !important;
                color: #1f2937 !important;
            }

            body.light-mode .sidebar a:focus-visible i,
            body.light-mode .sidebar .toggle-btn:focus-visible i {
                color: #4c1d95 !important;
            }
            .badge {
                background: #ef4444;
                color: white;
                font-size: 10px;
                padding: 2px 7px;
                border-radius: 20px;
                font-weight: 700;
                margin-left: auto;
            }

            /* Solid violet badge: it stays noticeable without an endless
               pulse ring blinking next to the nav label. */
            .badge-new {
                background: linear-gradient(135deg, #8b5cf6, #6d28d9);
                box-shadow: 0 4px 12px rgba(139, 92, 246, 0.4);
                border: 1px solid rgba(255, 255, 255, 0.2);
            }

            /* Badge viewed state - faded appearance */
            .badge-viewed {
                opacity: 0.4;
                animation: none;
                background: rgba(139, 92, 246, 0.3) !important;
                box-shadow: none !important;
            }

            /* Keep badges visible when sidebar is minimized */
            .sidebar.minimized .badge,
            .sidebar.minimized .badge-new,
            .sidebar.minimized .badge-viewed {
                position: absolute;
                right: 8px;
                top: 50%;
                transform: translateY(-50%);
                margin-left: 0;
            }

            /* Enhanced focus for light mode on all interactive elements */
            body.light-mode .mobile-toggle:focus,
            body.light-mode .mobile-toggle:focus-visible {
                outline: 2px solid #6d28d9;
                box-shadow: 0 0 0 4px rgba(109, 40, 217, 0.15);
            }

            /* Content Area */
            .content {
                margin-left: calc(var(--sidebar-width) + 20px);
                padding: 40px;
                transition: margin-left var(--transition-speed);
                min-height: 100vh;
            }

            .sidebar.minimized~.content {
                margin-left: calc(var(--sidebar-min-width) + 20px);
            }

            .logout-btn {
                margin-top: auto;
                color: #f87171 !important;
            }

            .logout-btn i {
                color: #f87171 !important;
            }

            .logout-btn:hover {
                background: rgba(248, 113, 113, 0.1) !important;
            }

            .alert {
                margin-bottom: 20px;
                padding: 14px 18px;
                border-radius: 12px;
                font-size: 0.95rem;
                line-height: 1.6;
                animation: fadeInDown 0.35s ease-out both;
            }

            .alert-success {
                background: #dcfce7;
                color: #166534;
                border: 1px solid #bbf7d0;
            }

            .alert-error {
                background: #fee2e2;
                color: #b91c1c;
                border: 1px solid #fecaca;
            }

            @keyframes fadeInDown {
                0% {
                    opacity: 0;
                    transform: translateY(-10px);
                }

                100% {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            /* ---- Mobile header is phone-only --------------------------
               The bar is part of every page's markup, but its styling
               lives in the <=768px block below, so on a desktop it used
               to paint as an unstyled "SkillLink" line on top of the
               sidebar until window.onload hid it: that text popped behind
               the sidebar on every navigation. Hide it from first paint. */
            .mobile-header {
                display: none;
            }

            /* Responsiveness */

            @media (max-width: 1024px) {
                .content {
                    padding: 30px 20px;
                }
            }

            @media (max-width: 900px) {
                :root {
                    --sidebar-width: 245px;
                }

                .sidebar {
                    top: 8px;
                    left: 8px;
                    bottom: 8px;
                    border-radius: 16px;
                }

                .content {
                    margin-left: calc(var(--sidebar-width) + 15px);
                    padding: 25px 18px;
                }

                .sidebar.minimized~.content {
                    margin-left: calc(var(--sidebar-min-width) + 15px);
                }
            }

            /* Mobile */
            @media (max-width: 768px) {
                .sidebar {
                    top: 0;
                    left: 0;
                    bottom: 0;
                    border-radius: 0 20px 20px 0;
                    width: min(280px, 86vw);
                    transform: translateX(-100%);
                    transition: transform var(--transition-speed) ease;
                    box-shadow: 15px 0 35px rgba(0, 0, 0, 0.3);
                    /* Short screens: let the menu scroll instead of clipping */
                    overflow-y: auto;
                    overscroll-behavior: contain;
                }

                .sidebar.open {
                    transform: translateX(0);
                }

                /* A desktop "minimized" rail must never keep the drawer shut on
                   phones: the open state wins and every label comes back. */
                .sidebar.minimized {
                    width: min(280px, 86vw);
                    transform: translateX(-100%);
                }

                .sidebar.minimized.open {
                    width: min(280px, 86vw);
                    transform: translateX(0);
                }

                .sidebar.minimized .nav-text,
                .sidebar.minimized .brand-name {
                    display: inline;
                }

                .sidebar.minimized .sidebar-header {
                    justify-content: flex-start;
                    padding: 0 10px;
                }

                .sidebar.minimized .badge,
                .sidebar.minimized .badge-new,
                .sidebar.minimized .badge-viewed {
                    position: static;
                    right: auto;
                    top: auto;
                    transform: none;
                    margin-left: auto;
                }

                .content {
                    margin-left: 0 !important;
                    padding: 20px 15px;
                    margin-top: 70px;
                }

                /* Mobile Header */
                .mobile-header {
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    height: 70px;
                    background: var(--nav-bg);
                    backdrop-filter: blur(12px);
                    z-index: 999;
                    display: flex;
                    align-items: center;
                    justify-content: flex-start;
                    gap: 12px;
                    padding: 0 20px;
                    color: white;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
                }

                .mobile-header h2 {
                    font-size: 20px;
                    font-weight: 800;
                    margin: 0;
                }

                .mobile-toggle {
                    width: 45px;
                    height: 45px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 24px;
                    color: white;
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 12px;
                    cursor: pointer;
                    order: -1;
                    /* sits on the left, where the drawer slides in from */
                }

                .mobile-header .brand-name {
                    font-size: 20px;
                    font-weight: 800;
                    white-space: nowrap;
                }

                .toggle-btn {
                    display: none;
                    /* Hide desktop toggle on mobile */
                }
            }

            @media (max-width: 480px) {
                .content {
                    padding: 16px 12px;
                }

                .mobile-header {
                    height: 65px;
                    padding: 0 15px;
                }

                .mobile-header h2,
                .mobile-header .brand-name {
                    font-size: 18px;
                }
            }
            /* ---- Back to top ------------------------------------------
               Long tables and lists get a shortcut back to the top: the
               button fades in once the page is scrolled past the header. */
            .back-to-top {
                position: fixed;
                right: 24px;
                bottom: 24px;
                z-index: 900;
                display: flex;
                align-items: center;
                justify-content: center;
                width: 48px;
                height: 48px;
                border-radius: 50%;
                background: var(--primary-violet);
                color: #ffffff;
                font-size: 18px;
                line-height: 1;
                text-decoration: none;
                box-shadow: 0 10px 24px rgba(0, 0, 0, 0.35);
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transform: translateY(10px);
                transition: opacity 0.25s ease, transform 0.25s ease,
                            visibility 0.25s, background-color 0.2s ease;
            }

            .back-to-top i {
                color: inherit;
            }

            .back-to-top.is-visible {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
                transform: translateY(0);
            }

            .back-to-top:hover {
                background: #7c3aed;
                transform: translateY(-3px);
            }

            .back-to-top:focus-visible {
                outline: 3px solid #c4b5fd;
                outline-offset: 3px;
            }

            body.light-mode .back-to-top {
                background: #6d28d9;
                color: #ffffff;
                box-shadow: 0 10px 24px rgba(76, 29, 149, 0.35);
            }

            body.light-mode .back-to-top:hover {
                background: #4c1d95;
            }

            body.light-mode .back-to-top:focus-visible {
                outline: 3px solid #4c1d95;
            }

            @media (max-width: 480px) {
                .back-to-top {
                    right: 16px;
                    bottom: 16px;
                    width: 44px;
                    height: 44px;
                    font-size: 16px;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .back-to-top {
                    transition: none;
                }
            }
        </style>
    </head>

    <body>
        <a href="#main-content" class="skip-link">Skip to main content</a>

        <script>
            // Apply theme early to prevent flash
            if (localStorage.getItem('theme') === 'light') {
                document.body.classList.add('light-mode');
            }
        </script>

        <!-- Mobile Header -->
        <div class="mobile-header">
            <span class="brand-name">SkillLink</span>
            <button type="button" class="mobile-toggle" onclick="toggleMobileSidebar()"
                    aria-label="Open navigation menu" aria-controls="sidebar" aria-expanded="false">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </button>
        </div>

        <?php
        // Relative path to the app root, wherever the app is deployed (subfolder or domain root).
        require_once __DIR__ . '/../config/paths.php';
        $depth = app_depth();
        $rel = str_repeat('../', $depth);
        ?>
        <!-- Sidebar -->
        <nav class="sidebar" id="sidebar" aria-label="Main navigation">
            <div class="sidebar-header">
                <span class="brand-name">SkillLink</span>
                <button type="button" class="toggle-btn" onclick="toggleSidebar()"
                        aria-label="Collapse sidebar" aria-controls="sidebar" aria-expanded="true">
                    <i id="chevron-icon" class="fas fa-chevron-left" aria-hidden="true"></i>
                </button>
            </div>

            <div class="nav-list">
                <a href="<?= $rel ?>admin/dashboard.php" class="<?= $navClass('dashboard') ?>">
                    <i class="fas fa-chart-pie"></i> <span class="nav-text">Dashboard</span>
                </a>

                <?php
                // Fetch New Residents Count
                $newResCount = 0;
                $resQuery = $conn->query("SELECT COUNT(*) as c FROM resident WHERE is_viewed_by_admin = 0");
                if ($resQuery) $newResCount = $resQuery->fetch_assoc()['c'] ?? 0;
                ?>

                <a href="<?= $rel ?>admin/residents.php" class="<?= $navClass('residents') ?>">
                    <i class="fas fa-users"></i>
                    <span class="nav-text">Residents</span>
                    <?php if ($newResCount > 0): ?>
                        <span class="badge badge-new <?= $navActive['residents'] ? 'badge-viewed' : '' ?>"><?= $newResCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= $rel ?>admin/skills/index.php" class="<?= $navClass('skills') ?>">
                    <i class="fas fa-microchip"></i> <span class="nav-text">Skills</span>
                </a>
                <a href="<?= $rel ?>admin/training/index.php" class="<?= $navClass('training') ?>">
                    <i class="fas fa-graduation-cap"></i> <span class="nav-text">Training</span>
                </a>
                <a href="<?= $rel ?>admin/evaluation/index.php" class="<?= $navClass('evaluation') ?>">
                    <i class="fas fa-clipboard-check"></i> <span class="nav-text">Evaluation</span>
                </a>
                <a href="<?= $rel ?>admin/barangay_official/index.php" class="<?= $navClass('officials') ?>">
                    <i class="fas fa-user-shield"></i> <span class="nav-text">Officials</span>
                </a>
                <a href="<?= $rel ?>admin/notification/index.php" class="<?= $navClass('notifications') ?>">
                    <i class="fas fa-bell"></i> <span class="nav-text">Notifications</span>
                </a>
            </div>

            <a href="<?= $rel ?>admin/change_password.php" class="<?= $navClass('password') ?>">
                <i class="fas fa-key"></i> <span class="nav-text">Change Password</span>
            </a>

            <a href="#" id="layoutModeToggle">
                <i class="fas fa-moon"></i> <span class="nav-text">Toggle Theme</span>
            </a>

            <a href="<?= $rel ?>auth/logout.php" class="logout-btn">
                <i class="fas fa-power-off"></i> <span class="nav-text">Logout</span>
            </a>
        </nav>

        <script src="<?= $rel ?>assets/js/a11y.js" defer></script>
        <script>
            /* Restore the collapsed rail BEFORE the content area is laid out,
               so the first paint is already the saved layout. Restoring on
               window.onload made the sidebar animate shut on every page. */
            (function () {
                const nav = document.getElementById('sidebar');
                if (!nav) return;

                /* Keep the menu where it was scrolled on short screens:
                   otherwise every link tap reset the list to the top, which
                   looked like the navigation jumped to a new position. */
                try {
                    const savedScroll = sessionStorage.getItem('admin-sidebar-scroll');
                    if (savedScroll) nav.scrollTop = parseInt(savedScroll, 10) || 0;
                } catch (e) { /* ignore */ }
                window.addEventListener('pagehide', function () {
                    try {
                        sessionStorage.setItem('admin-sidebar-scroll', String(nav.scrollTop));
                    } catch (e) { /* ignore */ }
                });

                const chevron = document.getElementById('chevron-icon');
                if (window.innerWidth <= 768) return;
                if (localStorage.getItem('admin-sidebar') === 'minimized') {
                    nav.classList.add('minimized');
                    if (chevron) {
                        chevron.classList.replace('fa-chevron-left', 'fa-chevron-right');
                    }
                }

            })();
        </script>

        <main class="content" id="main-content" tabindex="-1">
            <div class="main-card">
                <h1 class="sr-only"><?= htmlspecialchars($pageTitle ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></h1>
                <?php renderFlashMessages(); ?>

            <?php
        }

        function renderFlashMessages()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (!empty($_SESSION['success'])) {
                echo '<div class="alert alert-success" role="status" aria-live="polite">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }

            if (!empty($_SESSION['error'])) {
                echo '<div class="alert alert-error" role="alert">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
        }

        function renderLayoutEnd()
        {
            ?>
            </div>
        </main>

        <a href="#main-content" class="back-to-top" id="backToTop"
           aria-label="Back to top" title="Back to top">
            <i class="fas fa-arrow-up" aria-hidden="true"></i>
        </a>
        <script>
            const sidebar = document.getElementById('sidebar');
            const chevronIcon = document.getElementById('chevron-icon');

            // Load saved sidebar state for desktop only
            function loadSidebarState() {
                if (window.innerWidth > 768) {
                    if (localStorage.getItem('admin-sidebar') === 'minimized') {
                        sidebar.classList.add('minimized');
                        chevronIcon.classList.replace('fa-chevron-left', 'fa-chevron-right');
                    }
                }
            }

            function toggleSidebar() {
                if (window.innerWidth <= 768) return;

                const isMinimized = sidebar.classList.toggle('minimized');

                if (isMinimized) {
                    chevronIcon.classList.replace('fa-chevron-left', 'fa-chevron-right');
                    localStorage.setItem('admin-sidebar', 'minimized');
                } else {
                    chevronIcon.classList.replace('fa-chevron-right', 'fa-chevron-left');
                    localStorage.setItem('admin-sidebar', 'full');
                }
            }

            function toggleMobileSidebar() {
                const isOpen = sidebar.classList.toggle('open');
                const mobileToggle = document.querySelector('.mobile-toggle');
                if (mobileToggle) {
                    mobileToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    mobileToggle.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
                }
            }

            // Close mobile sidebar when clicking outside
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 768) {
                    if (!sidebar.contains(e.target) && !e.target.closest('.mobile-toggle')) {
                        sidebar.classList.remove('open');
                        const mobileToggle = document.querySelector('.mobile-toggle');
                        if (mobileToggle) {
                            mobileToggle.setAttribute('aria-expanded', 'false');
                            mobileToggle.setAttribute('aria-label', 'Open navigation menu');
                        }
                    }
                }
            });

            // Handle resize
            function handleResize() {
                const mobileHeader = document.querySelector('.mobile-header');
                const mobileToggle = document.querySelector('.mobile-toggle');
                const isMobile = window.innerWidth <= 768;

                if (mobileHeader) {
                    mobileHeader.style.display = isMobile ? 'flex' : 'none';
                }

                if (isMobile) {
                    // Drop the desktop collapsed rail so the drawer shows its labels
                    sidebar.classList.remove('minimized');
                    if (chevronIcon) {
                        chevronIcon.classList.replace('fa-chevron-right', 'fa-chevron-left');
                    }
                } else {
                    // Back to desktop: close the drawer, restore the saved rail state
                    sidebar.classList.remove('open');
                    if (mobileToggle) {
                        mobileToggle.setAttribute('aria-expanded', 'false');
                        mobileToggle.setAttribute('aria-label', 'Open navigation menu');
                    }
                    loadSidebarState();
                }
            }

            // Initialize
            window.onload = function() {
                handleResize();
            };

            window.addEventListener('resize', handleResize);

            /* BACK TO TOP
               Visible after scrolling one screen's worth of content. */
            const backToTop = document.getElementById('backToTop');
            const mainContent = document.getElementById('main-content');

            function updateBackToTop() {
                if (!backToTop) return;
                backToTop.classList.toggle('is-visible', window.scrollY > 320);
            }

            /* The resident pages render in quirks mode, where
               window.scrollTo({behavior: 'smooth'}) is ignored, so the
               animation is driven here instead. */
            function scrollPageToTop() {
                const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const start = window.scrollY || document.documentElement.scrollTop || document.body.scrollTop || 0;
                if (reduceMotion || start <= 0) {
                    window.scrollTo(0, 0);
                    return;
                }
                const duration = Math.min(600, Math.max(250, start / 3));
                const begin = performance.now();
                function step(now) {
                    const progress = Math.min(1, (now - begin) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    window.scrollTo(0, Math.round(start * (1 - eased)));
                    if (progress < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
            }
            if (backToTop) {
                backToTop.addEventListener('click', function(e) {
                    e.preventDefault();
                    scrollPageToTop();
                    if (mainContent) {
                        mainContent.focus({ preventScroll: true });
                    }
                });
                window.addEventListener('scroll', updateBackToTop, { passive: true });
                updateBackToTop();
            }

            /* THEME TOGGLE LOGIC */
            const layoutModeToggle = document.getElementById('layoutModeToggle');
            if (layoutModeToggle) {
                const icon = layoutModeToggle.querySelector('i');
                if (document.body.classList.contains('light-mode')) {
                    icon.classList.replace('fa-moon', 'fa-sun');
                }
                layoutModeToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.body.classList.toggle('light-mode');
                    const isLight = document.body.classList.contains('light-mode');
                    if (isLight) {
                        localStorage.setItem('theme', 'light');
                        icon.classList.replace('fa-moon', 'fa-sun');
                    } else {
                        localStorage.setItem('theme', 'dark');
                        icon.classList.replace('fa-sun', 'fa-moon');
                    }
                });
            }
        </script>

    </body>

    </html>
<?php
        }
?>
