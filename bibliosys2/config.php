<?php
// ═══════════════════════════════════════════════════════════
//  BiblioSys — config.php
//  Archivo 1 de 4 · Configuración y setup automático de BD
// ═══════════════════════════════════════════════════════════

// ── Credenciales de base de datos ─────────────────────────
//    Cambia estos valores para tu entorno (hosting / XAMPP)
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'bibliosys');
define('DB_USER', 'root');   // En hosting: tu usuario cPanel
define('DB_PASS', '');       // En hosting: tu contraseña cPanel

// ── Conexión PDO con caché de instancia ───────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = 'mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

// ── Setup automático ───────────────────────────────────────
//    Se ejecuta una sola vez: crea BD, tablas y datos semilla
function setupBiblioSys(): void {
    try {
        $pdo = new PDO(
            'mysql:host='.DB_HOST.';port='.DB_PORT.';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $pdo->exec("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` 
                    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `".DB_NAME."`");

        $pdo->exec("CREATE TABLE IF NOT EXISTS categorias (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            nombre      VARCHAR(100) NOT NULL UNIQUE,
            descripcion TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS libros (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            titulo       VARCHAR(255) NOT NULL,
            autor        VARCHAR(255) NOT NULL,
            isbn         VARCHAR(30)  UNIQUE,
            categoria_id INT,
            stock        INT          NOT NULL DEFAULT 1,
            anio         INT,
            FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
            id              INT AUTO_INCREMENT PRIMARY KEY,
            nombre          VARCHAR(150) NOT NULL,
            email           VARCHAR(150) NOT NULL UNIQUE,
            telefono        VARCHAR(30),
            fecha_registro  DATE NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS prestamos (
            id               INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id       INT NOT NULL,
            libro_id         INT NOT NULL,
            fecha_prestamo   DATE NOT NULL,
            fecha_devolucion DATE,
            estado           ENUM('activo','devuelto') NOT NULL DEFAULT 'activo',
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
            FOREIGN KEY (libro_id)   REFERENCES libros(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            username      VARCHAR(80)  NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Admin por defecto: admin / admin123
        if (!$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn()) {
            $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)")
                ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT)]);
        }

        // Datos semilla
        if (!$pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn()) {
            $ic = $pdo->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)");
            $cats = [
                ['Ciencias de la Computación','Programación, algoritmos y sistemas'],
                ['Literatura',                'Novelas, cuentos y poesía'],
                ['Matemáticas',               'Álgebra, cálculo y estadística'],
                ['Historia',                  'Historia mundial y regional'],
                ['Ciencias',                  'Física, química y biología'],
            ];
            foreach ($cats as $c) $ic->execute($c);

            $il = $pdo->prepare(
                "INSERT INTO libros (titulo, autor, isbn, categoria_id, stock, anio) VALUES (?,?,?,?,?,?)"
            );
            $hoy = date('Y-m-d');
            $il->execute(['Clean Code',                  'Robert C. Martin',         '9780132350884', 1, 3, 2008]);
            $il->execute(['El Quijote',                  'Miguel de Cervantes',       '9788491052960', 2, 2, 1605]);
            $il->execute(['Introduction to Algorithms',  'Cormen, Leiserson et al.', '9780262033848', 1, 4, 2009]);
            $il->execute(['Cien Años de Soledad',        'Gabriel García Márquez',   '9780060883287', 2, 5, 1967]);
            $il->execute(['Cálculo',                     'James Stewart',            '9786074816600', 3, 2, 2012]);
        }

    } catch (PDOException $e) {
        // Mostrar error amigable y detener ejecución
        http_response_code(500);
        $msg = $e->getMessage();
        die("<!DOCTYPE html><html><head><meta charset='utf-8'>
             <title>Error de conexión — BiblioSys</title>
             <style>body{font-family:sans-serif;padding:3rem;background:#fef2f2;}
             h2{color:#dc2626;}pre{background:#fee2e2;padding:1rem;border-radius:8px;}</style>
             </head><body>
             <h2>⚠ Error de conexión a MySQL</h2>
             <p>Verifica que XAMPP esté corriendo y los datos en <code>config.php</code> sean correctos.</p>
             <pre>$msg</pre>
             </body></html>");
    }
}

setupBiblioSys();
