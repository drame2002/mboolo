<?php
// views/auth/forgot_password.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/SchoolService.php';

$schools = SchoolService::getAllSchools();
$resetPreview = $_SESSION['mboolo_reset_preview'] ?? null;
unset($_SESSION['mboolo_reset_preview']);
$pageTitle = "Mot de passe oublié";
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
        .reset-preview-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 18px;
            color: #1e3a8a;
            font-size: 13px;
        }
        [data-theme="dark"] .reset-preview-box {
            background: #0f172a;
            border-color: #1e40af;
            color: #dbeafe;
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
            <h2 style="font-size: 20px; font-weight: 800; color: var(--text-main);">Récupération de Compte</h2>
            <p style="font-size: 13px; color: var(--text-muted);">Mot de passe oublié ? Recevez un lien de réinitialisation sécurisé</p>
        </div>

        <div class="auth-body">
            <?php foreach (getFlashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <span><?= $flash['type'] === 'success' ? '✅' : '⚠️' ?></span>
                    <div><?= e($flash['message']) ?></div>
                </div>
            <?php endforeach; ?>

            <?php if ($resetPreview): ?>
                <div class="reset-preview-box">
                    <div style="font-weight: 800; margin-bottom: 6px;">✉️ Lien de récupération prêt (Mode Local)</div>
                    <p style="margin-bottom: 12px; line-height: 1.5;">
                        Bonjour <strong><?= e($resetPreview['first_name']) ?></strong>, votre lien de réinitialisation pour <strong><?= e($resetPreview['school_name']) ?></strong> est prêt (valide 30 minutes) :
                    </p>
                    <a href="<?= baseUrl('index.php?page=reset_password&token=' . urlencode($resetPreview['token'])) ?>" class="btn btn-primary" style="width: 100%; text-align: center; display: block;">
                        🔑 Réinitialiser mon mot de passe
                    </a>
                </div>
            <?php endif; ?>

            <form action="<?= baseUrl('index.php?action=forgot_password') ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                <div class="form-group">
                    <label class="form-label" for="school_id">Établissement Scolaire *</label>
                    <select name="school_id" id="school_id" class="form-control" required>
                        <?php foreach ($schools as $school): ?>
                            <option value="<?= $school['id'] ?>">
                                <?= e($school['name']) ?> (<?= e($school['code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="identifier">Votre Identifiant ou Adresse E-mail *</label>
                    <input type="text" name="identifier" id="identifier" class="form-control" required placeholder="ex: fatou.diop@ecole.sn ou nom_utilisateur">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 14.5px; margin-top: 6px;">
                    📩 Générer un lien de récupération
                </button>
            </form>

            <div style="text-align: center; margin-top: 20px; font-size: 13px; color: var(--text-muted);">
                Vous vous souvenez de votre mot de passe ?
                <a href="<?= baseUrl('index.php?page=login') ?>" style="font-weight: 700; color: var(--primary-light);">Se connecter &rarr;</a>
            </div>
        </div>
    </div>
</div>

<script src="<?= baseUrl('assets/js/main.js') ?>"></script>
</body>
</html>
