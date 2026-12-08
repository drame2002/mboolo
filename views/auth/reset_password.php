<?php
// views/auth/reset_password.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/Auth.php';

$token = trim($_GET['token'] ?? '');
$resetInfo = $token ? Auth::verifyResetToken($token) : null;
$pageTitle = "Nouveau mot de passe";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> — SCOOLINK</title>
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
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            padding: 24px;
        }
        .auth-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 480px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            border: 1px solid var(--border);
        }
        .auth-header {
            background: var(--bg-table-header);
            padding: 28px;
            text-align: center;
            border-bottom: 1px solid var(--border);
            position: relative;
        }
        .auth-logo {
            width: 64px;
            height: 64px;
            border-radius: 12px;
            margin-bottom: 12px;
            object-fit: contain;
        }
        .auth-body {
            padding: 28px;
        }
    </style>
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <a href="<?= baseUrl('index.php?page=login') ?>" style="position: absolute; top: 16px; left: 16px; font-size: 12px; color: var(--text-muted); text-decoration: none; display: inline-flex; align-items: center; gap: 4px; padding: 4px 8px; border-radius: 6px; border: 1px solid var(--border); background: var(--bg-card);">
                ← Connexion
            </a>
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Changer de thème (Clair / Sombre)" style="position: absolute; top: 16px; right: 16px;">
                <span class="theme-icon">🌙</span>
            </button>
            <img src="<?= baseUrl('assets/img/logos/scoolink_logo.png') ?>" alt="Logo SCOOLINK" class="auth-logo">
            <h2 style="font-size: 20px; font-weight: 800; color: var(--text-main);">Réinitialiser le Mot de Passe</h2>
            <p style="font-size: 13px; color: var(--text-muted);">Choisissez un nouveau mot de passe sécurisé pour votre compte</p>
        </div>

        <div class="auth-body">
            <?php foreach (getFlashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <span><?= $flash['type'] === 'success' ? '✅' : '⚠️' ?></span>
                    <div><?= e($flash['message']) ?></div>
                </div>
            <?php endforeach; ?>

            <?php if (!$resetInfo): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span>
                    <div>Ce lien de réinitialisation est invalide ou a expiré.</div>
                </div>
                <a href="<?= baseUrl('index.php?page=forgot_password') ?>" class="btn btn-primary" style="width: 100%; display: block; text-align: center; margin-top: 12px;">
                    Demander un nouveau lien &rarr;
                </a>
            <?php else: ?>
                <div style="margin-bottom: 18px; padding: 12px 14px; border-radius: var(--radius-sm); border: 1px solid var(--border); background: var(--bg-table-header); font-size: 13px;">
                    <div><strong>Compte :</strong> <?= e($resetInfo['first_name'] . ' ' . $resetInfo['last_name']) ?> (<code><?= e($resetInfo['username']) ?></code>)</div>
                    <div style="color: var(--text-muted); font-size: 12px; margin-top: 2px;">🏫 <?= e($resetInfo['school_name']) ?></div>
                </div>

                <form action="<?= baseUrl('index.php?action=reset_password') ?>" method="POST" onsubmit="return checkResetForm()">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <div class="form-group">
                        <label class="form-label" for="password">Nouveau mot de passe *</label>
                        <input type="password" name="password" id="password" class="form-control" required minlength="6" placeholder="Min. 6 caractères">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirmer le nouveau mot de passe *</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="6" placeholder="Retapez le mot de passe">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 14.5px; margin-top: 6px;">
                        ✅ Enregistrer le Nouveau Mot de Passe
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="<?= baseUrl('assets/js/main.js') ?>"></script>
<script>
function checkResetForm() {
    const p1 = document.getElementById('password').value;
    const p2 = document.getElementById('confirm_password').value;
    if (p1.length < 6) {
        alert("Le mot de passe doit comporter au moins 6 caractères.");
        return false;
    }
    if (p1 !== p2) {
        alert("Les deux mots de passe ne correspondent pas.");
        return false;
    }
    return true;
}
</script>
</body>
</html>
