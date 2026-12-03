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
     * Inscription complète d'un nouvel établissement et de son Directeur indépendant
     */
    public static function registerSchoolWithDirector(array $data, ?array $logoFile = null): array {
        $pdo = getDbConnection();

        // Informations de l'établissement
        $schoolName = trim($data['school_name'] ?? '');
        $schoolCode = strtoupper(preg_replace('/[^A-Za-z0-9\-_]/', '', trim($data['school_code'] ?? '')));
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

        if (empty($schoolName) || empty($schoolAddress) || empty($schoolPhone) || empty($schoolEmail)) {
            return ['success' => false, 'message' => "Veuillez renseigner le nom, l'adresse, le téléphone et l'e-mail de l'établissement."];
        }

        if (empty($firstName) || empty($lastName) || empty($username) || empty($directorEmail) || empty($password)) {
            return ['success' => false, 'message' => "Veuillez renseigner toutes les informations obligatoires du Directeur."];
        }

        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => "Les mots de passe du Directeur ne correspondent pas."];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'message' => "Le mot de passe doit comporter au moins 6 caractères."];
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

        $cycles = $data['cycles'] ?? ['Elementaire', 'College', 'Lycee'];
        if (!is_array($cycles) || empty($cycles)) {
            $cycles = ['Elementaire', 'College', 'Lycee'];
        }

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

            // 3. Initialiser les classes standards pour les cycles choisis
            $classTemplates = [
                'Elementaire' => [
                    ['CI', 'CI', null], ['CP', 'CP', null], ['CE1', 'CE1', null],
                    ['CE2', 'CE2', null], ['CM1', 'CM1', null], ['CM2', 'CM2', null]
                ],
                'College' => [
                    ['6ème A', '6eme', null], ['5ème A', '5eme', null],
                    ['4ème A', '4eme', null], ['3ème A', '3eme', null]
                ],
                'Lycee' => [
                    ['Seconde S', 'Seconde', 'Scientifique (S)'],
                    ['Seconde L', 'Seconde', 'Littéraire (L)'],
                    ['Première S2', 'Premiere', 'Scientifique (S2)'],
                    ['Première L2', 'Premiere', 'Littéraire (L2)'],
                    ['Terminale S2', 'Terminale', 'Scientifique (S2)'],
                    ['Terminale L2', 'Terminale', 'Littéraire (L2)'],
                    ['Terminale G', 'Terminale', 'Économie & Gestion (G)'],
                    ['Terminale T1', 'Terminale', 'Génie Mécanique (T1)']
                ]
            ];

            $stmtClass = $pdo->prepare("
                INSERT INTO `classes` (`school_id`, `name`, `level`, `cycle`, `track`, `academic_year`, `capacity`)
                VALUES (?, ?, ?, ?, ?, '2025-2026', 40)
            ");
            foreach ($cycles as $cycle) {
                if (isset($classTemplates[$cycle])) {
                    foreach ($classTemplates[$cycle] as $tpl) {
                        $stmtClass->execute([$schoolId, $tpl[0], $tpl[1], $cycle, $tpl[2]]);
                    }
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

            Audit::log($schoolId, $directorId, 'REGISTER_SCHOOL', 'schools', $schoolId, "Création de l'établissement « {$schoolName} » ({$schoolCode}) et de son Directeur {$firstName} {$lastName}");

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
}
