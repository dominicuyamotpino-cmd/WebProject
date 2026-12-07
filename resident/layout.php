<?php

/**
 * Resident Layout System - SkillLink
 * Handles the sidebar, navigation, and notification badge logic for residents.
 */

function renderResidentLayoutStart()
{
    // Expose the page title to the accessible <h1> rendered below.
    global $pageTitle;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Database connection
    include __DIR__ . '/../config/db.php';

    // Dynamic Path Calculation
    require_once __DIR__ . '/../config/paths.php';
    $depth = app_depth();
    $rel = str_repeat('../', $depth);
    $currentPage = basename($_SERVER['PHP_SELF']);

    // Session Security Check
    if (!isset($_SESSION['user_id'])) {
        header("Location: {$rel}auth/login.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];

    /* ============================================================
       DATA FETCHING: RESIDENT PROFILE & NOTIFICATION COUNTS
    ============================================================ */

    // Get Resident ID and Last Viewed Program Timestamp
    $stmt = $conn->prepare("SELECT resident_id, last_viewed_programs FROM resident WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $resData = $stmt->get_result()->fetch_assoc();
    $resident_id = $resData['resident_id'] ?? null;
    $lastViewedPrograms = $resData['last_viewed_programs'] ?? '1970-01-01 00:00:00';

    // 1. General Notification Count (Inbox)
    $notifCount = 0;
    if ($resident_id) {
        $stmt = $conn->prepare("SELECT COUNT(*) as c FROM notification WHERE resident_id = ? AND is_read = 0");
        $stmt->bind_param("i", $resident_id);
        $stmt->execute();
        $notifCount = $stmt->get_result()->fetch_assoc()['c'] ?? 0;
    }

    // 2. New Available Programs Count
    $newProgramsCount = 0;
    $stmt = $conn->prepare("SELECT COUNT(*) as c FROM training_program WHERE created_at > ?");
    $stmt->bind_param("s", $lastViewedPrograms);
    $stmt->execute();
    $newProgramsCount = $stmt->get_result()->fetch_assoc()['c'] ?? 0;

    // 3. New Skills Count
    $newSkillsCount = 0;
    if ($resident_id) {
        $stmt = $conn->prepare("SELECT COUNT(*) as c FROM resident_skill WHERE resident_id = ? AND is_viewed = 0");
        $stmt->bind_param("i", $resident_id);
        $stmt->execute();
        $newSkillsCount = $stmt->get_result()->fetch_assoc()['c'] ?? 0;
    }

    // 4. New Assigned Training Count
    $newAssignedCount = 0;
    if ($resident_id) {
        $stmt = $conn->prepare("SELECT COUNT(*) as c FROM training_assignment WHERE resident_id = ? AND is_viewed = 0");
        $stmt->bind_param("i", $resident_id);
        $stmt->execute();
        $newAssignedCount = $stmt->get_result()->fetch_assoc()['c'] ?? 0;
    }
?>
    <!-- Paint the page background before the stylesheet loads so navigation
         never flashes the browser's default white. -->
    <style>html,body{background-color:#0b1220}</style>
    <style>
        :root {
            --primary-violet: #8b5cf6;
            --primary-dark: #6d28d9;
            --danger-red: #ef4444;
            --sidebar-width: 260px;
            --sidebar-min-width: 80px;
            --transition-speed: 0.4s;

            /* Fixed Colors */
            --nav-bg: rgba(17, 24, 39, 0.95);
            --page-bg: #f3f4f6;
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
            margin: 0;
            padding: 0;
            font-family: "Segoe UI", system-ui, sans-serif;
            min-height: 100vh;
            color: var(--body-color, #e2e8f0);
            background-color: var(--body-bg, #0b1220);
            background-image: var(--body-bg-img,
                    radial-gradient(at 0% 0%, rgba(59, 130, 246, 0.25) 0px, transparent 50%),
                    radial-gradient(at 100% 0%, rgba(56, 189, 248, 0.18) 0px, transparent 50%),
                    radial-gradient(at 50% 100%, rgba(30, 64, 175, 0.20) 0px, transparent 55%),
                    radial-gradient(at 100% 100%, rgba(15, 23, 42, 0.6) 0px, transparent 50%));
            background-attachment: fixed;
            overflow-x: hidden;
            /* No transition on body: it caused a visible flash/fade on every
               page navigation. Theme toggle is instant instead. */
        }

        body.light-mode {
            --body-bg: #f4f7f6;
            --body-color: #333333;
            --body-bg-img: none;
            --nav-bg: rgba(255, 255, 255, 0.95);
            --page-bg: #ffffff;
            --text-main: #333333;
            --nav-text: #555555;
            --sidebar-border: rgba(0, 0, 0, 0.1);
            --sidebar-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.1);
            --sidebar-hover-bg: rgba(0, 0, 0, 0.05);
            --sidebar-text-hover: #1f2937;
            --header-text: #333333;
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
            border: 1px solid var(--sidebar-border, rgba(255, 255, 255, 0.1));
            border-radius: 20px;
            padding: 25px 15px;
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: width var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            box-shadow: var(--sidebar-shadow, 0 8px 32px 0 rgba(0, 0, 0, 0.3));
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
            z-index: 0;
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
            color: var(--header-text, #ffffff);
        }

        .sidebar-header h2 {
            font-size: 20px;
            font-weight: 800;
            margin: 0;
            white-space: nowrap;
            transition: opacity 0.3s;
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

        .sidebar>* {
            position: relative;
            z-index: 1;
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
            position: relative;
            z-index: 10;
        }

        /* Keep the chevron white on the violet control in every theme */
        .toggle-btn i {
            color: inherit;
        }

        .toggle-btn:hover {
            background: #7c3aed;
            border-color: #a78bfa;
            color: #ffffff;
            transform: scale(1.1);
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
            position: relative;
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

        .sidebar a:hover i {
            transform: scale(1.3) rotate(-5deg);
            color: var(--header-text, #ffffff);
            text-shadow: 0 0 10px var(--primary-violet);
        }

        .sidebar a:hover {
            color: var(--sidebar-text-hover, #ffffff);
            background-color: var(--sidebar-hover-bg, rgba(255, 255, 255, 0.05));
            padding-left: 20px;
        }

        .sidebar a.active {
            color: var(--sidebar-text-hover, #ffffff);
            background: linear-gradient(90deg, rgba(139, 92, 246, 0.2), transparent);
            border-left: 4px solid var(--primary-violet);
        }

        .sidebar a.active i {
            color: #ffffff;
        }
        /* WCAG 2.1 Keyboard Focus Indicators — keyboard only, so a mouse
           click never paints a ring over the item it just activated */
        .sidebar a:focus-visible {
            outline: 2px solid var(--primary-violet);
            outline-offset: 2px;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.25);
        }

        .toggle-btn:focus-visible {
            outline: 2px solid var(--primary-violet);
            outline-offset: 2px;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.25);
        }

        /* Light mode focus indicators */
        body.light-mode .sidebar a:focus-visible {
            outline: 2px solid #6d28d9;
            box-shadow: 0 0 0 4px rgba(109, 40, 217, 0.15);
        }

        body.light-mode .toggle-btn:focus-visible {
            outline: 2px solid #6d28d9;
            box-shadow: 0 0 0 4px rgba(109, 40, 217, 0.15);
        }
        /* Light mode: solid violet control so the white chevron never
           disappears into the white sidebar */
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

        body.light-mode .toggle-btn i {
            color: #ffffff;
        }

        /* Badge Styles */
        .badge {
            background: var(--danger-red);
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

        /* Keep badges whole when the desktop sidebar is minimized: a compact
           dot pinned inside the link, so the narrow rail can never clip it */
        @media (min-width: 769px) {
            .sidebar.minimized .badge,
            .sidebar.minimized .badge-new,
            .sidebar.minimized .badge-viewed {
                position: absolute;
                right: 3px;
                top: 3px;
                transform: none;
                margin-left: 0;
                padding: 0;
                min-width: 16px;
                height: 16px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 9px;
                line-height: 1;
                border-radius: 999px;
                z-index: 2;
            }
        }

        /* ---- Calm pointer feedback ----------------------------------
           Browsers paint a tap/click highlight over every link and button,
           which reads as a blink. It is off here; presses still ease in
           through each element's own transition. */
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

        /* Enhanced focus for light mode on all interactive elements */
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

        /* Pass-through wrapper — no visual style, purely structural */
        .main-card {
            width: 100%;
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

        /* ============================= */
        /* FINAL RESPONSIVE SYSTEM */
        /* ============================= */

        /* TABLET (≤1024px) */
        @media (max-width: 1024px) {

            .content {
                padding: 30px 20px;
            }

            .sidebar {
                border-radius: 18px;
            }
        }

        /* SMALL LAPTOP / LARGE TABLET (≤900px) */
        @media (max-width: 900px) {

            :root {
                --sidebar-width: 240px;
            }

            .sidebar {
                top: 8px;
                left: 8px;
                bottom: 8px;
                border-radius: 16px;
                padding: 22px 12px;
            }

            .content {
                margin-left: calc(var(--sidebar-width) + 14px);
                padding: 24px 18px;
            }

            .sidebar.minimized~.content {
                margin-left: calc(var(--sidebar-min-width) + 14px);
            }

            /* Reduce hover intensity slightly */
            .sidebar a:hover {
                padding-left: 18px;
            }
        }

        /* ---- Mobile header is phone-only ----------------------------
           The bar is in every page's markup, but its styling lives in
           the <=768px block below, so on a desktop it used to paint as
           an unstyled "SkillLink" line on top of the sidebar until
           DOMContentLoaded hid it: that text popped behind the sidebar
           on every navigation. Hide it from first paint. */
        .mobile-header {
            display: none;
        }

        /* ============================= */
        /* MOBILE (≤768px) */
        /* ============================= */
        @media (max-width: 768px) {

            /* SIDEBAR → OFF-CANVAS */
            .sidebar {
                top: 0;
                left: 0;
                bottom: 0;
                width: min(280px, 86vw);
                border-radius: 0 20px 20px 0;

                transform: translateX(-100%);
                transition: transform var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);

                box-shadow: 15px 0 40px rgba(0, 0, 0, 0.35);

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

            /* DISABLE SIDEBAR SHINE ANIMATION ON MOBILE (performance) */
            .sidebar::before {
                display: none;
            }

            /* CONTENT FULL WIDTH */
            .content {
                margin-left: 0 !important;
                padding: 20px 16px;
                margin-top: 70px;
            }

            /* MOBILE HEADER */
            .mobile-header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;

                height: 70px;
                z-index: 999;

                display: flex;
                align-items: center;
                justify-content: flex-start;
                gap: 12px;

                padding: 0 18px;

                background: var(--nav-bg);
                backdrop-filter: blur(14px);
                border-bottom: 1px solid rgba(255, 255, 255, 0.08);

                color: white;
            }

            .mobile-header h2 {
                font-size: 20px;
                font-weight: 800;
            }

            .mobile-toggle {
                width: 44px;
                height: 44px;

                display: flex;
                align-items: center;
                justify-content: center;

                font-size: 22px;
                border-radius: 12px;

                background: rgba(255, 255, 255, 0.1);
                transition: 0.25s ease;

                order: -1;
                /* sits on the left, where the drawer slides in from */
            }

            .mobile-header .brand-name {
                font-size: 20px;
                font-weight: 800;
                white-space: nowrap;
            }

            .mobile-toggle:active {
                transform: scale(0.95);
                background: rgba(255, 255, 255, 0.2);
            }

            /* HIDE DESKTOP TOGGLE */
            .toggle-btn {
                display: none;
            }

            /* NAV ITEMS TOUCH FRIENDLY */
            .sidebar a {
                padding: 16px 14px;
                font-size: 15px;
            }

            /* REDUCE HOVER EFFECTS (keep visual identity) */
            .sidebar a:hover {
                transform: none;
                padding-left: 16px;
                background-color: rgba(255, 255, 255, 0.06);
            }
        }

        /* ============================= */
        /* SMALL MOBILE (≤480px) */
        /* ============================= */
        @media (max-width: 480px) {

            .content {
                padding: 16px 12px;
            }

            .mobile-header {
                height: 64px;
                padding: 0 14px;
            }

            .mobile-header h2,
            .mobile-header .brand-name {
                font-size: 18px;
            }

            .mobile-toggle {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }

            /* Slightly tighter sidebar */
            .sidebar {
                width: 260px;
            }
        }

        /* ============================= */
        /* EXTRA SMALL DEVICES (≤360px) */
        /* ============================= */
        @media (max-width: 360px) {

            .content {
                padding: 14px 10px;
            }

            .mobile-header h2,
            .mobile-header .brand-name {
                font-size: 16px;
            }

            .mobile-toggle {
                width: 38px;
                height: 38px;
                font-size: 18px;
            }

            .sidebar {
                width: 240px;
            }
        }

        /* ============================= */
        /* TOUCH DEVICE OPTIMIZATION */
        /* ============================= */
        @media (hover: none) {

            .sidebar a:hover {
                transform: none;
                text-shadow: none;
            }

            .sidebar a i:hover {
                transform: none;
            }

            .toggle-btn:hover {
                transform: none;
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
    <script>
        // Apply the saved theme before the page paints, so a light-mode
        // page never flashes the dark theme on the way in.
        if (localStorage.getItem('theme') === 'light') {
            document.body.classList.add('light-mode');
        }
    </script>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <!-- Mobile Header -->
    <div class="mobile-header">
        <span class="brand-name">SkillLink</span>
        <button type="button" class="mobile-toggle"
                aria-label="Open navigation menu" aria-controls="sidebar" aria-expanded="false">
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>
    </div>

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
            <a href="<?= $rel ?>resident/dashboard.php" class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i> <span class="nav-text">Dashboard</span>
            </a>



            <a href="<?= $rel ?>resident/view_officials.php" class="<?= $currentPage == 'view_officials.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i> <span class="nav-text">Barangay Officials</span>
            </a>

            <a href="<?= $rel ?>resident/view_training.php" class="<?= $currentPage == 'view_training.php' ? 'active' : '' ?>">
                <i class="fas fa-book-open"></i> <span class="nav-text">Available Programs</span>
                <?php if ($newProgramsCount > 0): ?>
                    <span class="badge badge-new <?= $currentPage == 'view_training.php' ? 'badge-viewed' : '' ?>"><?= $newProgramsCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= $rel ?>resident/view_skills.php" class="<?= $currentPage == 'view_skills.php' ? 'active' : '' ?>">
                <i class="fas fa-brain"></i> <span class="nav-text">My Skills</span>
                <?php if ($newSkillsCount > 0): ?>
                    <span class="badge badge-new <?= $currentPage == 'view_skills.php' ? 'badge-viewed' : '' ?>"><?= $newSkillsCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= $rel ?>resident/my_training.php" class="<?= $currentPage == 'my_training.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> <span class="nav-text">Assigned Training</span>
                <?php if ($newAssignedCount > 0): ?>
                    <span class="badge badge-new <?= $currentPage == 'my_training.php' ? 'badge-viewed' : '' ?>"><?= $newAssignedCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= $rel ?>resident/notifications.php" class="<?= $currentPage == 'notifications.php' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i> <span class="nav-text">Notifications</span>
                <?php if ($notifCount > 0): ?>
                    <span class="badge <?= $currentPage == 'notifications.php' ? 'badge-viewed' : '' ?>"><?= $notifCount ?></span>
                <?php endif; ?>
            </a>
        </div>

        <a href="<?= $rel ?>resident/viewprofile.php" class="<?= $currentPage == 'viewprofile.php' ? 'active' : '' ?>">
            <i class="fas fa-user-circle"></i> <span class="nav-text">My Profile</span>
        </a>

        <a href="<?= $rel ?>resident/resident_change_password.php" class="<?= $currentPage == 'resident_change_password.php' ? 'active' : '' ?>">
            <i class="fas fa-user-lock"></i> <span class="nav-text">Change Password</span>
        </a>

        <a href="#" id="layoutModeToggle">
            <i class="fas fa-moon"></i> <span class="nav-text">Toggle Theme</span>
        </a>

        <a href="<?= $rel ?>auth/logout.php" class="logout-btn">
            <i class="fas fa-power-off"></i> <span class="nav-text">Logout</span>
        </a>
    </nav>

    <script src="<?= $rel ?>assets/js/a11y.js" defer></script>

    <main class="content" id="main-content" tabindex="-1">
        <div class="main-card">
            <h1 class="sr-only"><?= htmlspecialchars($pageTitle ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?></h1>
            <?php renderFlashMessages(); ?>

        <?php
    }

    function renderResidentLayoutEnd()
    {
        ?>
        </div>
    </main>

    <a href="#main-content" class="back-to-top" id="backToTop"
       aria-label="Back to top" title="Back to top">
        <i class="fas fa-arrow-up" aria-hidden="true"></i>
    </a>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const sidebar = document.getElementById('sidebar');
            const chevronIcon = document.getElementById('chevron-icon');
            const toggleBtn = document.querySelector('.toggle-btn');
            const mobileToggle = document.querySelector('.mobile-toggle');

            /* =========================
               LOAD SAVED STATE
            ========================= */
            function loadSidebarState() {
                if (window.innerWidth > 768) {
                    if (localStorage.getItem('resident-sidebar') === 'minimized') {
                        sidebar.classList.add('minimized');
                        chevronIcon.classList.replace('fa-chevron-left', 'fa-chevron-right');
                    }
                }
            }

            /* =========================
               DESKTOP TOGGLE
            ========================= */
            function toggleSidebar() {
                if (window.innerWidth <= 768) return;

                const isMinimized = sidebar.classList.toggle('minimized');

                if (isMinimized) {
                    chevronIcon.classList.replace('fa-chevron-left', 'fa-chevron-right');
                    localStorage.setItem('resident-sidebar', 'minimized');
                } else {
                    chevronIcon.classList.replace('fa-chevron-right', 'fa-chevron-left');
                    localStorage.setItem('resident-sidebar', 'full');
                }
            }

            /* =========================
               MOBILE TOGGLE
            ========================= */
            function toggleMobileSidebar() {
                const isOpen = sidebar.classList.toggle('open');
                if (mobileToggle) {
                    mobileToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    mobileToggle.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
                }
            }

            /* =========================
               CLICK OUTSIDE CLOSE (MOBILE)
            ========================= */
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 768) {
                    if (!sidebar.contains(e.target) && !e.target.closest('.mobile-toggle')) {
                        sidebar.classList.remove('open');
                        if (mobileToggle) {
                            mobileToggle.setAttribute('aria-expanded', 'false');
                            mobileToggle.setAttribute('aria-label', 'Open navigation menu');
                        }
                    }
                }
            });

            /* =========================
               HANDLE RESIZE
            ========================= */
            function handleResize() {
                const mobileHeader = document.querySelector('.mobile-header');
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

            /* =========================
               EVENT BINDINGS
            ========================= */
            if (toggleBtn) {
                toggleBtn.addEventListener('click', toggleSidebar);
            }

            if (mobileToggle) {
                mobileToggle.addEventListener('click', toggleMobileSidebar);
            }

            /* =========================
               THEME TOGGLE
            ========================= */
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

            /* =========================
               INIT
            ========================= */
            loadSidebarState();
            handleResize();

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
        });
    </script>
    </body>

    </html>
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
?>