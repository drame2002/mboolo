<?php
/**
 * Gestion de l'Authentification et des Droits d'Accès (RBAC) — MBOOLO
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Audit.php';

class Auth {
    
    public static function user(): ?array {
        return $_SESSION['mboolo_user'] ?? null;
    }

    public static function school(): ?array {
        return $_SESSION['mboolo_school'] ?? null;
    }

    public static function check(): bool {
        return isset($_SESSION['mboolo_user']['id']);
    }

    public static function id(): ?int {
        return $_SESSION['mboolo_user']['id'] ?? null;
    }

    public static function schoolId(): ?int {
        return $_SESSION['mboolo_user']['school_id'] ?? ($_SESSION['mboolo_school']['id'] ?? null);
    }

    public static function role(): ?string {
        return $_SESSION['mboolo_user']['role'] ?? null;
    }

    public static function hasRole($roles): bool {
        if (!self::check()) return false;
        $currentRole = self::role();
        if (is_array($roles)) {
            return in_array($currentRole, $roles);
        }
        return $currentRole === $roles;
    }

    public static function requireRole($roles): void {
        if (!self::check()) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            header("Location: index.php?page=login");
            exit;
        }

        if (!self::hasRole($roles)) {
            http_response_code(403);
            die("<!DOCTYPE html><html><head><meta charset='utf-8'><title>Accès Refusé — SCOOLINK</title><style>body{font-family:sans-serif;text-align:center;padding:50px;background:#f8fafc;color:#1e293b;}</style></head><body><h1>403 — Accès Non Autorisé</h1><p>Votre rôle actuel (" . htmlspecialchars(self::role()) . ") ne vous permet pas d'accéder à cette ressource sécurisée.</p><p><a href='index.php?page=dashboard'>Retourner à mon espace</a> | <a href='index.php?page=logout'>Se déconnecter</a></p></body></html>");
        }
    }

    /**
     * Authentification utilisateur avec vérification du rôle et de l'établissement
     */
    public static function attempt(int $schoolId, string $identifier, string $password, string $role): array {
        $pdo = getDbConnection();

        // 1. Vérification établissement
        $stmtSchool = $pdo->prepare("SELECT * FROM `schools` WHERE `id` = ? AND `is_active` = 1");
        $stmtSchool->execute([$schoolId]);
        $school = $stmtSchool->fetch();

        if (!$school) {
            return ['success' => false, 'message' => "Établissement scolaire introuvable ou inactif."];
        }

        // 2. Recherche de l'utilisateur par email OU identifiant au sein de cet établissement
        $stmt = $pdo->prepare("
            SELECT * FROM `users` 
            WHERE `school_id` = ? 
              AND (`username` = ? OR `email` = ?)
              AND `is_active` = 1
            LIMIT 1
        ");
        $stmt->execute([$schoolId, $identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => "Identifiant ou adresse e-mail introuvable dans cet établissement."];
        }

        // 3. Vérification du rôle choisi
        if ($user['role'] !== $role) {
            return ['success' => false, 'message' => "Le rôle sélectionné ne correspond pas aux privilèges de ce compte."];
        }

        // 4. Vérification du mot de passe
        if (!password_verify($password, $user['password_hash'])) {
            Audit::log($schoolId, $user['id'], 'LOGIN_FAILED', 'users', $user['id'], "Tentative avec mot de passe erroné pour: {$identifier}");
            return ['success' => false, 'message' => "Mot de passe incorrect."];
        }

        // 5. Récupération des informations additionnelles si c'est un élève
        $profile = null;
        if ($user['role'] === 'eleve') {
            $stmtProf = $pdo->prepare("
                SELECT sp.*, c.name as class_name, c.level, c.cycle, c.track 
                FROM `student_profiles` sp 
                JOIN `classes` c ON sp.class_id = c.id 
                WHERE sp.user_id = ?
            ");
            $stmtProf->execute([$user['id']]);
            $profile = $stmtProf->fetch();
        }

        // 6. Enregistrement en session
        $_SESSION['mboolo_user'] = [
            'id' => $user['id'],
            'school_id' => $school['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'phone' => $user['phone'],
            'gender' => $user['gender'],
            'avatar_path' => $user['avatar_path'],
            'student_profile' => $profile
        ];

        $_SESSION['mboolo_school'] = $school;

        // 7. Audit log de connexion
        Audit::log($school['id'], $user['id'], 'LOGIN_SUCCESS', 'users', $user['id'], "Connexion réussie en tant que {$role}");

        return ['success' => true, 'user' => $user, 'school' => $school];
    }

    /**
     * Création de compte pour un nouvel utilisateur avec validation et champs spécifiques au rôle
     */
    public static function register(array $data): array {
        $pdo = getDbConnection();

        $schoolId = (int)($data['school_id'] ?? 0);
        $role = trim($data['role'] ?? '');
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';
        $firstName = trim($data['first_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $gender = $data['gender'] ?? 'M';
        $dateOfBirth = !empty($data['date_of_birth']) ? $data['date_of_birth'] : null;
        $address = trim($data['address'] ?? '');

        // Validation du rôle autorisé
        $allowedRoles = ['directeur', 'surveillant', 'professeur', 'secretaire', 'eleve', 'parent'];
        if (!in_array($role, $allowedRoles)) {
            return ['success' => false, 'message' => "Rôle utilisateur non valide."];
        }

        // Sécurité pour la création des rôles d'encadrement et administratifs (Directeur / Secrétaire / Surveillant)
        // Afin d'empêcher les accès non autorisés, un code d'habilitation ou d'autorisation établissement est exigé
        if (in_array($role, ['directeur', 'secretaire', 'surveillant'])) {
            $adminCode = trim($data['admin_access_code'] ?? '');
            if (!in_array($adminCode, ['SCOOLINK-ADMIN-SECURE', 'MBOOLO-ADMIN-SECURE', 'ECOLE-2026'], true)) {
                return [
                    'success' => false, 
                    'message' => "Code d'habilitation administrative incorrect. Seul le personnel autorisé peut créer un compte {$role}."
                ];
            }
        }

        if (empty($schoolId) || empty($username) || empty($email) || empty($password) || empty($firstName) || empty($lastName)) {
            return ['success' => false, 'message' => "Veuillez renseigner tous les champs obligatoires."];
        }

        // Vérification établissement actif
        $stmtSch = $pdo->prepare("SELECT id FROM `schools` WHERE `id` = ? AND `is_active` = 1 LIMIT 1");
        $stmtSch->execute([$schoolId]);
        if (!$stmtSch->fetch()) {
            return ['success' => false, 'message' => "L'établissement sélectionné est introuvable ou inactif."];
        }

        if (mb_strlen($firstName) < 2 || !preg_match('/\p{L}/u', $firstName)) {
            return ['success' => false, 'message' => "Le prénom est invalide (minimum 2 lettres)."];
        }
        if (mb_strlen($lastName) < 2 || !preg_match('/\p{L}/u', $lastName)) {
            return ['success' => false, 'message' => "Le nom est invalide (minimum 2 lettres)."];
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $username)) {
            return ['success' => false, 'message' => "L'identifiant de connexion doit contenir entre 4 et 30 caractères sans espaces (lettres, chiffres, '.', '_' ou '-')."];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => "L'adresse e-mail renseignée n'est pas valide."];
        }
        if ($phone !== '' && (!preg_match('/^\+?[0-9\s\-\(\)]{8,25}$/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 8)) {
            return ['success' => false, 'message' => "Le numéro de téléphone renseigné est invalide (minimum 8 chiffres)."];
        }

        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => "Les mots de passe ne correspondent pas."];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'message' => "Le mot de passe doit comporter au moins 6 caractères."];
        }

        // Vérification unicité dans l'école
        $stmtCheck = $pdo->prepare("SELECT id FROM `users` WHERE `school_id` = ? AND (`username` = ? OR `email` = ?)");
        $stmtCheck->execute([$schoolId, $username, $email]);
        if ($stmtCheck->fetch()) {
            return ['success' => false, 'message' => "Cet identifiant ou cette adresse email est déjà utilisé(e) dans cet établissement."];
        }

        // Si rôle élève : validation classe et matricule
        if ($role === 'eleve') {
            $classId = (int)($data['class_id'] ?? 0);
            $matricule = trim($data['student_matricule'] ?? '');
            
            if (empty($classId) || empty($matricule)) {
                return ['success' => false, 'message' => "Pour un élève, la classe et le matricule scolaire sont obligatoires."];
            }

            // Vérification de la classe
            $stmtC = $pdo->prepare("SELECT * FROM `classes` WHERE `id` = ? AND `school_id` = ?");
            $stmtC->execute([$classId, $schoolId]);
            $classObj = $stmtC->fetch();
            if (!$classObj) {
                return ['success' => false, 'message' => "La classe sélectionnée est invalide pour cet établissement."];
            }

            // Vérification unicité du matricule
            $stmtM = $pdo->prepare("SELECT id FROM `student_profiles` WHERE `school_id` = ? AND `student_matricule` = ?");
            $stmtM->execute([$schoolId, $matricule]);
            if ($stmtM->fetch()) {
                return ['success' => false, 'message' => "Ce matricule d'élève ({$matricule}) existe déjà dans cet établissement."];
            }
        }

        try {
            $pdo->beginTransaction();

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmtInsert = $pdo->prepare("
                INSERT INTO `users` (`school_id`, `username`, `email`, `password_hash`, `role`, `first_name`, `last_name`, `phone`, `gender`, `date_of_birth`, `address`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtInsert->execute([$schoolId, $username, $email, $hash, $role, $firstName, $lastName, $phone, $gender, $dateOfBirth, $address]);
            $newUserId = (int)$pdo->lastInsertId();

            // Création du profil spécifique élève
            if ($role === 'eleve') {
                $stmtSP = $pdo->prepare("
                    INSERT INTO `student_profiles` (`user_id`, `school_id`, `class_id`, `student_matricule`, `admission_date`)
                    VALUES (?, ?, ?, ?, CURDATE())
                ");
                $stmtSP->execute([$newUserId, $schoolId, $data['class_id'], $data['student_matricule']]);
            }

            // Rapprochement automatique du parent s'il a saisi le matricule de son enfant
            if ($role === 'parent' && !empty($data['child_matricule'])) {
                $childMatricule = trim($data['child_matricule']);
                $stmtChild = $pdo->prepare("
                    SELECT sp.user_id FROM `student_profiles` sp 
                    WHERE sp.school_id = ? AND sp.student_matricule = ?
                ");
                $stmtChild->execute([$schoolId, $childMatricule]);
                $child = $stmtChild->fetch();
                if ($child) {
                    $stmtLink = $pdo->prepare("
                        INSERT INTO `parent_students` (`school_id`, `parent_id`, `student_id`, `relationship_type`)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmtLink->execute([$schoolId, $newUserId, $child['user_id'], $data['parent_relation'] ?? 'Tuteur']);
                }
            }

            $pdo->commit();

            Audit::log($schoolId, $newUserId, 'REGISTER_SUCCESS', 'users', $newUserId, "Inscription d'un nouveau compte ({$role}) : {$username}");

            return ['success' => true, 'message' => "Votre compte a été créé avec succès ! Vous pouvez maintenant vous connecter."];

        } catch (Exception $e) {
            $pdo->rollBack();
            return ['success' => false, 'message' => "Erreur lors de la création du compte : " . $e->getMessage()];
        }
    }

    /**
     * Propose jusqu'à 4 identifiants de connexion uniques et valides à partir du prénom et nom
     */
    public static function suggestUsernames(int $schoolId, string $firstName, string $lastName, string $role = '', bool $refresh = false): array {
        $normalize = static function (string $str): string {
            $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', trim($str));
            if ($ascii === false) {
                $ascii = $str;
            }
            return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ascii));
        };

        $f = $normalize($firstName);
        $l = $normalize($lastName);

        if (strlen($f) < 1 && strlen($l) < 1) {
            return [];
        }

        $rolePrefixes = [
            'directeur'   => 'dir',
            'professeur'  => 'prof',
            'surveillant' => 'surv',
            'secretaire'  => 'sec',
        ];
        $rp = $rolePrefixes[$role] ?? '';

        $candidates = [];
        if ($f !== '' && $l !== '') {
            if (!$refresh) {
                $candidates[] = substr($f, 0, 14) . '.' . substr($l, 0, 14);
                $candidates[] = substr($f, 0, 1) . '.' . substr($l, 0, 18);
                $candidates[] = substr($f, 0, 12) . '_' . substr($l, 0, 12);
                if ($rp !== '') {
                    $candidates[] = $rp . '.' . substr($l, 0, 18);
                }
                $candidates[] = substr($f, 0, 10) . substr($l, 0, 10) . date('y');
            }

            // Variantes alternatives et numérotées (utilisées aussi lors d'une actualisation)
            $r1 = mt_rand(10, 99);
            $r2 = mt_rand(10, 99);
            $r3 = mt_rand(100, 999);
            $candidates[] = substr($l, 0, 12) . '.' . substr($f, 0, 12);
            $candidates[] = substr($f, 0, 1) . '_' . substr($l, 0, 16) . $r1;
            $candidates[] = substr($f, 0, 12) . '.' . substr($l, 0, 12) . $r2;
            $candidates[] = substr($f, 0, 10) . substr($l, 0, 1) . $r3;
            if ($rp !== '') {
                $candidates[] = $rp . '_' . substr($f, 0, 10) . $r1;
            }
            $candidates[] = substr($f, 0, 8) . '_' . substr($l, 0, 8) . date('y');
        } else {
            $base = $f !== '' ? $f : $l;
            $base = substr($base, 0, 18);
            if (!$refresh) {
                $candidates[] = $base . '.' . date('Y');
            }
            $candidates[] = $base . '_' . mt_rand(100, 999);
            $candidates[] = ($rp !== '' ? $rp . '_' : 'mbl_') . $base . mt_rand(10, 99);
            $candidates[] = $base . '.' . mt_rand(10, 99);
            $candidates[] = $base . mt_rand(1000, 9999);
        }

        // Ne garder que les identifiants conformes (4 à 30 caractères) et uniques dans la liste
        $valid = [];
        foreach ($candidates as $c) {
            if (preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $c) && !in_array($c, $valid, true)) {
                $valid[] = $c;
            }
        }

        if (empty($valid)) {
            return [];
        }

        if ($schoolId > 0) {
            $pdo = getDbConnection();
            $placeholders = implode(',', array_fill(0, count($valid), '?'));
            $stmt = $pdo->prepare("SELECT `username` FROM `users` WHERE `school_id` = ? AND `username` IN ({$placeholders})");
            $stmt->execute(array_merge([$schoolId], $valid));
            $taken = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $valid = array_values(array_diff($valid, $taken));

            // Compléter si besoin avec des variantes numérotées disponibles
            $attempts = 0;
            $seedBase = ($f !== '' && $l !== '') ? substr($f, 0, 10) . '.' . substr($l, 0, 10) : substr($f ?: $l, 0, 14);
            while (count($valid) < 4 && $attempts < 8) {
                $attempts++;
                $extra = $seedBase . mt_rand(100, 999);
                if (preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $extra) && !in_array($extra, $valid, true)) {
                    $chk = $pdo->prepare("SELECT id FROM `users` WHERE `school_id` = ? AND `username` = ? LIMIT 1");
                    $chk->execute([$schoolId, $extra]);
                    if (!$chk->fetch()) {
                        $valid[] = $extra;
                    }
                }
            }
        }

        if ($refresh && count($valid) > 4) {
            shuffle($valid);
        }

        return array_slice($valid, 0, 4);
    }

    /**
     * Demande de réinitialisation de mot de passe (Multi-Tenant)
     */
    public static function requestPasswordReset(int $schoolId, string $identifier): array {
        $identifier = trim($identifier);
        if (empty($schoolId) || empty($identifier)) {
            return ['success' => false, 'message' => "Veuillez sélectionner votre établissement et saisir votre identifiant ou e-mail."];
        }

        $pdo = getDbConnection();
        $stmtSchool = $pdo->prepare("SELECT id, name FROM `schools` WHERE `id` = ? AND `is_active` = 1 LIMIT 1");
        $stmtSchool->execute([$schoolId]);
        $school = $stmtSchool->fetch();
        if (!$school) {
            return ['success' => false, 'message' => "Établissement scolaire introuvable ou inactif."];
        }

        $stmtUser = $pdo->prepare("
            SELECT id, username, email, first_name, last_name, role
            FROM `users`
            WHERE `school_id` = ? AND (`username` = ? OR `email` = ?) AND `is_active` = 1
            LIMIT 1
        ");
        $stmtUser->execute([$schoolId, $identifier, $identifier]);
        $user = $stmtUser->fetch();

        if (!$user) {
            return ['success' => false, 'message' => "Aucun compte actif trouvé avec cet identifiant ou e-mail dans cet établissement."];
        }

        try {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);

            // Invalider les anciens jetons non utilisés pour cet utilisateur
            $pdo->prepare("UPDATE `password_resets` SET `used_at` = NOW() WHERE `user_id` = ? AND `used_at` IS NULL")->execute([$user['id']]);

            // Créer le nouveau jeton (valide 30 minutes)
            $stmtIns = $pdo->prepare("
                INSERT INTO `password_resets` (`school_id`, `user_id`, `token`, `expires_at`)
                VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))
            ");
            $stmtIns->execute([$schoolId, $user['id'], $tokenHash]);

            Audit::log($schoolId, $user['id'], 'PASSWORD_RESET_REQUEST', 'users', $user['id'], "Demande de réinitialisation de mot de passe pour {$user['username']}");

            // Masquer partiellement l'e-mail pour affichage sécurisé
            $parts = explode('@', $user['email']);
            $maskedEmail = substr($parts[0], 0, 2) . '***@' . ($parts[1] ?? '');

            return [
                'success'     => true,
                'reset_token' => $rawToken,
                'email'       => $user['email'],
                'masked_email'=> $maskedEmail,
                'first_name'  => $user['first_name'],
                'school_name' => $school['name'],
                'message'     => "Un lien de récupération valide 30 minutes a été généré pour {$maskedEmail}."
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => "Erreur lors de la génération du lien de récupération : " . $e->getMessage()];
        }
    }

    /**
     * Vérifie la validité d'un jeton de réinitialisation de mot de passe
     */
    public static function verifyResetToken(string $rawToken): ?array {
        $rawToken = trim($rawToken);
        if (strlen($rawToken) !== 64 || !ctype_xdigit($rawToken)) {
            return null;
        }

        $pdo = getDbConnection();
        $tokenHash = hash('sha256', $rawToken);

        $stmt = $pdo->prepare("
            SELECT pr.id as reset_id, pr.school_id, pr.user_id, pr.expires_at,
                   u.username, u.email, u.first_name, u.last_name, u.role,
                   s.name as school_name
            FROM `password_resets` pr
            JOIN `users` u ON pr.user_id = u.id
            JOIN `schools` s ON pr.school_id = s.id
            WHERE pr.token = ?
              AND pr.used_at IS NULL
              AND pr.expires_at > NOW()
              AND u.is_active = 1
              AND s.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Réinitialise le mot de passe à l'aide d'un jeton valide
     */
    public static function resetPasswordWithToken(string $rawToken, string $newPassword, string $confirmPassword): array {
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => "Le nouveau mot de passe doit comporter au moins 6 caractères."];
        }
        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'message' => "Les deux mots de passe ne correspondent pas."];
        }

        $resetInfo = self::verifyResetToken($rawToken);
        if (!$resetInfo) {
            return ['success' => false, 'message' => "Ce lien de réinitialisation est invalide ou a expiré. Veuillez faire une nouvelle demande."];
        }

        $pdo = getDbConnection();
        try {
            $pdo->beginTransaction();

            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE `users` SET `password_hash` = ? WHERE `id` = ? AND `school_id` = ?")
                ->execute([$newHash, $resetInfo['user_id'], $resetInfo['school_id']]);

            $pdo->prepare("UPDATE `password_resets` SET `used_at` = NOW() WHERE `id` = ?")
                ->execute([$resetInfo['reset_id']]);

            $pdo->commit();

            Audit::log($resetInfo['school_id'], $resetInfo['user_id'], 'PASSWORD_RESET_SUCCESS', 'users', $resetInfo['user_id'], "Mot de passe réinitialisé avec succès pour {$resetInfo['username']}");

            return ['success' => true, 'message' => "Votre mot de passe a été réinitialisé avec succès ! Vous pouvez maintenant vous connecter."];
        } catch (Exception $e) {
            $pdo->rollBack();
            return ['success' => false, 'message' => "Erreur lors de la réinitialisation : " . $e->getMessage()];
        }
    }

    public static function logout(): void {
        if (self::check()) {
            Audit::log(self::schoolId() ?? 1, self::id(), 'LOGOUT', 'users', self::id(), "Déconnexion de l'utilisateur");
        }
        unset($_SESSION['mboolo_user']);
        unset($_SESSION['mboolo_school']);
        session_destroy();
    }
}
