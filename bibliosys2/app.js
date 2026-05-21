// ═══════════════════════════════════════════════════════════
//  BiblioSys — app.js
//  Archivo 4 de 4 · Lógica frontend JavaScript
//  Todas las llamadas van a api.php (mismo servidor)
// ═══════════════════════════════════════════════════════════
'use strict';

// ── API helper ────────────────────────────────────────────────────────────────
async function api(action, opts = {}) {
  let url = `api.php?action=${action}`;
  if (opts.id)  url += `&id=${opts.id}`;
  if (opts.q)   url += `&q=${encodeURIComponent(opts.q)}`;
  if (opts.sub) url += `&sub=${opts.sub}`;

  const res = await fetch(url, {
    method:  opts.method || 'GET',
    headers: { 'Content-Type': 'application/json' },
    body:    opts.body ? JSON.stringify(opts.body) : undefined,
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || `Error ${res.status}`);
  return data;
}

// ── Toast ─────────────────────────────────────────────────────────────────────
function toast(msg, type = 'ok') {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.className = `show ${type}`;
  clearTimeout(el._t);
  el._t = setTimeout(() => (el.className = ''), 3500);
}

// ── Confirm ───────────────────────────────────────────────────────────────────
function confirm(msg) {
  return new Promise(resolve => {
    document.getElementById('confirmMsg').textContent = msg;
    openOv('ovConfirm');
    document.getElementById('confirmSi').onclick = () => { closeOv('ovConfirm'); resolve(true); };
    document.getElementById('confirmNo').onclick = () => { closeOv('ovConfirm'); resolve(false); };
  });
}

// ── Overlays ──────────────────────────────────────────────────────────────────
function openOv(id)  { document.getElementById(id).classList.add('open'); }
function closeOv(id) { document.getElementById(id).classList.remove('open'); }

document.querySelectorAll('[data-ov]').forEach(btn =>
  btn.addEventListener('click', () => closeOv(btn.dataset.ov))
);
document.querySelectorAll('.overlay').forEach(ov =>
  ov.addEventListener('click', e => { if (e.target === ov) ov.classList.remove('open'); })
);

// ── Navigation ────────────────────────────────────────────────────────────────
const TITLES = { dashboard:'Dashboard', libros:'Libros', usuarios:'Usuarios',
                 prestamos:'Préstamos', categorias:'Categorías' };

function nav(name) {
  document.querySelectorAll('.nav-btn').forEach(b =>
    b.classList.toggle('active', b.dataset.sec === name));
  document.querySelectorAll('.sec').forEach(s =>
    s.classList.toggle('active', s.id === `sec-${name}`));
  document.getElementById('topTitle').textContent = TITLES[name] || name;
  if (name === 'dashboard')  loadDashboard();
  if (name === 'libros')     loadLibros();
  if (name === 'usuarios')   loadUsers();
  if (name === 'prestamos')  loadLoans();
  if (name === 'categorias') loadCats();
}

document.querySelectorAll('.nav-btn').forEach(b =>
  b.addEventListener('click', () => nav(b.dataset.sec))
);

// Mobile sidebar
document.getElementById('menuBtn').addEventListener('click', () =>
  document.getElementById('sidebar').classList.toggle('open')
);

// Logout
document.getElementById('btnLogout').addEventListener('click', async () => {
  await api('logout', { method: 'POST' }).catch(() => {});
  location.reload();
});

// ── Escape HTML ───────────────────────────────────────────────────────────────
function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g,
    c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
}

function fillSelect(id, items, valKey, labelKey, selected = null) {
  document.getElementById(id).innerHTML =
    items.map(i =>
      `<option value="${i[valKey]}"${i[valKey] == selected ? ' selected' : ''}>${esc(i[labelKey])}</option>`
    ).join('');
}

// ════════════════════════════════════════════════════════════════════════════
//  DASHBOARD
// ════════════════════════════════════════════════════════════════════════════
async function loadDashboard() {
  try {
    const d = await api('stats');
    document.getElementById('sLibros').textContent = d.libros;
    document.getElementById('sUsers').textContent  = d.usuarios;
    document.getElementById('sLoans').textContent  = d.prestamos_activos;
    document.getElementById('sCats').textContent   = d.categorias;

    document.getElementById('dashLoans').innerHTML = d.prestamos_recientes.length
      ? d.prestamos_recientes.map(p => `
          <tr>
            <td>${esc(p.usuario)}</td><td>${esc(p.libro)}</td>
            <td>${p.fecha_prestamo}</td>
            <td><span class="badge badge-${p.estado}">${p.estado}</span></td>
          </tr>`).join('')
      : '<tr class="empty"><td colspan="4">Sin préstamos recientes</td></tr>';

    document.getElementById('dashStock').innerHTML = d.stock_bajo.length
      ? d.stock_bajo.map(l => `
          <tr>
            <td>${esc(l.titulo)}</td><td>${esc(l.autor)}</td>
            <td class="${+l.stock === 0 ? 'low' : +l.stock <= 2 ? 'low' : 'ok'}">${l.stock}</td>
          </tr>`).join('')
      : '<tr class="empty"><td colspan="3">Sin datos</td></tr>';
  } catch(e) { toast('Error cargando dashboard: ' + e.message, 'err'); }
}

// ════════════════════════════════════════════════════════════════════════════
//  LIBROS
// ════════════════════════════════════════════════════════════════════════════
let _cats = [];
async function getCats() {
  if (!_cats.length) _cats = await api('categorias');
  return _cats;
}

async function loadLibros() {
  try {
    const q = document.getElementById('qLibros').value.trim();
    const rows = await api('libros', q ? { q } : {});
    document.querySelector('#tblLibros tbody').innerHTML = rows.length
      ? rows.map(l => `<tr>
          <td><strong>${esc(l.titulo)}</strong></td>
          <td>${esc(l.autor)}</td>
          <td>${l.isbn ? `<code>${esc(l.isbn)}</code>` : '—'}</td>
          <td>${esc(l.categoria || '—')}</td>
          <td class="${+l.stock===0?'low':+l.stock<=2?'low':'ok'}">${l.stock}</td>
          <td>${l.anio||'—'}</td>
          <td class="actions">
            <button class="act-btn" onclick="editLibro(${l.id})">Editar</button>
            <button class="act-btn del" onclick="delLibro(${l.id})">Borrar</button>
          </td>
        </tr>`).join('')
      : '<tr class="empty"><td colspan="7">No se encontraron libros</td></tr>';
  } catch(e) { toast(e.message,'err'); }
}

document.getElementById('qLibros').addEventListener('input', loadLibros);

document.getElementById('btnNuevoLibro').addEventListener('click', async () => {
  const cats = await getCats();
  fillSelect('libroCat', cats, 'id', 'nombre');
  document.getElementById('fLibro').reset();
  document.getElementById('libroId').value = '';
  document.getElementById('mLibroTitle').textContent = 'Nuevo libro';
  openOv('ovLibro');
});

async function editLibro(id) {
  try {
    const [l, cats] = await Promise.all([api('libros', {id}), getCats()]);
    fillSelect('libroCat', cats, 'id', 'nombre', l.categoria_id);
    document.getElementById('libroId').value    = id;
    document.getElementById('libroTitulo').value= l.titulo;
    document.getElementById('libroAutor').value = l.autor;
    document.getElementById('libroIsbn').value  = l.isbn||'';
    document.getElementById('libroAnio').value  = l.anio||'';
    document.getElementById('libroStock').value = l.stock;
    document.getElementById('mLibroTitle').textContent = 'Editar libro';
    openOv('ovLibro');
  } catch(e) { toast(e.message,'err'); }
}

document.getElementById('fLibro').addEventListener('submit', async e => {
  e.preventDefault();
  const id = document.getElementById('libroId').value;
  const body = {
    titulo:       document.getElementById('libroTitulo').value,
    autor:        document.getElementById('libroAutor').value,
    isbn:         document.getElementById('libroIsbn').value  || null,
    anio:         +document.getElementById('libroAnio').value  || null,
    stock:        +document.getElementById('libroStock').value,
    categoria_id: +document.getElementById('libroCat').value,
  };
  try {
    if (id) { await api('libros', {id:+id, method:'PUT', body}); toast('Libro actualizado.'); }
    else    { await api('libros', {method:'POST', body}); toast('Libro registrado.'); }
    closeOv('ovLibro'); loadLibros();
  } catch(e) { toast(e.message,'err'); }
});

async function delLibro(id) {
  if (!await confirm('¿Eliminar este libro del catálogo?')) return;
  try { await api('libros',{id,method:'DELETE'}); toast('Libro eliminado.'); loadLibros(); }
  catch(e) { toast(e.message,'err'); }
}

// ── Open Library ──────────────────────────────────────────────────────────────
document.getElementById('btnOL').addEventListener('click', () => openOv('ovOL'));
document.getElementById('btnOLSearch').addEventListener('click', searchOL);
document.getElementById('olQuery').addEventListener('keydown', e => { if(e.key==='Enter') searchOL(); });

async function searchOL() {
  const q = document.getElementById('olQuery').value.trim();
  if (q.length < 2) return;
  const box = document.getElementById('olResults');
  box.innerHTML = '<div class="ol-msg">Buscando en Open Library…</div>';
  try {
    const data = await fetch(`api.php?action=buscar_ol&q=${encodeURIComponent(q)}`).then(r=>r.json());
    if (!data.books?.length) { box.innerHTML='<div class="ol-msg">Sin resultados. Intenta con otro término.</div>'; return; }
    box.innerHTML = `<div class="ol-grid">${data.books.map(b=>`
      <div class="ol-item" onclick='importOL(${JSON.stringify(b).replace(/'/g,"&#39;")})'>
        <div class="ol-title">${esc(b.titulo)}</div>
        <div class="ol-author">${esc(b.autor)}</div>
        <div class="ol-meta">${[b.anio, b.isbn].filter(Boolean).join(' · ')||'—'}</div>
      </div>`).join('')}</div>`;
  } catch(e) { box.innerHTML='<div class="ol-msg">Error conectando con Open Library.</div>'; }
}

async function importOL(book) {
  const cats = await getCats();
  fillSelect('impCat', cats, 'id', 'nombre');
  document.getElementById('impTitulo').value = book.titulo;
  document.getElementById('impAutor').value  = book.autor;
  document.getElementById('impIsbn').value   = book.isbn  || '';
  document.getElementById('impAnio').value   = book.anio  || '';
  document.getElementById('impStock').value  = 1;
  closeOv('ovOL');
  openOv('ovImport');
}

document.getElementById('fImport').addEventListener('submit', async e => {
  e.preventDefault();
  const body = {
    titulo:       document.getElementById('impTitulo').value,
    autor:        document.getElementById('impAutor').value,
    isbn:         document.getElementById('impIsbn').value  || null,
    anio:         +document.getElementById('impAnio').value  || null,
    stock:        +document.getElementById('impStock').value,
    categoria_id: +document.getElementById('impCat').value,
  };
  try {
    await api('libros',{method:'POST',body});
    toast('Libro importado al catálogo.');
    closeOv('ovImport'); loadLibros();
  } catch(e) { toast(e.message,'err'); }
});

// ════════════════════════════════════════════════════════════════════════════
//  USUARIOS
// ════════════════════════════════════════════════════════════════════════════
async function loadUsers() {
  try {
    const rows = await api('usuarios');
    document.querySelector('#tblUsers tbody').innerHTML = rows.length
      ? rows.map(u=>`<tr>
          <td><strong>${esc(u.nombre)}</strong></td>
          <td>${esc(u.email)}</td>
          <td>${u.telefono||'—'}</td>
          <td>${u.fecha_registro}</td>
          <td class="actions">
            <button class="act-btn" onclick="editUser(${u.id})">Editar</button>
            <button class="act-btn del" onclick="delUser(${u.id})">Borrar</button>
          </td>
        </tr>`).join('')
      : '<tr class="empty"><td colspan="5">No hay usuarios registrados</td></tr>';
  } catch(e) { toast(e.message,'err'); }
}

document.getElementById('btnNuevoUser').addEventListener('click', () => {
  document.getElementById('fUser').reset();
  document.getElementById('userId').value = '';
  document.getElementById('mUserTitle').textContent = 'Nuevo usuario';
  openOv('ovUser');
});

async function editUser(id) {
  try {
    const u = await api('usuarios',{id});
    document.getElementById('userId').value   = id;
    document.getElementById('userName').value = u.nombre;
    document.getElementById('userEmail').value= u.email;
    document.getElementById('userTel').value  = u.telefono||'';
    document.getElementById('mUserTitle').textContent = 'Editar usuario';
    openOv('ovUser');
  } catch(e) { toast(e.message,'err'); }
}

document.getElementById('fUser').addEventListener('submit', async e => {
  e.preventDefault();
  const id = document.getElementById('userId').value;
  const body = {
    nombre:   document.getElementById('userName').value,
    email:    document.getElementById('userEmail').value,
    telefono: document.getElementById('userTel').value || null,
  };
  try {
    if (id) { await api('usuarios',{id:+id,method:'PUT',body}); toast('Usuario actualizado.'); }
    else    { await api('usuarios',{method:'POST',body}); toast('Usuario registrado.'); }
    closeOv('ovUser'); loadUsers();
  } catch(e) { toast(e.message,'err'); }
});

async function delUser(id) {
  if (!await confirm('¿Eliminar este usuario?')) return;
  try { await api('usuarios',{id,method:'DELETE'}); toast('Usuario eliminado.'); loadUsers(); }
  catch(e) { toast(e.message,'err'); }
}

// ════════════════════════════════════════════════════════════════════════════
//  PRÉSTAMOS
// ════════════════════════════════════════════════════════════════════════════
let _loanFilter = 'todos';

async function loadLoans() {
  try {
    let rows = await api('prestamos');
    if (_loanFilter !== 'todos') rows = rows.filter(p => p.estado === _loanFilter);
    document.querySelector('#tblLoans tbody').innerHTML = rows.length
      ? rows.map(p=>`<tr>
          <td>${esc(p.usuario)}</td>
          <td>${esc(p.libro)}</td>
          <td>${p.fecha_prestamo}</td>
          <td>${p.fecha_devolucion||'—'}</td>
          <td><span class="badge badge-${p.estado}">${p.estado}</span></td>
          <td class="actions">
            ${p.estado==='activo'?`<button class="act-btn" onclick="devolver(${p.id})">Devolver</button>`:''}
            <button class="act-btn del" onclick="delLoan(${p.id})">Borrar</button>
          </td>
        </tr>`).join('')
      : '<tr class="empty"><td colspan="6">Sin préstamos</td></tr>';
  } catch(e) { toast(e.message,'err'); }
}

document.querySelectorAll('.ftab').forEach(t =>
  t.addEventListener('click', () => {
    document.querySelectorAll('.ftab').forEach(x => x.classList.remove('active'));
    t.classList.add('active');
    _loanFilter = t.dataset.f;
    loadLoans();
  })
);

document.getElementById('btnNuevoPrestamo').addEventListener('click', async () => {
  try {
    const [users, books] = await Promise.all([api('usuarios'), api('libros')]);
    fillSelect('loanUser', users, 'id', 'nombre');
    const avail = books.filter(b => b.stock > 0);
    document.getElementById('loanBook').innerHTML = avail.length
      ? avail.map(b=>`<option value="${b.id}">${esc(b.titulo)} (${b.stock} disp.)</option>`).join('')
      : '<option disabled>Sin libros disponibles</option>';
    openOv('ovLoan');
  } catch(e) { toast(e.message,'err'); }
});

document.getElementById('fLoan').addEventListener('submit', async e => {
  e.preventDefault();
  const body = {
    usuario_id: +document.getElementById('loanUser').value,
    libro_id:   +document.getElementById('loanBook').value,
  };
  try {
    await api('prestamos',{method:'POST',body});
    toast('Préstamo registrado.');
    closeOv('ovLoan'); loadLoans();
  } catch(e) { toast(e.message,'err'); }
});

async function devolver(id) {
  if (!await confirm('¿Registrar la devolución de este préstamo?')) return;
  try { await api('prestamos',{id,method:'PATCH'}); toast('Devolución registrada.'); loadLoans(); }
  catch(e) { toast(e.message,'err'); }
}

async function delLoan(id) {
  if (!await confirm('¿Eliminar este registro de préstamo?')) return;
  try { await api('prestamos',{id,method:'DELETE'}); toast('Préstamo eliminado.'); loadLoans(); }
  catch(e) { toast(e.message,'err'); }
}

// ════════════════════════════════════════════════════════════════════════════
//  CATEGORÍAS
// ════════════════════════════════════════════════════════════════════════════
async function loadCats() {
  try {
    _cats = [];
    const rows = await api('categorias');
    _cats = rows;
    document.querySelector('#tblCats tbody').innerHTML = rows.length
      ? rows.map(c=>`<tr>
          <td><strong>${esc(c.nombre)}</strong></td>
          <td>${c.descripcion?esc(c.descripcion):'<span style="color:var(--txt3)">—</span>'}</td>
          <td class="actions">
            <button class="act-btn" onclick="editCat(${c.id})">Editar</button>
            <button class="act-btn del" onclick="delCat(${c.id})">Borrar</button>
          </td>
        </tr>`).join('')
      : '<tr class="empty"><td colspan="3">No hay categorías</td></tr>';
  } catch(e) { toast(e.message,'err'); }
}

document.getElementById('btnNuevaCat').addEventListener('click', () => {
  document.getElementById('fCat').reset();
  document.getElementById('catId').value = '';
  document.getElementById('mCatTitle').textContent = 'Nueva categoría';
  openOv('ovCat');
});

async function editCat(id) {
  try {
    const c = await api('categorias',{id});
    document.getElementById('catId').value    = id;
    document.getElementById('catNombre').value= c.nombre;
    document.getElementById('catDesc').value  = c.descripcion||'';
    document.getElementById('mCatTitle').textContent = 'Editar categoría';
    openOv('ovCat');
  } catch(e) { toast(e.message,'err'); }
}

document.getElementById('fCat').addEventListener('submit', async e => {
  e.preventDefault();
  const id = document.getElementById('catId').value;
  const body = {
    nombre:      document.getElementById('catNombre').value,
    descripcion: document.getElementById('catDesc').value || null,
  };
  try {
    if (id) { await api('categorias',{id:+id,method:'PUT',body}); toast('Categoría actualizada.'); }
    else    { await api('categorias',{method:'POST',body}); toast('Categoría creada.'); }
    closeOv('ovCat'); loadCats();
  } catch(e) { toast(e.message,'err'); }
});

async function delCat(id) {
  if (!await confirm('¿Eliminar esta categoría?')) return;
  try { await api('categorias',{id,method:'DELETE'}); toast('Categoría eliminada.'); loadCats(); }
  catch(e) { toast(e.message,'err'); }
}

// ── Arranque ──────────────────────────────────────────────────────────────────
loadDashboard();
