<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use App\Exceptions\DatabaseException;

/**
 * PDO database wrapper enforcing prepared statements, UTF-8, and transactions.
 */
final class Database
{
    /** @var array<string, mixed> */
    private array $config;

    private ?PDO $pdo = null;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function connection(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $driver = strtolower((string) ($this->config['driver'] ?? 'mysql'));
        $options = $this->config['options'] ?? [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            if ($driver === 'sqlite') {
                $path = (string) ($this->config['sqlite_path'] ?? ':memory:');
                $dsn = 'sqlite:' . $path;
                $this->pdo = new PDO($dsn, null, null, $options);
                $this->pdo->exec('PRAGMA foreign_keys = ON;');
            } else {
                $host = (string) ($this->config['host'] ?? '127.0.0.1');
                $port = (int) ($this->config['port'] ?? 3306);
                $dbname = (string) ($this->config['database'] ?? '');
                $charset = (string) ($this->config['charset'] ?? 'utf8mb4');
                $username = (string) ($this->config['username'] ?? '');
                $password = (string) ($this->config['password'] ?? '');

                if ($dbname === '' || $username === '') {
                    throw new DatabaseException('Database configuration is missing (DB_DATABASE or DB_USERNAME in .env).', 500);
                }

                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);
                $this->pdo = new PDO($dsn, $username, $password, $options);
                try {
                    $this->pdo->exec("SET time_zone = '+00:00'");
                } catch (PDOException $ignored) {
                    // Some shared MySQL hosts restrict session time_zone writes; app already operates in UTC via PHP.
                }
            }
        } catch (DatabaseException $e) {
            throw $e;
        } catch (PDOException $e) {
            throw new DatabaseException('Database connection failed.', 500, $e);
        }

        return $this->pdo;
    }

    public function isConnected(): bool
    {
        return $this->pdo instanceof PDO;
    }

    public function ping(): bool
    {
        try {
            $stmt = $this->connection()->query('SELECT 1');
            return $stmt !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->connection()->prepare($sql);
            foreach ($params as $key => $value) {
                $paramIndex = is_int($key) ? $key + 1 : $key;
                if (is_int($value)) {
                    $type = PDO::PARAM_INT;
                } elseif (is_bool($value)) {
                    $type = PDO::PARAM_BOOL;
                } elseif ($value === null) {
                    $type = PDO::PARAM_NULL;
                } else {
                    $type = PDO::PARAM_STR;
                }
                $stmt->bindValue($paramIndex, $value, $type);
            }
            $stmt->execute();
            return $stmt;
        } catch (PDOException $e) {
            throw new DatabaseException('Database query execution failed.', 500, $e);
        }
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function lastInsertId(): string
    {
        return $this->connection()->lastInsertId();
    }

    /**
     * @param callable(Database): mixed $callback
     * @return mixed
     */
    public function transaction(callable $callback)
    {
        $pdo = $this->connection();
        $started = !$pdo->inTransaction();

        if ($started) {
            $pdo->beginTransaction();
        }

        try {
            $result = $callback($this);
            if ($started && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if ($started && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function driver(): string
    {
        return strtolower((string) ($this->config['driver'] ?? 'mysql'));
    }
}
