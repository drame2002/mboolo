<?php
// views/auth/register_school.php
require_once __DIR__ . '/../../config/app.php';
$pageTitle = "Inscrire un Nouvel Établissement";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> — MBOOLO</title>
    <script>
        (function() {
            var theme = localStorage.getItem('mboolo_theme');
            if (theme) {
                document.documentElement.setAttribute('data-theme', theme);
            }
        })();
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">
    <style>
        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            padding: 30px 16px;
        }
        .register-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 720px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            border: 1px solid var(--border);
        }
        .register-header {
            background: var(--bg-table-header);
            padding: 24px 32px;
            border-bottom: 1px solid var(--border);
            text-align: center;
            position: relative;
        }
        .register-body {
            padding: 32px;
        }
        .section-box {
            background: var(--bg-table-header);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 20px;
            margin-bottom: 22px;
        }
        .section-box-title {
            font-weight: 800;
            font-size: 14px;
            color: var(--primary-light);
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .cycle-checkboxes {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .cycle-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            background: var(--bg-card);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="register-container">
    <div class="register-card">
        <div class="register-header">
            <a href="<?= baseUrl('index.php?page=home') ?>" style="position: absolute; top: 16px; left: 16px; font-size: 12px; color: var(--text-muted); text-decoration: none; display: inline-flex; align-items: center; gap: 4px; padding: 4px 8px; border-radius: 6px; border: 1px solid var(--border); background: var(--bg-card);" title="Retour à l'Accueil">
                ← Accueil
            </a>
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Changer de thème (Clair / Sombre)" style="position: absolute; top: 16px; right: 16px;">
                <span class="theme-icon">🌙</span>
            </button>
            <img src="<?= baseUrl('assets/img/logos/mboolo_logo.png') ?>" alt="Logo MBOOLO" style="width: 60px; height: 60px; object-fit: contain; border-radius: 10px; margin-bottom: 10px;">
            <h2 style="font-size: 22px; font-weight: 800; color: var(--text-main);">Inscrire un Nouvel Établissement</h2>
            <p style="font-size: 13px; color: var(--text-muted);">Créez votre espace scolaire indépendant et votre compte Directeur en 1 minute</p>
        </div>

        <div class="register-body">
            <?php foreach (getFlashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <span><?= $flash['type'] === 'success' ? '✅' : '⚠️' ?></span>
                    <div><?= e($flash['message']) ?></div>
                </div>
            <?php endforeach; ?>

            <form action="<?= baseUrl('index.php?action=register_school') ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                <!-- 1. Informations de l'Établissement -->
                <div class="section-box">
                    <div class="section-box-title">
                        <span>🏫</span> 1. Identité de l'Établissement Scolaire
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="school_name">Nom de l'établissement *</label>
                            <input type="text" name="school_name" id="school_name" class="form-control" required placeholder="ex: Groupe Scolaire Keur Madické">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="school_code">Code court (optionnel)</label>
                            <input type="text" name="school_code" id="school_code" class="form-control" placeholder="ex: GSKM (auto-généré sinon)">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="school_phone">Téléphone officiel *</label>
                            <input type="text" name="school_phone" id="school_phone" class="form-control" required placeholder="ex: +221 33 800 10 20">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="school_email">E-mail de l'école *</label>
                            <input type="email" name="school_email" id="school_email" class="form-control" required placeholder="ex: contact@monecole.sn">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="school_address">Adresse & Ville *</label>
                        <input type="text" name="school_address" id="school_address" class="form-control" required placeholder="ex: Quartier Escale, Thiès, Sénégal">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="slogan">Slogan / Devise (optionnel)</label>
                            <input type="text" name="slogan" id="slogan" class="form-control" placeholder="ex: Discipline, Travail, Réussite">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="logo">Logo de l'école (optionnel)</label>
                            <input type="file" name="logo" id="logo" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Cycles d'enseignement à initialiser :</label>
                        <div class="cycle-checkboxes">
                            <label class="cycle-pill">
                                <input type="checkbox" name="cycles[]" value="Elementaire" checked>
                                🎒 Élémentaire (CI - CM2)
                            </label>
                            <label class="cycle-pill">
                                <input type="checkbox" name="cycles[]" value="College" checked>
                                🏫 Collège (6ème - 3ème)
                            </label>
                            <label class="cycle-pill">
                                <input type="checkbox" name="cycles[]" value="Lycee" checked>
                                🎓 Lycée (Séries S, L, G, T)
                            </label>
                        </div>
                    </div>
                </div>

                <!-- 2. Compte du Directeur -->
                <div class="section-box">
                    <div class="section-box-title">
                        <span>👔</span> 2. Compte du Directeur (Chef d'établissement)
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="first_name">Prénom du Directeur *</label>
                            <input type="text" name="first_name" id="first_name" class="form-control" required placeholder="ex: Mamadou">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="last_name">Nom du Directeur *</label>
                            <input type="text" name="last_name" id="last_name" class="form-control" required placeholder="ex: Dramé">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="username">Identifiant de connexion *</label>
                            <input type="text" name="username" id="username" class="form-control" required placeholder="ex: dir_drame">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">E-mail de connexion *</label>
                            <input type="email" name="email" id="email" class="form-control" required placeholder="ex: directeur@monecole.sn">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="phone">Téléphone personnel</label>
                            <input type="text" name="phone" id="phone" class="form-control" placeholder="+221 77 ...">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="gender">Genre</label>
                            <select name="gender" id="gender" class="form-control">
                                <option value="M">Masculin</option>
                                <option value="F">Féminin</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row" style="margin-bottom: 0;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="password">Mot de passe *</label>
                            <input type="password" name="password" id="password" class="form-control" required minlength="6" placeholder="Min. 6 caractères">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="confirm_password">Confirmer le mot de passe *</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="6" placeholder="Retapez le mot de passe">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-size: 15px;">
                    🚀 Créer l'Établissement & le Compte Directeur
                </button>
            </form>

            <div style="text-align: center; margin-top: 20px; font-size: 13px; color: var(--text-muted);">
                Votre établissement est déjà inscrit ?
                <a href="<?= baseUrl('index.php?page=register') ?>" style="font-weight: 700; color: var(--primary-light);">Créer un compte utilisateur</a>
                &nbsp;|&nbsp;
                <a href="<?= baseUrl('index.php?page=login') ?>" style="font-weight: 700; color: var(--primary-light);">Se connecter</a>
            </div>
        </div>
    </div>
</div>

<script src="<?= baseUrl('assets/js/main.js') ?>"></script>
</body>
</html>
