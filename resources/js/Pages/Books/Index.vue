<script setup>
// Mengambil layout dashboard yang sudah dibuat pada Pertemuan 5 (lengkap dengan
// Sidebar)
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onBeforeUnmount } from 'vue';
// Baris baru: ref sudah ada sejak Pertemuan 7; computed, watch, dan onBeforeUnmount
// baru dipakai mulai pertemuan ini
import axios from 'axios';
// Baris baru: Axios, alat untuk mengirimkan permintaan AJAX (dipasang pada Langkah 3)

const props = defineProps({
    books: Object,
    search: String,
});

// Isi kotak pencarian; ?? '' berarti "jika kosong, pakai teks kosong" agar tidak
// pernah bernilai null
const keyword = ref(props.search ?? '');

// Hasil pencarian dari server. Nilai null artinya "belum ada pencarian", sehingga
// tabel menampilkan daftar bawaan
const hasilCari = ref(null);
const sedangMencari = ref(false);
const pesanError = ref('');

// timer menyimpan hitungan mundur debounce; permintaan menyimpan pembatal untuk
// permintaan Axios yang sedang berjalan
let timer = null;
let permintaan = null;

// Data yang ditampilkan di tabel: hasil pencarian jika ada, jika tidak daftar
// bawaan dari BookController@index
const daftarBuku = computed(() => hasilCari.value ?? props.books.data);

// Mengirim permintaan AJAX ke /books/search lalu menyimpan hasilnya
async function ambilHasil() {
    // Batalkan permintaan sebelumnya yang belum selesai agar jawaban lama tidak
    // menimpa jawaban baru
    if (permintaan) {
        permintaan.abort();
    }
    permintaan = new AbortController();

    sedangMencari.value = true;
    pesanError.value = '';

    try {
        const respons = await axios.get(route('books.search'), {
            params: { q: keyword.value.trim() },
            signal: permintaan.signal,
        });
        hasilCari.value = respons.data;
        sedangMencari.value = false;
    } catch (error) {
        // Permintaan yang sengaja dibatalkan bukan kesalahan; permintaan
        // penggantinya sedang berjalan
        if (axios.isCancel(error)) {
            return;
        }
        sedangMencari.value = false;
        pesanError.value = 'Pencarian gagal. Muat ulang halaman, lalu coba lagi.';
    }
}

// watch dijalankan setiap kali isi kotak pencarian berubah (setiap ketikan)
watch(keyword, (nilai) => {
    // Hentikan hitungan mundur lama (debounce)
    clearTimeout(timer);

    // Kotak dikosongkan: batalkan permintaan, kembali ke daftar bawaan
    if (nilai.trim() === '') {
        if (permintaan) {
            permintaan.abort();
        }
        hasilCari.value = null;
        sedangMencari.value = false;
        pesanError.value = '';
        return;
    }

    // Mulai hitungan mundur 300 milidetik; permintaan baru dikirim hanya jika
    // pengguna berhenti mengetik
    timer = setTimeout(ambilHasil, 300);
});

// Function dari Pertemuan 7, kini ditambah onSuccess agar hasil pencarian ikut
// diperbarui setelah menghapus
function hapus(id) {
    if (confirm('Yakin ingin menghapus buku ini?')) {
        router.delete(route('books.destroy', id), {
            onSuccess: () => {
                if (keyword.value.trim() !== '') {
                    ambilHasil();
                }
            },
        });
    }
}

// Saat halaman ditinggalkan, hentikan timer dan permintaan yang masih berjalan
onBeforeUnmount(() => {
    clearTimeout(timer);
    if (permintaan) {
        permintaan.abort();
    }
});
</script>

<template>
    <AuthenticatedLayout>
        <!-- Perbaikan tampilan: seluruh isi dibungkus div p-4 (jarak dalam) seperti halaman Anggota -->
        <div class="p-4">
            <h1 class="text-xl font-bold">Data Buku</h1>

            <!-- Flash message: Menampilkan pesan sukses dari session jika ada -->
            <div v-if="$page.props.flash.success" class="my-2 text-green-700">
                {{ $page.props.flash.success }}
            </div>

            <div class="my-3 flex items-center gap-3">
                <!-- Link menuju form tambah buku, akan diarahkan ke Books/Create.vue -->
                <Link href="/books/create">+ Tambah Buku</Link>

                <!-- Tidak ada lagi @keyup.enter: pencarian berjalan otomatis lewat watch(keyword) -->
                <input
                    v-model="keyword"
                    type="text"
                    placeholder="Ketik judul atau pengarang..."
                />

                <!-- Penanda bahwa permintaan AJAX sedang berjalan -->
                <span v-if="sedangMencari" class="text-gray-500">Mencari...</span>
            </div>

            <!-- Pesan jika permintaan AJAX gagal -->
            <div v-if="pesanError" class="my-2 text-red-600">{{ pesanError }}</div>

            <!-- Tabel daftar buku -->
            <table class="mt-4 w-full border-collapse border border-gray-300">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border border-gray-300 p-2 text-left">Kode</th>
                        <th class="border border-gray-300 p-2 text-left">Judul</th>
                        <th class="border border-gray-300 p-2 text-left">Pengarang</th>
                        <th class="border border-gray-300 p-2 text-left">Stok</th>
                        <th class="border border-gray-300 p-2 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="buku in daftarBuku" :key="buku.id">
                        <td class="border border-gray-300 p-2">{{ buku.kode_buku }}</td>
                        <td class="border border-gray-300 p-2">{{ buku.judul ?? buku.title }}</td>
                        <td class="border border-gray-300 p-2">{{ buku.pengarang ?? buku.author }}</td>
                        <td class="border border-gray-300 p-2">{{ buku.stok }}</td>
                        <td class="border border-gray-300 p-2">
                            <!-- Link menuju form edit buku, akan diarahkan ke Books/Edit.vue -->
                            <Link
                                :href="`/books/${buku.id}/edit`"
                                class="mr-3 text-blue-600 hover:underline"
                            >
                                Edit
                            </Link>
                            <button
                                type="button"
                                class="text-red-600 hover:underline"
                                @click="hapus(buku.id)"
                            >
                                Hapus
                            </button>
                        </td>
                    </tr>
                    <tr v-if="daftarBuku.length === 0">
                        <td colspan="5" class="border border-gray-300 p-4 text-center text-gray-500">
                            Tidak ada data buku.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>