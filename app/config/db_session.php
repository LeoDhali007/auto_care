<?php
declare(strict_types=1);

// Stores PHP sessions in MySQL so logins survive across serverless instances.
// Failures are logged and treated as "logged out" so public pages still load.
final class DbSessionHandler implements SessionHandlerInterface
{
    private ?PDO $pdo = null;

    // A separate connection, so session queries never reset the app's lastInsertId().
    private function conn(): PDO { return $this->pdo ??= db_connect(); }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        try {
            $q = $this->conn()->prepare('SELECT data FROM sessions WHERE id=? AND last_activity>?');
            $q->execute([$id, time() - 7200]);
            return (string)($q->fetchColumn() ?: '');
        } catch (PDOException $e) {
            error_log('Session read failed: ' . $e->getMessage());
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $q = $this->conn()->prepare('REPLACE INTO sessions(id,data,last_activity) VALUES(?,?,?)');
            $q->execute([$id, $data, time()]);
        } catch (PDOException $e) {
            error_log('Session write failed: ' . $e->getMessage());
        }
        return true;
    }

    public function destroy(string $id): bool
    {
        try {
            $this->conn()->prepare('DELETE FROM sessions WHERE id=?')->execute([$id]);
        } catch (PDOException $e) {
            error_log('Session destroy failed: ' . $e->getMessage());
        }
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $q = $this->conn()->prepare('DELETE FROM sessions WHERE last_activity<?');
            $q->execute([time() - 7200]);
            return $q->rowCount();
        } catch (PDOException $e) {
            return false;
        }
    }
}
