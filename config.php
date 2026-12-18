<?php
class Database
{
    private $db;
    private $servername = "db.fr-roub1.bengt.wasmernet.com";
    private $username = "user_c0206d01";
    private $password = "pw_fGUbnuyVYV1KG0B6lovq3dQUp4KA4Uw4";
    private $dbname = "ruangnada";
    private $port = "20184";

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host=$this->servername;port=$this->port;dbname=$this->dbname;charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    // Memeriksa nama tabel dan kolom
    private function validName($name)
    {
        return preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name);
    }

    // Menampilkan semua data
    public function show($tabel)
    {
        if (!$this->validName($tabel)) {
            return [];
        }

        $query = $this->db->prepare("SELECT * FROM `$tabel`");
        $query->execute();

        return $query->fetchAll();
    }

    // Mengambil data berdasarkan kondisi
    public function getWhere($tabel, $where)
    {
        if (!$this->validName($tabel) || empty($where)) {
            return [];
        }

        $conditions = [];
        $values = [];

        foreach ($where as $key => $value) {
            if (!$this->validName($key)) {
                return [];
            }

            $conditions[] = "`$key` = ?";
            $values[] = $value;
        }

        $sql = "SELECT * FROM `$tabel` WHERE " . implode(" AND ", $conditions);

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query->fetchAll();
    }

    // Mengambil satu data
    public function get($tabel, $where)
    {
        if (!$this->validName($tabel) || empty($where)) {
            return false;
        }

        $conditions = [];
        $values = [];

        foreach ($where as $key => $value) {
            if (!$this->validName($key)) {
                return false;
            }

            $conditions[] = "`$key` = ?";
            $values[] = $value;
        }

        $sql = "SELECT * FROM `$tabel` WHERE " . implode(" AND ", $conditions) . " LIMIT 1";

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query->fetch();
    }

    // Menghitung jumlah data berdasarkan kondisi
    public function countWhere($tabel, $where)
    {
        if (!$this->validName($tabel) || empty($where)) {
            return 0;
        }

        $conditions = [];
        $values = [];

        foreach ($where as $key => $value) {
            if (!$this->validName($key)) {
                return 0;
            }

            $conditions[] = "`$key` = ?";
            $values[] = $value;
        }

        $sql = "SELECT COUNT(*) FROM `$tabel` WHERE " . implode(" AND ", $conditions);

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return (int) $query->fetchColumn();
    }

    // Menghapus data
    public function del($tabel, $where)
    {
        if (!$this->validName($tabel) || empty($where)) {
            return 0;
        }

        $conditions = [];
        $values = [];

        foreach ($where as $key => $value) {
            if (!$this->validName($key)) {
                return 0;
            }

            $conditions[] = "`$key` = ?";
            $values[] = $value;
        }

        $sql = "DELETE FROM `$tabel` WHERE " . implode(" AND ", $conditions);

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query->rowCount();
    }

    // Menambahkan data
    public function insert($table, $data = [])
    {
        try {
            if (!$this->validName($table) || empty($data)) {
                return 0;
            }

            $columns = array_keys($data);

            foreach ($columns as $column) {
                if (!$this->validName($column)) {
                    return 0;
                }
            }

            $columnsString = implode("`, `", $columns);
            $placeholders = implode(", ", array_fill(0, count($data), "?"));

            $sql = "INSERT INTO `$table` (`$columnsString`) VALUES ($placeholders)";

            $query = $this->db->prepare($sql);
            $query->execute(array_values($data));

            return 1;

        } catch (PDOException $e) {
            return 0;
        }
    }

    // Memperbarui data
    public function save($tabel, $setvals = [], $condition = [])
    {
        try {
            if (!$this->validName($tabel) || empty($setvals) || empty($condition)) {
                return 0;
            }

            $set = [];
            $where = [];
            $values = [];

            foreach ($setvals as $key => $value) {
                if (!$this->validName($key)) {
                    return 0;
                }

                $set[] = "`$key` = ?";
                $values[] = $value;
            }

            foreach ($condition as $key => $value) {
                if (!$this->validName($key)) {
                    return 0;
                }

                $where[] = "`$key` = ?";
                $values[] = $value;
            }

            $sql = "UPDATE `$tabel` SET " . implode(", ", $set);
            $sql .= " WHERE " . implode(" AND ", $where);

            $query = $this->db->prepare($sql);
            $query->execute($values);

            return 1;

        } catch (PDOException $e) {
            return 0;
        }
    }

    // Menjalankan query SQL untuk mengambil data
    public function sql($sql)
    {
        $query = $this->db->prepare($sql);
        $query->execute();

        return $query->fetchAll();
    }

    // Menjalankan query perubahan data
    public function execute($sql)
    {
        try {
            $query = $this->db->prepare($sql);
            $query->execute();

            return $query->rowCount();

        } catch (PDOException $e) {
            return 0;
        }
    }
}
?>
