<?php
// views/auth/register_school.php
require_once __DIR__ . '/../../config/app.php';
$pageTitle = "Inscrire un Nouvel Établissement (Directeur)";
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
            max-width: 760px;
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
        .cycle-checkboxes, .tracks-grid {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .cycle-pill, .track-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            background: var(--bg-card);
            color: var(--text-main);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s;
        }
        [data-theme="dark"] .cycle-pill,
        [data-theme="dark"] .track-pill {
            background: #141416;
            border-color: #2e2e34;
            color: #f4f4f5;
        }
        .track-pill {
            padding: 6px 12px;
            font-size: 12px;
        }
        .track-group-label {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 10px 0 6px;
        }
        .field-error {
            color: #ef4444;
            font-size: 11.5px;
            font-weight: 600;
            margin-top: 4px;
            display: none;
        }
        .input-invalid {
            border-color: #ef4444 !important;
        }
        #client-error-banner {
            display: none;
            margin-bottom: 18px;
        }
        .username-suggestions-wrap {
            display: none;
            margin-top: 8px;
        }
        .username-suggestions-label {
            font-size: 11px;
            color: var(--text-muted);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .username-suggestions-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .username-chip {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            border-radius: 16px;
            padding: 3px 10px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .username-chip:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
        [data-theme="dark"] .username-chip {
            background: #172554;
            border-color: #1e40af;
            color: #93c5fd;
        }
        [data-theme="dark"] .username-chip:hover {
            background: #2563eb;
            border-color: #3b82f6;
            color: #ffffff;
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
            <img src="<?= baseUrl('assets/img/logos/scoolink_logo.png') ?>" alt="Logo SCOOLINK" style="width: 60px; height: 60px; object-fit: contain; border-radius: 10px; margin-bottom: 10px;">
            <div>
                <span class="badge badge-warning" style="font-size: 11px; margin-bottom: 8px;">👔 RÉSERVÉ EXCLUSIVEMENT AU DIRECTEUR</span>
            </div>
            <h2 style="font-size: 22px; font-weight: 800; color: var(--text-main);">Inscrire un Nouvel Établissement</h2>
            <p style="font-size: 13px; color: var(--text-muted);">Configurez votre école, choisissez vos filières et créez votre compte Directeur</p>
        </div>

        <div class="register-body">
            <?php foreach (getFlashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <span><?= $flash['type'] === 'success' ? '✅' : '⚠️' ?></span>
                    <div><?= e($flash['message']) ?></div>
                </div>
            <?php endforeach; ?>

            <div id="client-error-banner" class="alert alert-danger">
                <span>⚠️</span>
                <div id="client-error-text"></div>
            </div>

            <form id="registerSchoolForm" action="<?= baseUrl('index.php?action=register_school') ?>" method="POST" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="role" value="directeur">

                <!-- 1. Informations de l'Établissement -->
                <div class="section-box">
                    <div class="section-box-title">
                        <span>🏫</span> 1. Identité de l'Établissement Scolaire
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="school_name">Nom de l'établissement *</label>
                            <input type="text" name="school_name" id="school_name" class="form-control" required minlength="3" maxlength="150" placeholder="ex: Groupe Scolaire Keur Madické">
                            <div class="field-error" id="err-school_name"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="school_code">Code court (optionnel)</label>
                            <input type="text" name="school_code" id="school_code" class="form-control" maxlength="20" placeholder="ex: GSKM (auto-généré sinon)">
                            <div class="field-error" id="err-school_code"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="school_phone">Téléphone officiel *</label>
                            <input type="tel" name="school_phone" id="school_phone" class="form-control" required placeholder="ex: +221 33 800 10 20">
                            <div class="field-error" id="err-school_phone"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="school_email">E-mail de l'école *</label>
                            <input type="email" name="school_email" id="school_email" class="form-control" required placeholder="ex: contact@monecole.sn">
                            <div class="field-error" id="err-school_email"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="school_address">Adresse & Ville *</label>
                        <input type="text" name="school_address" id="school_address" class="form-control" required minlength="5" placeholder="ex: Quartier Escale, Thiès, Sénégal">
                        <div class="field-error" id="err-school_address"></div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="slogan">Slogan / Devise (optionnel)</label>
                            <input type="text" name="slogan" id="slogan" class="form-control" maxlength="255" placeholder="ex: Discipline, Travail, Réussite">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="logo">Logo de l'école (PNG, JPG, WEBP, SVG)</label>
                            <input type="file" name="logo" id="logo" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                            <div class="field-error" id="err-logo"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Cycles d'enseignement disponibles dans votre école *</label>
                        <div class="cycle-checkboxes">
                            <label class="cycle-pill">
                                <input type="checkbox" name="cycles[]" value="Elementaire" class="cycle-cb">
                                🎒 Élémentaire (CI - CM2)
                            </label>
                            <label class="cycle-pill">
                                <input type="checkbox" name="cycles[]" value="College" class="cycle-cb">
                                🏫 Collège (6ème - 3ème)
                            </label>
                            <label class="cycle-pill">
                                <input type="checkbox" name="cycles[]" value="Lycee" id="cycle-lycee-cb" class="cycle-cb" onchange="toggleTracksSection()">
                                🎓 Lycée (Secondaire)
                            </label>
                        </div>
                        <div class="field-error" id="err-cycles"></div>
                    </div>

                    <!-- Sélection des filières (uniquement si Lycée coché) -->
                    <div id="lycee-tracks-section" style="display: none; margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border);">
                        <label class="form-label" style="margin-bottom: 4px;">Filières / Séries utilisées par votre Lycée *</label>
                        <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 10px;">
                            Cochez uniquement les filières réellement enseignées dans votre établissement :
                        </p>

                        <div class="track-group-label">🔬 Séries Scientifiques (S)</div>
                        <div class="tracks-grid">
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="S1" class="track-cb"> S1 (Maths & PC)</label>
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="S2" class="track-cb"> S2 (Sciences Expérimentales)</label>
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="S3" class="track-cb"> S3 (Sciences de l'Ingénieur)</label>
                        </div>

                        <div class="track-group-label">📚 Séries Littéraires (L)</div>
                        <div class="tracks-grid">
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="L1" class="track-cb"> L1 (Langues & Littérature)</label>
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="L2" class="track-cb"> L2 (Sciences Humaines)</label>
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="Lp" class="track-cb"> L' (Lettres Classiques)</label>
                        </div>

                        <div class="track-group-label">💼 Séries Économie & Gestion (G)</div>
                        <div class="tracks-grid">
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="G" class="track-cb"> Série G / STEG</label>
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="G1" class="track-cb"> G1 (Administration)</label>
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="G2" class="track-cb"> G2 (Comptabilité & Gestion)</label>
                        </div>

                        <div class="track-group-label">⚙️ Séries Technologiques (T)</div>
                        <div class="tracks-grid">
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="T1" class="track-cb"> T1 (Génie Mécanique)</label>
                            <label class="track-pill"><input type="checkbox" name="tracks[]" value="T2" class="track-cb"> T2 (Génie Électrique)</label>
                        </div>

                        <div class="field-error" id="err-tracks"></div>
                    </div>
                </div>

                <!-- 2. Compte du Directeur -->
                <div class="section-box">
                    <div class="section-box-title">
                        <span>👔</span> 2. Compte Personnel du Directeur (Accès Exclusif)
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="first_name">Prénom du Directeur *</label>
                            <input type="text" name="first_name" id="first_name" class="form-control" required minlength="2" placeholder="ex: Mamadou">
                            <div class="field-error" id="err-first_name"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="last_name">Nom du Directeur *</label>
                            <input type="text" name="last_name" id="last_name" class="form-control" required minlength="2" placeholder="ex: Dramé">
                            <div class="field-error" id="err-last_name"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="username">Identifiant de connexion *</label>
                            <input type="text" name="username" id="username" class="form-control" required minlength="4" maxlength="30" placeholder="ex: dir_drame (sans espaces)">
                            <div id="username-suggestions-wrap" class="username-suggestions-wrap">
                                <div class="username-suggestions-label">
                                    <span>💡 Identifiants proposés :</span>
                                    <button type="button" onclick="fetchDirectorUsernameSuggestions(true)" style="background: none; border: none; color: var(--primary-light); font-size: 11px; font-weight: 700; cursor: pointer;">↻ Actualiser</button>
                                </div>
                                <div id="username-suggestions-list" class="username-suggestions-list"></div>
                            </div>
                            <div class="field-error" id="err-username"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">E-mail de connexion *</label>
                            <input type="email" name="email" id="email" class="form-control" required placeholder="ex: directeur@monecole.sn">
                            <div class="field-error" id="err-email"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="phone">Téléphone personnel</label>
                            <input type="tel" name="phone" id="phone" class="form-control" placeholder="+221 77 ...">
                            <div class="field-error" id="err-phone"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="gender">Genre</label>
                            <select name="gender" id="gender" class="form-control">
                                <option value="M">Masculin</option>
                                <option value="F">Féminin</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="password">Mot de passe *</label>
                            <input type="password" name="password" id="password" class="form-control" required minlength="6" placeholder="Min. 6 caractères">
                            <div class="field-error" id="err-password"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirmer le mot de passe *</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="6" placeholder="Retapez le mot de passe">
                            <div class="field-error" id="err-confirm_password"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="admin_access_code">Code d'Habilitation Directeur *</label>
                        <input type="password" name="admin_access_code" id="admin_access_code" class="form-control" required placeholder="Code officiel délivré au Directeur">
                        <div class="field-error" id="err-admin_access_code"></div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-size: 13px; font-weight: 600;">
                            <input type="checkbox" name="is_director_confirmed" id="is_director_confirmed" value="1" style="margin-top: 3px;" required>
                            <span>Je certifie être le Directeur ou le Fondateur habilité de cet établissement scolaire (l'inscription d'une école est strictement réservée au Directeur).</span>
                        </label>
                        <div class="field-error" id="err-is_director_confirmed"></div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-size: 15px;">
                    🚀 Créer l'Établissement & le Compte Directeur
                </button>
            </form>

            <div style="text-align: center; margin-top: 20px; font-size: 13px; color: var(--text-muted);">
                Vous êtes enseignant, élève, parent ou surveillant d'une école déjà inscrite ? <br>
                <a href="<?= baseUrl('index.php?page=register') ?>" style="font-weight: 700; color: var(--primary-light);">Créer un compte utilisateur</a>
                &nbsp;|&nbsp;
                <a href="<?= baseUrl('index.php?page=login') ?>" style="font-weight: 700; color: var(--primary-light);">Se connecter</a>
            </div>
        </div>
    </div>
</div>

<script src="<?= baseUrl('assets/js/main.js') ?>"></script>
<script>
function toggleTracksSection() {
    const lyceeChecked = document.getElementById('cycle-lycee-cb').checked;
    document.getElementById('lycee-tracks-section').style.display = lyceeChecked ? 'block' : 'none';
}

function setFieldError(id, msg) {
    const el = document.getElementById('err-' + id);
    const input = document.getElementById(id);
    if (el) {
        el.textContent = msg;
        el.style.display = msg ? 'block' : 'none';
    }
    if (input) {
        if (msg) input.classList.add('input-invalid');
        else input.classList.remove('input-invalid');
    }
}

function isValidEmail(val) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val.trim());
}

function isValidPhone(val) {
    const digits = val.replace(/\D/g, '');
    return /^\+?[0-9\s\-\(\)]{8,25}$/.test(val.trim()) && digits.length >= 8;
}

document.getElementById('registerSchoolForm').addEventListener('submit', function(e) {
    let errors = [];
    const fields = ['school_name', 'school_code', 'school_phone', 'school_email', 'school_address', 'logo', 'cycles', 'tracks', 'first_name', 'last_name', 'username', 'email', 'phone', 'password', 'confirm_password', 'admin_access_code', 'is_director_confirmed'];
    fields.forEach(f => setFieldError(f, ''));

    const schoolName = document.getElementById('school_name').value.trim();
    if (schoolName.length < 3) {
        setFieldError('school_name', "Le nom de l'école doit contenir au moins 3 caractères.");
        errors.push("Nom de l'école invalide");
    }

    const schoolCode = document.getElementById('school_code').value.trim();
    if (schoolCode !== '' && !/^[A-Za-z0-9\-_]{2,20}$/.test(schoolCode)) {
        setFieldError('school_code', "Code invalide (2 à 20 caractères alphanumériques ou tirets).");
        errors.push("Code établissement invalide");
    }

    const schoolPhone = document.getElementById('school_phone').value.trim();
    if (!isValidPhone(schoolPhone)) {
        setFieldError('school_phone', "Numéro de téléphone invalide (minimum 8 chiffres).");
        errors.push("Téléphone de l'école invalide");
    }

    const schoolEmail = document.getElementById('school_email').value.trim();
    if (!isValidEmail(schoolEmail)) {
        setFieldError('school_email', "Adresse e-mail de l'école invalide.");
        errors.push("E-mail de l'école invalide");
    }

    const schoolAddress = document.getElementById('school_address').value.trim();
    if (schoolAddress.length < 5) {
        setFieldError('school_address', "Adresse complète obligatoire (minimum 5 caractères).");
        errors.push("Adresse de l'école invalide");
    }

    const checkedCycles = Array.from(document.querySelectorAll('.cycle-cb:checked')).map(cb => cb.value);
    if (checkedCycles.length === 0) {
        setFieldError('cycles', "Sélectionnez au moins un cycle d'enseignement.");
        errors.push("Aucun cycle sélectionné");
    }

    if (checkedCycles.includes('Lycee')) {
        const checkedTracks = document.querySelectorAll('.track-cb:checked');
        if (checkedTracks.length === 0) {
            setFieldError('tracks', "Sélectionnez au moins une filière/série pour le Lycée.");
            errors.push("Aucune filière Lycée sélectionnée");
        }
    }

    const firstName = document.getElementById('first_name').value.trim();
    if (firstName.length < 2) {
        setFieldError('first_name', "Le prénom doit contenir au moins 2 caractères.");
        errors.push("Prénom du Directeur invalide");
    }

    const lastName = document.getElementById('last_name').value.trim();
    if (lastName.length < 2) {
        setFieldError('last_name', "Le nom doit contenir au moins 2 caractères.");
        errors.push("Nom du Directeur invalide");
    }

    const username = document.getElementById('username').value.trim();
    if (!/^[a-zA-Z0-9._-]{4,30}$/.test(username)) {
        setFieldError('username', "4 à 30 caractères sans espaces (lettres, chiffres, '.', '_' ou '-').");
        errors.push("Identifiant de connexion invalide");
    }

    const email = document.getElementById('email').value.trim();
    if (!isValidEmail(email)) {
        setFieldError('email', "Adresse e-mail du Directeur invalide.");
        errors.push("E-mail du Directeur invalide");
    }

    const phone = document.getElementById('phone').value.trim();
    if (phone !== '' && !isValidPhone(phone)) {
        setFieldError('phone', "Numéro de téléphone invalide (minimum 8 chiffres).");
        errors.push("Téléphone personnel invalide");
    }

    const password = document.getElementById('password').value;
    if (password.length < 6) {
        setFieldError('password', "Le mot de passe doit contenir au moins 6 caractères.");
        errors.push("Mot de passe trop court");
    }

    const confirmPassword = document.getElementById('confirm_password').value;
    if (password !== confirmPassword) {
        setFieldError('confirm_password', "Les deux mots de passe ne correspondent pas.");
        errors.push("Confirmation du mot de passe différente");
    }

    const adminAccessCode = document.getElementById('admin_access_code').value.trim();
    if (adminAccessCode.length < 4) {
        setFieldError('admin_access_code', "Le code d'habilitation Directeur est obligatoire.");
        errors.push("Code d'habilitation Directeur manquant");
    }

    if (!document.getElementById('is_director_confirmed').checked) {
        setFieldError('is_director_confirmed', "Vous devez confirmer votre statut de Directeur de l'établissement.");
        errors.push("Confirmation Directeur manquante");
    }

    const banner = document.getElementById('client-error-banner');
    if (errors.length > 0) {
        e.preventDefault();
        document.getElementById('client-error-text').textContent = "Veuillez corriger les champs signalés : " + errors[0] + ".";
        banner.style.display = 'flex';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
        banner.style.display = 'none';
    }
});

let dirSuggestTimer = null;
function scheduleDirectorSuggestions() {
    clearTimeout(dirSuggestTimer);
    dirSuggestTimer = setTimeout(fetchDirectorUsernameSuggestions, 250);
}

function fetchDirectorUsernameSuggestions(isRefresh = false) {
    const firstName = document.getElementById('first_name').value.trim();
    const lastName = document.getElementById('last_name').value.trim();
    const wrap = document.getElementById('username-suggestions-wrap');
    const list = document.getElementById('username-suggestions-list');

    if (firstName.length < 2 && lastName.length < 2) {
        wrap.style.display = 'none';
        list.innerHTML = '';
        return;
    }

    const url = '<?= baseUrl('index.php?action=suggest_username') ?>'
        + '&school_id=0'
        + '&first_name=' + encodeURIComponent(firstName)
        + '&last_name=' + encodeURIComponent(lastName)
        + '&role=directeur'
        + (isRefresh ? '&refresh=1' : '')
        + '&_=' + Date.now();

    fetch(url)
        .then(r => r.json())
        .then(data => {
            if (!data.suggestions || data.suggestions.length === 0) {
                wrap.style.display = 'none';
                return;
            }
            list.innerHTML = '';
            data.suggestions.forEach(s => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'username-chip';
                btn.textContent = s;
                btn.onclick = function() {
                    document.getElementById('username').value = s;
                    setFieldError('username', '');
                };
                list.appendChild(btn);
            });
            wrap.style.display = 'block';
        })
        .catch(() => {});
}

document.getElementById('first_name').addEventListener('input', scheduleDirectorSuggestions);
document.getElementById('last_name').addEventListener('input', scheduleDirectorSuggestions);
</script>
</body>
</html>
