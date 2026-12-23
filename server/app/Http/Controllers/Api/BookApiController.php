<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookApiController extends Controller
{
    // Menampilkan daftar buku
    public function index(Request $request)
    {
        $books = Book::with('category')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('author', 'like', "%{$search}%")
                      ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Data buku berhasil diambil.',
            'data' => $books,
        ]);
    }

    // Menampilkan kategori untuk pilihan form buku
    public function categories()
    {
        return response()->json([
            'success' => true,
            'data' => Category::orderBy('name')->get(),
        ]);
    }

    // Menambahkan buku
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'isbn' => 'required|string|max:30|unique:books,isbn',
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|integer|min:1000|max:2100',
            'description' => 'nullable|string',
            'stock' => 'required|integer|min:0',
            'shelf_location' => 'nullable|string|max:255',
        ]);

        $validated['available_stock'] = $validated['stock'];

        $book = Book::create($validated);
        $book->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil ditambahkan.',
            'data' => $book,
        ], 201);
    }

    // Menampilkan satu buku
    public function show(Book $book)
    {
        return response()->json([
            'success' => true,
            'data' => $book->load('category'),
        ]);
    }

    // Memperbarui buku
    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'isbn' => [
                'required',
                'string',
                'max:30',
                Rule::unique('books', 'isbn')->ignore($book->id),
            ],
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|integer|min:1000|max:2100',
            'description' => 'nullable|string',
            'stock' => 'required|integer|min:0',
            'shelf_location' => 'nullable|string|max:255',
        ]);

        // Mempertahankan jumlah buku yang sedang dipinjam
        $borrowed = $book->stock - $book->available_stock;

        if ($validated['stock'] < $borrowed) {
            return response()->json([
                'success' => false,
                'message' => 'Stok tidak boleh lebih kecil dari jumlah buku yang sedang dipinjam.',
            ], 422);
        }

        $validated['available_stock'] =
            $validated['stock'] - $borrowed;

        $book->update($validated);
        $book->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Data buku berhasil diperbarui.',
            'data' => $book,
        ]);
    }

    // Menghapus buku
    public function destroy(Book $book)
    {
        if (
            $book->loanDetails()->exists() ||
            $book->stockLogs()->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak dapat dihapus karena memiliki riwayat transaksi.',
            ], 409);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil dihapus.',
        ]);
    }
}
