<?php
/**
 * Configuration Messagerie / API SMTP — SCOLINK
 * Pour activer l'envoi réel d'e-mails (Gmail, Brevo, OVH, etc.) :
 * 1. Passez 'enabled' à true
 * 2. Renseignez 'admin_email' (où vous recevez les messages de support)
 * 3. Renseignez 'smtp_username' et 'smtp_password' (ex: Mot de passe d'application Gmail)
 */

function getMailConfig(): array {
    return [
        'enabled'         => filter_var(getenv('SCOLINK_MAIL_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'admin_email'     => getenv('SCOLINK_ADMIN_EMAIL') ?: 'contact@scolink.sn',
        'from_email'      => getenv('SCOLINK_FROM_EMAIL') ?: 'no-reply@scolink.sn',
        'from_name'       => 'SCOLINK Support',
        'smtp_host'       => getenv('SCOLINK_SMTP_HOST') ?: 'smtp.gmail.com',
        'smtp_port'       => (int)(getenv('SCOLINK_SMTP_PORT') ?: 587),
        'smtp_encryption' => getenv('SCOLINK_SMTP_ENCRYPTION') ?: 'tls', // 'tls' (587) ou 'ssl' (465)
        'smtp_username'   => getenv('SCOLINK_SMTP_USER') ?: '',
        'smtp_password'   => getenv('SCOLINK_SMTP_PASS') ?: '',
    ];
}
