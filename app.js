const api = async (action, data = {}) => {
  const body = new URLSearchParams({ action, ...data });
  const res = await fetch('api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body
  });
  const json = await res.json();
  if (!json.success) throw new Error(json.message || 'Request failed');
  return json.data;
};

const toast = (msg) => {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.style.display = 'block';
  clearTimeout(toast._t);
  toast._t = setTimeout(() => el.style.display = 'none', 2200);
};

const sections = [...document.querySelectorAll('.section')];
const showSection = (id) => {
  sections.forEach(s => s.classList.remove('active'));
  document.getElementById(id).classList.add('active');
};

const appView = document.getElementById('appView');
const authView = document.getElementById('authView');
const sessionText = document.getElementById('sessionText');
const studentForm = document.getElementById('studentForm');
const guidanceForm = document.getElementById('guidanceForm');
const searchStudents = document.getElementById('searchStudents');
const filterGrade = document.getElementById('filterGrade');

let currentUser = null;
let studentsCache = [];
let guidanceCache = [];
let usersCache = [];

document.querySelectorAll('.auth-tabs .tab').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.auth-tabs .tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
    document.getElementById(btn.dataset.tab).classList.add('active');
  });
});

document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = new FormData(e.target);
  try {
    await api('login', {
      username: form.get('username'),
      password: form.get('password')
    });
    toast('Logged in');
    await initApp();
  } catch (err) {
    alert(err.message);
  }
});

document.getElementById('registerForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = new FormData(e.target);
  try {
    await api('register', {
      username: form.get('username'),
      password: form.get('password')
    });
    toast('Account created. You can log in now.');
    e.target.reset();
  } catch (err) {
    alert(err.message);
  }
});

document.getElementById('logoutBtn').addEventListener('click', async () => {
  try { await api('logout'); } catch(e) {}
  location.reload();
});

document.querySelectorAll('.sidebar button[data-section]').forEach(btn => {
  btn.addEventListener('click', async () => {
    const section = btn.dataset.section;
    showSection(section);
    if (section === 'students') renderStudents();
    if (section === 'guidance') renderGuidance();
    if (section === 'users') renderUsers();
  });
});

searchStudents.addEventListener('input', renderStudents);
filterGrade.addEventListener('input', renderStudents);

studentForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = new FormData(studentForm);
  const payload = Object.fromEntries(form.entries());

  try {
    if (payload.id) {
      await api('update_student', payload);
      toast('Student updated');
    } else {
      await api('create_student', payload);
      toast('Student saved');
    }
    studentForm.reset();
    studentForm.querySelector('[name="id"]').value = '';
    await loadData();
    showSection('students');
  } catch (err) {
    alert(err.message);
  }
});

document.getElementById('resetStudentBtn').addEventListener('click', () => {
  studentForm.reset();
  studentForm.querySelector('[name="id"]').value = '';
});

guidanceForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = new FormData(guidanceForm);
  const payload = Object.fromEntries(form.entries());
  try {
    await api('add_guidance', payload);
    toast('Guidance record saved');
    guidanceForm.reset();
    await loadData();
    showSection('guidance');
  } catch (err) {
    alert(err.message);
  }
});

async function initApp() {
  try {
    currentUser = await api('me');
    authView.classList.add('hidden');
    appView.classList.remove('hidden');
    sessionText.textContent = `${currentUser.username} • ${currentUser.role}`;
    document.querySelectorAll('.admin-only').forEach(el => {
      el.style.display = currentUser.role === 'admin' ? 'block' : 'none';
    });
    await loadData();
    showSection('dashboard');
  } catch (err) {
    authView.classList.remove('hidden');
    appView.classList.add('hidden');
  }
}

async function loadData() {
  const data = await api('dashboard');
  studentsCache = data.students;
  guidanceCache = data.guidance;
  usersCache = data.users;
  document.getElementById('countStudents').textContent = studentsCache.length;
  document.getElementById('countGuidance').textContent = guidanceCache.length;
  document.getElementById('countUsers').textContent = usersCache.length;
  renderProfile();
  renderStudents();
  renderGuidance();
  renderUsers();
}

function renderProfile() {
  const myProfile = document.getElementById('myProfile');
  const mine = studentsCache.find(s => String(s.user_id) === String(currentUser.id));
  if (!mine) {
    myProfile.innerHTML = 'No student profile saved yet.';
    return;
  }
  myProfile.innerHTML = `
    <strong>${mine.full_name}</strong><br>
    Birthday: ${mine.birthday}<br>
    Sex: ${mine.sex}<br>
    Grade & Section: ${mine.grade_section}<br>
    LRN: ${mine.lrn}
  `;
  studentForm.querySelector('[name="id"]').value = mine.id;
  studentForm.querySelector('[name="full_name"]').value = mine.full_name;
  studentForm.querySelector('[name="birthday"]').value = mine.birthday;
  studentForm.querySelector('[name="sex"]').value = mine.sex;
  studentForm.querySelector('[name="grade_section"]').value = mine.grade_section;
  studentForm.querySelector('[name="lrn"]').value = mine.lrn;
}

function renderStudents() {
  const q = searchStudents.value.trim().toLowerCase();
  const g = filterGrade.value.trim().toLowerCase();
  const tbody = document.getElementById('studentsTable');
  tbody.innerHTML = '';

  studentsCache
    .filter(s => {
      const text = `${s.full_name} ${s.lrn}`.toLowerCase();
      const grade = String(s.grade_section || '').toLowerCase();
      return (!q || text.includes(q)) && (!g || grade.includes(g));
    })
    .forEach(s => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${escapeHtml(s.full_name)}</td>
        <td>${s.birthday}</td>
        <td>${s.sex}</td>
        <td>${escapeHtml(s.grade_section)}</td>
        <td>${escapeHtml(s.lrn)}</td>
        <td>
          <div class="actions">
            <button class="btn info" onclick='editStudent(${JSON.stringify(s)})'>Edit</button>
            <button class="btn delete" onclick="removeStudent(${s.id})">Delete</button>
          </div>
        </td>
      `;
      tbody.appendChild(tr);
    });
}

function renderGuidance() {
  const tbody = document.getElementById('guidanceTable');
  tbody.innerHTML = '';
  guidanceCache.forEach(r => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${escapeHtml(r.full_name || '')}</td>
      <td>${escapeHtml(r.lrn || '')}</td>
      <td>${escapeHtml(r.note || '')}</td>
      <td>${r.created_at || ''}</td>
    `;
    tbody.appendChild(tr);
  });
}

function renderUsers() {
  const tbody = document.getElementById('usersTable');
  tbody.innerHTML = '';
  usersCache.forEach(u => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${escapeHtml(u.username)}</td>
      <td>${u.role}</td>
      <td>${u.created_at}</td>
      <td>
        <div class="actions">
          <button class="btn delete" onclick="removeUser(${u.id})" ${u.id === currentUser.id ? 'disabled' : ''}>Delete</button>
        </div>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

window.editStudent = (student) => {
  studentForm.querySelector('[name="id"]').value = student.id;
  studentForm.querySelector('[name="full_name"]').value = student.full_name;
  studentForm.querySelector('[name="birthday"]').value = student.birthday;
  studentForm.querySelector('[name="sex"]').value = student.sex;
  studentForm.querySelector('[name="grade_section"]').value = student.grade_section;
  studentForm.querySelector('[name="lrn"]').value = student.lrn;
  showSection('home');
};

window.removeStudent = async (id) => {
  if (!confirm('Delete this student record?')) return;
  try {
    await api('delete_student', { id });
    toast('Student deleted');
    await loadData();
  } catch (err) {
    alert(err.message);
  }
};

window.removeUser = async (id) => {
  if (!confirm('Delete this user account?')) return;
  try {
    await api('delete_user', { id });
    toast('User deleted');
    await loadData();
  } catch (err) {
    alert(err.message);
  }
};

function escapeHtml(str) {
  return String(str || '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

initApp();
