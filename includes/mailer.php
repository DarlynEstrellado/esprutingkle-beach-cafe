<?php
/**
 * Esprutingkle Beach Cafe - Gmail Mailer (HTTPS Gmail Bridge + SMTP + Local Preview Logger)
 *
 * Delivery priority:
 * 1. GMAIL_WEBHOOK_URL (HTTPS port 443 Google Apps Script Bridge — works 100% on Railway Free/Trial!)
 * 2. Direct Gmail SMTP (STARTTLS 587 / SSL 465 — works on XAMPP localhost & VPS)
 * 3. Local Preview Mode (logs OTP to `email_logs` and returns preview for instant testing)
 */

require_once __DIR__ . '/../config/db.php';

class Mailer {
    public static function sendOtp(string $toGmail, string $fullName, string $otp, string $purpose = 'Account Verification'): array {
        $subject = "[$otp] Esprutingkle Beach Cafe — $purpose Code";
        $body = "Hi $fullName,\n\n"
            . "Welcome to " . APP_NAME . " (" . APP_LOCATION . ")!\n\n"
            . "Your 6-digit Gmail verification code for $purpose is:\n\n"
            . "    $otp\n\n"
            . "This code expires in " . OTP_EXPIRY_MINUTES . " minutes.\n"
            . "If you did not request this code, you can safely ignore this message.\n\n"
            . "See you by the beach,\n"
            . APP_NAME . " Team\n"
            . "Phone: " . APP_PHONE . " | Email: " . APP_EMAIL;

        $html = '<div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;background:#FFFDF5;border:2px solid #D8C18A;border-radius:16px;overflow:hidden;color:#1F3440;">'
            . '<div style="background:#1F3440;color:#FFFDF5;padding:20px 24px;text-align:center;border-bottom:3px solid #D8C18A;">'
            . '<div style="font-size:12px;letter-spacing:2px;color:#A8DADC;text-transform:uppercase;">Esprutingkle Beach Cafe</div>'
            . '<h2 style="margin:6px 0 0;font-size:20px;">' . htmlspecialchars($purpose) . '</h2>'
            . '</div>'
            . '<div style="padding:24px;text-align:center;">'
            . '<p style="margin:0 0 14px;font-size:15px;">Hi <strong>' . htmlspecialchars($fullName) . '</strong>,</p>'
            . '<p style="margin:0 0 18px;font-size:14px;color:#4E6572;">Enter this 6-digit code to verify your Gmail address:</p>'
            . '<div style="display:inline-block;background:#EFE4D3;border:2px solid #D8C18A;border-radius:12px;padding:14px 28px;font-size:32px;font-weight:800;letter-spacing:8px;color:#1F3440;">' . htmlspecialchars($otp) . '</div>'
            . '<p style="margin:18px 0 0;font-size:12px;color:#4E6572;">This code expires in ' . OTP_EXPIRY_MINUTES . ' minutes.<br>' . htmlspecialchars(APP_LOCATION) . ' • ' . htmlspecialchars(APP_PHONE) . '</p>'
            . '</div></div>';

        return self::send($toGmail, $subject, $body, $otp, $html);
    }

    public static function sendReservationNotice(string $toGmail, string $fullName, string $refCode, string $status, array $details): array {
        $statusLabel = ucwords(str_replace('_', ' ', $status));
        $subject = "Esprutingkle Beach Cafe Reservation [$refCode] — $statusLabel";
        $feeLine = isset($details['consumable_fee'])
            ? "Space Consumable Fee: PHP " . number_format((float)$details['consumable_fee'], 2) . "\n"
            : "";
        $preorderLine = isset($details['preorder_total'])
            ? "Pre-Order Food Total: PHP " . number_format((float)$details['preorder_total'], 2) . "\n"
            : "";
        $totalLine = isset($details['total_amount_due'])
            ? "Estimated Total Amount to Pay: PHP " . number_format((float)$details['total_amount_due'], 2) . "\n"
            : "";

        $body = "Hi $fullName,\n\n"
            . "Your reservation at " . APP_NAME . " is currently: $statusLabel.\n\n"
            . "Reference Code: $refCode\n"
            . "Area / Spot: " . ($details['zone_name'] ?? 'Beach Cafe') . "\n"
            . "Date: " . ($details['reservation_date'] ?? '') . "\n"
            . "Time Slot: " . ($details['time_slot'] ?? '') . "\n"
            . "Guests: " . ($details['guests_count'] ?? 1) . "\n"
            . $preorderLine . $feeLine . $totalLine
            . (!empty($details['admin_notes']) ? "Cafe Note: " . $details['admin_notes'] . "\n" : "")
            . "\nLocation: " . APP_LOCATION . "\n"
            . "Contact: " . APP_PHONE . "\n\n"
            . "Warm tropical regards,\n" . APP_NAME;

        return self::send($toGmail, $subject, $body, null, null);
    }

    public static function send(string $to, string $subject, string $body, ?string $otp = null, ?string $htmlBody = null): array {
        $mode = 'local_preview';
        $status = 'logged';
        $errorMsg = null;

        if (defined('GMAIL_WEBHOOK_URL') && GMAIL_WEBHOOK_URL !== '') {
            $mode = 'smtp';
            try {
                self::sendViaGmailWebhook($to, $subject, $body, $htmlBody);
                $status = 'sent';
            } catch (Throwable $e) {
                $status = 'failed';
                $errorMsg = $e->getMessage();
            }
        } elseif (SMTP_ENABLED && SMTP_USERNAME !== '' && SMTP_PASSWORD !== '') {
            $mode = 'smtp';
            try {
                self::sendViaSmtp($to, $subject, $body);
                $status = 'sent';
            } catch (Throwable $e) {
                $status = 'failed';
                $errorMsg = $e->getMessage();
            }
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO email_logs (recipient_email, subject, body_text, otp_code, delivery_mode, status, error_message)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$to, $subject, $body, $otp, $mode, $status, $errorMsg]);
        } catch (Throwable $e) {
            // Do not crash auth flow if email logging fails
        }

        return [
            'mode'   => $mode,
            'status' => $status,
            'error'  => $errorMsg,
        ];
    }

    /**
     * Send directly through user's Gmail via HTTPS Google Apps Script Web App (port 443 — works on Railway!)
     */
    private static function sendViaGmailWebhook(string $to, string $subject, string $body, ?string $htmlBody = null): void {
        $payload = json_encode([
            'secret'  => GMAIL_WEBHOOK_SECRET,
            'to'      => $to,
            'subject' => $subject,
            'body'    => $body,
            'html'    => $htmlBody,
            'name'    => SMTP_FROM_NAME,
        ], JSON_UNESCAPED_UNICODE);

        if (function_exists('curl_init')) {
            $ch = curl_init(GMAIL_WEBHOOK_URL);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_TIMEOUT        => 15,
            ]);
            $response = curl_exec($ch);
            $curlErr = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response === false) {
                throw new RuntimeException('Gmail webhook network error: ' . $curlErr);
            }
            if ($httpCode < 200 || $httpCode >= 300) {
                throw new RuntimeException("Gmail webhook returned HTTP $httpCode.");
            }
            $decoded = json_decode($response, true);
            if (is_array($decoded) && isset($decoded['ok']) && !$decoded['ok']) {
                throw new RuntimeException('Gmail webhook error: ' . ($decoded['error'] ?? 'Unknown error'));
            }
            return;
        }

        // Fallback if cURL extension is unavailable
        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\n",
                'content'       => $payload,
                'timeout'       => 15,
                'ignore_errors' => true,
            ],
        ]);
        $response = @file_get_contents(GMAIL_WEBHOOK_URL, false, $ctx);
        if ($response === false) {
            throw new RuntimeException('Could not reach Gmail HTTPS webhook.');
        }
    }

    /**
     * Pure PHP STARTTLS SMTP client for Gmail (smtp.gmail.com:587)
     */
    private static function sendViaSmtp(string $to, string $subject, string $body): void {
        $sslOpts = [
            'verify_peer'      => true,
            'verify_peer_name' => true,
            'peer_name'        => SMTP_HOST,
            'SNI_enabled'      => true,
        ];
        if (file_exists('C:\\xampp\\apache\\bin\\curl-ca-bundle.crt')) {
            $sslOpts['cafile'] = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
        }
        $context = stream_context_create(['ssl' => $sslOpts]);

        $socket = @stream_socket_client(
            'tcp://' . SMTP_HOST . ':' . SMTP_PORT,
            $errno,
            $errstr,
            8,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!$socket) {
            throw new RuntimeException("SMTP connect failed: $errstr ($errno). Note: Railway Trial blocks outbound SMTP port 587 — use ESP_GMAIL_WEBHOOK_URL (HTTPS) for Railway.");
        }

        stream_set_timeout($socket, 10);
        $expect = function (array $codes) use ($socket): string {
            $resp = '';
            while ($line = fgets($socket, 515)) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            $code = (int)substr($resp, 0, 3);
            if (!in_array($code, $codes, true)) {
                throw new RuntimeException("SMTP unexpected response: " . trim($resp));
            }
            return $resp;
        };

        $cmd = function (string $command, array $codes) use ($socket, $expect): string {
            fwrite($socket, $command . "\r\n");
            return $expect($codes);
        };

        $expect([220]);
        $cmd('EHLO localhost', [250]);
        $cmd('STARTTLS', [220]);

        $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        if (!@stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
            fclose($socket);
            throw new RuntimeException('Failed to enable TLS encryption for Gmail SMTP.');
        }

        $username = trim(SMTP_USERNAME);
        $appPassword = preg_replace('/\s+/', '', SMTP_PASSWORD);

        $cmd('EHLO localhost', [250]);
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($username), [334]);
        $cmd(base64_encode($appPassword), [235]);

        $fromEmail = $username;
        $cmd('MAIL FROM:<' . $fromEmail . '>', [250]);
        $cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $cmd('DATA', [354]);

        $headers = [
            'From: ' . SMTP_FROM_NAME . ' <' . $fromEmail . '>',
            'Reply-To: ' . APP_EMAIL,
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Date: ' . date('r'),
        ];

        $message = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n.", "\n..", str_replace("\r\n", "\n", $body)) . "\r\n.";
        $cmd($message, [250]);
        $cmd('QUIT', [221]);
        fclose($socket);
    }
}
