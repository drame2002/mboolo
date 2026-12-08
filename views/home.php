<?php
// views/home.php — Page d'Accueil & de Bienvenue MBOOLO
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Auth.php';

$isLoggedIn = Auth::check();
$currentUser = Auth::user();
$pageTitle = "Bienvenue sur SCOOLINK — Plateforme Scolaire Intégrée";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    
    <!-- Application instantanée du thème pour éviter tout scintillement -->
    <script>
        (function() {
            var theme = localStorage.getItem('mboolo_theme');
            if (theme) {
                document.documentElement.setAttribute('data-theme', theme);
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">
    <link rel="icon" type="image/png" href="<?= baseUrl('assets/img/logos/scoolink_logo.png') ?>">

    <style>
        /* Styles spécifiques à la page d'accueil */
        .home-navbar {
            background: var(--bg-topbar);
            border-bottom: 1px solid var(--border);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: background 0.25s ease, border-color 0.25s ease;
        }

        .home-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .home-brand-logo {
            width: 44px;
            height: 44px;
            object-fit: contain;
            border-radius: 10px;
            background: #ffffff;
            padding: 2px;
            box-shadow: var(--shadow-sm);
        }

        .home-brand-text h1 {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.5px;
            line-height: 1.1;
        }

        .home-brand-text span {
            font-size: 11px;
            color: var(--primary-light);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.8px;
        }

        .home-nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Hero Banner */
        .hero-section {
            background: linear-gradient(135deg, #0b1120 0%, #1e3a8a 50%, #0f172a 100%);
            color: #ffffff;
            padding: 80px 24px 70px 24px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.15) 0%, transparent 60%);
            pointer-events: none;
        }

        .hero-container {
            max-width: 960px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
        }

        /* Arrière-plan décoratif : fournitures scolaires éparpillées */
        .hero-doodles {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 2;
            overflow: hidden;
        }

        .edu-doodle {
            position: absolute;
            color: rgba(147, 197, 253, 0.19);
            animation: floatEdu 8s ease-in-out infinite;
            user-select: none;
        }

        [data-theme="dark"] .edu-doodle {
            color: rgba(96, 165, 250, 0.16);
        }

        .features-doodles {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .features-doodle {
            position: absolute;
            color: rgba(37, 99, 235, 0.08);
            animation: floatEdu 10s ease-in-out infinite;
            user-select: none;
        }

        [data-theme="dark"] .features-doodle {
            color: rgba(96, 165, 250, 0.08);
        }

        .features-doodle svg {
            display: block;
            width: 100%;
            height: 100%;
        }

        .edu-doodle svg {
            display: block;
            width: 100%;
            height: 100%;
        }

        @keyframes floatEdu {
            0%, 100% { transform: translateY(0px) rotate(var(--rot, 0deg)); }
            50% { transform: translateY(-10px) rotate(calc(var(--rot, 0deg) + 5deg)); }
        }

        @media (max-width: 640px) {
            .edu-doodle {
                opacity: 0.55;
            }
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #f8fafc;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.3px;
            margin-bottom: 24px;
            backdrop-filter: blur(8px);
        }

        .hero-title {
            font-size: 42px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -1px;
            margin-bottom: 18px;
        }

        .hero-title span {
            background: linear-gradient(90deg, #60a5fa 0%, #f59e0b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-subtitle {
            font-size: 18px;
            color: #cbd5e1;
            max-width: 760px;
            margin: 0 auto 40px auto;
            line-height: 1.6;
        }

        /* Boîte centrale de choix : Se connecter ou S'inscrire */
        .choice-card-wrapper {
            background: var(--bg-card);
            border: 2px solid var(--border);
            border-radius: 20px;
            padding: 36px 32px;
            box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.25);
            max-width: 820px;
            margin: 0 auto;
            color: var(--text-main);
            transition: background 0.25s ease, border-color 0.25s ease;
        }

        .choice-header {
            margin-bottom: 28px;
            text-align: center;
        }

        .choice-header h3 {
            font-size: 24px;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.5px;
        }

        .choice-header p {
            font-size: 15px;
            color: var(--text-muted);
            margin-top: 6px;
        }

        .choice-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .choice-box {
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 28px 24px;
            text-align: center;
            background: var(--bg-main);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            text-decoration: none;
            color: inherit;
        }

        .choice-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -5px rgba(0, 0, 0, 0.15);
        }

        .choice-box.login-box {
            border-color: rgba(59, 130, 246, 0.4);
        }

        .choice-box.login-box:hover {
            border-color: var(--primary-light);
            background: rgba(59, 130, 246, 0.04);
        }

        .choice-box.register-box {
            border-color: rgba(245, 158, 11, 0.4);
        }

        .choice-box.register-box:hover {
            border-color: var(--accent);
            background: rgba(245, 158, 11, 0.04);
        }

        .choice-icon-circle {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin: 0 auto 16px auto;
            box-shadow: var(--shadow-sm);
        }

        .login-box .choice-icon-circle {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: #ffffff;
        }

        .register-box .choice-icon-circle {
            background: linear-gradient(135deg, #b45309 0%, #f59e0b 100%);
            color: #ffffff;
        }

        .choice-title {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 8px;
            color: var(--text-main);
        }

        .choice-desc {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.5;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .choice-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.2s;
            width: 100%;
        }

        .btn-choice-login {
            background: var(--primary-light);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.35);
        }

        .btn-choice-login:hover {
            background: var(--primary);
            color: #ffffff;
        }

        .btn-choice-register {
            background: var(--accent);
            color: #0f172a;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);
        }

        .btn-choice-register:hover {
            background: var(--accent-hover);
            color: #ffffff;
        }

        /* Section Présentation des Rôles */
        .features-section {
            padding: 70px 24px;
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }

        .section-header {
            text-align: center;
            margin-bottom: 48px;
            position: relative;
            z-index: 2;
        }

        .section-tag {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--primary-light);
            margin-bottom: 8px;
            display: block;
        }

        .section-title {
            font-size: 32px;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.5px;
        }

        .section-subtitle {
            font-size: 15px;
            color: var(--text-muted);
            margin-top: 6px;
            max-width: 680px;
            margin-left: auto;
            margin-right: auto;
        }

        .roles-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            max-width: 1080px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }

        @media (max-width: 960px) {
            .roles-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 640px) {
            .roles-grid {
                grid-template-columns: 1fr;
            }
        }

        .role-feature-card {
            position: relative;
            background: var(--bg-card);
            border: 1px solid rgba(37, 99, 235, 0.14);
            border-radius: 18px;
            padding: 26px 24px;
            overflow: hidden;
            box-shadow: 0 6px 22px rgba(15, 23, 42, 0.04);
            transition: transform 0.28s ease, box-shadow 0.28s ease, border-color 0.28s ease;
        }

        .role-feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--card-accent, #2563eb), transparent 85%);
            opacity: 0.9;
            transition: opacity 0.28s ease;
        }

        .role-feature-card:nth-child(1) { --card-accent: #2563eb; }
        .role-feature-card:nth-child(2) { --card-accent: #7c3aed; }
        .role-feature-card:nth-child(3) { --card-accent: #0ea5e9; }
        .role-feature-card:nth-child(4) { --card-accent: #10b981; }
        .role-feature-card:nth-child(5) { --card-accent: #f59e0b; }
        .role-feature-card:nth-child(6) { --card-accent: #f43f5e; }

        .role-feature-card:hover {
            transform: translateY(-5px);
            border-color: var(--card-accent, #2563eb);
            box-shadow: 0 14px 30px -8px rgba(37, 99, 235, 0.18);
        }

        .role-feature-icon {
            font-size: 26px;
            margin-bottom: 16px;
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: rgba(37, 99, 235, 0.09);
            border: 1px solid rgba(37, 99, 235, 0.12);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.25s ease, transform 0.25s ease;
        }

        [data-theme="dark"] .role-feature-icon {
            background: rgba(96, 165, 250, 0.12);
            border-color: rgba(96, 165, 250, 0.2);
        }

        .role-feature-card:hover .role-feature-icon {
            background: rgba(37, 99, 235, 0.16);
            transform: scale(1.06);
        }

        .role-feature-card h4 {
            font-size: 17px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 10px;
        }

        .role-feature-card ul {
            list-style: none;
            padding: 0;
            margin: 0;
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.8;
        }

        .role-feature-card ul li::before {
            content: '✓ ';
            color: var(--success);
            font-weight: 800;
        }

        /* Bannière Déjà Connecté */
        .logged-in-banner {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid var(--success);
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            color: var(--text-main);
        }

        /* Section Aperçu détaillé de chaque plateforme utilisateur */
        .platform-showcase-section {
            padding: 60px 24px 80px 24px;
            max-width: 1120px;
            margin: 0 auto;
        }

        .showcase-tabs {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-bottom: 28px;
        }

        .showcase-tab-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 46px;
            padding: 12px 22px;
            border-radius: 16px;
            border: 1px solid var(--border);
            border-bottom: 3px solid #cbd5e1;
            background: var(--bg-card);
            color: var(--text-main);
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            touch-action: manipulation;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.06);
            transition: transform 0.14s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.14s ease, border-color 0.14s ease, background 0.14s ease;
        }

        [data-theme="dark"] .showcase-tab-btn {
            border-color: #27272a;
            border-bottom: 3px solid #3f3f46;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.55);
        }

        .showcase-tab-btn:hover {
            border-color: var(--primary-light);
            border-bottom-color: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(37, 99, 235, 0.14);
        }

        .showcase-tab-btn:active {
            transform: translateY(2px);
            border-bottom-width: 1px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12);
        }

        .showcase-tab-btn.active {
            background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
            border-color: #2563eb;
            border-bottom: 3px solid #1d4ed8;
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.34);
        }

        .showcase-tab-btn.active:active {
            transform: translateY(2px);
            border-bottom-width: 1px;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.3);
        }

        @media (max-width: 640px) {
            .showcase-tabs {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            .showcase-tab-btn {
                width: 100%;
                padding: 12px 10px;
                font-size: 13.5px;
            }
        }

        .showcase-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 32px;
            box-shadow: var(--shadow-md);
        }

        .showcase-panel {
            display: none;
        }

        .showcase-panel.active {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 28px;
            align-items: start;
        }

        .showcase-role-heading {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .showcase-role-desc {
            font-size: 14px;
            color: var(--text-muted);
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .showcase-modules-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .showcase-module-item {
            background: var(--bg-main);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .showcase-module-icon {
            font-size: 20px;
            line-height: 1;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .showcase-module-title {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 3px;
        }

        .showcase-module-sub {
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.4;
        }

        .showcase-sidebar-preview {
            background: var(--bg-main);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
        }

        .showcase-preview-title {
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--primary-light);
            margin-bottom: 14px;
        }

        .showcase-menu-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .showcase-menu-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
        }

        @media (max-width: 860px) {
            .showcase-panel.active {
                grid-template-columns: 1fr;
            }
            .showcase-modules-grid {
                grid-template-columns: 1fr;
            }
            .showcase-card {
                padding: 22px 18px;
            }
        }

        /* Section Contact & Assistance en cas de problème */
        .support-section {
            padding: 30px 24px 80px 24px;
            max-width: 1120px;
            margin: 0 auto;
        }

        .support-wrapper {
            display: grid;
            grid-template-columns: 1fr 1.25fr;
            gap: 28px;
            align-items: stretch;
        }

        .support-channels {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .support-channel-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            text-decoration: none;
            color: var(--text-main);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .support-channel-card:hover {
            transform: translateY(-2px);
            border-color: var(--primary-light);
        }

        .support-channel-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .support-form-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 26px;
            box-shadow: var(--shadow-sm);
        }

        @media (max-width: 860px) {
            .support-wrapper {
                grid-template-columns: 1fr;
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 28px;
            }
            .hero-subtitle {
                font-size: 15px;
            }
            .choice-grid {
                grid-template-columns: 1fr;
            }
            .choice-card-wrapper {
                padding: 24px 18px;
            }
            .home-navbar {
                padding: 14px 18px;
            }
        }
    </style>
</head>
<body>

    <!-- Barre de Navigation de l'Accueil -->
    <header class="home-navbar">
        <a href="<?= baseUrl('index.php?page=home') ?>" class="home-brand">
            <img src="<?= baseUrl('assets/img/logos/scoolink_logo.png') ?>" alt="Logo SCOOLINK" class="home-brand-logo">
            <div class="home-brand-text">
                <h1>SCOOLINK</h1>
                <span>Plateforme Scolaire Intégrée</span>
            </div>
        </a>

        <div class="home-nav-actions">
            <!-- Bouton Sélecteur de Thème (Lumineux / Sombre) -->
            <button id="theme-toggle-btn" class="theme-toggle-btn" type="button" title="Changer de thème (Clair / Sombre)">
                <span class="theme-icon">🌙</span>
            </button>

            <?php if ($isLoggedIn): ?>
                <a href="<?= baseUrl('index.php?page=dashboard') ?>" class="btn btn-primary btn-sm">
                    📊 Mon Espace (<?= ucfirst(e(Auth::role())) ?>)
                </a>
            <?php else: ?>
                <a href="<?= baseUrl('index.php?page=login') ?>" class="btn btn-outline btn-sm">
                    🔑 Connexion
                </a>
                <a href="<?= baseUrl('index.php?page=register') ?>" class="btn btn-primary btn-sm">
                    📝 Inscription
                </a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Section Héro avec Bienvenue Chaleureux -->
    <section class="hero-section">
        <!-- Petites illustrations scolaires éparpillées en arrière-plan (livres, cahiers, stylos, règle, diplôme...) -->
        <div class="hero-doodles" aria-hidden="true">
            <?php
            $svgBook = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>';
            $svgNotebook = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="13" y2="14"/><line x1="2" y1="6" x2="5" y2="6"/><line x1="2" y1="12" x2="5" y2="12"/><line x1="2" y1="18" x2="5" y2="18"/></svg>';
            $svgPencil = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>';
            $svgCap = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>';
            $svgRuler = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.41 2.41 0 0 1 0-3.4l2.6-2.6a2.41 2.41 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2"/><path d="m11.5 9.5 2-2"/><path d="m8.5 6.5 2-2"/><path d="m17.5 15.5 2-2"/></svg>';
            $svgGlobe = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>';
            $svgCalc = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="8" x2="8" y1="14" y2="14"/><line x1="12" x2="12" y1="14" y2="14"/><line x1="16" x2="16" y1="14" y2="14"/><line x1="8" x2="8" y1="18" y2="18"/><line x1="12" x2="12" y1="18" y2="18"/><line x1="16" x2="16" y1="18" y2="18"/></svg>';
            $svgBag = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/><path d="M8 21v-5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v5"/><path d="M8 10h8"/></svg>';
            $svgAward = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>';
            $svgBulb = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg>';

            $doodles = [
                [$svgBook,     'top: 6%; left: 4%; width: 50px; height: 50px; --rot: -14deg; animation-delay: 0s;'],
                [$svgPencil,   'top: 13%; left: 17%; width: 34px; height: 34px; --rot: 22deg; animation-delay: 1.2s;'],
                [$svgBulb,     'top: 5%; left: 28%; width: 32px; height: 32px; --rot: -10deg; animation-delay: 2.0s;'],
                [$svgCap,      'top: 8%; right: 17%; width: 52px; height: 52px; --rot: 12deg; animation-delay: 0.6s;'],
                [$svgNotebook, 'top: 11%; right: 4%; width: 46px; height: 46px; --rot: -10deg; animation-delay: 2.1s;'],
                [$svgAward,    'top: 5%; right: 29%; width: 34px; height: 34px; --rot: 15deg; animation-delay: 1.4s;'],
                [$svgRuler,    'top: 23%; left: 9%; width: 36px; height: 36px; --rot: 32deg; animation-delay: 0.8s;'],
                [$svgCalc,     'top: 25%; right: 9%; width: 36px; height: 36px; --rot: -18deg; animation-delay: 2.3s;'],
                [$svgRuler,    'top: 34%; left: 3%; width: 44px; height: 44px; --rot: 28deg; animation-delay: 1.5s;'],
                [$svgGlobe,    'top: 38%; left: 13%; width: 38px; height: 38px; --rot: -8deg; animation-delay: 2.8s;'],
                [$svgNotebook, 'top: 48%; left: 4%; width: 34px; height: 34px; --rot: -22deg; animation-delay: 1.0s;'],
                [$svgPencil,   'top: 51%; left: 14%; width: 30px; height: 30px; --rot: 16deg; animation-delay: 3.0s;'],
                [$svgCalc,     'top: 36%; right: 12%; width: 40px; height: 40px; --rot: 16deg; animation-delay: 0.9s;'],
                [$svgBag,      'top: 40%; right: 4%; width: 46px; height: 46px; --rot: -15deg; animation-delay: 1.9s;'],
                [$svgBook,     'top: 52%; right: 14%; width: 34px; height: 34px; --rot: 24deg; animation-delay: 2.5s;'],
                [$svgBulb,     'top: 54%; right: 4%; width: 36px; height: 36px; --rot: -12deg; animation-delay: 0.5s;'],
                [$svgNotebook, 'top: 63%; left: 5%; width: 46px; height: 46px; --rot: 11deg; animation-delay: 2.4s;'],
                [$svgAward,    'top: 68%; left: 14%; width: 34px; height: 34px; --rot: -14deg; animation-delay: 1.3s;'],
                [$svgBook,     'top: 66%; right: 5%; width: 50px; height: 50px; --rot: -18deg; animation-delay: 0.4s;'],
                [$svgRuler,    'top: 71%; right: 14%; width: 34px; height: 34px; --rot: 20deg; animation-delay: 2.2s;'],
                [$svgPencil,   'top: 82%; left: 9%; width: 38px; height: 38px; --rot: -24deg; animation-delay: 1.7s;'],
                [$svgBag,      'top: 88%; left: 3%; width: 38px; height: 38px; --rot: 14deg; animation-delay: 0.7s;'],
                [$svgGlobe,    'top: 90%; left: 20%; width: 32px; height: 32px; --rot: -10deg; animation-delay: 2.9s;'],
                [$svgCap,      'top: 83%; right: 11%; width: 46px; height: 46px; --rot: 14deg; animation-delay: 2.6s;'],
                [$svgNotebook, 'top: 90%; right: 4%; width: 38px; height: 38px; --rot: -16deg; animation-delay: 1.1s;'],
                [$svgCalc,     'top: 91%; right: 22%; width: 32px; height: 32px; --rot: 18deg; animation-delay: 3.3s;'],
                [$svgRuler,    'top: 23%; left: 33%; width: 30px; height: 30px; --rot: -20deg; animation-delay: 3.1s; opacity: 0.7;'],
                [$svgBook,     'top: 22%; right: 32%; width: 34px; height: 34px; --rot: 15deg; animation-delay: 1.1s; opacity: 0.7;'],
            ];

            foreach ($doodles as $d): ?>
                <div class="edu-doodle" style="<?= $d[1] ?>">
                    <?= $d[0] ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="hero-container">
            <div class="hero-badge">
                <span>✨</span> Écosystème Éducatif & Gestion Centralisée Multi-Écoles
            </div>
            <h2 class="hero-title">
                Bienvenue sur <span>SCOOLINK</span>
            </h2>
            <p class="hero-subtitle">
                La plateforme numérique dédiée à l'ensemble des établissements scolaires. Elle réunit directeurs, professeurs, élèves, parents et secrétaires pour simplifier la communication et centraliser la gestion pédagogique, administrative et financière.
            </p>

            <!-- BOÎTE DE DÉCISION : Connexion ou Inscription (Demande Utilisateur) -->
            <div class="choice-card-wrapper">
                <?php if ($isLoggedIn): ?>
                    <div class="logged-in-banner">
                        <div>
                            <strong>Session active :</strong> Vous êtes connecté en tant que <strong><?= e($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?></strong> (<?= ucfirst(e(Auth::role())) ?>).
                        </div>
                        <a href="<?= baseUrl('index.php?page=dashboard') ?>" class="btn btn-success btn-sm">
                            Accéder à mon tableau de bord &rarr;
                        </a>
                    </div>
                <?php endif; ?>

                <div class="choice-header">
                    <h3>Que souhaitez-vous faire ?</h3>
                    <p>Veuillez choisir une option pour accéder à votre espace scolaire ou créer votre compte</p>
                </div>

                <div class="choice-grid">
                    <!-- Option 1 : Se Connecter -->
                    <a href="<?= baseUrl('index.php?page=login') ?>" class="choice-box login-box">
                        <div>
                            <div class="choice-icon-circle">
                                🔑
                            </div>
                            <h4 class="choice-title">Se Connecter</h4>
                            <p class="choice-desc">
                                Vous possédez déjà un compte ? Saisissez votre identifiant ou adresse e-mail, votre mot de passe et votre rôle pour ouvrir votre session.
                            </p>
                        </div>
                        <div class="choice-btn btn-choice-login">
                            J'ai déjà un compte &rarr;
                        </div>
                    </a>

                    <!-- Option 2 : S'Inscrire -->
                    <a href="<?= baseUrl('index.php?page=register') ?>" class="choice-box register-box">
                        <div>
                            <div class="choice-icon-circle">
                                📝
                            </div>
                            <h4 class="choice-title">Créer un Compte</h4>
                            <p class="choice-desc">
                                Nouveau sur SCOOLINK ? Inscrivez-vous en renseignant votre rôle (directeur, surveillant, professeur, secrétaire, élève avec cycle/série, ou parent).
                            </p>
                        </div>
                        <div class="choice-btn btn-choice-register">
                            Créer un nouveau compte &rarr;
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Espaces Utilisateurs Dédiés -->
    <section class="features-section">
        <div class="features-doodles" aria-hidden="true">
            <?php
            $featureDoodles = [
                [$svgBook,     'top: 4%; left: 2%; width: 44px; height: 44px; --rot: -12deg; animation-delay: 0.2s;'],
                [$svgPencil,   'top: 10%; right: 3%; width: 36px; height: 36px; --rot: 20deg; animation-delay: 1.4s;'],
                [$svgNotebook, 'top: 28%; left: 1%; width: 40px; height: 40px; --rot: 14deg; animation-delay: 0.9s;'],
                [$svgCap,      'top: 32%; right: 2%; width: 46px; height: 46px; --rot: -15deg; animation-delay: 2.1s;'],
                [$svgGlobe,    'top: 58%; left: 3%; width: 38px; height: 38px; --rot: -8deg; animation-delay: 1.7s;'],
                [$svgRuler,    'top: 62%; right: 3%; width: 40px; height: 40px; --rot: 25deg; animation-delay: 0.6s;'],
                [$svgBag,      'bottom: 6%; left: 2%; width: 42px; height: 42px; --rot: 10deg; animation-delay: 2.5s;'],
                [$svgAward,    'bottom: 5%; right: 2%; width: 42px; height: 42px; --rot: -14deg; animation-delay: 1.1s;'],
                [$svgBulb,     'top: 16%; left: 14%; width: 32px; height: 32px; --rot: -18deg; animation-delay: 2.9s;'],
                [$svgCalc,     'top: 15%; right: 14%; width: 32px; height: 32px; --rot: 16deg; animation-delay: 1.9s;'],
            ];
            foreach ($featureDoodles as $fd): ?>
                <div class="features-doodle" style="<?= $fd[1] ?>">
                    <?= $fd[0] ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="section-header">
            <span class="section-tag">Une Plateforme Complète</span>
            <h3 class="section-title">Des Espaces Dédiés pour Chaque Rôle</h3>
            <p class="section-subtitle">
                De l'Élémentaire (CI à CM2) au Collège (6ème à 3ème) et au Lycée (Séries Scientifiques S, Littéraires L, Gestion G, Techniques T) : chaque acteur bénéficie d'un espace adapté à ses prérogatives pédagogiques.
            </p>
        </div>

        <div class="roles-grid">
            <!-- Directeur -->
            <div class="role-feature-card">
                <span class="role-feature-icon">🎓</span>
                <h4>Espace Directeur</h4>
                <ul>
                    <li>Publication de communiqués officiels</li>
                    <li>Convocations de professeurs</li>
                    <li>Supervision des classes et programmes</li>
                    <li>Validation des bulletins semestriels</li>
                    <li>Journal d'audit et sauvegarde SQL</li>
                </ul>
            </div>

            <!-- Professeur -->
            <div class="role-feature-card">
                <span class="role-feature-icon">👨‍🏫</span>
                <h4>Espace Professeur</h4>
                <ul>
                    <li>Emploi du temps avec durées en minutes</li>
                    <li>Saisie et calcul des notes</li>
                    <li>Publication de résumés de cours</li>
                    <li>Consultation sécurisée des salaires</li>
                    <li>Cloisonnement strict des données</li>
                </ul>
            </div>

            <!-- Élève -->
            <div class="role-feature-card">
                <span class="role-feature-icon">🎒</span>
                <h4>Espace Élève</h4>
                <ul>
                    <li>Suivi scolaire et relevé des notes en direct</li>
                    <li>Moyennes générales et coefficients</li>
                    <li>Bulletins semestriels officiels en PDF</li>
                    <li>Emploi du temps hebdomadaire</li>
                    <li>Paiement en ligne de la scolarité</li>
                </ul>
            </div>

            <!-- Parent d'Élève -->
            <div class="role-feature-card">
                <span class="role-feature-icon">👨‍👩‍👧‍👦</span>
                <h4>Espace Parent</h4>
                <ul>
                    <li>Rattachement sécurisé des enfants</li>
                    <li>Suivi des résultats et appréciations</li>
                    <li>Téléchargement des bulletins scolaires</li>
                    <li>Paiement en ligne Wave, OM, CB</li>
                    <li>Consultation des communiqués</li>
                </ul>
            </div>

            <!-- Secrétaire -->
            <div class="role-feature-card">
                <span class="role-feature-icon">💼</span>
                <h4>Espace Secrétaire</h4>
                <ul>
                    <li>Gestion du recouvrement des mensualités</li>
                    <li>Encaissements guichet avec reçus</li>
                    <li>Suivi des sommes restant dues</li>
                    <li>Gestion des fiches de paie autorisées</li>
                    <li>Journal des flux financiers</li>
                </ul>
            </div>

            <!-- Surveillant Général -->
            <div class="role-feature-card">
                <span class="role-feature-icon">⏱️</span>
                <h4>Espace Surveillant</h4>
                <ul>
                    <li>Organisation des emplois du temps</li>
                    <li>Pointage des absences et des retards</li>
                    <li>Justification et régularisation des absences</li>
                    <li>Registre de discipline et sanctions</li>
                    <li>Suivi des effectifs par classe</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Section Détaillée : Ce que chaque utilisateur a dans sa plateforme -->
    <section class="platform-showcase-section">
        <div class="section-header" style="margin-bottom: 32px;">
            <span class="section-tag">Visite Guidée de la Plateforme</span>
            <h3 class="section-title">Ce que Chaque Utilisateur Retrouve dans son Espace</h3>
            <p class="section-subtitle">
                Sélectionnez un profil ci-dessous pour découvrir les outils, menus et tableaux de bord disponibles une fois connecté sur SCOOLINK.
            </p>
        </div>

        <div class="showcase-tabs" role="tablist">
            <button type="button" class="showcase-tab-btn active" onclick="switchShowcaseRole('directeur', this)">🎓 Directeur</button>
            <button type="button" class="showcase-tab-btn" onclick="switchShowcaseRole('professeur', this)">👨‍🏫 Professeur</button>
            <button type="button" class="showcase-tab-btn" onclick="switchShowcaseRole('eleve', this)">🎒 Élève</button>
            <button type="button" class="showcase-tab-btn" onclick="switchShowcaseRole('parent', this)">👨‍👩‍👧‍👦 Parent</button>
            <button type="button" class="showcase-tab-btn" onclick="switchShowcaseRole('secretaire', this)">💼 Secrétaire</button>
            <button type="button" class="showcase-tab-btn" onclick="switchShowcaseRole('surveillant', this)">⏱️ Surveillant</button>
        </div>

        <div class="showcase-card">
            <?php
            $roleShowcases = [
                'directeur' => [
                    'icon' => '🎓',
                    'title' => 'Dans la plateforme du Directeur',
                    'desc' => "Un poste de pilotage complet pour superviser l'ensemble de l'établissement (Élémentaire, Collège, Lycée) en toute indépendance.",
                    'modules' => [
                        ['📊', 'Tableau de Bord Global', 'Effectifs élèves & professeurs, classes ouvertes et réunions convoquées.'],
                        ['📢', 'Communiqués Officiels', 'Diffusion de notes de service ciblées (tous, profs, parents, élèves) avec niveau d’urgence.'],
                        ['👥', 'Convocations & Réunions', 'Invitation des enseignants et suivi en direct des réponses (Présent / Excusé).'],
                        ['📜', 'Validation des Bulletins', 'Supervision des bulletins semestriels avec appréciation du Conseil et impression PDF.'],
                        ['⚙️', 'Identité & Paramètres', 'Personnalisation du logo, slogan, coordonnées, désactivation ou fermeture de l’école.'],
                        ['🔍', 'Audit & Sauvegarde SQL', 'Journal complet des actions sensibles et exportation complète de la base de l’école.'],
                    ],
                    'menu' => ['📊 Tableau de Bord', '📢 Communiqués Officiels', '👥 Convocations Professeurs', '🏫 Classes & Programmes', '📜 Bulletins Scolaires', '⚙️ Paramètres de l’École', '🔍 Journal d’Audit', '💾 Sauvegarde SQL'],
                ],
                'professeur' => [
                    'icon' => '👨‍🏫',
                    'title' => 'Dans la plateforme du Professeur',
                    'desc' => "Un espace pédagogique dédié à l'enseignement, l'évaluation des élèves et le suivi de sa rémunération.",
                    'modules' => [
                        ['📅', 'Emploi du Temps & Durées', 'Planning hebdomadaire détaillé avec durée de chaque séance en minutes.'],
                        ['🎓', 'Mes Classes & Matières', 'Liste des classes assignées, coefficients et effectifs par matière.'],
                        ['✍️', 'Saisie des Notes', 'Création de devoirs/compositions et saisie rapide des notes et appréciations.'],
                        ['📖', 'Résumés de Leçons', 'Publication des supports de cours et devoirs à faire à la maison pour les élèves.'],
                        ['📨', 'Convocations Direction', 'Réception des convocations et confirmation de présence aux réunions.'],
                        ['💰', 'Mes Fiches de Paie', 'Consultation sécurisée des bulletins de salaire mensuels autorisés.'],
                    ],
                    'menu' => ['📊 Tableau de Bord', '📅 Emploi du temps & Durée', '🎓 Mes Classes & Matières', '✍️ Saisie des Notes', '📖 Résumés des Leçons', '📨 Convocations du Directeur', '💰 Mes Fiches de Paie'],
                ],
                'eleve' => [
                    'icon' => '🎒',
                    'title' => "Dans la plateforme de l'Élève",
                    'desc' => "Un espace personnel clair pour suivre ses cours, ses résultats scolaires et sa situation financière.",
                    'modules' => [
                        ['📈', 'Notes & Moyennes en Direct', 'Détail des notes par devoir, calcul automatique de la moyenne pondérée et coefficients.'],
                        ['📜', 'Bulletin Semestriel Officiel', 'Consultation et impression du bulletin avec rang, appréciations et logo de l’école.'],
                        ['📅', 'Emploi du Temps', 'Consultation des horaires de cours, salles et professeurs de sa classe.'],
                        ['📖', 'Leçons & Devoirs', 'Accès aux résumés de cours et exercices publiés par ses professeurs.'],
                        ['💳', 'Paiement Scolarité en Ligne', 'Règlement des mensualités par Wave, Orange Money ou Carte Bancaire.'],
                        ['🧾', 'Historique & Reçus', 'Suivi des paiements effectués, reste à payer et reçus certifiés.'],
                    ],
                    'menu' => ['📊 Tableau de Bord', '📅 Emploi du temps', '📈 Mes Notes & Moyennes', '📜 Mon Bulletin Officiel', '📖 Résumés de Leçons', '💳 Payer ma Scolarité', '🧾 Historique des Paiements'],
                ],
                'parent' => [
                    'icon' => '👨‍👩‍👧‍👦',
                    'title' => 'Dans la plateforme du Parent',
                    'desc' => "Un suivi de proximité en temps réel pour accompagner la scolarité de chaque enfant depuis un seul compte.",
                    'modules' => [
                        ['🔔', 'Centre d’Alertes Multi-Canal', 'Notifications automatiques (SMS, WhatsApp, Email, In-App) pour absences, bulletins et reçus.'],
                        ['🔗', 'Rattachement par Matricule', 'Association sécurisée d’un ou plusieurs enfants inscrits dans l’établissement.'],
                        ['📈', 'Suivi des Notes & Résultats', 'Consultation des notes obtenues et des moyennes par matière pour chaque enfant.'],
                        ['📜', 'Bulletins Scolaires', 'Accès immédiat et téléchargement des bulletins semestriels officiels.'],
                        ['💳', 'Paiement des Mensualités', 'Règlement en ligne des frais de scolarité (Wave, OM, CB) avec quittance instantanée.'],
                        ['📢', 'Communiqués de l’École', 'Lecture des informations officielles et urgentes envoyées par le Directeur.'],
                    ],
                    'menu' => ['📊 Tableau de Bord', '🔔 Notifications & Alertes', '👨‍👩‍👧‍👦 Mes Enfants Rattachés', '🔗 Associer un Enfant', '📈 Notes & Résultats', '📜 Bulletins Scolaires', '💳 Payer la Mensualité', '📢 Communiqués du Directeur'],
                ],
                'secretaire' => [
                    'icon' => '💼',
                    'title' => 'Dans la plateforme du Secrétaire',
                    'desc' => "Un outil de gestion administrative et financière rigoureux pour les encaissements et la paie.",
                    'modules' => [
                        ['💳', 'Mensualités des Élèves', 'Vue d’ensemble des échéances scolaires et du statut de paiement par élève.'],
                        ['💵', 'Encaissement au Guichet', 'Enregistrement des paiements en espèces/chèque avec numéro de reçu et alerte parent.'],
                        ['⏳', 'Sommes Restant Dues', 'Suivi des impayés et relances par classe pour sécuriser le recouvrement.'],
                        ['💼', 'Salaires des Professeurs', 'Préparation, validation et suivi des fiches de paie du corps enseignant.'],
                        ['📑', 'Journal des Opérations', 'Historique comptable complet des entrées et sorties financières de l’établissement.'],
                        ['📢', 'Communiqués Direction', 'Consultation des notes internes publiées par la Direction.'],
                    ],
                    'menu' => ['📊 Tableau de Bord', '💳 Mensualités des Élèves', '💵 Encaisser au Guichet', '⏳ Sommes Restant Dues', '💼 Salaires des Professeurs', '📑 Journal des Opérations', '📢 Communiqués'],
                ],
                'surveillant' => [
                    'icon' => '⏱️',
                    'title' => 'Dans la plateforme du Surveillant',
                    'desc' => "Un espace dédié à la vie scolaire, la ponctualité, la discipline et l'organisation des emplois du temps.",
                    'modules' => [
                        ['📅', 'Gestion Emplois du Temps', 'Création des créneaux de cours avec détection automatique des conflits de salle/prof.'],
                        ['⏱️', 'Absences & Retards', 'Pointage rapide avec alerte automatique immédiate aux parents (SMS / WhatsApp).'],
                        ['📝', 'Justifications d’Assiduité', 'Régularisation des absences/retards avec archivage du motif et justificatif.'],
                        ['⚖️', 'Registre de Discipline', 'Enregistrement et suivi des avertissements, blâmes ou sanctions jusqu’à clôture.'],
                        ['🏫', 'Classes & Effectifs', 'Consultation des effectifs par cycle (Élémentaire, Collège, Lycée) et par série.'],
                        ['📢', 'Communiqués Officiels', 'Réception des directives et annonces publiées par le Directeur.'],
                    ],
                    'menu' => ['📊 Tableau de Bord', '📅 Gestion Emplois du Temps', '⏱️ Absences & Retards', '⚖️ Registre de Discipline', '🏫 Classes & Effectifs', '📢 Communiqués Officiels'],
                ],
            ];

            foreach ($roleShowcases as $roleKey => $info):
                $isActive = ($roleKey === 'directeur') ? 'active' : '';
            ?>
                <div id="showcase-panel-<?= $roleKey ?>" class="showcase-panel <?= $isActive ?>">
                    <div>
                        <h4 class="showcase-role-heading">
                            <span><?= $info['icon'] ?></span>
                            <span><?= e($info['title']) ?></span>
                        </h4>
                        <p class="showcase-role-desc"><?= e($info['desc']) ?></p>

                        <div class="showcase-modules-grid">
                            <?php foreach ($info['modules'] as $mod): ?>
                                <div class="showcase-module-item">
                                    <div class="showcase-module-icon"><?= $mod[0] ?></div>
                                    <div>
                                        <div class="showcase-module-title"><?= e($mod[1]) ?></div>
                                        <div class="showcase-module-sub"><?= e($mod[2]) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="showcase-sidebar-preview">
                        <div class="showcase-preview-title">🧭 Menu de navigation intégré</div>
                        <div class="showcase-menu-list">
                            <?php foreach ($info['menu'] as $menuItem): ?>
                                <div class="showcase-menu-pill"><?= e($menuItem) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Section Assistance & Contact en cas de problème -->
    <section id="support-contact" class="support-section">
        <div class="section-header" style="margin-bottom: 32px;">
            <span class="section-tag">Support & Assistance</span>
            <h3 class="section-title">Un Problème ou une Question ? Contactez-nous</h3>
            <p class="section-subtitle">
                Problème de connexion, demande de code d'habilitation Directeur, ou question technique : notre équipe vous accompagne 7j/7.
            </p>
        </div>

        <?php foreach (getFlashes() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" style="max-width: 1120px; margin: 0 auto 20px;">
                <span><?= $flash['type'] === 'success' ? '✅' : '⚠️' ?></span>
                <div><?= e($flash['message']) ?></div>
            </div>
        <?php endforeach; ?>

        <div class="support-wrapper">
            <div class="support-channels">
                <a href="tel:+221782917692" class="support-channel-card">
                    <div class="support-channel-icon" style="background: rgba(37, 99, 235, 0.12); color: #3b82f6;">📞</div>
                    <div>
                        <div style="font-size: 14.5px; font-weight: 800;">Assistance Téléphonique</div>
                        <div style="font-size: 13px; color: var(--primary-light); font-weight: 700;">+221 78 291 76 92</div>
                        <div style="font-size: 12px; color: var(--text-muted);">Disponible 7j/7 de 08h à 20h</div>
                    </div>
                </a>

                <a href="https://wa.me/221782917692?text=Bonjour%20SCOOLINK%2C%20j%27ai%20besoin%20d%27aide." target="_blank" class="support-channel-card">
                    <div class="support-channel-icon" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">💬</div>
                    <div>
                        <div style="font-size: 14.5px; font-weight: 800;">Support Direct WhatsApp</div>
                        <div style="font-size: 13px; color: #10b981; font-weight: 700;">+221 78 291 76 92</div>
                        <div style="font-size: 12px; color: var(--text-muted);">Réponse rapide pour écoles & parents</div>
                    </div>
                </a>

                <a href="mailto:contact@scoolink.sn?subject=Assistance%20SCOOLINK" class="support-channel-card">
                    <div class="support-channel-icon" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b;">✉️</div>
                    <div>
                        <div style="font-size: 14.5px; font-weight: 800;">Courriel Officiel</div>
                        <div style="font-size: 13px; color: #f59e0b; font-weight: 700;">contact@scoolink.sn</div>
                        <div style="font-size: 12px; color: var(--text-muted);">Demande d'habilitation ou support technique</div>
                    </div>
                </a>
            </div>

            <div class="support-form-card">
                <h4 style="font-size: 16px; font-weight: 800; color: var(--text-main); margin-bottom: 14px;">
                    🛠️ Signaler un problème ou demander de l'aide
                </h4>
                <form action="<?= baseUrl('index.php?action=submit_support') ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="sup_name">Nom complet *</label>
                            <input type="text" name="name" id="sup_name" class="form-control" required minlength="2" placeholder="ex: Mamadou Dramé">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="sup_contact">Téléphone ou E-mail *</label>
                            <input type="text" name="contact" id="sup_contact" class="form-control" required minlength="5" placeholder="ex: +221 77 ... ou email">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="sup_role">Votre profil</label>
                            <select name="role" id="sup_role" class="form-control">
                                <option value="directeur">Directeur d'établissement</option>
                                <option value="professeur">Professeur</option>
                                <option value="parent">Parent d'élève</option>
                                <option value="eleve">Élève</option>
                                <option value="secretaire">Secrétaire</option>
                                <option value="surveillant">Surveillant</option>
                                <option value="visiteur">Visiteur / Autre</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="sup_subject">Objet du problème *</label>
                            <input type="text" name="subject" id="sup_subject" class="form-control" required minlength="3" placeholder="ex: Code d'habilitation / Connexion">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="sup_message">Décrivez votre problème *</label>
                        <textarea name="message" id="sup_message" class="form-control" rows="3" required minlength="10" placeholder="Expliquez brièvement votre difficulté (minimum 10 caractères)..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 14px;">
                        📩 Envoyer ma demande d'assistance
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Pied de Page Sombre et Large Élégant -->
    <footer class="site-footer">
        <div class="footer-content-grid">
            <!-- Colonne 1 : Plateforme & Marque -->
            <div class="footer-school-brand">
                <img src="<?= baseUrl('assets/img/logos/scoolink_logo.png') ?>" alt="Logo SCOOLINK" class="footer-school-logo">
                <div>
                    <div class="footer-school-name">SCOOLINK — Plateforme Scolaire Intégrée</div>
                    <div class="footer-school-slogan">« L'Excellence et la Proximité au Service de l'Éducation »</div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px;">
                        <span class="badge badge-success" style="font-size: 11px;">Plateforme Nationale SaaS</span>
                        <span class="badge badge-secondary" style="font-size: 11px;">Multi-Établissements</span>
                    </div>
                </div>
            </div>

            <!-- Colonne 2 : Siège & Assistance Technique -->
            <div>
                <div class="footer-section-title">Support & Contact</div>
                <div class="footer-school-coords">
                    <div>
                        <span>📍</span>
                        <span>Siège : Dakar, Sénégal</span>
                    </div>
                    <div>
                        <span>📞</span>
                        <span>Support Dédié : +221 78 291 76 92 (7j/7)</span>
                    </div>
                    <div>
                        <span>✉️</span>
                        <span>Assistance : contact@scoolink.sn</span>
                    </div>
                </div>
            </div>

            <!-- Colonne 3 : Modules & Cycles Couverts -->
            <div>
                <div class="footer-section-title">Modules Intégrés</div>
                <p style="font-size: 12.5px; color: var(--footer-muted); line-height: 1.6; margin-bottom: 10px;">
                    Élémentaire (CI-CM2), Collège (6e-3e), Lycée (Séries S, L, G, T).
                </p>
                <div style="display: flex; flex-direction: column; gap: 6px; font-size: 12px; color: var(--footer-muted);">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="color: #10b981; font-weight: bold;">✓</span> Emplois du temps & Assiduité en temps réel
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="color: #10b981; font-weight: bold;">✓</span> Alertes Parents (SMS & WhatsApp)
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="color: #10b981; font-weight: bold;">✓</span> Reçus de paiement Wave certifiés
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre inférieure Copyright -->
        <div class="footer-bottom-bar">
            <div>
                <span class="footer-brand-tag">SCOOLINK</span> &copy; <?= date('Y') ?> — Système Global de Gestion Scolaire Multi-Tenant. Tous droits réservés.
            </div>
            <div>
                <span>Direction &bullet; Professeurs &bullet; Surveillants &bullet; Secrétaires &bullet; Parents &bullet; Élèves</span>
            </div>
        </div>
    </footer>

    <script src="<?= baseUrl('assets/js/main.js') ?>"></script>
    <script>
        function switchShowcaseRole(roleKey, btn) {
            document.querySelectorAll('.showcase-tab-btn').forEach(function(b) {
                b.classList.remove('active');
            });
            document.querySelectorAll('.showcase-panel').forEach(function(p) {
                p.classList.remove('active');
            });
            if (btn) btn.classList.add('active');
            var panel = document.getElementById('showcase-panel-' + roleKey);
            if (panel) panel.classList.add('active');
        }
    </script>
</body>
</html>
