<?php
if (!function_exists('checkRateLimit')) {
    function checkRateLimit(PDO $pdo, string $ip, string $action, int $maxAttempts = 20, int $windowMinutes = 10): bool {
        try {
            $windowSeconds = $windowMinutes * 60;

            $reset = $pdo->prepare(
                'DELETE FROM rate_limits WHERE action = :action AND last_attempt < (NOW() - INTERVAL :sec SECOND)'
            );
            $reset->bindValue(':action', $action, PDO::PARAM_STR);
            $reset->bindValue(':sec', $windowSeconds, PDO::PARAM_INT);
            $reset->execute();

            $stmt = $pdo->prepare(
                'SELECT id, attempts FROM rate_limits WHERE ip_address = :ip AND action = :action LIMIT 1'
            );
            $stmt->execute([':ip' => $ip, ':action' => $action]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $ins = $pdo->prepare(
                    'INSERT INTO rate_limits (ip_address, action, attempts) VALUES (:ip, :action, 1)'
                );
                $ins->execute([':ip' => $ip, ':action' => $action]);
                return true;
            }

            if ((int)$row['attempts'] >= $maxAttempts) {
                return false;
            }

            $upd = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE id = :id');
            $upd->execute([':id' => $row['id']]);
            return true;
        } catch (Throwable $e) {
            error_log('checkRateLimit error: ' . $e->getMessage());
            return true;
        }
    }
}

if (!function_exists('clearRateLimit')) {
    function clearRateLimit(PDO $pdo, string $ip, string $action): void {
        try {
            $stmt = $pdo->prepare(
                'DELETE FROM rate_limits WHERE ip_address = :ip AND action = :action'
            );
            $stmt->execute([':ip' => $ip, ':action' => $action]);
        } catch (Throwable $e) {
            error_log('clearRateLimit error: ' . $e->getMessage());
        }
    }
}
