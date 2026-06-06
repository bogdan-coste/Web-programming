<?php
/**
 * Database Setup Script for SQLite
 * 
 * Creates all tables in data/pms.db and seeds default users/projects.
 * Run: php setup.php  (or visit /setup.php in browser)
 */

require_once __DIR__ . '/config/database.php';

try {
    $pdo = getDatabase();
    echo "[OK] Connected to SQLite database at '" . DB_SQLITE_PATH . "'.\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            full_name TEXT DEFAULT NULL,
            role TEXT NOT NULL DEFAULT 'user' CHECK(role IN ('admin', 'teacher', 'student', 'user')),
            profile_picture TEXT DEFAULT NULL,
            bio TEXT DEFAULT NULL,
            department TEXT DEFAULT NULL,
            phone TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "[OK] 'users' table ready.\n";

    // -------------------------------------------------------
    // 2. projects table
    // -------------------------------------------------------
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            project_name TEXT NOT NULL,
            description TEXT DEFAULT NULL,
            priority TEXT NOT NULL DEFAULT 'med' CHECK(priority IN ('low', 'med', 'high')),
            status TEXT NOT NULL DEFAULT 'activ' CHECK(status IN ('activ', 'inactiv', 'in_lucru')),
            reference_code TEXT DEFAULT NULL,
            version INTEGER DEFAULT 1,
            team_members INTEGER DEFAULT 1,
            department TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    echo "[OK] 'projects' table ready.\n";

    // -------------------------------------------------------
    // 3. resource_requests table
    // -------------------------------------------------------
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS resource_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER DEFAULT NULL,
            nume_solicitant TEXT NOT NULL,
            telefon_contact TEXT DEFAULT NULL,
            email_contact TEXT NOT NULL,
            url_referinta TEXT DEFAULT NULL,
            departament TEXT DEFAULT NULL,
            res_hw INTEGER DEFAULT 0,
            res_sw INTEGER DEFAULT 0,
            res_bg INTEGER DEFAULT 0,
            cost_estimat REAL DEFAULT NULL,
            perioada_luna TEXT DEFAULT NULL,
            justificare TEXT DEFAULT NULL,
            prioritate TEXT DEFAULT 'normal' CHECK(prioritate IN ('urgent', 'normal')),
            proiect_dest TEXT DEFAULT NULL,
            data_limita TEXT DEFAULT NULL,
            ora_sedinta TEXT DEFAULT NULL,
            documentatie TEXT DEFAULT NULL,
            temporar TEXT DEFAULT 'nu' CHECK(temporar IN ('da', 'nu')),
            impact INTEGER DEFAULT 5,
            culoare_cod TEXT DEFAULT '#3b82f6',
            pin_confirmare TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    echo "[OK] 'resource_requests' table ready.\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS feedback (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER DEFAULT NULL,
            nume_feedback TEXT DEFAULT NULL,
            email_feedback TEXT NOT NULL,
            tel_feedback TEXT DEFAULT NULL,
            url_eroare TEXT DEFAULT NULL,
            tip_mesaj TEXT DEFAULT 'bug' CHECK(tip_mesaj IN ('bug', 'sugestie', 'intrebare')),
            browser TEXT DEFAULT NULL,
            tag_search TEXT DEFAULT NULL,
            subiect_mesaj TEXT DEFAULT NULL,
            mesaj_detaliat TEXT DEFAULT NULL,
            data_incident TEXT DEFAULT NULL,
            ora_incident TEXT DEFAULT NULL,
            luna_abonament TEXT DEFAULT NULL,
            os TEXT DEFAULT 'windows',
            repro TEXT DEFAULT 'nu' CHECK(repro IN ('da', 'nu')),
            satisfactie INTEGER DEFAULT 8,
            severitate INTEGER DEFAULT 3,
            screenshot TEXT DEFAULT NULL,
            culoare_eroare TEXT DEFAULT '#ff0000',
            cod_anonim TEXT DEFAULT NULL,
            acord_contact INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    echo "[OK] 'feedback' table ready.\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS remember_tokens (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            token_hash TEXT NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_token ON remember_tokens(token_hash)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user ON remember_tokens(user_id)");
    echo "[OK] 'remember_tokens' table ready.\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activity_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            action TEXT NOT NULL,
            details TEXT,
            ip_address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "[OK] 'activity_log' table ready.\n";


    $pdo->exec("
        CREATE TABLE IF NOT EXISTS uploaded_files (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            file_name TEXT NOT NULL,
            file_path TEXT NOT NULL,
            mime_type TEXT,
            file_size INTEGER,
            uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "[OK] 'uploaded_files' table ready.\n";

    $check = $pdo->query("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
    if (!$check->fetch()) {
        $hash = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, department, bio, phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@pms.local', $hash, 'Administrator', 'admin', 'IT Department', 'System administrator account.', '0700000000']);
        echo "[OK] Default admin user created (username: admin, password: admin123).\n";
    } else {
        echo "[OK] Admin user already exists.\n";
    }

    $check = $pdo->query("SELECT id FROM users WHERE username = 'teacher1' LIMIT 1");
    if (!$check->fetch()) {
        $hash = password_hash('teacher123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, department, bio, phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['teacher1', 'teacher1@pms.local', $hash, 'Prof. Andrei Popescu', 'teacher', 'IT Department', 'Senior software engineering professor.', '0711111111']);
        echo "[OK] Demo teacher created (username: teacher1, password: teacher123).\n";
    } else {
        echo "[OK] Teacher user already exists.\n";
    }

    $check = $pdo->query("SELECT id FROM users WHERE username = 'student1' LIMIT 1");
    if (!$check->fetch()) {
        $hash = password_hash('student123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, department, bio, phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['student1', 'student1@pms.local', $hash, 'Bogdan Coste', 'student', 'Computer Science', 'Third year computer science student.', '0722222222']);
        echo "[OK] Demo student created (username: student1, password: student123).\n";
    } else {
        echo "[OK] Student user already exists.\n";
    }

    $userCheck = $pdo->query("SELECT id FROM users WHERE username = 'student1' LIMIT 1");
    $studentRow = $userCheck->fetch();
    if ($studentRow) {
        $uid = $studentRow['id'];
        $projCheck = $pdo->query("SELECT COUNT(*) AS cnt FROM projects WHERE user_id = " . (int)$uid);
        $cnt = $projCheck->fetch()['cnt'];
        if ($cnt == 0) {
            $stmt = $pdo->prepare("INSERT INTO projects (user_id, project_name, description, priority, status, reference_code, version, team_members, department) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $projects = [
                ['Site E-commerce', 'Full-stack e-commerce platform with payment integration.', 'high', 'activ', 'PRJ-2026-001', 2, 4, 'IT'],
                ['App Mobil', 'Mobile application for Android and iOS.', 'high', 'inactiv', 'PRJ-2026-002', 1, 3, 'IT'],
                ['Mentenanță Server', 'Routine server maintenance and updates.', 'low', 'activ', 'PRJ-2026-003', 1, 2, 'IT'],
            ];
            foreach ($projects as $p) {
                $stmt->execute([$uid, $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7]]);
            }
            echo "[OK] Sample projects created for student1.\n";
        } else {
            echo "[OK] Sample projects already exist for student1.\n";
        }
    }

    echo "\n=== Database setup complete! ===\n";
    echo "Security mode: " . SECURITY_MODE . "\n";
    echo "Run the application with: php -S 127.0.0.1:8080\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
