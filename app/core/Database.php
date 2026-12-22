<?php
/**
 * ASTO FABRIKASI - Centralized MySQLi Database Wrapper
 */

if (!defined('DB_ACCESS')) {
    define('DB_ACCESS', true);
}

require_once dirname(__DIR__) . '/config/database.php';

class Database
{
    public const PARAM_INT = 1;

    private $conn;
    private $rawQuery = '';
    private $params = [];
    private $stmt = null;
    private $lastResult = null;
    private $affectedRows = 0;
    private $numRows = 0;
    private $lastError = '';
    private $lastErrno = 0;

    public function __construct()
    {
        $this->conn = get_db_connection();
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function getLastErrno(): int
    {
        return $this->lastErrno;
    }

    public function query($query)
    {
        $this->rawQuery = $query;
        $this->params = [];
        $this->stmt = null;
        $this->lastResult = null;
        $this->affectedRows = 0;
        $this->numRows = 0;
        $this->lastError = '';
        $this->lastErrno = 0;
    }

    public function bind($param, $value, $type = null)
    {
        $name = ':' . ltrim((string) $param, ':');
        $this->params[$name] = [
            'value' => $value,
            'type'  => $type,
        ];
    }

    public function execute()
    {
        $orderedValues = [];
        $types = '';

        // Ganti :param hanya di luar literal string SQL ('...') agar format seperti '%H:%i' tetap aman
        $sql = preg_replace_callback("/'[^']*'|\\\\'|\"[^\"]*\"|:([a-zA-Z0-9_]+)/", function ($matches) use (&$orderedValues, &$types) {
            if (empty($matches[1])) {
                return $matches[0];
            }

            $key = ':' . $matches[1];
            if (array_key_exists($key, $this->params)) {
                $val = $this->params[$key]['value'];
                $explicitType = $this->params[$key]['type'];

                $orderedValues[] = $val;
                if ($explicitType !== null && (string) $explicitType === (string) self::PARAM_INT) {
                    $types .= 'i';
                } elseif (is_int($val)) {
                    $types .= 'i';
                } elseif (is_float($val)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            } else {
                $orderedValues[] = null;
                $types .= 's';
            }
            return '?';
        }, $this->rawQuery);

        $this->stmt = $this->conn->prepare($sql);
        if (!$this->stmt) {
            $this->lastErrno = (int) $this->conn->errno;
            $this->lastError = (string) $this->conn->error;
            error_log('Asto Fabrikasi DB prepare failed: [' . $this->lastErrno . '] ' . $this->lastError . ' | SQL: ' . $sql);
            return false;
        }

        if (!empty($orderedValues)) {
            $this->stmt->bind_param($types, ...$orderedValues);
        }

        $success = $this->stmt->execute();
        if (!$success) {
            $this->lastErrno = (int) $this->stmt->errno;
            $this->lastError = (string) $this->stmt->error;
            error_log('Asto Fabrikasi DB execute failed: [' . $this->lastErrno . '] ' . $this->lastError . ' | SQL: ' . $sql);
            $this->stmt->close();
            $this->stmt = null;
            return false;
        }

        $this->affectedRows = (int) $this->stmt->affected_rows;
        $result = method_exists($this->stmt, 'get_result') ? $this->stmt->get_result() : false;
        if ($result instanceof mysqli_result) {
            $this->lastResult = $result;
            $this->numRows = (int) $result->num_rows;
        } else {
            $this->stmt->close();
            $this->stmt = null;
        }

        return true;
    }

    public function resultSet()
    {
        if (!$this->execute()) {
            return [];
        }
        $rows = [];
        if ($this->lastResult instanceof mysqli_result) {
            $rows = $this->lastResult->fetch_all(MYSQLI_ASSOC);
            $this->lastResult->free();
            $this->lastResult = null;
        }
        if ($this->stmt instanceof mysqli_stmt) {
            $this->stmt->close();
            $this->stmt = null;
        }
        return $rows;
    }

    public function single()
    {
        if (!$this->execute()) {
            return false;
        }
        $row = false;
        if ($this->lastResult instanceof mysqli_result) {
            $row = $this->lastResult->fetch_assoc() ?: false;
            $this->lastResult->free();
            $this->lastResult = null;
        }
        if ($this->stmt instanceof mysqli_stmt) {
            $this->stmt->close();
            $this->stmt = null;
        }
        return $row;
    }

    public function rowCount()
    {
        if ($this->numRows > 0) {
            return $this->numRows;
        }
        return $this->affectedRows;
    }

    public function lastInsertId()
    {
        return (string) $this->conn->insert_id;
    }

    public function getConnection(): mysqli
    {
        return $this->conn;
    }

    public function beginTransaction()
    {
        return $this->conn->begin_transaction();
    }

    public function commit()
    {
        return $this->conn->commit();
    }

    public function rollBack()
    {
        return $this->conn->rollback();
    }
}
