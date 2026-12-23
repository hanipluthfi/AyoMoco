<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AYOMOCO - Inventory Perpustakaan</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-icon">📚</span>
            <div>
                <h2>AYOMOCO</h2>
                <small>Library Inventory</small>
            </div>
        </div>

        <nav class="navigation">
            <p class="nav-label">MENU UTAMA</p>

            <a href="#" class="nav-link active">
                <span>▦</span> Dashboard
            </a>

            <a href="#books" class="nav-link">
                <span>📖</span> Data Buku
            </a>

            <a href="#" class="nav-link">
                <span>🏷️</span> Kategori
            </a>

            <a href="#" class="nav-link">
                <span>👥</span> Anggota
            </a>

            <a href="#" class="nav-link">
                <span>📋</span> Peminjaman
            </a>

            <a href="#" class="nav-link">
                <span>↩️</span> Pengembalian
            </a>
        </nav>

        <div class="sidebar-footer">
            <p>AYOMOCO</p>
            <small>Sistem Inventory Perpustakaan</small>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">
            <div>
                <h2>Dashboard</h2>
                <p>Selamat datang di sistem inventory perpustakaan.</p>
            </div>

            <div class="user-profile">
                <div class="avatar">A</div>
                <div>
                    <strong>Administrator</strong>
                    <small>Admin</small>
                </div>
            </div>
        </header>

        <!-- WELCOME -->
        <section class="welcome">
            <div>
                <h1>Dashboard Inventory Perpustakaan</h1>
                <p>Kelola koleksi buku perpustakaan dengan lebih mudah.</p>
            </div>
            <span class="welcome-icon">📚</span>
        </section>

        <!-- STATISTICS -->
        <section class="statistics">
            <div class="stat-card">
                <div>
                    <p>Total Judul Buku</p>
                    <h2 id="totalBooks">0</h2>
                </div>
                <span class="stat-icon blue">📚</span>
            </div>

            <div class="stat-card">
                <div>
                    <p>Total Stok Buku</p>
                    <h2 id="totalStock">0</h2>
                </div>
                <span class="stat-icon green">📦</span>
            </div>

            <div class="stat-card">
                <div>
                    <p>Buku Tersedia</p>
                    <h2 id="availableStock">0</h2>
                </div>
                <span class="stat-icon orange">✓</span>
            </div>
        </section>

        <!-- DATA BUKU -->
        <section class="book-section" id="books">

            <div class="section-header">
                <div>
                    <h2>Data Buku</h2>
                    <p>Daftar koleksi buku perpustakaan.</p>
                </div>
            </div>

            <!-- TOOLBAR -->
            <div class="table-toolbar">
                <input
                    type="search"
                    id="searchBook"
                    placeholder="Cari judul, penulis, atau ISBN..."
                >

                <div class="toolbar-actions">
                    <button type="button" id="refreshButton" class="btn-refresh">
                        ↻ Muat Ulang
                    </button>

                    <button type="button" id="addBookButton" class="btn-add">
                        + Tambah Buku
                    </button>
                </div>
            </div>

            <div id="loading" class="status-message">
                Memuat data buku...
            </div>

            <div id="errorMessage" class="status-message error" hidden></div>

            <!-- TABLE -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Judul Buku</th>
                            <th>Penulis</th>
                            <th>Kategori</th>
                            <th>Penerbit</th>
                            <th>Tahun</th>
                            <th>Stok</th>
                            <th>Lokasi Rak</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="bookTableBody"></tbody>
                </table>
            </div>

            <div id="pagination" class="pagination"></div>

        </section>

        <!-- MODAL FORM BUKU -->
        <div id="bookModal" class="modal" hidden>
            <div class="modal-content">

                <div class="modal-header">
                    <div>
                        <h2 id="modalTitle">Tambah Buku</h2>
                        <p>Lengkapi informasi buku berikut.</p>
                    </div>

                    <button type="button" id="closeModal" class="close-button">
                        &times;
                    </button>
                </div>

                <form id="bookForm">

                    <input type="hidden" id="bookId">

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="title">Judul Buku *</label>
                            <input type="text" id="title" maxlength="255" required>
                        </div>

                        <div class="form-group">
                            <label for="isbn">ISBN *</label>
                            <input type="text" id="isbn" maxlength="30" required>
                        </div>

                        <div class="form-group">
                            <label for="author">Penulis *</label>
                            <input type="text" id="author" maxlength="255" required>
                        </div>

                        <div class="form-group">
                            <label for="category_id">Kategori *</label>
                            <select id="category_id" required>
                                <option value="">Memuat kategori...</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="publisher">Penerbit</label>
                            <input type="text" id="publisher" maxlength="255">
                        </div>

                        <div class="form-group">
                            <label for="publication_year">Tahun Terbit</label>
                            <input type="number" id="publication_year"
                                   min="1000" max="2100">
                        </div>

                        <div class="form-group">
                            <label for="stock">Jumlah Stok *</label>
                            <input type="number" id="stock" min="0" required>
                        </div>

                        <div class="form-group">
                            <label for="shelf_location">Lokasi Rak</label>
                            <input type="text" id="shelf_location" maxlength="255">
                        </div>

                        <div class="form-group full-width">
                            <label for="description">Deskripsi</label>
                            <textarea id="description" rows="4"></textarea>
                        </div>

                    </div>

                    <div id="formError" class="form-error" hidden></div>

                    <div class="form-actions">
                        <button type="button" id="cancelModal" class="btn-cancel">
                            Batal
                        </button>

                        <button type="submit" id="saveBookButton" class="btn-add">
                            Simpan Buku
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <footer class="footer">
            © 2026 AYOMOCO - Sistem Inventory Perpustakaan
        </footer>

    </main>

    <script src="js/app.js"></script>

</body>
</html>
