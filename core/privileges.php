<?php
if (!function_exists('loadUserPrivileges')) {
    function loadUserPrivileges(PDO $pdo, array $user): array {
        $privileges = [];
        $roleKey = (string)($user['role'] ?? '');
        $userId = (int)($user['id'] ?? 0);

        try {
            if ($roleKey !== '') {
                $stmt = $pdo->prepare('SELECT privilege_key FROM role_privileges WHERE role_key = :role_key');
                $stmt->execute([':role_key' => $roleKey]);
                $privileges = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            }
        } catch (Throwable $e) {
            error_log('loadUserPrivileges role_privileges error: ' . $e->getMessage());
        }

        try {
            if ($userId > 0) {
                $stmt = $pdo->prepare('SELECT privilege_key, is_allowed FROM user_privileges WHERE user_id = :user_id');
                $stmt->execute([':user_id' => $userId]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $privKey = (string)$row['privilege_key'];
                    if ((int)$row['is_allowed'] === 1) {
                        $privileges[] = $privKey;
                    } else {
                        $privileges = array_values(array_diff($privileges, [$privKey]));
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('loadUserPrivileges user_privileges error: ' . $e->getMessage());
        }

        if (empty($privileges) && strtolower($roleKey) === 'admin') {
            $privileges = ['*'];
        }

        return array_values(array_unique($privileges));
    }
}
