<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

// Menerima props 'books' dan 'search' dari Controller
const props = defineProps({
    books: Object,
    search: String,
});

// Menyimpan nilai ketikan pada kotak pencarian, diisi dari props.search
const keyword = ref(props.search);

// Fungsi yang dijalankan saat menekan Enter pada kotak pencarian
function cari() {
    router.get('/books', { search: keyword.value });
}

// Fungsi untuk menghapus data buku dengan kotak konfirmasi
function hapus(id) {
    if (confirm('Yakin ingin menghapus buku ini?')) {
        router.delete(route('books.destroy', id));
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <h1>Data Buku</h1>

        <!-- Flash Message (Pemberitahuan berhasil ubah/hapus) -->
        <div v-if="$page.props.flash.success" style="color: red; margin-bottom: 10px;">
            {{ $page.props.flash.success }}
        </div>

        <Link href="/books/create">+ Tambah Buku</Link>

        <!-- Kotak Pencarian (Ditambahkan di atas tabel) -->
        <input
            v-model="keyword"
            @keyup.enter="cari"
            type="text"
            placeholder="Cari judul atau pengarang..."
            style="margin: 15px 0; padding: 5px; width: 250px;"
        >

        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Judul</th>
                    <th>Pengarang</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="book in books.data" :key="book.id">
                    <td>{{ book.kode_buku }}</td>
                    <td>{{ book.judul }}</td>
                    <td>{{ book.pengarang }}</td>
                    <td>{{ book.stok }}</td>
                    <td>
                        <!-- Tombol Edit -->
                        <Link :href="`/books/${book.id}/edit`">Edit</Link>
                        <!-- Tombol Hapus -->
                        <button @click="hapus(book.id)" style="margin-left: 5px;">Hapus</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </AuthenticatedLayout>
</template>