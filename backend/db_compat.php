<?php
if (!class_exists('PgResultCompat')) {
    class PgResultCompat {
        private array $rows;
        private int $pos = 0;
        public int $num_rows;
        private array $colMap;

        public function __construct(array $rows, array $colMap) {
            $this->rows = $rows;
            $this->num_rows = count($rows);
            $this->colMap = $colMap;
        }

        private function normalizeRow(array $row): array {
            $out = [];
            foreach ($row as $k => $v) {
                $lk = strtolower((string)$k);
                $mapped = $this->colMap[$lk] ?? $k;
                $out[$mapped] = $v;
            }
            return $out;
        }

        public function fetch_assoc(): ?array {
            if ($this->pos >= $this->num_rows) return null;
            return $this->normalizeRow($this->rows[$this->pos++]);
        }

        public function fetch_all(int $mode = MYSQLI_ASSOC): array {
            $out = [];
            while ($r = $this->fetch_assoc()) {
                $out[] = $r;
            }
            return $out;
        }
    }

    class PgStmtCompat {
        private PDO $pdo;
        private string $sql;
        private array $params = [];
        private ?PgResultCompat $result = null;
        private array $colMap;
        public string $error = '';
        public int $num_rows = 0;
        public int $affected_rows = 0;
        public int $insert_id = 0;
        private PgMysqliCompat $parent;

        public function __construct(PDO $pdo, string $sql, array $colMap, PgMysqliCompat $parent) {
            $this->pdo = $pdo;
            $this->sql = $sql;
            $this->colMap = $colMap;
            $this->parent = $parent;
        }

        public function bind_param(string $types, mixed &...$vars): bool {
            $this->params = [];
            foreach ($vars as $v) {
                $this->params[] = $v;
            }
            return true;
        }

        public function execute(): bool {
            try {
                $stmt = $this->pdo->prepare($this->sql);
                $ok = $stmt->execute($this->params);
                $this->affected_rows = $stmt->rowCount();
                $this->parent->affected_rows = $this->affected_rows;
                if (preg_match('/^\s*INSERT\s+/i', $this->sql)) {
                    try {
                        $this->insert_id = (int)$this->pdo->lastInsertId();
                        $this->parent->insert_id = $this->insert_id;
                    } catch (Throwable $e) {
                        $this->insert_id = 0;
                    }
                }
                $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                $this->result = new PgResultCompat($rows, $this->colMap);
                $this->num_rows = $this->result->num_rows;
                return $ok;
            } catch (Throwable $e) {
                $this->error = $e->getMessage();
                $this->parent->error = $this->error;
                return false;
            }
        }

        public function get_result(): PgResultCompat {
            return $this->result ?? new PgResultCompat([], $this->colMap);
        }

        public function store_result(): bool {
            return true;
        }

        public function close(): void {}
    }

    class PgMysqliCompat {
        private PDO $pdo;
        private array $colMap;
        public string $error = '';
        public ?string $connect_error = null;
        public int $insert_id = 0;
        public int $affected_rows = 0;

        public function __construct(string $dsn, string $user, string $pass, string $schema, array $colMap) {
            $this->colMap = $colMap;
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $this->pdo->exec("SET search_path TO " . preg_replace('/[^a-z0-9_]/i', '', $schema));
        }

        public static function translateSql(string $sql): string {
            $sql = str_replace('`', '', $sql);
            $sql = preg_replace('/\bNOW\(\)\s*-\s*INTERVAL\s+(\d+)\s+(MINUTE|HOUR|DAY)S?\b/i', "NOW() - INTERVAL '$1 $2'", $sql);
            $sql = preg_replace("/DATE_FORMAT\s*\(\s*([a-zA-Z0-9_.]+)\s*,\s*'%H:00'\s*\)/i", "TO_CHAR($1, 'HH24:00')", $sql);
            $sql = preg_replace('/\bIFNULL\s*\(/i', 'COALESCE(', $sql);
            $sql = preg_replace('/\bRAND\s*\(\s*\)/i', 'RANDOM()', $sql);
            return $sql;
        }

        public function set_charset(string $charset): bool {
            return true;
        }

        public function query(string $sql): PgResultCompat|bool {
            try {
                $tSql = self::translateSql($sql);
                $stmt = $this->pdo->query($tSql);
                if ($stmt->columnCount() > 0) {
                    return new PgResultCompat($stmt->fetchAll(PDO::FETCH_ASSOC), $this->colMap);
                }
                $this->affected_rows = $stmt->rowCount();
                return true;
            } catch (Throwable $e) {
                $this->error = $e->getMessage();
                return false;
            }
        }

        public function prepare(string $sql): PgStmtCompat|false {
            $tSql = self::translateSql($sql);
            return new PgStmtCompat($this->pdo, $tSql, $this->colMap, $this);
        }

        public function real_escape_string(string $str): string {
            $q = $this->pdo->quote($str);
            return substr($q, 1, -1);
        }

        public function close(): void {}
    }
}
