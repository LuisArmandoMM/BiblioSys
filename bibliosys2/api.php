<?php
// ═══════════════════════════════════════════════════════════
//  BiblioSys — api.php
//  Archivo 2 de 4 · API REST completa (PHP + MySQL)
//  Seguridad: sesiones PHP + password_hash/verify
// ═══════════════════════════════════════════════════════════

session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

$action = $_GET['action'] ?? '';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$method = $_SERVER['REQUEST_METHOD'];
$body   = (array)(json_decode(file_get_contents('php://input'), true) ?? []);

// ── Helpers ────────────────────────────────────────────────
function ok($data = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function err(int $code, string $msg): void {
    http_response_code($code);
    echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}
function requireField(array $body, string ...$fields): void {
    foreach ($fields as $f) {
        if (empty($body[$f])) err(400, "El campo '$f' es requerido.");
    }
}

// ── Auth guard ─────────────────────────────────────────────
$public = ['login', 'logout', 'check'];
if (!in_array($action, $public, true) && empty($_SESSION['bs_user'])) {
    err(401, 'Sesión no iniciada. Inicia sesión primero.');
}

// ══════════════════════════════════════════════════════════
//  ROUTER
// ══════════════════════════════════════════════════════════
switch ($action) {

// ── Auth ───────────────────────────────────────────────────
case 'check':
    ok(['logged' => !empty($_SESSION['bs_user']), 'user' => $_SESSION['bs_user'] ?? null]);

case 'login':
    requireField($body, 'username', 'password');
    $stmt = db()->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([trim($body['username'])]);
    $admin = $stmt->fetch();
    if (!$admin || !password_verify($body['password'], $admin['password_hash'])) {
        err(401, 'Usuario o contraseña incorrectos.');
    }
    session_regenerate_id(true);
    $_SESSION['bs_user'] = $admin['username'];
    ok(['ok' => true, 'user' => $admin['username']]);

case 'logout':
    $_SESSION = [];
    session_destroy();
    ok(['ok' => true]);

// ── Stats (dashboard) ──────────────────────────────────────
case 'stats':
    $d = db();
    ok([
        'libros'           => (int)$d->query("SELECT COUNT(*) FROM libros")->fetchColumn(),
        'usuarios'         => (int)$d->query("SELECT COUNT(*) FROM usuarios")->fetchColumn(),
        'categorias'       => (int)$d->query("SELECT COUNT(*) FROM categorias")->fetchColumn(),
        'prestamos_activos'=> (int)$d->query("SELECT COUNT(*) FROM prestamos WHERE estado='activo'")->fetchColumn(),
        'prestamos_recientes' => $d->query(
            "SELECT p.id, u.nombre as usuario, l.titulo as libro,
                    p.fecha_prestamo, p.estado
             FROM prestamos p
             JOIN usuarios u ON p.usuario_id = u.id
             JOIN libros   l ON p.libro_id   = l.id
             ORDER BY p.id DESC LIMIT 5"
        )->fetchAll(),
        'stock_bajo' => $d->query(
            "SELECT l.titulo, l.autor, l.stock FROM libros l ORDER BY l.stock ASC LIMIT 5"
        )->fetchAll(),
    ]);

// ── CATEGORÍAS ─────────────────────────────────────────────
case 'categorias':
    $d = db();
    if ($method === 'GET') {
        if ($id) {
            $s = $d->prepare("SELECT * FROM categorias WHERE id = ?");
            $s->execute([$id]);
            $row = $s->fetch();
            if (!$row) err(404, 'Categoría no encontrada.');
            ok($row);
        }
        ok($d->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll());
    }
    if ($method === 'POST') {
        requireField($body, 'nombre');
        try {
            $d->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)")
              ->execute([trim($body['nombre']), $body['descripcion'] ?? null]);
            ok(['id' => (int)$d->lastInsertId(), 'ok' => true], 201);
        } catch (PDOException $e) { err(409, 'Ya existe una categoría con ese nombre.'); }
    }
    if ($method === 'PUT') {
        if (!$id) err(400, 'ID requerido.');
        requireField($body, 'nombre');
        $s = $d->prepare("UPDATE categorias SET nombre=?, descripcion=? WHERE id=?");
        $s->execute([trim($body['nombre']), $body['descripcion'] ?? null, $id]);
        if (!$s->rowCount()) err(404, 'Categoría no encontrada.');
        ok(['ok' => true]);
    }
    if ($method === 'DELETE') {
        if (!$id) err(400, 'ID requerido.');
        $s = $d->prepare("DELETE FROM categorias WHERE id=?");
        $s->execute([$id]);
        if (!$s->rowCount()) err(404, 'Categoría no encontrada.');
        ok(['ok' => true]);
    }
    err(405, 'Método no permitido.');

// ── LIBROS ─────────────────────────────────────────────────
case 'libros':
    $d = db();
    $base = "SELECT l.*, c.nombre as categoria 
             FROM libros l LEFT JOIN categorias c ON l.categoria_id = c.id";
    if ($method === 'GET') {
        if ($id) {
            $s = $d->prepare("$base WHERE l.id = ?");
            $s->execute([$id]);
            $row = $s->fetch();
            if (!$row) err(404, 'Libro no encontrado.');
            ok($row);
        }
        $q = trim($_GET['q'] ?? '');
        if ($q) {
            $like = "%$q%";
            $s = $d->prepare("$base WHERE l.titulo LIKE ? OR l.autor LIKE ? OR l.isbn LIKE ? ORDER BY l.titulo");
            $s->execute([$like, $like, $like]);
        } else {
            $s = $d->query("$base ORDER BY l.titulo");
        }
        ok($s->fetchAll());
    }
    if ($method === 'POST') {
        requireField($body, 'titulo', 'autor', 'categoria_id');
        try {
            $d->prepare("INSERT INTO libros (titulo, autor, isbn, categoria_id, stock, anio)
                         VALUES (?, ?, ?, ?, ?, ?)")
              ->execute([
                  trim($body['titulo']),
                  trim($body['autor']),
                  $body['isbn']         ?: null,
                  (int)$body['categoria_id'],
                  (int)($body['stock']  ?? 1),
                  (int)($body['anio']   ?? 0) ?: null,
              ]);
            ok(['id' => (int)$d->lastInsertId(), 'ok' => true], 201);
        } catch (PDOException $e) { err(409, 'El ISBN ya está registrado.'); }
    }
    if ($method === 'PUT') {
        if (!$id) err(400, 'ID requerido.');
        requireField($body, 'titulo', 'autor', 'categoria_id');
        try {
            $s = $d->prepare("UPDATE libros SET titulo=?, autor=?, isbn=?, categoria_id=?, stock=?, anio=? WHERE id=?");
            $s->execute([
                trim($body['titulo']),
                trim($body['autor']),
                $body['isbn']         ?: null,
                (int)$body['categoria_id'],
                (int)($body['stock']  ?? 1),
                (int)($body['anio']   ?? 0) ?: null,
                $id,
            ]);
            if (!$s->rowCount()) err(404, 'Libro no encontrado.');
            ok(['ok' => true]);
        } catch (PDOException $e) { err(409, 'El ISBN ya está registrado.'); }
    }
    if ($method === 'DELETE') {
        if (!$id) err(400, 'ID requerido.');
        $s = $d->prepare("DELETE FROM libros WHERE id=?");
        $s->execute([$id]);
        if (!$s->rowCount()) err(404, 'Libro no encontrado.');
        ok(['ok' => true]);
    }
    err(405, 'Método no permitido.');

// ── USUARIOS ───────────────────────────────────────────────
case 'usuarios':
    $d = db();
    if ($method === 'GET') {
        if ($id) {
            $s = $d->prepare("SELECT * FROM usuarios WHERE id=?");
            $s->execute([$id]);
            $row = $s->fetch();
            if (!$row) err(404, 'Usuario no encontrado.');
            ok($row);
        }
        ok($d->query("SELECT * FROM usuarios ORDER BY nombre")->fetchAll());
    }
    if ($method === 'POST') {
        requireField($body, 'nombre', 'email');
        try {
            $d->prepare("INSERT INTO usuarios (nombre, email, telefono, fecha_registro) VALUES (?, ?, ?, ?)")
              ->execute([trim($body['nombre']), trim($body['email']), $body['telefono'] ?: null, date('Y-m-d')]);
            ok(['id' => (int)$d->lastInsertId(), 'ok' => true], 201);
        } catch (PDOException $e) { err(409, 'El email ya está registrado.'); }
    }
    if ($method === 'PUT') {
        if (!$id) err(400, 'ID requerido.');
        requireField($body, 'nombre', 'email');
        try {
            $s = $d->prepare("UPDATE usuarios SET nombre=?, email=?, telefono=? WHERE id=?");
            $s->execute([trim($body['nombre']), trim($body['email']), $body['telefono'] ?: null, $id]);
            if (!$s->rowCount()) err(404, 'Usuario no encontrado.');
            ok(['ok' => true]);
        } catch (PDOException $e) { err(409, 'El email ya está registrado.'); }
    }
    if ($method === 'DELETE') {
        if (!$id) err(400, 'ID requerido.');
        $s = $d->prepare("DELETE FROM usuarios WHERE id=?");
        $s->execute([$id]);
        if (!$s->rowCount()) err(404, 'Usuario no encontrado.');
        ok(['ok' => true]);
    }
    err(405, 'Método no permitido.');

// ── PRÉSTAMOS ──────────────────────────────────────────────
case 'prestamos':
    $d = db();
    $base = "SELECT p.*, u.nombre as usuario, l.titulo as libro
             FROM prestamos p
             JOIN usuarios u ON p.usuario_id = u.id
             JOIN libros   l ON p.libro_id   = l.id";
    if ($method === 'GET') {
        if ($id) {
            $s = $d->prepare("$base WHERE p.id=?");
            $s->execute([$id]);
            $row = $s->fetch();
            if (!$row) err(404, 'Préstamo no encontrado.');
            ok($row);
        }
        ok($d->query("$base ORDER BY p.id DESC")->fetchAll());
    }
    // Nuevo préstamo (transacción atómica)
    if ($method === 'POST') {
        requireField($body, 'usuario_id', 'libro_id');
        $d->beginTransaction();
        try {
            $s = $d->prepare("SELECT stock FROM libros WHERE id=? FOR UPDATE");
            $s->execute([(int)$body['libro_id']]);
            $libro = $s->fetch();
            if (!$libro)           { $d->rollBack(); err(404, 'Libro no encontrado.'); }
            if ($libro['stock']<1) { $d->rollBack(); err(409, 'Sin ejemplares disponibles.'); }
            $d->prepare("UPDATE libros SET stock=stock-1 WHERE id=?")->execute([(int)$body['libro_id']]);
            $d->prepare("INSERT INTO prestamos (usuario_id, libro_id, fecha_prestamo) VALUES (?,?,?)")
              ->execute([(int)$body['usuario_id'], (int)$body['libro_id'], date('Y-m-d')]);
            $newId = (int)$d->lastInsertId();
            $d->commit();
            ok(['id' => $newId, 'ok' => true], 201);
        } catch (Exception $e) { $d->rollBack(); err(500, 'Error al registrar el préstamo.'); }
    }
    // Devolución (transacción atómica)
    if ($method === 'PATCH') {
        if (!$id) err(400, 'ID requerido.');
        $d->beginTransaction();
        try {
            $s = $d->prepare("SELECT * FROM prestamos WHERE id=?");
            $s->execute([$id]);
            $p = $s->fetch();
            if (!$p)                       { $d->rollBack(); err(404, 'Préstamo no encontrado.'); }
            if ($p['estado']==='devuelto') { $d->rollBack(); err(409, 'Préstamo ya devuelto.'); }
            $d->prepare("UPDATE libros SET stock=stock+1 WHERE id=?")->execute([$p['libro_id']]);
            $d->prepare("UPDATE prestamos SET estado='devuelto', fecha_devolucion=? WHERE id=?")
              ->execute([date('Y-m-d'), $id]);
            $d->commit();
            ok(['ok' => true]);
        } catch (Exception $e) { $d->rollBack(); err(500, 'Error al registrar la devolución.'); }
    }
    if ($method === 'DELETE') {
        if (!$id) err(400, 'ID requerido.');
        $s = $d->prepare("DELETE FROM prestamos WHERE id=?");
        $s->execute([$id]);
        if (!$s->rowCount()) err(404, 'Préstamo no encontrado.');
        ok(['ok' => true]);
    }
    err(405, 'Método no permitido.');

// ── OPEN LIBRARY ───────────────────────────────────────────
case 'buscar_ol':
    $q = trim($_GET['q'] ?? '');
    if (strlen($q) < 2) ok(['books' => []]);
    $url = 'https://openlibrary.org/search.json?'
         . http_build_query(['q' => $q, 'limit' => 12, 'fields' => 'title,author_name,isbn,first_publish_year']);
    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_USERAGENT      => 'BiblioSys/1.0',
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    } else {
        $raw = @file_get_contents($url, false, stream_context_create([
            'http' => ['timeout' => 8, 'user_agent' => 'BiblioSys/1.0', 'ignore_errors' => true]
        ]));
    }
    if (!$raw) err(503, 'No se pudo conectar con Open Library.');
    $data  = json_decode($raw, true);
    $books = [];
    foreach ($data['docs'] ?? [] as $doc) {
        $isbn = null;
        foreach ($doc['isbn'] ?? [] as $i) { if (strlen($i)===13){$isbn=$i;break;} }
        if (!$isbn) $isbn = $doc['isbn'][0] ?? null;
        $books[] = [
            'titulo' => $doc['title']                            ?? 'Sin título',
            'autor'  => implode(', ', $doc['author_name'] ?? []) ?: 'Desconocido',
            'isbn'   => $isbn,
            'anio'   => $doc['first_publish_year']               ?? null,
        ];
    }
    ok(['books' => $books]);

default:
    err(404, 'Acción no reconocida.');
}
