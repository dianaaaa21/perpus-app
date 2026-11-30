<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        // Request $request ditambahkan sebagai parameter, untuk membaca query string ?search=...

        $books = Book::when($request->search, function ($query, $search) {
            // Blok ini HANYA dijalankan apabila $request->search tidak kosong
            // where(...)->orWhere(...) berarti: cocok di judul ATAU cocok di pengarang
            $query->where('judul', 'like', "%{$search}%")
                  ->orWhere('pengarang', 'like', "%{$search}%");
        })->latest()->paginate(10)->withQueryString();

        // withQueryString() memastikan kata kunci pencarian tetap terbawa saat pindah halaman paginasi

        return inertia('Books/Index', [
            'books' => $books,
            'search' => $request->search,  // dikirim balik ke Vue agar kotak pencarian tetap terisi
        ]);
    }

    /**
     * Endpoint JSON untuk live search buku (dipanggil oleh Axios).
     */
    public function search(Request $request)
    {
        // Kata kunci dibaca dari query string, misalnya /books/search?q=laravel
        $kataKunci = $request->query('q', '');

        // Dua kondisi (judul ATAU pengarang) dikelompokkan di dalam satu function,
        // lalu diambil maksimal 10 baris dengan kolom yang diperlukan saja
        $books = Book::where(function ($query) use ($kataKunci) {
            $query->where('judul', 'like', "%{$kataKunci}%")
                  ->orWhere('pengarang', 'like', "%{$kataKunci}%");
        })
            ->latest()
            ->limit(10)
            ->get(['id', 'kode_buku', 'judul', 'pengarang', 'stok']);

        // response()->json() mengirim data mentah (JSON), bukan halaman Inertia
        return response()->json($books);
    }

    public function create()
    {
        return inertia('Books/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_buku' => 'required|unique:books',
            'judul'     => 'required|max:255',
            'pengarang' => 'required|max:255',
            'penerbit'  => 'nullable|max:255',
            'tahun'     => 'nullable|digits:4',
            'stok'      => 'required|integer|min:0',
        ]);

        Book::create($validated);

        return redirect()->route('books.index')->with('success', 'Buku berhasil ditambahkan');
    }

    public function show(Book $book)
    {
        //
    }

    public function edit(Book $book)
    {
        // $book sudah otomatis berisi data buku yang akan diedit (hasil Route Model Binding)
        // Kirim data tersebut ke halaman Vue 'Books/Edit' agar form bisa menampilkan nilai lama
        return inertia('Books/Edit', [
            'book' => $book,
        ]);
    }

    public function update(Request $request, Book $book)
    {
        // Aturan validasi sama seperti store() pada Pertemuan 6, dengan SATU perbedaan penting:
        // aturan unique:books untuk kode_buku perlu mengizinkan kode milik buku ini sendiri,
        // karena jika tidak, Laravel akan mengira kode_buku ini 'sudah dipakai' oleh dirinya sendiri
        $validated = $request->validate([
            'kode_buku' => 'required|unique:books,kode_buku,' . $book->id, // kecualikan id buku ini
            'judul' => 'required|max:255',
            'pengarang' => 'required|max:255',
            'penerbit' => 'nullable|max:255',
            'tahun' => 'nullable|digits:4',
            'stok' => 'required|integer|min:0',
        ]);

        // Mengganti data lama pada $book dengan data baru yang sudah divalidasi
        $book->update($validated);

        // Kembali ke daftar buku, sertakan flash message (lihat Dasar Teori E.3)
        return redirect()->route('books.index')->with('success', 'Buku berhasil diperbarui');
    }

    public function destroy(Book $book)
    {
        // Menghapus baris data buku ini secara permanen dari tabel books
        $book->delete();

        // Kembali ke daftar buku, sertakan flash message
        return redirect()->route('books.index')->with('success', 'Buku berhasil dihapus');
    }
}
