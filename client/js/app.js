
const API_URL = "http://127.0.0.1:8000/api";

let currentPage = 1;
let currentSearch = "";
let categories = [];

const bookTableBody = document.getElementById("bookTableBody");
const totalBooks = document.getElementById("totalBooks");
const totalStock = document.getElementById("totalStock");
const availableStock = document.getElementById("availableStock");
const searchBook = document.getElementById("searchBook");
const refreshButton = document.getElementById("refreshButton");
const addBookButton = document.getElementById("addBookButton");
const pagination = document.getElementById("pagination");
const loading = document.getElementById("loading");
const errorMessage = document.getElementById("errorMessage");

const bookModal = document.getElementById("bookModal");
const bookForm = document.getElementById("bookForm");
const bookId = document.getElementById("bookId");
const modalTitle = document.getElementById("modalTitle");
const closeModal = document.getElementById("closeModal");
const cancelModal = document.getElementById("cancelModal");
const saveBookButton = document.getElementById("saveBookButton");
const formError = document.getElementById("formError");

// Mengamankan teks sebelum ditampilkan ke HTML
function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[character]);
}

// Mengambil data kategori
async function loadCategories() {
    try {
        const response = await fetch(`${API_URL}/categories`, {
            headers: {
                "Accept": "application/json"
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Gagal mengambil kategori.");
        }

        categories = result.data;

        const categorySelect = document.getElementById("category_id");

        categorySelect.innerHTML = `
            <option value="">Pilih Kategori</option>
            ${categories.map(category => `
                <option value="${category.id}">
                    ${escapeHTML(category.name)}
                </option>
            `).join("")}
        `;
    } catch (error) {
        console.error(error);
        showError("Gagal mengambil data kategori.");
    }
}

// Mengambil data buku
async function loadBooks(page = 1) {
    currentPage = page;

    loading.hidden = false;
    errorMessage.hidden = true;

    try {
        const url = new URL(`${API_URL}/books`);

        url.searchParams.set("page", currentPage);

        if (currentSearch) {
            url.searchParams.set("search", currentSearch);
        }

        const response = await fetch(url, {
            headers: {
                "Accept": "application/json"
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Gagal mengambil data buku.");
        }

        const books = result.data.data;
        const paginationData = result.data;

        renderBooks(books);
        renderPagination(paginationData);

        totalBooks.textContent = paginationData.total;

        totalStock.textContent = books.reduce(
            (sum, book) => sum + Number(book.stock || 0), 0
        );

        availableStock.textContent = books.reduce(
            (sum, book) => sum + Number(book.available_stock || 0), 0
        );

    } catch (error) {
        console.error(error);
        showError("Tidak dapat terhubung ke server. Pastikan Laravel sedang berjalan.");
    } finally {
        loading.hidden = true;
    }
}

// Menampilkan tabel buku
function renderBooks(books) {
    if (!books.length) {
        bookTableBody.innerHTML = `
            <tr>
                <td colspan="9" style="text-align:center">
                    Data buku tidak ditemukan.
                </td>
            </tr>
        `;
        return;
    }

    bookTableBody.innerHTML = books.map(book => `
        <tr>
            <td>${escapeHTML(book.isbn)}</td>
            <td>${escapeHTML(book.title)}</td>
            <td>${escapeHTML(book.author)}</td>
            <td>${escapeHTML(book.category?.name || "-")}</td>
            <td>${escapeHTML(book.publisher || "-")}</td>
            <td>${escapeHTML(book.stock)}</td>
            <td>${escapeHTML(book.available_stock)}</td>
            <td>${escapeHTML(book.shelf_location || "-")}</td>
            <td>
                <button class="btn-edit" data-action="edit" data-id="${Number(book.id)}">
                    Edit
                </button>
                <button class="btn-delete" data-action="delete" data-id="${Number(book.id)}">
                    Hapus
                </button>
            </td>
        </tr>
    `).join("");
}

// Pagination
function renderPagination(data) {
    const lastPage = data.last_page;

    pagination.innerHTML = "";

    if (lastPage <= 1) return;

    for (let page = 1; page <= lastPage; page++) {
        const button = document.createElement("button");

        button.textContent = page;

        if (page === currentPage) {
            button.classList.add("active");
        }

        button.addEventListener("click", () => loadBooks(page));

        pagination.appendChild(button);
    }
}

// Menampilkan pesan error
function showError(message) {
    errorMessage.textContent = message;
    errorMessage.hidden = false;
}

// Membuka modal tambah buku
function openAddModal() {
    bookForm.reset();
    bookId.value = "";
    formError.textContent = "";
    modalTitle.textContent = "Tambah Buku";
    saveBookButton.textContent = "Simpan";

    bookModal.hidden = false;
}

// Menutup modal
function hideModal() {
    bookModal.hidden = true;
    bookForm.reset();
    formError.textContent = "";
}

// Membuka modal edit buku
async function openEditModal(id) {
    try {
        const response = await fetch(`${API_URL}/books/${id}`, {
            headers: {
                "Accept": "application/json"
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Gagal mengambil detail buku.");
        }

        const book = result.data;

        bookForm.reset();
        bookId.value = book.id;

        document.getElementById("title").value = book.title || "";
        document.getElementById("isbn").value = book.isbn || "";
        document.getElementById("author").value = book.author || "";
        document.getElementById("category_id").value = book.category_id || "";
        document.getElementById("publisher").value = book.publisher || "";
        document.getElementById("publication_year").value = book.publication_year || "";
        document.getElementById("stock").value = book.stock ?? 0;
        document.getElementById("shelf_location").value = book.shelf_location || "";
        document.getElementById("description").value = book.description || "";

        formError.textContent = "";
        modalTitle.textContent = "Edit Buku";
        saveBookButton.textContent = "Perbarui";

        bookModal.hidden = false;

    } catch (error) {
        console.error(error);
        alert(error.message);
    }
}

// Menyimpan buku baru atau memperbarui buku
async function saveBook(event) {
    event.preventDefault();

    formError.textContent = "";

    const id = bookId.value;

    const formData = new FormData(bookForm);

    const data = Object.fromEntries(formData.entries());

    data.stock = Number(data.stock);
    data.category_id = Number(data.category_id);

    const url = id
        ? `${API_URL}/books/${id}`
        : `${API_URL}/books`;

    const method = id ? "PUT" : "POST";

    saveBookButton.disabled = true;
    saveBookButton.textContent = "Menyimpan...";

    try {
        const response = await fetch(url, {
            method: method,
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json"
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (!response.ok) {
            if (response.status === 422 && result.errors) {
                const messages = Object.values(result.errors).flat();
                throw new Error(messages.join("\n"));
            }

            throw new Error(result.message || "Gagal menyimpan buku.");
        }

        alert(result.message);

        hideModal();
        await loadBooks(currentPage);

    } catch (error) {
        formError.textContent = error.message;
    } finally {
        saveBookButton.disabled = false;
        saveBookButton.textContent = id ? "Perbarui" : "Simpan";
    }
}

// Menghapus buku
async function deleteBook(id) {
    const confirmation = confirm(
        "Apakah Anda yakin ingin menghapus buku ini?"
    );

    if (!confirmation) return;

    try {
        const response = await fetch(`${API_URL}/books/${id}`, {
            method: "DELETE",
            headers: {
                "Accept": "application/json"
            }
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || "Gagal menghapus buku.");
        }

        alert(result.message);

        await loadBooks(currentPage);

    } catch (error) {
        alert(error.message);
    }
}

// Event tombol tambah
addBookButton.addEventListener("click", openAddModal);

// Event tombol tutup dan batal
closeModal.addEventListener("click", hideModal);
cancelModal.addEventListener("click", hideModal);

// Event submit form
bookForm.addEventListener("submit", saveBook);

// Event tombol refresh
refreshButton.addEventListener("click", () => {
    loadBooks(currentPage);
});

// Event pencarian
let searchTimeout;

searchBook.addEventListener("input", () => {
    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(() => {
        currentSearch = searchBook.value.trim();
        loadBooks(1);
    }, 400);
});

// Event tombol edit dan hapus pada tabel
bookTableBody.addEventListener("click", event => {
    const button = event.target.closest("button[data-action]");

    if (!button) return;

    const id = button.dataset.id;
    const action = button.dataset.action;

    if (action === "edit") {
        openEditModal(id);
    }

    if (action === "delete") {
        deleteBook(id);
    }
});

// Memulai aplikasi
async function initializeApp() {
    await loadCategories();
    await loadBooks();
}

initializeApp();
