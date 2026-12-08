<?php
/**
 * Configuration Messagerie / API SMTP — SCOOLINK
 * Pour activer l'envoi réel d'e-mails (Gmail, Brevo, OVH, etc.) :
 * 1. Passez 'enabled' à true
 * 2. Renseignez 'admin_email' (où vous recevez les messages de support)
 * 3. Renseignez 'smtp_username' et 'smtp_password' (ex: Mot de passe d'application Gmail)
 */

function getMailConfig(): array {
    return [
        'enabled'         => filter_var(getenv('SCOOLINK_MAIL_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'admin_email'     => getenv('SCOOLINK_ADMIN_EMAIL') ?: 'contact@scoolink.sn',
        'from_email'      => getenv('SCOOLINK_FROM_EMAIL') ?: 'no-reply@scoolink.sn',
        'from_name'       => 'SCOOLINK Support',
        'smtp_host'       => getenv('SCOOLINK_SMTP_HOST') ?: 'smtp.gmail.com',
        'smtp_port'       => (int)(getenv('SCOOLINK_SMTP_PORT') ?: 587),
        'smtp_encryption' => getenv('SCOOLINK_SMTP_ENCRYPTION') ?: 'tls', // 'tls' (587) ou 'ssl' (465)
        'smtp_username'   => getenv('SCOOLINK_SMTP_USER') ?: '',
        'smtp_password'   => getenv('SCOOLINK_SMTP_PASS') ?: '',
    ];
}
