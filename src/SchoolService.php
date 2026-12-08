<?php
/**
 * Service de Gestion et Personnalisation des Établissements — MBOOLO
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Auth.php';

class SchoolService {

    public static function getAllSchools(): array {
        $pdo = getDbConnection();
        $stmt = $pdo->query("SELECT * FROM `schools` WHERE `is_active` = 1 ORDER BY `name` ASC");
        return $stmt->fetchAll();
    }

    public static function getSchoolById(int $schoolId): ?array {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT * FROM `schools` WHERE `id` = ?");
        $stmt->execute([$schoolId]);
        $school = $stmt->fetch();
        return $school ?: null;
    }

    /**
     * Traitement partagé de l'upload du logo d'un établissement
     */
    private static function processLogoUpload(?array $logoFile, string $prefix = 'school'): array {
        if (!$logoFile || !isset($logoFile['error']) || $logoFile['error'] === UPLOAD_ERR_NO_FILE) {
            return ['success' => true, 'path' => null];
        }

        if ($logoFile['error'] === UPLOAD_ERR_INI_SIZE || $logoFile['error'] === UPLOAD_ERR_FORM_SIZE) {
            return ['success' => false, 'message' => "Le fichier sélectionné est trop volumineux. La taille maximale autorisée est de 10 Mo."];
        }
        if ($logoFile['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => "Erreur lors du téléversement du logo (Code d'erreur PHP : " . $logoFile['error'] . ")."];
        }

        $tmpName = $logoFile['tmp_name'];
        $fileSize = $logoFile['size'];
        $ext = strtolower(pathinfo($logoFile['name'], PATHINFO_EXTENSION));

        $allowedExtensions = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
        if (!in_array($ext, $allowedExtensions)) {
            return ['success' => false, 'message' => "Format de logo non autorisé. Les formats acceptés sont : PNG, JPG, JPEG, WEBP et SVG."];
        }

        if ($fileSize > 10 * 1024 * 1024) {
            return ['success' => false, 'message' => "La taille du logo ne doit pas dépasser 10 Mo."];
        }

        $allowedMimes = [
            'image/png', 'image/jpeg', 'image/pjpeg', 'image/x-png',
            'image/jpg', 'image/webp', 'image/svg+xml'
        ];

        $mimeType = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $tmpName);
            finfo_close($finfo);
        } elseif (function_exists('mime_content_type')) {
            $mimeType = mime_content_type($tmpName);
        }

        if ($mimeType && !in_array(strtolower($mimeType), $allowedMimes)) {
            return ['success' => false, 'message' => "Le fichier uploadé ({$mimeType}) n'est pas un format d'image valide."];
        }

        $uploadDir = __DIR__ . '/../public/uploads/logos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $newFileName = $prefix . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
        $destination = $uploadDir . $newFileName;

        $moved = is_uploaded_file($tmpName) ? @move_uploaded_file($tmpName, $destination) : false;
        if (!$moved) {
            $moved = @copy($tmpName, $destination);
        }

        if (!$moved) {
            return ['success' => false, 'message' => "Échec de l'enregistrement du logo dans le dossier de destination."];
        }

        return ['success' => true, 'path' => 'uploads/logos/' . $newFileName];
    }

    /**
     * Inscription complète d'un nouvel établissement (réservée exclusivement au Directeur)
     * avec sélection granulaire des cycles et des filières/séries utilisées par l'école.
     */
    public static function registerSchoolWithDirector(array $data, ?array $logoFile = null): array {
        $pdo = getDbConnection();

        // 0. Contrôle strict du rôle : l'inscription d'une école est réservée au Directeur habilité
        if (isset($data['role']) && $data['role'] !== 'directeur') {
            return ['success' => false, 'message' => "L'inscription d'un nouvel établissement est strictement réservée au Directeur."];
        }
        $adminCode = trim($data['admin_access_code'] ?? '');
        if (!in_array($adminCode, ['SCOOLINK-ADMIN-SECURE', 'MBOOLO-ADMIN-SECURE', 'ECOLE-2026'], true)) {
            return ['success' => false, 'message' => "Code d'habilitation Directeur incorrect. Seul un Directeur habilité peut créer un établissement."];
        }
        if (empty($data['is_director_confirmed'])) {
            return ['success' => false, 'message' => "Vous devez certifier être le Directeur habilité de cet établissement."];
        }

        // Informations de l'établissement
        $schoolName = trim($data['school_name'] ?? '');
        $rawCode = trim($data['school_code'] ?? '');
        $schoolCode = strtoupper(preg_replace('/[^A-Za-z0-9\-_]/', '', $rawCode));
        $slogan = trim($data['slogan'] ?? '');
        $schoolAddress = trim($data['school_address'] ?? '');
        $schoolPhone = trim($data['school_phone'] ?? '');
        $schoolEmail = trim($data['school_email'] ?? '');
        $website = trim($data['website'] ?? '');

        // Informations du Directeur
        $firstName = trim($data['first_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $username = trim($data['username'] ?? '');
        $directorEmail = trim($data['email'] ?? '');
        $directorPhone = trim($data['phone'] ?? '');
        $gender = ($data['gender'] ?? 'M') === 'F' ? 'F' : 'M';
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        // --- CONTRÔLES DE SAISIE ÉTABLISSEMENT ---
        if (mb_strlen($schoolName) < 3 || mb_strlen($schoolName) > 150) {
            return ['success' => false, 'message' => "Le nom de l'établissement doit contenir entre 3 et 150 caractères."];
        }
        if ($rawCode !== '' && !preg_match('/^[A-Za-z0-9\-_]{2,20}$/', $rawCode)) {
            return ['success' => false, 'message' => "Le code établissement doit contenir entre 2 et 20 caractères (lettres, chiffres, tirets uniquement)."];
        }
        if (!preg_match('/^\+?[0-9\s\-\(\)]{8,25}$/', $schoolPhone) || strlen(preg_replace('/\D/', '', $schoolPhone)) < 8) {
            return ['success' => false, 'message' => "Le numéro de téléphone de l'établissement est invalide (minimum 8 chiffres)."];
        }
        if (!filter_var($schoolEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => "L'adresse e-mail de l'établissement n'est pas valide."];
        }
        if (mb_strlen($schoolAddress) < 5) {
            return ['success' => false, 'message' => "Veuillez renseigner une adresse complète et valide (minimum 5 caractères)."];
        }
        if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => "L'URL du site web de l'établissement est invalide (ex: https://monecole.sn)."];
        }

        // --- CONTRÔLES DES CYCLES ET FILIÈRES ---
        $allowedCycles = ['Elementaire', 'College', 'Lycee'];
        $cycles = isset($data['cycles']) && is_array($data['cycles']) ? array_values(array_intersect($data['cycles'], $allowedCycles)) : [];
        if (empty($cycles)) {
            return ['success' => false, 'message' => "Veuillez sélectionner au moins un cycle d'enseignement (Élémentaire, Collège ou Lycée)."];
        }

        $trackCatalog = [
            'S1' => 'Scientifique (S1)',
            'S2' => 'Scientifique (S2)',
            'S3' => 'Scientifique (S3)',
            'L1' => 'Littéraire (L1)',
            'L2' => 'Littéraire (L2)',
            'Lp' => "Littéraire (L')",
            'G'  => 'Économie & Gestion (G)',
            'G1' => 'Techniques Administratives (G1)',
            'G2' => 'Techniques Quantitatives (G2)',
            'T1' => 'Génie Mécanique (T1)',
            'T2' => 'Génie Électrique (T2)',
        ];
        $selectedTracks = isset($data['tracks']) && is_array($data['tracks']) ? array_values(array_intersect($data['tracks'], array_keys($trackCatalog))) : [];

        if (in_array('Lycee', $cycles, true) && empty($selectedTracks)) {
            return ['success' => false, 'message' => "Pour le cycle Lycée, veuillez sélectionner au moins une filière/série utilisée par votre établissement (ex: S1, S2, L2, G, T1...)."];
        }

        // --- CONTRÔLES DE SAISIE DIRECTEUR ---
        if (mb_strlen($firstName) < 2 || !preg_match('/\p{L}/u', $firstName)) {
            return ['success' => false, 'message' => "Le prénom du Directeur est invalide (minimum 2 lettres)."];
        }
        if (mb_strlen($lastName) < 2 || !preg_match('/\p{L}/u', $lastName)) {
            return ['success' => false, 'message' => "Le nom du Directeur est invalide (minimum 2 lettres)."];
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $username)) {
            return ['success' => false, 'message' => "L'identifiant de connexion doit contenir entre 4 et 30 caractères sans espaces (lettres, chiffres, '.', '_' ou '-')."];
        }
        if (!filter_var($directorEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => "L'adresse e-mail du Directeur n'est pas valide."];
        }
        if ($directorPhone !== '' && (!preg_match('/^\+?[0-9\s\-\(\)]{8,25}$/', $directorPhone) || strlen(preg_replace('/\D/', '', $directorPhone)) < 8)) {
            return ['success' => false, 'message' => "Le numéro de téléphone personnel du Directeur est invalide (minimum 8 chiffres)."];
        }
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => "Le mot de passe doit comporter au moins 6 caractères."];
        }
        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => "Les mots de passe du Directeur ne correspondent pas."];
        }

        // Génération automatique du code établissement si non fourni
        if (empty($schoolCode)) {
            $slug = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $schoolName) ?: $schoolName));
            $baseCode = substr($slug ?: 'ECOLE', 0, 8);
            $schoolCode = $baseCode . '-' . mt_rand(100, 999);
        }

        // Vérifier l'unicité du code établissement
        $stmtCode = $pdo->prepare("SELECT id FROM `schools` WHERE `code` = ? LIMIT 1");
        $stmtCode->execute([$schoolCode]);
        if ($stmtCode->fetch()) {
            return ['success' => false, 'message' => "Le code établissement « {$schoolCode} » est déjà utilisé. Veuillez en choisir un autre."];
        }

        // Traitement éventuel du logo
        $uploadRes = self::processLogoUpload($logoFile, 'school_new');
        if (!$uploadRes['success']) {
            return $uploadRes;
        }
        $logoPath = $uploadRes['path'];

        try {
            $pdo->beginTransaction();

            // 1. Créer l'établissement
            $stmtSchool = $pdo->prepare("
                INSERT INTO `schools` (`name`, `code`, `slogan`, `address`, `phone`, `email`, `website`, `logo_path`, `currency`, `is_active`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'FCFA', 1)
            ");
            $stmtSchool->execute([
                $schoolName, $schoolCode, $slogan ?: null, $schoolAddress,
                $schoolPhone, $schoolEmail, $website ?: null, $logoPath
            ]);
            $schoolId = (int)$pdo->lastInsertId();

            // 2. Créer le compte Directeur indépendant
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $stmtDirector = $pdo->prepare("
                INSERT INTO `users` (`school_id`, `username`, `email`, `password_hash`, `role`, `first_name`, `last_name`, `phone`, `gender`, `is_active`)
                VALUES (?, ?, ?, ?, 'directeur', ?, ?, ?, ?, 1)
            ");
            $stmtDirector->execute([
                $schoolId, $username, $directorEmail, $passwordHash,
                $firstName, $lastName, $directorPhone ?: $schoolPhone, $gender
            ]);
            $directorId = (int)$pdo->lastInsertId();

            // 3. Initialiser uniquement les classes des cycles et filières choisis par le Directeur
            $stmtClass = $pdo->prepare("
                INSERT INTO `classes` (`school_id`, `name`, `level`, `cycle`, `track`, `academic_year`, `capacity`)
                VALUES (?, ?, ?, ?, ?, '2025-2026', 40)
            ");

            if (in_array('Elementaire', $cycles, true)) {
                foreach (['CI', 'CP', 'CE1', 'CE2', 'CM1', 'CM2'] as $lvl) {
                    $stmtClass->execute([$schoolId, $lvl, $lvl, 'Elementaire', null]);
                }
            }

            if (in_array('College', $cycles, true)) {
                foreach ([['6ème A', '6eme'], ['5ème A', '5eme'], ['4ème A', '4eme'], ['3ème A', '3eme']] as $col) {
                    $stmtClass->execute([$schoolId, $col[0], $col[1], 'College', null]);
                }
            }

            if (in_array('Lycee', $cycles, true)) {
                foreach ($selectedTracks as $trackKey) {
                    $trackLabel = $trackCatalog[$trackKey];
                    $displayKey = ($trackKey === 'Lp') ? "L'" : $trackKey;
                    $stmtClass->execute([$schoolId, "Seconde {$displayKey}", 'Seconde', 'Lycee', $trackLabel]);
                    $stmtClass->execute([$schoolId, "Première {$displayKey}", 'Premiere', 'Lycee', $trackLabel]);
                    $stmtClass->execute([$schoolId, "Terminale {$displayKey}", 'Terminale', 'Lycee', $trackLabel]);
                }
            }

            // 4. Initialiser les matières de base pour l'établissement
            $defaultSubjects = [
                ['Mathématiques', 'MATH', '#3b82f6'],
                ['Français', 'FR', '#ef4444'],
                ['Anglais', 'ANG', '#10b981'],
                ['Histoire-Géographie', 'HG', '#f59e0b'],
                ['Sciences Physiques (PC)', 'PC', '#8b5cf6'],
                ['Sciences de la Vie et de la Terre (SVT)', 'SVT', '#14b8a6'],
                ['Philosophie', 'PHILO', '#6366f1'],
                ['Éducation Physique et Sportive', 'EPS', '#ec4899']
            ];
            $stmtSubj = $pdo->prepare("
                INSERT INTO `subjects` (`school_id`, `name`, `code`, `color`)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($defaultSubjects as $sub) {
                $stmtSubj->execute([$schoolId, $sub[0], $sub[1], $sub[2]]);
            }

            $pdo->commit();

            $tracksSummary = !empty($selectedTracks) ? implode(', ', $selectedTracks) : 'Aucun (sans Lycée)';
            Audit::log($schoolId, $directorId, 'REGISTER_SCHOOL', 'schools', $schoolId, "Création de l'établissement « {$schoolName} » ({$schoolCode}) — Cycles: " . implode(', ', $cycles) . " | Filières Lycée: {$tracksSummary}");

            return [
                'success'     => true,
                'school_id'   => $schoolId,
                'director_id' => $directorId,
                'school_code' => $schoolCode,
                'message'     => "L'établissement « {$schoolName} » et votre compte Directeur ont été créés avec succès ! Vous pouvez maintenant vous connecter."
            ];
        } catch (Exception $e) {
            $pdo->rollBack();
            return ['success' => false, 'message' => "Erreur lors de la création de l'établissement : " . $e->getMessage()];
        }
    }

    /**
     * Mise à jour des informations de l'établissement et personnalisation du logo
     */
    public static function updateSchool(int $schoolId, array $data, ?array $logoFile = null): array {
        $pdo = getDbConnection();

        $name = trim($data['name'] ?? '');
        $slogan = trim($data['slogan'] ?? '');
        $address = trim($data['address'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $website = trim($data['website'] ?? '');

        if (empty($name) || empty($address) || empty($phone) || empty($email)) {
            return ['success' => false, 'message' => "Le nom, l'adresse, le téléphone et l'e-mail de l'établissement sont obligatoires."];
        }

        // Gestion de l'upload du logo (PNG, JPG, JPEG, WEBP, SVG)
        $uploadRes = self::processLogoUpload($logoFile, 'school_' . $schoolId);
        if (!$uploadRes['success']) {
            return $uploadRes;
        }
        $logoPathToUpdate = $uploadRes['path'];

        try {
            if ($logoPathToUpdate !== null) {
                $stmt = $pdo->prepare("
                    UPDATE `schools`
                    SET `name` = ?, `slogan` = ?, `address` = ?, `phone` = ?, `email` = ?, `website` = ?, `logo_path` = ?
                    WHERE `id` = ?
                ");
                $stmt->execute([$name, $slogan, $address, $phone, $email, $website, $logoPathToUpdate, $schoolId]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE `schools`
                    SET `name` = ?, `slogan` = ?, `address` = ?, `phone` = ?, `email` = ?, `website` = ?
                    WHERE `id` = ?
                ");
                $stmt->execute([$name, $slogan, $address, $phone, $email, $website, $schoolId]);
            }

            // Rafraîchir la session si c'est l'école active
            if (isset($_SESSION['mboolo_school']) && $_SESSION['mboolo_school']['id'] == $schoolId) {
                $_SESSION['mboolo_school'] = self::getSchoolById($schoolId);
            }

            $actorId = Auth::id();
            if (!$actorId) {
                $stmtDir = $pdo->prepare("SELECT id FROM `users` WHERE `school_id` = ? AND `role` = 'directeur' AND `is_active` = 1 LIMIT 1");
                $stmtDir->execute([$schoolId]);
                $actorId = (int)$stmtDir->fetchColumn() ?: 0;
            }

            Audit::log($schoolId, $actorId, 'UPDATE_SCHOOL_SETTINGS', 'schools', $schoolId, "Mise à jour des coordonnées et de l'identité visuelle");

            return ['success' => true, 'message' => "Les informations et l'identité visuelle de l'établissement ont été mises à jour avec succès."];

        } catch (Exception $e) {
            return ['success' => false, 'message' => "Erreur lors de la mise à jour : " . $e->getMessage()];
        }
    }

    /**
     * Vérifie que l'utilisateur est bien le Directeur actif de l'école et que son mot de passe est exact
     */
    private static function verifyDirectorPassword(int $schoolId, int $directorId, string $password): array {
        if (empty($password)) {
            return ['success' => false, 'message' => "Veuillez saisir votre mot de passe Directeur pour confirmer cette action."];
        }

        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT id, password_hash, first_name, last_name FROM `users` WHERE `id` = ? AND `school_id` = ? AND `role` = 'directeur' AND `is_active` = 1 LIMIT 1");
        $stmt->execute([$directorId, $schoolId]);
        $director = $stmt->fetch();

        if (!$director || !password_verify($password, $director['password_hash'])) {
            return ['success' => false, 'message' => "Mot de passe Directeur incorrect. Opération annulée."];
        }

        return ['success' => true, 'director' => $director];
    }

    /**
     * Désactiver / déconnecter un établissement (is_active = 0) sans supprimer ses données
     */
    public static function deactivateSchool(int $schoolId, int $directorId, string $password): array {
        $check = self::verifyDirectorPassword($schoolId, $directorId, $password);
        if (!$check['success']) {
            return $check;
        }

        $pdo = getDbConnection();
        try {
            $school = self::getSchoolById($schoolId);
            if (!$school) {
                return ['success' => false, 'message' => "Établissement introuvable."];
            }

            Audit::log($schoolId, $directorId, 'DEACTIVATE_SCHOOL', 'schools', $schoolId, "Désactivation de l'établissement « {$school['name']} » par le Directeur");

            $stmt = $pdo->prepare("UPDATE `schools` SET `is_active` = 0 WHERE `id` = ?");
            $stmt->execute([$schoolId]);

            return ['success' => true, 'message' => "L'établissement « {$school['name']} » a été désactivé et déconnecté. Aucun utilisateur ne peut plus y accéder."];
        } catch (Exception $e) {
            return ['success' => false, 'message' => "Erreur lors de la désactivation : " . $e->getMessage()];
        }
    }

    /**
     * Supprimer définitivement un établissement et toutes ses données associées (ON DELETE CASCADE)
     */
    public static function deleteSchoolPermanently(int $schoolId, int $directorId, string $password, string $confirmText): array {
        if (strtoupper(trim($confirmText)) !== 'SUPPRIMER') {
            return ['success' => false, 'message' => "Veuillez taper exactement « SUPPRIMER » pour confirmer la suppression définitive."];
        }

        $check = self::verifyDirectorPassword($schoolId, $directorId, $password);
        if (!$check['success']) {
            return $check;
        }

        $pdo = getDbConnection();
        try {
            $school = self::getSchoolById($schoolId);
            if (!$school) {
                return ['success' => false, 'message' => "Établissement introuvable."];
            }

            $logoPath = $school['logo_path'] ?? null;

            $stmt = $pdo->prepare("DELETE FROM `schools` WHERE `id` = ?");
            $stmt->execute([$schoolId]);

            // Nettoyer le fichier logo personnalisé s'il existe
            if (!empty($logoPath) && strpos($logoPath, 'uploads/logos/') === 0) {
                $fullLogoPath = __DIR__ . '/../public/' . $logoPath;
                if (file_exists($fullLogoPath) && is_file($fullLogoPath)) {
                    @unlink($fullLogoPath);
                }
            }

            return ['success' => true, 'message' => "L'établissement « {$school['name']} » et toutes ses données ont été supprimés définitivement."];
        } catch (Exception $e) {
            return ['success' => false, 'message' => "Erreur lors de la suppression : " . $e->getMessage()];
        }
    }
}
