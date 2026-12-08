<?php
/**
 * Service d'Envoi d'E-mails via SMTP / TLS — SCOOLINK
 */
require_once __DIR__ . '/../config/mail.php';

class MailerService {

    public static function isConfigured(): bool {
        $cfg = getMailConfig();
        return !empty($cfg['enabled'])
            && !empty($cfg['smtp_host'])
            && !empty($cfg['smtp_username'])
            && !empty($cfg['smtp_password'])
            && filter_var($cfg['admin_email'], FILTER_VALIDATE_EMAIL);
    }

    /**
     * Envoie un e-mail HTML via socket SMTP sécurisé (TLS/SSL)
     */
    public static function send(string $to, string $subject, string $htmlBody, ?string $replyTo = null): array {
        $cfg = getMailConfig();
        if (!self::isConfigured()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Messagerie SMTP non activée.'];
        }

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Adresse destinataire invalide.'];
        }

        $host = $cfg['smtp_host'];
        $port = (int)$cfg['smtp_port'];
        $enc  = strtolower($cfg['smtp_encryption']);
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
        if (!$socket) {
            return ['success' => false, 'message' => "Connexion SMTP impossible : {$errstr} ({$errno})"];
        }

        stream_set_timeout($socket, 15);

        $readResponse = static function () use ($socket): string {
            $data = '';
            while ($line = fgets($socket, 515)) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };

        $sendCmd = static function (string $cmd, array $expectedCodes) use ($socket, $readResponse): array {
            fwrite($socket, $cmd . "\r\n");
            $resp = $readResponse();
            $code = (int)substr($resp, 0, 3);
            return ['ok' => in_array($code, $expectedCodes, true), 'code' => $code, 'resp' => trim($resp)];
        };

        try {
            $greeting = $readResponse();
            if ((int)substr($greeting, 0, 3) !== 220) {
                throw new Exception("Réponse SMTP initiale invalide : " . trim($greeting));
            }

            $ehlo = $sendCmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'scoolink.sn'), [250]);
            if (!$ehlo['ok']) {
                throw new Exception("EHLO refusé : " . $ehlo['resp']);
            }

            if ($enc === 'tls') {
                $startTls = $sendCmd('STARTTLS', [220]);
                if (!$startTls['ok']) {
                    throw new Exception("STARTTLS refusé : " . $startTls['resp']);
                }
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception("Échec de l'activation TLS.");
                }
                $ehlo2 = $sendCmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'scoolink.sn'), [250]);
                if (!$ehlo2['ok']) {
                    throw new Exception("EHLO post-TLS refusé : " . $ehlo2['resp']);
                }
            }

            $auth = $sendCmd('AUTH LOGIN', [334]);
            if (!$auth['ok']) {
                throw new Exception("AUTH LOGIN refusé : " . $auth['resp']);
            }
            $userRes = $sendCmd(base64_encode($cfg['smtp_username']), [334]);
            if (!$userRes['ok']) {
                throw new Exception("Identifiant SMTP refusé : " . $userRes['resp']);
            }
            $passRes = $sendCmd(base64_encode($cfg['smtp_password']), [235]);
            if (!$passRes['ok']) {
                throw new Exception("Mot de passe SMTP refusé : " . $passRes['resp']);
            }

            $fromEmail = $cfg['from_email'] ?: $cfg['smtp_username'];
            $mailFrom = $sendCmd('MAIL FROM:<' . $fromEmail . '>', [250]);
            if (!$mailFrom['ok']) {
                throw new Exception("MAIL FROM refusé : " . $mailFrom['resp']);
            }
            $rcptTo = $sendCmd('RCPT TO:<' . $to . '>', [250, 251]);
            if (!$rcptTo['ok']) {
                throw new Exception("RCPT TO refusé : " . $rcptTo['resp']);
            }
            $dataCmd = $sendCmd('DATA', [354]);
            if (!$dataCmd['ok']) {
                throw new Exception("DATA refusé : " . $dataCmd['resp']);
            }

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = [
                'Date: ' . date('r'),
                'From: ' . $cfg['from_name'] . ' <' . $fromEmail . '>',
                'To: <' . $to . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $headers[] = 'Reply-To: ' . $replyTo;
            }

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
            $sent = $sendCmd($payload, [250]);
            if (!$sent['ok']) {
                throw new Exception("Envoi message refusé : " . $sent['resp']);
            }

            $sendCmd('QUIT', [221]);
            fclose($socket);

            return ['success' => true, 'message' => 'E-mail envoyé avec succès.'];
        } catch (Exception $e) {
            if (is_resource($socket)) {
                fclose($socket);
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Notifie l'administrateur SCOOLINK d'une nouvelle demande d'assistance
     */
    public static function sendSupportNotification(array $ticket): array {
        $cfg = getMailConfig();
        $replyTo = filter_var($ticket['contact'] ?? '', FILTER_VALIDATE_EMAIL) ? $ticket['contact'] : null;

        $html = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:20px;border:1px solid #e2e8f0;border-radius:10px;'>
                <h2 style='color:#1e3a8a;margin-top:0;'>📩 Nouvelle demande d'assistance SCOOLINK</h2>
                <p><strong>Nom :</strong> " . htmlspecialchars($ticket['name']) . "</p>
                <p><strong>Contact (Tél/Email) :</strong> " . htmlspecialchars($ticket['contact']) . "</p>
                <p><strong>Profil :</strong> " . htmlspecialchars($ticket['role']) . "</p>
                <p><strong>Objet :</strong> " . htmlspecialchars($ticket['subject']) . "</p>
                <hr style='border:none;border-top:1px solid #e2e8f0;margin:16px 0;'>
                <p style='white-space:pre-line;'>" . nl2br(htmlspecialchars($ticket['message'])) . "</p>
            </div>
        ";

        return self::send(
            $cfg['admin_email'],
            "[SCOOLINK Support] " . $ticket['subject'],
            $html,
            $replyTo
        );
    }

    /**
     * Envoie le lien de réinitialisation de mot de passe par e-mail
     */
    public static function sendPasswordResetEmail(string $toEmail, string $firstName, string $schoolName, string $resetUrl): array {
        $html = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:20px;border:1px solid #e2e8f0;border-radius:10px;'>
                <h2 style='color:#1e3a8a;margin-top:0;'>🔑 Réinitialisation de mot de passe — SCOOLINK</h2>
                <p>Bonjour <strong>" . htmlspecialchars($firstName) . "</strong>,</p>
                <p>Vous avez demandé à réinitialiser votre mot de passe pour votre compte sur <strong>" . htmlspecialchars($schoolName) . "</strong>.</p>
                <p style='margin:24px 0;'>
                    <a href='" . htmlspecialchars($resetUrl) . "' style='background:#2563eb;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold;'>
                        Réinitialiser mon mot de passe
                    </a>
                </p>
                <p style='font-size:12px;color:#64748b;'>Ce lien est valable 30 minutes et à usage unique.</p>
            </div>
        ";

        return self::send($toEmail, "Réinitialisation de votre mot de passe SCOOLINK", $html);
    }
}
