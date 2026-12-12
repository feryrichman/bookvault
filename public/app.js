const tbody = document.getElementById('books-tbody');
const bookForm = document.getElementById('book-form');
const bookIdInput = document.getElementById('book-id');
const titleInput = document.getElementById('title');
const authorInput = document.getElementById('author');
const yearInput = document.getElementById('year');
const statusInput = document.getElementById('status');
const saveBtn = document.getElementById('save-btn');
const cancelBtn = document.getElementById('cancel-btn');
const statusMsg = document.getElementById('status-msg');

let allBooks = [];

// Helper anti-XSS: mengamankan teks sebelum dimasukkan ke innerHTML

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function showStatus(text, isError = false) {
    statusMsg.textContent = text;
    statusMsg.style.color = isError ? '#dc2626' : '#16a34a';
    setTimeout(() => { statusMsg.textContent = ''; }, 4000);
}

// 1. Cek Session User Saat Halaman Dibuka

async function checkAuth() {
    const res = await fetch('../api/auth.php?action=me');
    if (res.status === 401) {
        window.location.href = 'login.html';
        return;
    }
    const data = await res.json();
    document.getElementById('user-greeting').textContent = `Halo, ${data.user.username}!`;
    loadBooks();
}

// 2. Ambil & Render Daftar Buku (GET)

async function loadBooks() {
    const res = await fetch('../api/books.php');
    if (res.status === 401) {
        window.location.href = 'login.html';
        return;
    }

    const result = await res.json();
    const books = result.data || [];
    allBooks = books; // Simpan semua buku untuk keperluan edit

    if (books.length === 0) {
         tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Belum ada buku. Tambahkan buku pertamamu di atas !</td></tr>';
         return;
    }

    tbody.innerHTML = books.map((book, index) => {
        let badgeClass = 'badge-belum';
        if (book.status === 'Sedang Dibaca') badgeClass = 'badge-sedang';
        if (book.status === 'Selesai') badgeClass = 'badge-selesai';

        return `
            <tr>
                <td>${index + 1}</td>
                <td><strong>${escapeHtml(book.title)}</strong></td>
                <td>${escapeHtml(book.author)}</td>
                <td>${book.year ? escapeHtml(String(book.year)) : '-'}</td>
                <td><span class="badge ${badgeClass}">${escapeHtml(book.status)}</span></td>
                <td>
                    <button class="btn-edit" onclick='startEdit(${book.id})'>Edit</button>
                    <button class="btn-delete" onclick="deleteBook(${book.id})">Hapus</button>
                </td>
            </tr>
        `;
    }).join('');
}

// 3. Tambah (POST) atau Update Buku (PUT)

bookForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = bookIdInput.value;
    const isEdit = id !== '';

    const payLoad = {
        title: titleInput.value,
        author: authorInput.value,
        year: yearInput.valuel,
        status: statusInput.value
    };

    const url = isEdit ? `../api/books.php?id=${id}` : '../api/books.php';
    const method = isEdit ? 'PUT' : 'POST';

    const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payLoad)
    });

    const data = await res.json();

    if (!res.ok) {
        showStatus(`[HTTP ${res.status}] ${data.message}`, true);
        return;
    }

    showStatus(`[HTTP ${res.status}] ${data.message}`);
    resetForm();
    loadBooks();
});

// 4. Hapus Buku (DELETE)

async function deleteBook(id) {
    if (!confirm('Yakin ingin menghapus buku ini?')) return;

    const res = await fetch(`../api/books.php?id=${id}`, { method: 'DELETE' });
    const data = await res.json();

    if (!res.ok) {
        showStatus(`[HTTP ${res.status}] ${data.message}`, true);
        return;
    }

    showStatus(`[HTTP ${res.status}] ${data.message}`);
    loadBooks();
}

// Helper Mode Edit

function startEdit(id) {
    const book = allBooks.find(b => Number(b.id) === Number(id));
    if (!book) return;

    bookIdInput.value = book.id;
    titleInput.value = book.title;
    authorInput.value = book.author;
    yearInput.value = book.year || '';
    statusInput.value = book.status;
    saveBtn.value = 'Update';
    cancelBtn.style.display = 'inline-block';
    titleInput.focus();
}

function resetForm() {
    bookForm.reset();
    bookIdInput.value = '';
    saveBtn.textContent = 'Tambah';
    cancelBtn.style.display = 'none';
}

cancelBtn.addEventListener('click', resetForm);

// 5. Logout

document.getElementById('logout-btn').addEventListener('click', async () => {
    await fetch('../api/auth.php?action=logout', { method: 'POST' });
    window.location.href = 'login.html';
});

// Jalankan saat halaman dibuka

checkAuth();