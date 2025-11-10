// Minimal frontend for NoteVault API (served at project root)

function el(id){ return document.getElementById(id); }

function setAuthUI(userEmail){
  const area = el('auth-area');
  area.innerHTML = `Logged in as ${userEmail} <button id="btn-logout">Logout</button>`;
  el('btn-logout').addEventListener('click', ()=>{ localStorage.removeItem('nv_token'); location.reload(); });
}

function getToken(){ return localStorage.getItem('nv_token'); }

async function api(path, opts = {}){
  opts.headers = opts.headers || {};
  opts.headers['Content-Type'] = 'application/json';
  const token = getToken();
  if (token) opts.headers['Authorization'] = 'Bearer ' + token;
  const res = await fetch(path, opts);
  const text = await res.text();
  try { return {ok: res.ok, status: res.status, data: JSON.parse(text)}; } catch(e){ return {ok: res.ok, status: res.status, data: text}; }
}

// Auth
document.addEventListener('click', (e)=>{
  if (e.target && e.target.id === 'btn-login') loginHandler();
  if (e.target && e.target.id === 'btn-register') registerHandler();
  if (e.target && e.target.id === 'btn-create') createNote();
});

async function loginHandler(){
  const email = el('login-email').value; const password = el('login-password').value;
  const r = await api('/login', {method:'POST', body: JSON.stringify({email, password})});
  if (!r.ok) return showAuthMsg(r.data.error || 'Login failed');
  if (r.data.token){ localStorage.setItem('nv_token', r.data.token); showAuthMsg('Login successful'); initAfterAuth(); }
}

async function registerHandler(){
  const name = el('reg-name').value; const email = el('reg-email').value; const password = el('reg-password').value;
  const r = await api('/register', {method:'POST', body: JSON.stringify({name,email,password})});
  if (!r.ok) return showAuthMsg(r.data.error || 'Registration failed');
  showAuthMsg('Registered — you can now log in');
}

function showAuthMsg(m){ el('auth-msg').innerText = m; }

// Notes
async function initAfterAuth(){
  const token = getToken();
  if (!token) return;
  const listResp = await api('/notes', {method:'GET'});
  if (!listResp.ok){ showAuthMsg('Token invalid or expired'); return; }
  el('auth-section').classList.add('hidden');
  el('notes-section').classList.remove('hidden');
  setAuthUI(extractEmailFromToken(token) || 'user');
  renderNotes(listResp.data.notes || []);
}

function extractEmailFromToken(token){
  try{ const p = JSON.parse(atob(token.split('.')[1])); return p.email || p.sub || null; }catch(e){return null}
}

async function createNote(){
  const title = el('note-title').value; const content = el('note-content').value;
  const r = await api('/notes', {method:'POST', body: JSON.stringify({title,content})});
  if (!r.ok){ alert(r.data.error || 'Create failed'); return; }
  el('note-title').value=''; el('note-content').value='';
  loadNotes();
}

async function loadNotes(){
  const r = await api('/notes', {method:'GET'});
  if (!r.ok){ alert('Failed to load notes'); return; }
  renderNotes(r.data.notes || []);
}

function renderNotes(notes){
  const list = el('notes-list'); list.innerHTML='';
  const tpl = document.getElementById('note-template');
  notes.forEach(n=>{
    const node = tpl.content.cloneNode(true);
    node.querySelector('.note-title').innerText = n.title;
    node.querySelector('.note-content').innerText = n.content;
    const btnEdit = node.querySelector('.btn-edit');
    const btnArchive = node.querySelector('.btn-archive');
    const btnDelete = node.querySelector('.btn-delete');
    btnEdit.addEventListener('click', ()=>editNote(n));
    btnArchive.addEventListener('click', ()=>toggleArchive(n));
    btnDelete.addEventListener('click', ()=>deleteNote(n));
    list.appendChild(node);
  });
}

function editNote(n){
  const title = prompt('Title', n.title);
  if (title === null) return;
  const content = prompt('Content', n.content);
  if (content === null) return;
  api(`/notes/${n.id}`, {method:'PUT', body: JSON.stringify({title,content})}).then(r=>{ if(!r.ok) alert('Update failed'); else loadNotes(); });
}

function toggleArchive(n){
  const archived = !n.archived;
  api(`/notes/${n.id}/archive`, {method:'PATCH', body: JSON.stringify({archived})}).then(r=>{ if(!r.ok) alert('Archive failed'); else loadNotes(); });
}

function deleteNote(n){
  if (!confirm('Delete this note?')) return;
  api(`/notes/${n.id}`, {method:'DELETE'}).then(r=>{ if(!r.ok) alert('Delete failed'); else loadNotes(); });
}

document.addEventListener('DOMContentLoaded', ()=>{ if (getToken()) initAfterAuth(); });
