<?php
/**
 * Esprutingkle Beach Cafe - Gmail SMTP Mailer + Local Test Inbox Logger
 * Supports live Gmail SMTP (STARTTLS port 587) with zero external packages,
 * and logs every email + OTP to `email_logs` for instant local verification testing.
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

        return self::send($toGmail, $subject, $body, $otp);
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

        return self::send($toGmail, $subject, $body, null);
    }

    public static function send(string $to, string $subject, string $body, ?string $otp = null): array {
        $mode = 'local_preview';
        $status = 'logged';
        $errorMsg = null;

        if (SMTP_ENABLED && SMTP_USERNAME !== '' && SMTP_PASSWORD !== '') {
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
            15,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!$socket) {
            throw new RuntimeException("SMTP connect failed: $errstr ($errno)");
        }

        stream_set_timeout($socket, 15);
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
