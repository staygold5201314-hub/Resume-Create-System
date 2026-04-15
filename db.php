<?php
// SQLite database file (directory created automatically if missing)
define('DB_PATH', __DIR__ . '/data/resume.sqlite');

class Database {
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $dir = dirname(DB_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $dsn = 'sqlite:' . DB_PATH;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];

            $this->conn = new PDO($dsn, null, null, $options);
            $this->conn->exec('PRAGMA foreign_keys = ON');
            $this->ensureSchema($this->conn);
        } catch (PDOException $e) {
            error_log('Database Connection Error: ' . $e->getMessage());
            $this->conn = null;
        }

        return $this->conn;
    }

    private function ensureSchema(PDO $pdo): void {
        $statements = [
            'CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE TABLE IF NOT EXISTS resumes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                resume_title VARCHAR(255) DEFAULT \'My Resume\',
                full_name VARCHAR(100),
                age INTEGER,
                gender VARCHAR(20),
                dob TEXT,
                nationality VARCHAR(50),
                ic_no VARCHAR(50),
                religion VARCHAR(50),
                height INTEGER,
                weight INTEGER,
                blood VARCHAR(10),
                license VARCHAR(255),
                image_path VARCHAR(255),
                home_address TEXT,
                email_address VARCHAR(100),
                phone_number VARCHAR(20),
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )',
            'CREATE TABLE IF NOT EXISTS work_experience (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                resume_id INTEGER NOT NULL,
                company VARCHAR(255),
                position VARCHAR(255),
                achievement TEXT,
                years VARCHAR(50),
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (resume_id) REFERENCES resumes(id) ON DELETE CASCADE
            )',
            'CREATE TABLE IF NOT EXISTS education (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                resume_id INTEGER NOT NULL,
                school VARCHAR(255),
                years VARCHAR(50),
                start_date TEXT,
                end_date TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (resume_id) REFERENCES resumes(id) ON DELETE CASCADE
            )',
            'CREATE TABLE IF NOT EXISTS resume_skills (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                resume_id INTEGER NOT NULL,
                skill VARCHAR(100),
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (resume_id) REFERENCES resumes(id) ON DELETE CASCADE
            )',
            'CREATE TABLE IF NOT EXISTS resume_languages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                resume_id INTEGER NOT NULL,
                language VARCHAR(50),
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (resume_id) REFERENCES resumes(id) ON DELETE CASCADE
            )',
        ];

        foreach ($statements as $sql) {
            $pdo->exec($sql);
        }
    }
}

$database = new Database();
$db = $database->getConnection();

?>
