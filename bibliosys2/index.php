<?php
// ═══════════════════════════════════════════════════════════
//  BiblioSys — index.php
//  Archivo 3 de 4 · Interfaz de usuario (HTML + CSS + PHP)
// ═══════════════════════════════════════════════════════════
session_start();
require_once __DIR__ . '/config.php';

$logged   = !empty($_SESSION['bs_user']);
$username = htmlspecialchars($_SESSION['bs_user'] ?? '');
$initial  = strtoupper($username[0] ?? 'A');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BiblioSys</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f1f5f9;--surface:#fff;--sidebar:#0f172a;--sidebar2:#1e293b;
  --accent:#d97706;--accent-lt:#fef3c7;--accent-dk:#92400e;
  --txt:#0f172a;--txt2:#475569;--txt3:#94a3b8;
  --border:#e2e8f0;--red:#dc2626;--red-bg:#fee2e2;
  --green:#16a34a;--green-bg:#dcfce7;--blue:#1d4ed8;--blue-bg:#dbeafe;
  --shadow:0 1px 3px rgba(0,0,0,.07),0 4px 12px rgba(0,0,0,.05);
  --shadow-lg:0 8px 32px rgba(0,0,0,.12);
  --r:10px;--r-sm:6px;--sidebar-w:250px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{font-size:15px}
body{font-family:'Outfit',system-ui,sans-serif;background:var(--bg);color:var(--txt);min-height:100vh}
a{text-decoration:none;color:inherit}
button,input,select{font-family:inherit;outline:none}
button{cursor:pointer}
table{border-collapse:collapse;width:100%}
code{font-family:'Courier New',monospace;background:var(--bg);padding:.1rem .35rem;border-radius:4px;font-size:.8rem}

/* ─── LOGIN ─────────────────────────────────────────── */
.login-page{display:grid;grid-template-columns:1fr 1fr;min-height:100vh}
.login-left{
  display:flex;flex-direction:column;justify-content:center;
  padding:4rem 3.5rem;background:var(--surface);
}
.login-logo{display:flex;align-items:center;gap:.9rem;margin-bottom:3rem}
.login-logo-icon{
  width:46px;height:46px;border-radius:12px;background:var(--accent);
  color:#fff;font-size:1.4rem;font-weight:700;
  display:flex;align-items:center;justify-content:center;
}
.login-logo h1{font-family:'Playfair Display',Georgia,serif;font-size:1.8rem;color:var(--sidebar)}
.login-logo span{font-size:.8rem;color:var(--txt3);display:block;margin-top:.1rem}
.login-form{max-width:360px;width:100%}
.login-form h2{font-size:1.4rem;margin-bottom:.4rem;color:var(--txt)}
.login-form p{color:var(--txt2);font-size:.88rem;margin-bottom:1.8rem}
.form-field{margin-bottom:1rem}
.form-field label{
  display:block;font-size:.78rem;font-weight:600;
  letter-spacing:.05em;text-transform:uppercase;color:var(--txt3);margin-bottom:.4rem
}
.form-field input,.form-field select{
  width:100%;padding:.72rem 1rem;
  border:1.5px solid var(--border);border-radius:var(--r-sm);
  font-size:.92rem;color:var(--txt);background:var(--surface);
  transition:border-color .2s,box-shadow .2s
}
.form-field input:focus,.form-field select:focus{
  border-color:var(--accent);
  box-shadow:0 0 0 3px rgba(217,119,6,.12)
}
.login-err{
  background:var(--red-bg);color:var(--red);
  padding:.65rem .9rem;border-radius:var(--r-sm);
  font-size:.83rem;margin-bottom:1rem
}
.btn-login{
  width:100%;padding:.78rem;
  background:var(--sidebar);color:#fff;border:none;
  border-radius:var(--r-sm);font-size:.95rem;font-weight:600;
  margin-top:.3rem;transition:background .2s,transform .1s
}
.btn-login:hover{background:var(--sidebar2);transform:translateY(-1px)}
.login-hint{margin-top:1.5rem;font-size:.78rem;color:var(--txt3)}
.login-right{
  background:var(--sidebar);position:relative;overflow:hidden;
}
.login-right::before{
  content:'';position:absolute;inset:0;
  background:radial-gradient(circle at 30% 30%, rgba(217,119,6,.25) 0%,transparent 55%),
             radial-gradient(circle at 75% 75%, rgba(217,119,6,.12) 0%,transparent 50%);
}
.login-right-text{
  position:absolute;bottom:3rem;left:3rem;right:3rem;
  font-family:'Playfair Display',serif;color:rgba(255,255,255,.7);
  font-size:1.8rem;line-height:1.4;
}
.login-right-text em{color:var(--accent);font-style:normal}

/* ─── SIDEBAR ───────────────────────────────────────── */
.sidebar{
  position:fixed;top:0;left:0;width:var(--sidebar-w);height:100vh;
  background:var(--sidebar);display:flex;flex-direction:column;z-index:100;
  transition:transform .3s
}
.sb-brand{
  display:flex;align-items:center;gap:.8rem;
  padding:1.3rem 1.2rem;border-bottom:1px solid rgba(255,255,255,.06)
}
.sb-icon{
  width:36px;height:36px;border-radius:9px;background:var(--accent);
  color:#fff;font-size:1rem;font-weight:700;
  display:flex;align-items:center;justify-content:center;flex-shrink:0
}
.sb-name{font-family:'Playfair Display',serif;font-size:.95rem;color:#fff;font-weight:600}
.sb-sub{font-size:.7rem;color:var(--txt3);margin-top:.1rem}
.sb-nav{flex:1;padding:.7rem .6rem;display:flex;flex-direction:column;gap:.1rem;overflow-y:auto}
.nav-btn{
  display:flex;align-items:center;gap:.75rem;
  padding:.62rem .85rem;border-radius:var(--r-sm);
  border:none;background:none;color:#94a3b8;
  font-size:.88rem;text-align:left;width:100%;transition:all .15s
}
.nav-btn:hover{background:rgba(255,255,255,.06);color:#e2e8f0}
.nav-btn.active{background:rgba(217,119,6,.2);color:#fff}
.nav-btn .ico{font-size:1rem;width:20px;text-align:center}
.sb-footer{
  padding:.9rem 1.1rem;border-top:1px solid rgba(255,255,255,.06);
  display:flex;align-items:center;gap:.7rem
}
.user-av{
  width:32px;height:32px;border-radius:50%;background:var(--accent);
  color:#fff;font-size:.8rem;font-weight:600;
  display:flex;align-items:center;justify-content:center;flex-shrink:0
}
.user-nm{font-size:.83rem;color:#e2e8f0;font-weight:500}
.user-rl{font-size:.7rem;color:var(--txt3)}
.btn-logout{
  margin-left:auto;background:none;border:none;
  color:var(--txt3);font-size:1rem;transition:color .2s;padding:.2rem
}
.btn-logout:hover{color:var(--red)}

/* ─── APP SHELL ─────────────────────────────────────── */
.app-wrap{margin-left:var(--sidebar-w);min-height:100vh;display:flex;flex-direction:column}
.topbar{
  position:sticky;top:0;z-index:50;height:56px;
  background:var(--surface);border-bottom:1px solid var(--border);
  display:flex;align-items:center;padding:0 1.5rem;gap:1rem
}
.menu-btn{display:none;background:none;border:none;font-size:1.3rem;color:var(--txt2)}
.topbar-title{
  font-family:'Playfair Display',serif;font-size:1.05rem;
  color:var(--txt);flex:1
}
.content{flex:1;padding:1.8rem}

/* ─── SECTIONS ──────────────────────────────────────── */
.sec{display:none;animation:fadeIn .22s ease}
.sec.active{display:block}
@keyframes fadeIn{from{opacity:0;transform:translateY(5px)}to{opacity:1;transform:none}}
.sec-head{margin-bottom:1.5rem}
.sec-title{font-family:'Playfair Display',serif;font-size:1.55rem;color:var(--txt)}
.sec-desc{font-size:.84rem;color:var(--txt2);margin-top:.25rem}

/* ─── STATS GRID ────────────────────────────────────── */
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem}
.stat-card{
  background:var(--surface);border-radius:var(--r);box-shadow:var(--shadow);
  border:1px solid var(--border);padding:1.2rem 1.3rem;
  display:flex;align-items:center;gap:1rem;
  transition:transform .2s,box-shadow .2s
}
.stat-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-lg)}
.stat-ico{
  width:44px;height:44px;border-radius:var(--r-sm);
  display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0
}
.ico-b{background:var(--blue-bg);color:var(--blue)}
.ico-u{background:var(--green-bg);color:var(--green)}
.ico-p{background:var(--accent-lt);color:var(--accent)}
.ico-c{background:var(--red-bg);color:var(--red)}
.stat-v{font-size:1.75rem;font-weight:700;line-height:1}
.stat-l{font-size:.75rem;color:var(--txt2);margin-top:.2rem}

/* ─── TWO COL ───────────────────────────────────────── */
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:1rem}

/* ─── CARD ──────────────────────────────────────────── */
.card{background:var(--surface);border-radius:var(--r);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden}
.card-hdr{padding:.9rem 1.2rem;border-bottom:1px solid var(--border)}
.card-hdr h3{font-size:.9rem;font-weight:600;color:var(--txt)}

/* ─── TOOLBAR ───────────────────────────────────────── */
.toolbar{display:flex;align-items:center;justify-content:space-between;gap:.8rem;margin-bottom:1rem;flex-wrap:wrap}
.toolbar-right{display:flex;gap:.5rem}
.search-box{position:relative}
.search-box input{
  padding:.58rem .9rem .58rem 2.1rem;width:270px;
  border:1.5px solid var(--border);border-radius:var(--r-sm);font-size:.86rem
}
.search-box input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(217,119,6,.1)}
.search-ico{position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:var(--txt3);font-size:.9rem;pointer-events:none}
.filter-tabs{display:flex;gap:.2rem}
.ftab{
  padding:.42rem .8rem;border:none;background:none;border-radius:var(--r-sm);
  font-size:.8rem;color:var(--txt2);transition:all .15s
}
.ftab:hover{background:var(--bg);color:var(--txt)}
.ftab.active{background:var(--accent-lt);color:var(--accent);font-weight:600}

/* ─── BUTTONS ───────────────────────────────────────── */
.btn{
  padding:.52rem .95rem;border:none;border-radius:var(--r-sm);
  font-size:.83rem;font-weight:500;transition:all .15s;white-space:nowrap
}
.btn-primary{background:var(--sidebar);color:#fff}
.btn-primary:hover{background:var(--sidebar2);transform:translateY(-1px)}
.btn-outline{background:var(--surface);color:var(--txt);border:1.5px solid var(--border)}
.btn-outline:hover{border-color:var(--accent);color:var(--accent)}
.btn-ghost{background:none;color:var(--txt2);border:1.5px solid var(--border)}
.btn-ghost:hover{background:var(--bg)}
.btn-danger{background:var(--red-bg);color:var(--red);border:none}
.btn-danger:hover{background:var(--red);color:#fff}
.btn-sm{padding:.28rem .6rem;font-size:.76rem}
.act-btn{
  padding:.28rem .6rem;border:1.5px solid var(--border);border-radius:var(--r-sm);
  background:none;color:var(--txt2);font-size:.76rem;transition:all .15s
}
.act-btn:hover{border-color:var(--accent);color:var(--accent)}
.act-btn.del:hover{border-color:var(--red);color:var(--red)}

/* ─── TABLE ─────────────────────────────────────────── */
.data-tbl{font-size:.84rem}
.data-tbl thead{background:var(--bg)}
.data-tbl th{
  padding:.7rem 1rem;text-align:left;
  font-size:.72rem;font-weight:600;letter-spacing:.05em;
  text-transform:uppercase;color:var(--txt2);
  border-bottom:1px solid var(--border);white-space:nowrap
}
.data-tbl td{
  padding:.7rem 1rem;border-bottom:1px solid var(--border);
  color:var(--txt)
}
.data-tbl tr:last-child td{border-bottom:none}
.data-tbl tbody tr:hover td{background:#f8fafc}
.actions{display:flex;gap:.3rem}
.empty td{text-align:center;padding:2.5rem!important;color:var(--txt3);font-style:italic}
.badge{display:inline-flex;align-items:center;padding:.2rem .55rem;border-radius:20px;font-size:.72rem;font-weight:600}
.badge-activo{background:var(--green-bg);color:var(--green)}
.badge-devuelto{background:var(--bg);color:var(--txt3);border:1px solid var(--border)}
.low{color:var(--red);font-weight:600}
.ok{color:var(--green)}

/* ─── MODAL ─────────────────────────────────────────── */
.overlay{
  display:none;position:fixed;inset:0;background:rgba(0,0,0,.38);
  backdrop-filter:blur(3px);z-index:200;
  align-items:center;justify-content:center
}
.overlay.open{display:flex}
.modal{
  background:var(--surface);border-radius:var(--r);box-shadow:var(--shadow-lg);
  width:450px;max-width:95vw;max-height:90vh;overflow-y:auto;
  padding:1.6rem;animation:slideUp .2s ease
}
.modal-wide{width:660px}
.modal-sm{width:360px}
@keyframes slideUp{from{opacity:0;transform:translateY(14px) scale(.98)}to{opacity:1;transform:none}}
.modal-hdr{display:flex;align-items:center;justify-content:space-between;margin-bottom:1.3rem}
.modal-hdr h3{font-family:'Playfair Display',serif;font-size:1.1rem;color:var(--txt)}
.modal-close{background:none;border:none;color:var(--txt3);font-size:1rem;transition:color .15s;padding:.2rem}
.modal-close:hover{color:var(--txt)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 1rem}
.form-grid .full{grid-column:1/-1}
.modal-footer{
  display:flex;gap:.6rem;justify-content:flex-end;
  margin-top:1.3rem;padding-top:1.1rem;border-top:1px solid var(--border)
}

/* ─── OPEN LIBRARY ──────────────────────────────────── */
.ol-bar{display:flex;gap:.6rem;margin-bottom:.9rem}
.ol-bar input{flex:1;padding:.65rem .9rem;border:1.5px solid var(--border);border-radius:var(--r-sm);font-size:.9rem}
.ol-bar input:focus{border-color:var(--accent)}
.ol-grid{display:grid;grid-template-columns:1fr 1fr;gap:.5rem;max-height:360px;overflow-y:auto}
.ol-item{
  border:1.5px solid var(--border);border-radius:var(--r-sm);
  padding:.8rem;cursor:pointer;transition:all .15s
}
.ol-item:hover{border-color:var(--accent);background:var(--accent-lt)}
.ol-title{font-weight:600;font-size:.83rem;color:var(--txt)}
.ol-author{font-size:.77rem;color:var(--txt2);margin-top:.1rem}
.ol-meta{font-size:.72rem;color:var(--txt3);margin-top:.25rem}
.ol-msg{text-align:center;padding:2rem;color:var(--txt3);font-style:italic;font-size:.86rem}
.ol-credit{font-size:.72rem;color:var(--txt3);text-align:center;margin-top:.7rem}

/* ─── TOAST ─────────────────────────────────────────── */
#toast{
  position:fixed;bottom:1.5rem;right:1.5rem;z-index:999;
  background:var(--sidebar);color:#fff;
  padding:.75rem 1.3rem;border-radius:var(--r-sm);font-size:.84rem;font-weight:500;
  box-shadow:0 8px 28px rgba(0,0,0,.2);
  opacity:0;transform:translateY(8px);transition:all .25s;pointer-events:none;max-width:320px
}
#toast.show{opacity:1;transform:none}
#toast.ok{background:var(--green)}
#toast.err{background:var(--red)}

/* ─── RESPONSIVE ────────────────────────────────────── */
@media(max-width:1100px){.stats{grid-template-columns:1fr 1fr}.two-col{grid-template-columns:1fr}}
@media(max-width:768px){
  :root{--sidebar-w:0px}
  .sidebar{transform:translateX(-100%);width:250px}
  .sidebar.open{transform:none}
  .app-wrap{margin-left:0}
  .menu-btn{display:flex}
  .content{padding:1rem}
  .stats{grid-template-columns:1fr 1fr}
  .form-grid{grid-template-columns:1fr}
  .form-grid .full{grid-column:auto}
  .ol-grid{grid-template-columns:1fr}
  .search-box input{width:100%}
  .toolbar{flex-direction:column;align-items:stretch}
}
@media(max-width:480px){.stats{grid-template-columns:1fr}}
</style>
</head>
<body>

<?php if (!$logged): ?>
<!-- ══════════════════ PÁGINA DE LOGIN ══════════════════ -->
<div class="login-page">
  <div class="login-left">
    <div class="login-logo">
      <div class="login-logo-icon">B</div>
      <div>
        <h1>BiblioSys</h1>
        <span>Sistema de Gestión de Biblioteca</span>
      </div>
    </div>
    <form class="login-form" id="loginForm">
      <h2>Bienvenido</h2>
      <p>Ingresa tus credenciales para continuar</p>
      <div id="loginErr" class="login-err" style="display:none"></div>
      <div class="form-field">
        <label>Usuario</label>
        <input type="text" id="lUser" placeholder="admin" required autocomplete="username">
      </div>
      <div class="form-field">
        <label>Contraseña</label>
        <input type="password" id="lPass" placeholder="••••••••" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn-login">Iniciar sesión</button>
    </form>
    <p class="login-hint">Acceso por defecto: <code>admin</code> / <code>admin123</code></p>
  </div>
  <div class="login-right">
    <div class="login-right-text">
      El conocimiento es poder. <em>Organízalo.</em>
    </div>
  </div>
</div>
<script>
document.getElementById('loginForm').addEventListener('submit', async e => {
  e.preventDefault();
  const errEl = document.getElementById('loginErr');
  errEl.style.display = 'none';
  try {
    const res  = await fetch('api.php?action=login', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ username: document.getElementById('lUser').value,
                             password: document.getElementById('lPass').value })
    });
    const data = await res.json();
    if (data.ok) { location.reload(); }
    else { errEl.textContent = data.error || 'Error al iniciar sesión'; errEl.style.display='block'; }
  } catch(e) { errEl.textContent = 'Error de conexión con el servidor.'; errEl.style.display='block'; }
});
</script>

<?php else: ?>
<!-- ══════════════════ APLICACIÓN PRINCIPAL ══════════════ -->

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div class="sb-brand">
    <div class="sb-icon">B</div>
    <div><div class="sb-name">BiblioSys</div><div class="sb-sub">Gestión de Biblioteca</div></div>
  </div>
  <nav class="sb-nav">
    <button class="nav-btn active" data-sec="dashboard"><span class="ico">◈</span>Dashboard</button>
    <button class="nav-btn" data-sec="libros"><span class="ico">◻</span>Libros</button>
    <button class="nav-btn" data-sec="usuarios"><span class="ico">◯</span>Usuarios</button>
    <button class="nav-btn" data-sec="prestamos"><span class="ico">⟳</span>Préstamos</button>
    <button class="nav-btn" data-sec="categorias"><span class="ico">⊞</span>Categorías</button>
  </nav>
  <div class="sb-footer">
    <div class="user-av"><?= $initial ?></div>
    <div><div class="user-nm"><?= $username ?></div><div class="user-rl">Administrador</div></div>
    <button class="btn-logout" id="btnLogout" title="Cerrar sesión">⏻</button>
  </div>
</aside>

<div class="app-wrap">
  <header class="topbar">
    <button class="menu-btn" id="menuBtn">☰</button>
    <div class="topbar-title" id="topTitle">Dashboard</div>
  </header>

  <main class="content">

    <!-- ── DASHBOARD ────────────────────────────── -->
    <section id="sec-dashboard" class="sec active">
      <div class="sec-head">
        <h2 class="sec-title">Panel General</h2>
        <p class="sec-desc">Resumen en tiempo real del estado de la biblioteca</p>
      </div>
      <div class="stats">
        <div class="stat-card"><div class="stat-ico ico-b">◻</div><div><div class="stat-v" id="sLibros">—</div><div class="stat-l">Libros</div></div></div>
        <div class="stat-card"><div class="stat-ico ico-u">◯</div><div><div class="stat-v" id="sUsers">—</div><div class="stat-l">Usuarios</div></div></div>
        <div class="stat-card"><div class="stat-ico ico-p">⟳</div><div><div class="stat-v" id="sLoans">—</div><div class="stat-l">Préstamos activos</div></div></div>
        <div class="stat-card"><div class="stat-ico ico-c">⊞</div><div><div class="stat-v" id="sCats">—</div><div class="stat-l">Categorías</div></div></div>
      </div>
      <div class="two-col">
        <div class="card">
          <div class="card-hdr"><h3>Préstamos recientes</h3></div>
          <table class="data-tbl"><thead><tr><th>Usuario</th><th>Libro</th><th>Fecha</th><th>Estado</th></tr></thead>
          <tbody id="dashLoans"></tbody></table>
        </div>
        <div class="card">
          <div class="card-hdr"><h3>Stock más bajo</h3></div>
          <table class="data-tbl"><thead><tr><th>Título</th><th>Autor</th><th>Stock</th></tr></thead>
          <tbody id="dashStock"></tbody></table>
        </div>
      </div>
    </section>

    <!-- ── LIBROS ────────────────────────────────── -->
    <section id="sec-libros" class="sec">
      <div class="sec-head"><h2 class="sec-title">Libros</h2><p class="sec-desc">Catálogo completo del acervo bibliográfico</p></div>
      <div class="toolbar">
        <div class="search-box"><span class="search-ico">⌕</span><input type="text" id="qLibros" placeholder="Buscar título, autor o ISBN…"></div>
        <div class="toolbar-right">
          <button class="btn btn-outline" id="btnOL">⊕ Buscar en Open Library</button>
          <button class="btn btn-primary" id="btnNuevoLibro">+ Nuevo libro</button>
        </div>
      </div>
      <div class="card"><table class="data-tbl" id="tblLibros">
        <thead><tr><th>Título</th><th>Autor</th><th>ISBN</th><th>Categoría</th><th>Stock</th><th>Año</th><th>Acciones</th></tr></thead>
        <tbody></tbody>
      </table></div>
    </section>

    <!-- ── USUARIOS ──────────────────────────────── -->
    <section id="sec-usuarios" class="sec">
      <div class="sec-head"><h2 class="sec-title">Usuarios</h2><p class="sec-desc">Registro de socios de la biblioteca</p></div>
      <div class="toolbar"><div></div><button class="btn btn-primary" id="btnNuevoUser">+ Nuevo usuario</button></div>
      <div class="card"><table class="data-tbl" id="tblUsers">
        <thead><tr><th>Nombre</th><th>Email</th><th>Teléfono</th><th>Registro</th><th>Acciones</th></tr></thead>
        <tbody></tbody>
      </table></div>
    </section>

    <!-- ── PRÉSTAMOS ─────────────────────────────── -->
    <section id="sec-prestamos" class="sec">
      <div class="sec-head"><h2 class="sec-title">Préstamos</h2><p class="sec-desc">Control de circulación de ejemplares</p></div>
      <div class="toolbar">
        <div class="filter-tabs">
          <button class="ftab active" data-f="todos">Todos</button>
          <button class="ftab" data-f="activo">Activos</button>
          <button class="ftab" data-f="devuelto">Devueltos</button>
        </div>
        <button class="btn btn-primary" id="btnNuevoPrestamo">+ Nuevo préstamo</button>
      </div>
      <div class="card"><table class="data-tbl" id="tblLoans">
        <thead><tr><th>Usuario</th><th>Libro</th><th>Préstamo</th><th>Devolución</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody></tbody>
      </table></div>
    </section>

    <!-- ── CATEGORÍAS ────────────────────────────── -->
    <section id="sec-categorias" class="sec">
      <div class="sec-head"><h2 class="sec-title">Categorías</h2><p class="sec-desc">Clasificación temática del acervo</p></div>
      <div class="toolbar"><div></div><button class="btn btn-primary" id="btnNuevaCat">+ Nueva categoría</button></div>
      <div class="card"><table class="data-tbl" id="tblCats">
        <thead><tr><th>Nombre</th><th>Descripción</th><th>Acciones</th></tr></thead>
        <tbody></tbody>
      </table></div>
    </section>

  </main>
</div>

<!-- ══════════════ MODALES ══════════════ -->

<!-- Libro -->
<div class="overlay" id="ovLibro">
  <div class="modal">
    <div class="modal-hdr"><h3 id="mLibroTitle">Nuevo libro</h3><button class="modal-close" data-ov="ovLibro">✕</button></div>
    <form id="fLibro">
      <input type="hidden" id="libroId">
      <div class="form-grid">
        <div class="form-field full"><label>Título *</label><input type="text" id="libroTitulo" required></div>
        <div class="form-field"><label>Autor *</label><input type="text" id="libroAutor" required></div>
        <div class="form-field"><label>ISBN</label><input type="text" id="libroIsbn"></div>
        <div class="form-field"><label>Categoría *</label><select id="libroCat" required></select></div>
        <div class="form-field"><label>Año</label><input type="number" id="libroAnio" min="1" max="2099"></div>
        <div class="form-field"><label>Stock</label><input type="number" id="libroStock" value="1" min="0" required></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-ov="ovLibro">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar libro</button>
      </div>
    </form>
  </div>
</div>

<!-- Open Library -->
<div class="overlay" id="ovOL">
  <div class="modal modal-wide">
    <div class="modal-hdr"><h3>Buscar en Open Library</h3><button class="modal-close" data-ov="ovOL">✕</button></div>
    <div class="ol-bar">
      <input type="text" id="olQuery" placeholder="Título, autor o materia…">
      <button class="btn btn-primary" id="btnOLSearch">Buscar</button>
    </div>
    <div id="olResults"><div class="ol-msg">Ingresa un término de búsqueda.</div></div>
    <p class="ol-credit">Resultados provistos por <strong>Open Library</strong> — openlibrary.org</p>
  </div>
</div>

<!-- Importar de OL -->
<div class="overlay" id="ovImport">
  <div class="modal">
    <div class="modal-hdr"><h3>Importar libro</h3><button class="modal-close" data-ov="ovImport">✕</button></div>
    <form id="fImport">
      <div class="form-grid">
        <div class="form-field full"><label>Título</label><input type="text" id="impTitulo" required></div>
        <div class="form-field"><label>Autor</label><input type="text" id="impAutor" required></div>
        <div class="form-field"><label>ISBN</label><input type="text" id="impIsbn"></div>
        <div class="form-field"><label>Año</label><input type="number" id="impAnio"></div>
        <div class="form-field"><label>Categoría *</label><select id="impCat" required></select></div>
        <div class="form-field"><label>Stock</label><input type="number" id="impStock" value="1" min="1" required></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-ov="ovImport">Cancelar</button>
        <button type="submit" class="btn btn-primary">Importar</button>
      </div>
    </form>
  </div>
</div>

<!-- Usuario -->
<div class="overlay" id="ovUser">
  <div class="modal">
    <div class="modal-hdr"><h3 id="mUserTitle">Nuevo usuario</h3><button class="modal-close" data-ov="ovUser">✕</button></div>
    <form id="fUser">
      <input type="hidden" id="userId">
      <div class="form-field"><label>Nombre *</label><input type="text" id="userName" required></div>
      <div class="form-field"><label>Email *</label><input type="email" id="userEmail" required></div>
      <div class="form-field"><label>Teléfono</label><input type="text" id="userTel"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-ov="ovUser">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar usuario</button>
      </div>
    </form>
  </div>
</div>

<!-- Préstamo -->
<div class="overlay" id="ovLoan">
  <div class="modal">
    <div class="modal-hdr"><h3>Registrar préstamo</h3><button class="modal-close" data-ov="ovLoan">✕</button></div>
    <form id="fLoan">
      <div class="form-field"><label>Usuario *</label><select id="loanUser" required></select></div>
      <div class="form-field"><label>Libro disponible *</label><select id="loanBook" required></select></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-ov="ovLoan">Cancelar</button>
        <button type="submit" class="btn btn-primary">Registrar</button>
      </div>
    </form>
  </div>
</div>

<!-- Categoría -->
<div class="overlay" id="ovCat">
  <div class="modal">
    <div class="modal-hdr"><h3 id="mCatTitle">Nueva categoría</h3><button class="modal-close" data-ov="ovCat">✕</button></div>
    <form id="fCat">
      <input type="hidden" id="catId">
      <div class="form-field"><label>Nombre *</label><input type="text" id="catNombre" required></div>
      <div class="form-field"><label>Descripción</label><input type="text" id="catDesc"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-ov="ovCat">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- Confirmar -->
<div class="overlay" id="ovConfirm">
  <div class="modal modal-sm">
    <div class="modal-hdr"><h3>¿Confirmar acción?</h3></div>
    <p id="confirmMsg" style="color:var(--txt2);font-size:.88rem;padding-bottom:1.2rem"></p>
    <div class="modal-footer">
      <button class="btn btn-ghost" id="confirmNo">Cancelar</button>
      <button class="btn btn-danger" id="confirmSi">Eliminar</button>
    </div>
  </div>
</div>

<div id="toast"></div>
<script src="app.js"></script>
<?php endif; ?>
</body>
</html>
