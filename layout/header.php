<?php
// Compute the page background before any HTML is emitted, so the <html>
// element itself carries the correct color and navigation never flashes the
// browser's default white. Every page (admin, resident, auth and the landing
// page) paints the dark navy shell; admin pages included, because their own
// stylesheets also use the dark navy canvas. The only light pages are the ones
// a visitor switched to light mode, which the blocking script below re-applies
// before the first paint.
$earlyBg = '#0b1220';
?>
<!DOCTYPE html>
<html lang="en" style="background-color:<?= $earlyBg ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . " | SkillLink" : "SkillLink Admin"; ?></title>

    <?php
    // Relative path to the app root, wherever the app is deployed (subfolder or domain root).
    require_once __DIR__ . '/../config/paths.php';
    $depth = app_depth();
    $rel = str_repeat('../', $depth);
    ?>
    <style>html,body{background-color:<?= $earlyBg ?>}</style>
    <script>
        // Apply the saved theme before the body renders so light-mode users do
        // not flash the dark default background on navigation. The rule is
        // !important so a later page stylesheet cannot repaint the dark shell
        // during the same load.
        (function () {
            try {
                if (localStorage.getItem('theme') === 'light') {
                    document.documentElement.style.backgroundColor = '#f4f7f6';
                    var earlyLight = document.createElement('style');
                    earlyLight.id = 'early-theme-bg';
                    earlyLight.textContent = 'html,body{background-color:#f4f7f6 !important}';
                    document.head.appendChild(earlyLight);
                }
            } catch (e) { /* ignore */ }
        })();
    </script>
    <script>
        /* The restored shell layout (collapsed rail, content offset) has to
           be final on the first frame. While 'preload' is set, the sidebar
           width and content margin transitions are switched off, so the rail
           never slides into place after a nav click. Browsers that ignore
           cross-document transitions still need this guard. */
        document.documentElement.classList.add('preload');
        (function () {
            function release() {
                document.documentElement.classList.remove('preload');
            }
            function arm() {
                requestAnimationFrame(release);
                /* Background tabs throttle requestAnimationFrame, so a timer
                   makes sure the guard is dropped even when it never runs. */
                setTimeout(release, 100);
            }
            if (document.readyState === 'complete') {
                arm();
            } else {
                window.addEventListener('load', arm);
            }
        })();
    </script>
    <style>
        /* ---- Smooth cross-page navigation --------------------------
           Same-origin page loads cross-fade instead of cutting to a blank
           canvas, so moving through the sidebar never blinks. Browsers
           without cross-document view transitions simply ignore this. */
        @view-transition {
            navigation: auto;
        }

        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation-duration: 0.18s;
        }

        /* ---- Fixed shell stays put ----------------------------------
           The sidebar (and the phone top bar) is fixed chrome, not page
           content. Naming them snapshots the shell on its own, and the
           fade-off rules below show it instantly in place, so only the
           page body behind it cross-fades. Without this the browser fades
           the whole document as one picture: the see-through sidebar then
           blends with two different pages sliding underneath it, which
           made it look like it moved on every click. */
        .sidebar {
            view-transition-name: app-shell-sidebar;
        }

        .mobile-header {
            view-transition-name: app-shell-topbar;
        }

        /* ---- No shell animation while the page loads ----------------
           The saved sidebar rail and the matching content offset are
           already applied before paint; running their transitions here
           replayed the collapse on every navigation, which looked like
           the sidebar jumped when a nav item was clicked. */
        .preload .sidebar,
        .preload .content {
            transition: none !important;
        }

        ::view-transition-old(app-shell-sidebar),
        ::view-transition-old(app-shell-topbar) {
            animation: none;
            opacity: 0;
        }

        ::view-transition-new(app-shell-sidebar),
        ::view-transition-new(app-shell-topbar) {
            animation: none;
            opacity: 1;
        }

        @media (prefers-reduced-motion: reduce) {
            @view-transition {
                navigation: none;
            }
        }
    </style>
    <link rel="icon" type="image/png" href="<?= $rel ?>assets/Favicon.png?v=2">
    <link rel="stylesheet" href="<?= $rel ?>assets/css/style.css">
    <?php
    // The <head> stays open on purpose: the page/layout adds its own
    // stylesheets and then closes it with </head><body>. That keeps exactly
    // one valid document per request (no nested <html>/<head>/<body>).
