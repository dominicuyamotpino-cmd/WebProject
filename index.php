<?php
// Same error safety net as the app pages: a failure here shows a readable
// page instead of a blank one.
require_once __DIR__ . '/config/errors.php';

session_start();
$pageTitle = "Landing Page";
include 'layout/header.php';
?>
    <!-- layout/header.php already opened the document and head, so this page
         no longer emits a second <!DOCTYPE>/<head>/<body> block. -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>

    /* ── Reset & Base ── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }

    :root {
        --blue:    #3b82f6;
        --violet:  #7c3aed;
        --pink:    #ec4899;
        --cyan:    #06b6d4;
        --emerald: #10b981;
        --amber:   #f59e0b;
        --bg:      #060d1f;
        --surface: rgba(255,255,255,0.04);
        --border:  rgba(255,255,255,0.09);
        --text-1:  #f0f4ff;
        --text-2:  #94a3b8;
        --text-3:  #8b9bb4;
        --nav-bg:  rgba(6,13,31,.7);
        --nav-bg-scrolled: rgba(6,13,31,.92);
        --nav-mobile: rgba(6,13,31,.98);
        --float-bg: rgba(255,255,255,.07);
        --svg-box-bg: rgba(255,255,255,.04);
        --svg-box-border: rgba(255,255,255,.07);
        --scrollbar-track: var(--bg);
        --scrollbar-thumb: #1e293b;
        --grad:    linear-gradient(135deg,#3b82f6,#7c3aed);
        --grad2:   linear-gradient(135deg,#7c3aed,#ec4899);
        --r-sm: 8px;
        --r-md: 14px;
        --r-lg: 20px;
        --ease: cubic-bezier(.4,0,.2,1);
    }

    [data-theme="light"] {
        --bg:      #f8fafc;
        --surface: #ffffff;
        --border:  #e2e8f0;
        --text-1:  #0f172a;
        --text-2:  #475569;
        --text-3:  #94a3b8;
        --nav-bg:  rgba(255,255,255,.7);
        --nav-bg-scrolled: rgba(255,255,255,.92);
        --nav-mobile: rgba(255,255,255,.98);
        --float-bg: rgba(255,255,255,.9);
        --svg-box-bg: rgba(241,245,249,.8);
        --svg-box-border: rgba(226,232,240,1);
        --scrollbar-track: #f1f5f9;
        --scrollbar-thumb: #cbd5e1;
    }

    body {
        font-family: 'Inter', sans-serif;
        background: var(--bg);
        color: var(--text-1);
        line-height: 1.6;
        overflow-x: hidden;
    }

    a { text-decoration: none; color: inherit; }

    .container {
        width: min(1100px, 100%);
        margin: 0 auto;
        padding: 0 1.5rem;
    }

    #particles-canvas {
        position: fixed; inset: 0;
        pointer-events: none; z-index: 0; opacity: .4;
    }

    .page { position: relative; z-index: 1; }

    .divider {
        height: 1px;
        background: linear-gradient(90deg,transparent,var(--border),transparent);
        max-width: 1100px; margin: 0 auto;
    }

    section { padding: 6rem 0; }

    .section-label {
        display: inline-block;
        font-size: .72rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: .12em;
        background: var(--grad);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        background-clip: text; margin-bottom: .6rem;
    }

    .section-title {
        font-size: clamp(1.75rem, 3.5vw, 2.4rem);
        font-weight: 800; line-height: 1.2; margin-bottom: .85rem;
    }

    .section-sub { font-size: .98rem; color: var(--text-2); max-width: 520px; }

    .text-center { text-align: center; }
    .text-center .section-sub { margin: 0 auto; }

    .reveal {
        opacity: 0; transform: translateY(28px);
        transition: opacity .6s var(--ease), transform .6s var(--ease);
    }
    .reveal.visible { opacity: 1; transform: translateY(0); }


    /* ════ NAVBAR ════ */
    .navbar {
        position: fixed; top: 0; left: 0; right: 0; z-index: 999;
        padding: 1rem 0;
        background: var(--nav-bg);
        backdrop-filter: blur(18px);
        border-bottom: 1px solid var(--border);
        transition: background .3s;
    }

    .nav-inner {
        display: flex; align-items: center; justify-content: space-between;
    }

    .nav-logo {
        font-size: 1.35rem; font-weight: 800;
        background: var(--grad);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        background-clip: text; letter-spacing: -.5px;
    }

    .nav-links { display: flex; align-items: center; gap: .35rem; }

    /* Holds the theme toggle (always visible) and the phone menu button. */
    .nav-actions { display: flex; align-items: center; gap: .5rem; }

    .nav-links a {
        padding: .5rem 1.1rem; border-radius: var(--r-sm);
        font-size: .88rem; font-weight: 600; transition: all .2s;
    }
    .lnk { color: var(--text-2); }
    .lnk:hover { color: var(--text-1); }
    .lnk-login { border: 1.5px solid var(--border); color: var(--text-2); }
    .lnk-login:hover { border-color: var(--blue); color: var(--blue); }
    .lnk-reg { background: var(--grad); color: #fff; }
    .lnk-reg:hover { opacity: .88; transform: translateY(-1px); }

    .nav-toggle {
        display: none; flex-direction: column; gap: 5px;
        cursor: pointer; background: none; border: none; padding: .4rem;
    }
    .nav-toggle span {
        display: block; width: 22px; height: 2px;
        background: var(--text-1); border-radius: 4px; transition: all .3s;
    }
    .nav-toggle.open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
    .nav-toggle.open span:nth-child(2) { opacity: 0; }
    .nav-toggle.open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

    /* ════ THEME TOGGLE (dark / light) ════ */
    .theme-toggle {
        display: inline-flex; align-items: center; justify-content: center;
        width: 38px; height: 38px; padding: 0;
        border-radius: var(--r-sm);
        border: 1.5px solid var(--border); background: var(--float-bg);
        color: var(--text-2); font-family: inherit;
        font-size: 1rem; line-height: 1;
        cursor: pointer;
        transition: color .2s, border-color .2s, transform .2s, background .2s;
    }
    .theme-toggle:hover {
        color: var(--blue); border-color: var(--blue); transform: translateY(-1px);
    }
    .theme-toggle:focus-visible { outline: 2px solid var(--blue); outline-offset: 2px; }
    .theme-toggle i { font-size: .95rem; line-height: 1; }

    @media (max-width: 680px) {
        .nav-toggle { display: flex; }
        .nav-links {
            display: none; position: absolute; top: 100%; left: 0; right: 0;
            flex-direction: column;
            background: var(--nav-mobile); backdrop-filter: blur(18px);
            padding: 1.2rem; border-bottom: 1px solid var(--border); gap: .5rem;
        }
        .nav-links.open { display: flex; }
        .nav-links a { text-align: center; width: 100%; padding: .7rem; }
        .theme-toggle { width: 34px; height: 34px; }
    }


    /* ════ HERO ════ */
    .hero {
        min-height: 100svh; display: flex; align-items: center;
        padding: 8rem 0 4rem; position: relative; overflow: hidden;
    }
    .hero::before, .hero::after {
        content: ''; position: absolute; border-radius: 50%;
        pointer-events: none; filter: blur(90px);
    }
    .hero::before {
        width: 500px; height: 500px;
        background: rgba(59,130,246,.14); top: -120px; left: -100px;
        animation: orb 7s ease-in-out infinite alternate;
    }
    .hero::after {
        width: 420px; height: 420px;
        background: rgba(124,58,237,.12); bottom: -80px; right: -80px;
        animation: orb 9s ease-in-out infinite alternate-reverse;
    }
    @keyframes orb {
        from { transform: scale(1) translate(0,0); }
        to   { transform: scale(1.12) translate(15px,-15px); }
    }

    .hero-grid {
        display: grid; grid-template-columns: 1fr 1fr;
        gap: 3.5rem; align-items: center; position: relative; z-index: 1;
    }

    .hero-badge {
        display: inline-flex; align-items: center; gap: .45rem;
        padding: .35rem .9rem; border-radius: 100px;
        border: 1px solid rgba(59,130,246,.35);
        background: rgba(59,130,246,.08); color: var(--blue);
        font-size: .78rem; font-weight: 600; margin-bottom: 1.4rem;
        animation: fadeUp .6s both;
    }
    .hero-badge i { font-size: .6rem; animation: blink 2s infinite; }
    @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.25} }

    .hero h1 {
        font-size: clamp(2.2rem,4.5vw,3.4rem); font-weight: 800;
        line-height: 1.12; margin-bottom: 1.3rem;
        animation: fadeUp .6s .12s both;
    }
    .hl {
        background: var(--grad);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .hero-sub {
        font-size: 1rem; color: var(--text-2); max-width: 440px;
        margin-bottom: 2rem; animation: fadeUp .6s .22s both;
    }

    .hero-cta {
        display: flex; flex-wrap: wrap; gap: .9rem;
        animation: fadeUp .6s .32s both;
    }

    .btn-primary {
        position: relative; display: inline-flex; align-items: center; gap: .55rem;
        padding: .8rem 1.8rem; border-radius: var(--r-sm);
        font-size: .95rem; font-weight: 700; color: #fff; background: var(--grad);
        box-shadow: 0 6px 24px rgba(59,130,246,.35); overflow: hidden; transition: all .3s;
    }
    .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 32px rgba(59,130,246,.5); }
    .btn-primary .ripple {
        position: absolute; border-radius: 50%;
        background: rgba(255,255,255,.3); transform: scale(0);
        animation: ripple .5s linear; pointer-events: none;
    }
    @keyframes ripple { to { transform: scale(4); opacity: 0; } }

    .btn-secondary {
        display: inline-flex; align-items: center; gap: .55rem;
        padding: .8rem 1.8rem; border-radius: var(--r-sm);
        font-size: .95rem; font-weight: 700; color: var(--text-1);
        border: 1.5px solid var(--border); transition: all .3s;
    }
    .btn-secondary:hover { border-color: var(--violet); color: #a78bfa; transform: translateY(-2px); }

    @media (max-width: 860px) {
        .hero-grid { grid-template-columns: 1fr; gap: 2.5rem; }
        .hero { padding-top: 6.5rem; }
    }


    /* ════ ABOUT ════ */
    .about-grid {
        display: grid; grid-template-columns: 1fr 1fr;
        gap: 4rem; align-items: center; margin-top: 3rem;
    }
    .about-visual svg { width: 100%; max-width: 400px; }
    .about-pills { display: flex; flex-direction: column; gap: .85rem; }

    .pill {
        display: flex; align-items: flex-start; gap: 1rem;
        padding: 1.1rem 1.3rem; border-radius: var(--r-md);
        background: var(--surface); border: 1px solid var(--border); transition: all .25s;
    }
    .pill:hover { border-color: rgba(59,130,246,.35); transform: translateX(5px); }

    .pill-icon {
        width: 40px; height: 40px; border-radius: var(--r-sm);
        display: flex; align-items: center; justify-content: center;
        font-size: 1rem; flex-shrink: 0;
    }
    .ic-blue   { background: rgba(59,130,246,.14); color: var(--blue); }
    .ic-violet { background: rgba(124,58,237,.14); color: #a78bfa; }
    .ic-cyan   { background: rgba(6,182,212,.14);  color: var(--cyan); }
    .ic-pink   { background: rgba(236,72,153,.14); color: var(--pink); }

    .pill h4 { font-size: .9rem; font-weight: 700; margin-bottom: .2rem; }
    .pill p  { font-size: .82rem; color: var(--text-2); }

    @media (max-width: 860px) {
        .about-grid { grid-template-columns: 1fr; }
        .about-visual { display: none; }
    }


    /* ════ WHAT IS SKILLLINK ════ */
    .what-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 1.2rem; margin-top: 3rem;
    }

    .what-card {
        padding: 1.75rem 1.5rem; border-radius: var(--r-lg);
        background: var(--surface); border: 1px solid var(--border);
        position: relative; overflow: hidden; transition: all .3s;
    }
    .what-card::after {
        content: ''; position: absolute; top: 0; left: 0; right: 0;
        height: 2px; background: var(--grad);
        transform: scaleX(0); transition: transform .3s;
    }
    .what-card:hover { border-color: rgba(59,130,246,.3); transform: translateY(-6px); box-shadow: 0 18px 48px rgba(0,0,0,.25); }
    .what-card:hover::after { transform: scaleX(1); }

    .what-icon {
        width: 50px; height: 50px; border-radius: var(--r-md);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.3rem; margin-bottom: 1.1rem;
        transition: transform .3s cubic-bezier(.34,1.56,.64,1);
    }
    .what-card:hover .what-icon { transform: scale(1.1) rotate(-4deg); }
    .what-card h3 { font-size: .95rem; font-weight: 700; margin-bottom: .5rem; }
    .what-card p  { font-size: .84rem; color: var(--text-2); line-height: 1.65; }


    /* ════ FEATURES ════ */
    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 1.2rem; margin-top: 3rem;
    }

    .feat-card {
        padding: 1.75rem 1.5rem; border-radius: var(--r-lg);
        background: var(--surface); border: 1px solid var(--border); transition: all .3s;
    }
    .feat-card:hover {
        border-color: var(--fc, var(--blue));
        transform: translateY(-6px) scale(1.01);
        box-shadow: 0 18px 48px rgba(0,0,0,.28);
    }

    .feat-icon {
        width: 50px; height: 50px; border-radius: var(--r-md);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.25rem; margin-bottom: 1.1rem;
        transition: transform .3s cubic-bezier(.34,1.56,.64,1), box-shadow .3s;
    }
    .feat-card:hover .feat-icon {
        transform: scale(1.12) rotate(-5deg);
        box-shadow: 0 6px 22px var(--fc-shadow, rgba(59,130,246,.35));
    }
    .feat-card h3 { font-size: .9rem; font-weight: 700; margin-bottom: .4rem; }
    .feat-card p  { font-size: .82rem; color: var(--text-2); line-height: 1.65; }


    /* ════ WHY SKILLLINK ════ */
    .why-grid {
        display: grid; grid-template-columns: 1fr 1fr;
        gap: 4rem; align-items: start; margin-top: 3rem;
    }

    .why-list { list-style: none; display: flex; flex-direction: column; gap: .9rem; margin-top: 1.5rem; }
    .why-list li {
        display: flex; align-items: flex-start; gap: .8rem;
        font-size: .92rem; color: var(--text-2);
    }
    .why-list li::before {
        content: ''; width: 20px; height: 20px; flex-shrink: 0; margin-top: .15rem;
        border-radius: 50%;
        background: rgba(59,130,246,.1) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 10'%3E%3Cpath d='M1 5l3 3 7-7' stroke='%233b82f6' stroke-width='1.8' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") no-repeat center/11px;
        border: 1px solid rgba(59,130,246,.3);
    }

    @media (max-width: 860px) {
        .why-grid { grid-template-columns: 1fr; gap: 2.5rem; }
    }


    /* ════ DEVELOPERS ════ */
    .devs-grid {
        display: flex; flex-wrap: wrap; justify-content: center;
        gap: 1.2rem; margin-top: 3rem;
    }

    .dev-card {
        width: 240px; padding: 2rem 1.4rem 1.6rem;
        border-radius: var(--r-lg); background: var(--surface);
        border: 1px solid var(--border); text-align: center;
        position: relative; overflow: hidden; transition: all .3s;
    }
    .dev-card::after {
        content: ''; position: absolute; bottom: 0; left: 0; right: 0;
        height: 2px; background: var(--grad); transform: scaleX(0); transition: transform .3s;
    }
    .dev-card:hover { transform: translateY(-8px); border-color: rgba(59,130,246,.3); box-shadow: 0 22px 50px rgba(0,0,0,.28); }
    .dev-card:hover::after { transform: scaleX(1); }

    .dev-avatar {
        width: 70px; height: 70px; border-radius: 50%;
        margin: 0 auto 1rem;
        display: flex; align-items: center; justify-content: center;
        font-size: 1rem; font-weight: 800; color: #fff; position: relative;
    }
    .dev-avatar::before {
        content: ''; position: absolute; inset: -3px; border-radius: 50%;
        background: var(--grad); z-index: -1;
    }

    .dev-name { font-size: .97rem; font-weight: 700; margin-bottom: .2rem; }
    .dev-role {
        font-size: .75rem; font-weight: 600; text-transform: uppercase;
        letter-spacing: .08em; margin-bottom: .7rem;
        background: var(--grad2);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        background-clip: text;
    }



    /* ════ CTA ════ */
    .cta-section { text-align: center; position: relative; overflow: hidden; }
    .cta-section::before {
        content: ''; position: absolute; inset: 0; pointer-events: none;
        background: radial-gradient(ellipse at 50% 110%, rgba(59,130,246,.1), transparent 65%);
    }

    .cta-badge {
        display: inline-flex; align-items: center; gap: .45rem;
        padding: .4rem 1rem; border-radius: 100px;
        background: rgba(124,58,237,.1); border: 1px solid rgba(124,58,237,.3);
        color: #a78bfa; font-size: .78rem; font-weight: 600; margin-bottom: 1.5rem;
    }

    .cta-section h2 {
        font-size: clamp(2rem,4.5vw,3rem); font-weight: 800;
        line-height: 1.15; margin-bottom: 1rem;
    }
    .cta-section p { font-size: 1rem; color: var(--text-2); max-width: 460px; margin: 0 auto 2.2rem; }

    .cta-btns { display: flex; justify-content: center; flex-wrap: wrap; gap: 1rem; }

    .btn-cta {
        position: relative; display: inline-flex; align-items: center; gap: .6rem;
        padding: .9rem 2.2rem; border-radius: var(--r-sm);
        font-size: 1rem; font-weight: 700; color: #fff; background: var(--grad);
        overflow: hidden; transition: all .3s;
        animation: glow 3s ease-in-out infinite;
    }
    @keyframes glow {
        0%,100% { box-shadow: 0 0 24px rgba(59,130,246,.35); }
        50%      { box-shadow: 0 0 48px rgba(59,130,246,.6), 0 0 80px rgba(124,58,237,.2); }
    }
    .btn-cta:hover { transform: translateY(-2px) scale(1.02); animation-play-state: paused; }

    .btn-cta-out {
        display: inline-flex; align-items: center; gap: .6rem;
        padding: .9rem 2.2rem; border-radius: var(--r-sm);
        font-size: 1rem; font-weight: 700; color: var(--text-1);
        border: 1.5px solid var(--border); transition: all .3s;
    }
    .btn-cta-out:hover { border-color: #a78bfa; color: #a78bfa; transform: translateY(-2px); }


    /* ════ FOOTER ════ */
    footer {
        border-top: 1px solid var(--border);
        padding: 2.5rem 0; text-align: center;
    }
    .footer-logo {
        font-size: 1.3rem; font-weight: 800;
        background: var(--grad);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        background-clip: text; margin-bottom: .5rem;
    }
    .footer-tagline { font-size: .82rem; color: var(--text-3); margin-bottom: 1.3rem; }
    .footer-links { display: flex; justify-content: center; flex-wrap: wrap; gap: 1.2rem; margin-bottom: 1.5rem; }
    .footer-links a { font-size: .82rem; color: var(--text-2); transition: color .2s; }
    .footer-links a:hover { color: var(--blue); }
    .footer-copy { font-size: .78rem; color: var(--text-3); }

    /* ── Utility keyframes ── */
    @keyframes fadeUp   { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
    @keyframes fadeLeft { from { opacity:0; transform:translateX(24px); } to { opacity:1; transform:translateX(0); } }

    ::-webkit-scrollbar { width: 5px; }
    ::-webkit-scrollbar-track { background: var(--scrollbar-track); }
    ::-webkit-scrollbar-thumb { background: var(--scrollbar-thumb); border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: var(--blue); }

    </style>
    <script>
        const savedTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
</head>

<body id="top">
<a href="#main-content" class="skip-link">Skip to main content</a>

<canvas id="particles-canvas" aria-hidden="true"></canvas>

<main class="page" id="main-content">

<!-- ══════════ NAVBAR ══════════ -->
<nav class="navbar" id="navbar" aria-label="Main navigation">
    <div class="container nav-inner">
        <a href="" class="nav-logo">SkillLink</a>
        <div class="nav-links" id="nav-links">
            <a href="#about"    class="lnk">About</a>
            <a href="#features" class="lnk">Features</a>
            <a href="#why"      class="lnk">Why Us</a>
            <a href="#devs"     class="lnk">Team</a>
            <a href="auth/login.php"    class="lnk-login">Login</a>
            <a href="auth/register.php" class="lnk-reg">Create Account →</a>
        </div>
        <div class="nav-actions">
            <button type="button" id="theme-toggle" class="theme-toggle"
                    aria-label="Switch to light mode" aria-pressed="false"
                    title="Switch to light mode">
                <i class="fa-solid fa-sun" aria-hidden="true"></i>
            </button>
            <button class="nav-toggle" id="nav-toggle" aria-label="Toggle menu">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</nav>


<!-- ══════════ HERO ══════════ -->
<section class="hero" id="hero">
    <div class="container hero-grid">

        <!-- Left: text -->
        <div>
            <div class="hero-badge">
                <i class="fa-solid fa-circle"></i>
                Community Skills Platform
            </div>

            <h1>
                Empowering<br>
                Barangay's<br>
                <span class="hl">Through SkillLink</span>
            </h1>

            <p class="hero-sub">
                SkillLink connects residents, and barangay giving everyone structured access to skills training, livelihood programs, and community services in one place.
            </p>

            <div class="hero-cta">
                <a href="auth/register.php" class="btn-primary">
                    <i class="fa-solid fa-rocket"></i> Create Account
                </a>
                <a href="auth/login.php" class="btn-secondary">
                    <i class="fa-solid fa-right-to-bracket"></i> Login
                </a>
            </div>
            

    </div>
</section>

<div class="divider"></div>


<!-- ══════════ ABOUT ══════════ -->
<section id="about">
    <div class="container">
        <div class="about-grid">

            <!-- Visual -->
            <div class="about-visual reveal">
                <svg viewBox="0 0 380 360" xmlns="http://www.w3.org/2000/svg" fill="none">
                    <defs>
                        <linearGradient id="ag" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#3b82f6" stop-opacity=".9"/>
                            <stop offset="100%" stop-color="#7c3aed" stop-opacity=".9"/>
                        </linearGradient>
                    </defs>
                    <rect x="20" y="20" width="340" height="320" rx="24"
                        fill="rgba(59,130,246,.03)" stroke="rgba(59,130,246,.12)" stroke-width="1.2"/>
                    <circle cx="72" cy="84"  r="20" fill="url(#ag)" opacity=".85"/>
                    <circle cx="72" cy="180" r="20" fill="url(#ag)" opacity=".85"/>
                    <circle cx="72" cy="276" r="20" fill="url(#ag)" opacity=".85"/>
                    <text x="72" y="90"  text-anchor="middle" font-size="14">🏘️</text>
                    <text x="72" y="186" text-anchor="middle" font-size="14">🎯</text>
                    <text x="72" y="282" text-anchor="middle" font-size="14">📈</text>
                    <line x1="72" y1="104" x2="72" y2="160" stroke="url(#ag)" stroke-width="1.8" stroke-dasharray="4 4"/>
                    <line x1="72" y1="200" x2="72" y2="256" stroke="url(#ag)" stroke-width="1.8" stroke-dasharray="4 4"/>
                    <rect x="106" y="64"  width="210" height="40" rx="9" fill="var(--svg-box-bg)" stroke="var(--svg-box-border)"/>
                    <text x="118" y="81"  fill="var(--text-1)" font-size="11" font-weight="700">Community Connect</text>
                    <text x="118" y="96"  fill="var(--text-2)" font-size="9.5">Link residents with barangay programs</text>
                    <rect x="106" y="160" width="210" height="40" rx="9" fill="var(--svg-box-bg)" stroke="var(--svg-box-border)"/>
                    <text x="118" y="177" fill="var(--text-1)" font-size="11" font-weight="700">Skills Management</text>
                    <text x="118" y="192" fill="var(--text-2)" font-size="9.5">Track, validate &amp; grow resident skills</text>
                    <rect x="106" y="256" width="210" height="40" rx="9" fill="var(--svg-box-bg)" stroke="var(--svg-box-border)"/>
                    <text x="118" y="273" fill="var(--text-1)" font-size="11" font-weight="700">Data-Driven Insights</text>
                    <text x="118" y="288" fill="var(--text-2)" font-size="9.5">Analytics for smarter decisions</text>
                </svg>
            </div>

            <!-- Text -->
            <div class="reveal">
                <span class="section-label">About SkillLink</span>
                <h2 class="section-title">Digital Transformation of Barangay Services</h2>
                <p class="section-sub" style="margin-bottom:1.75rem;">
                    SkillLink brings local government services into the digital age — making it easier for residents to access training, register skills, and connect with livelihood opportunities.
                </p>
                <div class="about-pills">
                    <div class="pill">
                        <div class="pill-icon ic-blue"><i class="fa-solid fa-people-group"></i></div>
                        <div>
                            <h4>Community Empowerment</h4>
                            <p>Residents view can view the programs assigned to them.</p>
                        </div>
                    </div>
                    <div class="pill">
                        <div class="pill-icon ic-violet"><i class="fa-solid fa-laptop-code"></i></div>
                        <div>
                            <h4>Digital Barangay Services</h4>
                            <p>Replace paper records with a smart, centralized system.</p>
                        </div>
                    </div>
                    <div class="pill">
                        <div class="pill-icon ic-cyan"><i class="fa-solid fa-handshake"></i></div>
                        <div>
                            <h4>Organization Linkage</h4>
                            <p>NGOs and LGUs connect with qualified residents seamlessly.</p>
                        </div>
                    </div>
                    <div class="pill">
                        <div class="pill-icon ic-pink"><i class="fa-solid fa-seedling"></i></div>
                        <div>
                            <h4>Livelihood Growth</h4>
                            <p>Structured training pathways lead to real income opportunities.</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<div class="divider"></div>


<!-- ══════════ WHAT IS SKILLLINK ══════════ -->
<section id="what">
    <div class="container">
        <div class="text-center reveal">
            <span class="section-label">What is SkillLink?</span>
            <h2 class="section-title">Everything Your Community Needs</h2>
            <p class="section-sub">One platform. Four pillars. Endless potential for community growth.</p>
        </div>

        <div class="what-grid">
            <div class="what-card reveal">
                <div class="what-icon" style="background:rgba(59,130,246,.12);color:var(--blue)">
                    <i class="fa-solid fa-id-card-clip"></i>
                </div>
                <h3>Skill Registration</h3>
                <p>Residents register through a simple digital form. Skills are categorized, validated, and stored in both admin and resident accounts.</p>
            </div>
            <div class="what-card reveal" style="transition-delay:.08s">
                <div class="what-icon" style="background:rgba(124,58,237,.12);color:#a78bfa">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <h3>Training Programs</h3>
                <p>Barangay-coordinated training programs are managed and monitored within SkillLink. Residents browse available programs and their details.</p>
            </div>
            <div class="what-card reveal" style="transition-delay:.16s">
                <div class="what-icon" style="background:rgba(236,72,153,.12);color:var(--pink)">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <h3>Smart Notifications</h3>
                <p>Real-time alerts keep residents informed about new training slots and program updates. Admins broadcast messages to specific residents.</p>
            </div>
            <div class="what-card reveal" style="transition-delay:.24s">
                <div class="what-icon" style="background:rgba(6,182,212,.12);color:var(--cyan)">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h3>Admin Management</h3>
                <p>A powerful dashboard gives administrators full control — from managing profiles and evaluating skills to generating reports and monitoring programs.</p>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>


<!-- ══════════ FEATURES ══════════ -->
<section id="features">
    <div class="container">
        <div class="text-center reveal">
            <span class="section-label">Platform Features</span>
            <h2 class="section-title">Built for Real Communities</h2>
            <p class="section-sub">Every feature designed with barangay residents and administrators in mind.</p>
        </div>

        <div class="features-grid">
            <div class="feat-card reveal" style="--fc:#3b82f6;--fc-shadow:rgba(59,130,246,.35)">
                <div class="feat-icon" style="background:rgba(59,130,246,.12);color:#3b82f6">
                    <i class="fa-solid fa-crosshairs"></i>
                </div>
                <h3>Skill Tracking</h3>
                <p>Maintain a living profile of each resident's skills with updates as they complete programs.</p>
            </div>
            <div class="feat-card reveal" style="--fc:#a78bfa;--fc-shadow:rgba(167,139,250,.35);transition-delay:.07s">
                <div class="feat-icon" style="background:rgba(124,58,237,.12);color:#a78bfa">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <h3>Training Management</h3>
                <p>Assign programs to specific residents. Status updates to enrolled, missed, or completed.</p>
            </div>
            <div class="feat-card reveal" style="--fc:#06b6d4;--fc-shadow:rgba(6,182,212,.35);transition-delay:.14s">
                <div class="feat-icon" style="background:rgba(6,182,212,.12);color:#06b6d4">
                    <i class="fa-solid fa-chart-bar"></i>
                </div>
                <h3>Reports & Analytics</h3>
                <p>Simple summaries of residents' job status, training programs, enrollment, completion, and personal info.</p>
            </div>
            <div class="feat-card reveal" style="--fc:#10b981;--fc-shadow:rgba(16,185,129,.35);transition-delay:.21s">
                <div class="feat-icon" style="background:rgba(16,185,129,.12);color:#10b981">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <h3>Secure Access Control</h3>
                <p>Role-based authentication keeps data safe — residents and admins each get the right level of access.</p>
            </div>
            <div class="feat-card reveal" style="--fc:#f59e0b;--fc-shadow:rgba(245,158,11,.35);transition-delay:.28s">
                <div class="feat-icon" style="background:rgba(245,158,11,.12);color:#f59e0b">
                    <i class="fa-solid fa-mobile-screen-button"></i>
                </div>
                <h3>Mobile Friendly</h3>
                <p>Fully responsive for smartphones — a flexible system accessible to everyone, anywhere.</p>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>


<!-- ══════════ WHY SKILLLINK ══════════ -->
<section id="why">
    <div class="container">
        <div class="why-grid">

            <!-- Left -->
            <div class="reveal">
                <span class="section-label">Why Choose SkillLink?</span>
                <h2 class="section-title">A Platform That Grows With You</h2>
                <p class="section-sub">
                    Built to digitally transform how Filipino communities access education, skills, and livelihood opportunities.
                </p>
                <ul class="why-list">
                    <li>Organized records eliminate paperwork and prevent data loss</li>
                    <li>Real-time updates keep every resident and admin informed</li>
                    <li>Data summaries help leaders make smarter decisions</li>
                    <li>Free for residents — sponsored by the barangay</li>
                    <li>Designed specifically for Philippine barangay workflows</li>
                </ul>
            </div>

        

       
    </div>
</section>

<div class="divider"></div>


<!-- ══════════ DEVELOPERS ══════════ -->
<section id="devs">
    <div class="container">
        <div class="text-center reveal">
            <span class="section-label">The Team</span>
            <h2 class="section-title">Meet the Developers</h2>
        </div>

        <div class="devs-grid">

            <!-- DEV 1 -->
            <div class="dev-card reveal">
                <div class="dev-avatar">Sam</div>
                <div class="dev-name">Sam Lorenx Silang</div>
                <div class="dev-role">Leader</div>

                <div class="dev-social">
                    <span style="font-size:12px; color:#94a3b8; display:block; margin-bottom:6px;">
                        <i class="fa-brands fa-facebook"></i> Social
                    </span>

                    <a href="https://web.facebook.com/sam.lorenx"
                       target="_blank"
                       rel="noopener noreferrer"
                       style="display:inline-flex; align-items:center; gap:6px;
                              padding:6px 10px; border-radius:8px;
                              background:#1877f2; color:#fff;
                              text-decoration:none; font-size:13px;">
                        <i class="fa-brands fa-facebook-f"></i> Facebook
                    </a>
                </div>
            </div>

            <!-- DEV 2 -->
            <div class="dev-card reveal">
                <div class="dev-avatar">Dom</div>
                <div class="dev-name">Dominic P. Uyamot</div>
                <div class="dev-role">2nd Leader</div>

                <div class="dev-social">
                    <span style="font-size:12px; color:#94a3b8; display:block; margin-bottom:6px;">
                        <i class="fa-brands fa-facebook"></i> Social
                    </span>

                    <a href="https://web.facebook.com/zharlene.camba"
                       target="_blank"
                       rel="noopener noreferrer"
                       style="display:inline-flex; align-items:center; gap:6px;
                              padding:6px 10px; border-radius:8px;
                              background:#1877f2; color:#fff;
                              text-decoration:none; font-size:13px;">
                        <i class="fa-brands fa-facebook-f"></i> Facebook
                    </a>
                </div>
            </div>

            <!-- DEV 3 -->
            <div class="dev-card reveal">
                <div class="dev-avatar">Jwr</div>
                <div class="dev-name">Jeward T. Mahinay</div>
                <div class="dev-role">Nothing special</div>

                <div class="dev-social">
                    <span style="font-size:12px; color:#94a3b8; display:block; margin-bottom:6px;">
                        <i class="fa-brands fa-facebook"></i> Social
                    </span>

                    <a href="https://web.facebook.com/jeward.mahinay.9"
                       target="_blank"
                       rel="noopener noreferrer"
                       style="display:inline-flex; align-items:center; gap:6px;
                              padding:6px 10px; border-radius:8px;
                              background:#1877f2; color:#fff;
                              text-decoration:none; font-size:13px;">
                        <i class="fa-brands fa-facebook-f"></i> Facebook
                    </a>
                </div>
            </div>

        </div>
    </div>
</section>

<div class="divider"></div>


<!-- ══════════ CTA ══════════ -->
<section class="cta-section reveal" id="cta">
    <div class="container">
        <div class="cta-badge">
            <i class="fa-solid fa-star"></i> Join residents already empowered by SkillLink
        </div>
        <h2>
            Start Your Journey Today<br>
            <span class="hl">with SkillLink</span>
        </h2>
        <p>Whether you're a resident looking to grow your skills or an admin ready to modernize your barangay — SkillLink has everything you need.</p>
        <div class="cta-btns">
            <a href="auth/register.php" class="btn-cta">
                <i class="fa-solid fa-user-plus"></i> Create Account
            </a>
            <a href="auth/login.php" class="btn-cta-out">
                <i class="fa-solid fa-right-to-bracket"></i> Login 
            </a>
        </div>
    </div>
</section>


<!-- ══════════ FOOTER ══════════ -->
<footer>
    <div class="container">
        <div class="footer-logo">SkillLink</div>
        <p class="footer-tagline">Community Skills Management & Livelihood Platform</p>
        <div class="footer-links">
            <a href="#about">About</a>
            <a href="#features">Features</a>
            <a href="#why"      class="lnk">Why Us</a>
            <a href="#devs">Team</a>
            <a href="auth/login.php">Login</a>
            <a href="auth/register.php">Register</a>
        </div>
        <p class="footer-copy">&copy; <?php echo date('Y'); ?> SkillLink. All rights reserved. Built for Filipino Communities.</p>
    </div>
</footer>

</main><!-- /.page -->


<script>
"use strict";

/* Particles */
(function(){
    const c=document.getElementById('particles-canvas'),ctx=c.getContext('2d');
    let W,H,pts=[];
    function resize(){W=c.width=innerWidth;H=c.height=innerHeight;}
    function mk(){return{x:Math.random()*W,y:Math.random()*H,r:Math.random()*1.2+.3,vx:(Math.random()-.5)*.3,vy:(Math.random()-.5)*.3,a:Math.random()*.4+.1};}
    function init(){resize();pts=Array.from({length:80},mk);}
    function draw(){
        ctx.clearRect(0,0,W,H);
        pts.forEach(p=>{
            ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
            ctx.fillStyle=`rgba(148,163,184,${p.a})`;ctx.fill();
            p.x+=p.vx;p.y+=p.vy;
            if(p.x<0)p.x=W;if(p.x>W)p.x=0;
            if(p.y<0)p.y=H;if(p.y>H)p.y=0;
        });
        requestAnimationFrame(draw);
    }
    addEventListener('resize',resize);
    init();draw();
})();

/* Navbar scroll */
(function(){
    const nav=document.getElementById('navbar');
    addEventListener('scroll',()=>{
        nav.style.background=scrollY>50?'var(--nav-bg-scrolled)':'var(--nav-bg)';
    },{passive:true});
})();

/* Theme Toggle — dark / light */
(function(){
    const btn = document.getElementById('theme-toggle');
    if(!btn) return;
    const icon = btn.querySelector('i');

    // layout/header.php pins a light canvas with !important before the first
    // paint so navigation never flashes white. On the landing page the theme
    // can be switched in place, so that pin has to go or the page would stay
    // light after switching back to dark.
    function releaseEarlyBg() {
        const early = document.getElementById('early-theme-bg');
        if (early) early.remove();
        document.documentElement.style.backgroundColor = '';
    }

    function updateToggle() {
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        // The icon shows where the click takes you.
        icon.className = isLight ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
        btn.setAttribute('aria-label', isLight ? 'Switch to dark mode' : 'Switch to light mode');
        btn.setAttribute('aria-pressed', isLight ? 'true' : 'false');
        btn.title = isLight ? 'Switch to dark mode' : 'Switch to light mode';
    }

    releaseEarlyBg();
    updateToggle();

    btn.addEventListener('click', () => {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        releaseEarlyBg();
        updateToggle();
    });
})();

/* Mobile nav */
(function(){
    const t=document.getElementById('nav-toggle'),l=document.getElementById('nav-links');
    t.addEventListener('click',()=>{t.classList.toggle('open');l.classList.toggle('open');});
    l.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{
        t.classList.remove('open');l.classList.remove('open');
    }));
})();

/* Scroll reveal */
(function(){
    const io=new IntersectionObserver(es=>es.forEach(e=>{
        if(e.isIntersecting){e.target.classList.add('visible');io.unobserve(e.target);}
    }),{threshold:.1});
    document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
})();

/* Ripple */
(function(){
    document.querySelectorAll('.btn-primary,.btn-cta').forEach(btn=>{
        btn.addEventListener('click',function(e){
            const r=this.getBoundingClientRect(),s=Math.max(r.width,r.height);
            const sp=document.createElement('span');
            sp.className='ripple';
            sp.style.cssText=`width:${s}px;height:${s}px;left:${e.clientX-r.left-s/2}px;top:${e.clientY-r.top-s/2}px;position:absolute;`;
            this.appendChild(sp);setTimeout(()=>sp.remove(),550);
        });
    });
})();

</script>

</body>
</html>