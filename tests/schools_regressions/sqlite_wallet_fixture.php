<?php
// Synthetic, connection-local SQLite adapter; never boot application/config/database.php.
// Translate only the two MySQL insert forms exercised by the real wallet model.
class WalletMemoryDb
{
    private $pdo, $selected = '*', $affected = 0;
    function __construct() {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE wa_ai_wallet (branch_id INTEGER PRIMARY KEY, paise INTEGER NOT NULL)');
        $this->pdo->exec("CREATE TABLE wa_ai_transactions (id INTEGER PRIMARY KEY AUTOINCREMENT, branch_id INTEGER NOT NULL, reference TEXT NOT NULL UNIQUE, paise INTEGER NOT NULL, state TEXT NOT NULL, mode TEXT NOT NULL DEFAULT '', created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $this->pdo->exec('CREATE TABLE wa_ai_cashfree (id INTEGER PRIMARY KEY, mode TEXT NOT NULL, credentials TEXT NOT NULL)');
    }
    private function identifier($s) {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/D', $s)) throw new Exception('Invalid fixture identifier');
        return $s;
    }
    function query($sql, $values = []) {
        $sql = str_replace('INSERT IGNORE INTO', 'INSERT OR IGNORE INTO', $sql);
        $sql = str_replace('ON DUPLICATE KEY UPDATE paise=paise+VALUES(paise)',
            'ON CONFLICT(branch_id) DO UPDATE SET paise=paise+excluded.paise', $sql);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($values);
        $this->affected = $stmt->rowCount();
        return new WalletMemoryRows($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    function select($s) { $this->selected = $this->identifier($s); return $this; }
    function get_where($table, $where) {
        $clauses = [];
        foreach ($where as $key => $value) $clauses[] = $this->identifier($key).'=?';
        $sql = 'SELECT '.$this->selected.' FROM '.$this->identifier($table).' WHERE '.implode(' AND ', $clauses);
        $this->selected = '*';
        return $this->query($sql, array_values($where));
    }
    private function write($verb, $table, $row) {
        $keys = array_map([$this, 'identifier'], array_keys($row));
        return $this->query($verb.' INTO '.$this->identifier($table).' ('.implode(',', $keys).') VALUES ('.implode(',', array_fill(0, count($keys), '?')).')', array_values($row));
    }
    function insert($t, $r) { return $this->write('INSERT', $t, $r); }
    function replace($t, $r) { return $this->write('INSERT OR REPLACE', $t, $r); }
    function update($table, $row, $where) {
        $set = $clauses = [];
        foreach ($row as $key => $v) $set[] = $this->identifier($key).'=?';
        foreach ($where as $key => $v) $clauses[] = $this->identifier($key).'=?';
        return $this->query('UPDATE '.$this->identifier($table).' SET '.implode(',', $set).' WHERE '.implode(' AND ', $clauses), array_merge(array_values($row), array_values($where)));
    }
    function count_all($t) { return (int)$this->query('SELECT COUNT(*) AS n FROM '.$this->identifier($t))->row('n'); }
    function affected_rows() { return $this->affected; }
    function trans_begin() { return $this->pdo->beginTransaction(); }
    function trans_status() { return true; }
    function trans_commit() { return $this->pdo->commit(); }
    function trans_rollback() { return $this->pdo->rollBack(); }
}
class WalletMemoryRows
{
    private $rows;
    function __construct($rows) { $this->rows = $rows; }
    function row_array() { return $this->rows[0] ?? []; }
    function row($key) { return $this->rows[0][$key] ?? null; }
}
