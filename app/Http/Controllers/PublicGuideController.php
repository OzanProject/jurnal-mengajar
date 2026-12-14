<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use App\Services\SchoolBrandingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicGuideController extends Controller
{
    public const PUBLIC_PDF_FILENAME = 'Panduan_Penggunaan_Aplikasi_Jurnal_Mengajar_Publik.pdf';

    public function __construct(
        protected SchoolBrandingService $brandingService,
    ) {}

    public function index(): View
    {
        $setting = SchoolSetting::current();
        $resolved = $this->brandingService->resolve();
        $logoUrl = asset($resolved['logo_path']).'?v='.$resolved['version'];
        $hasPublicPdf = Storage::disk('public')->exists(self::PUBLIC_PDF_FILENAME);

        return view('guide.public', [
            'setting' => $setting,
            'branding' => [
                'school_name' => $resolved['name'],
                'logo_url' => $logoUrl,
                'favicon_url' => $logoUrl,
            ],
            'chapters' => $this->guideChapters(),
            'faqs' => $this->guideFaqs(),
            'hasPublicPdf' => $hasPublicPdf,
        ]);
    }

    public function downloadPdf(): BinaryFileResponse
    {
        $disk = Storage::disk('public');

        if (! $disk->exists(self::PUBLIC_PDF_FILENAME)) {
            abort(404, 'File PDF Panduan Publik belum tersedia.');
        }

        return response()->file($disk->path(self::PUBLIC_PDF_FILENAME), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.self::PUBLIC_PDF_FILENAME.'"',
        ]);
    }

    /**
     * @return list<array{
     *     roman: string,
     *     role_key: string,
     *     title: string,
     *     badge_class: string,
     *     intro: string,
     *     items: list<array{
     *         num: string,
     *         name: string,
     *         role: string,
     *         role_key: string,
     *         url: string,
     *         shot: string,
     *         purpose: string,
     *         steps: list<string>,
     *         tip: string
     *     }>
     * }>
     */
    protected function guideChapters(): array
    {
        return [
            [
                'roman' => 'BAB I',
                'role_key' => 'umum',
                'title' => 'Akses Sistem & Keamanan Login',
                'badge_class' => 'text-bg-primary',
                'intro' => 'Gerbang masuk terpadu dengan autentikasi berbasis peran (RBAC). Setelah login, pengguna otomatis diarahkan ke halaman kerja sesuai kewenangannya.',
                'items' => [
                    [
                        'num' => '01',
                        'name' => 'Halaman Login & Autentikasi Terpadu',
                        'role' => 'Semua Peran',
                        'role_key' => 'umum',
                        'url' => '/login',
                        'shot' => '01-login.png',
                        'purpose' => 'Mengamankan akses sistem dengan validasi email, kata sandi terenkripsi, dan status akun aktif. Dilengkapi identitas visual (logo & nama sekolah) otomatis.',
                        'steps' => [
                            'Buka alamat aplikasi melalui browser komputer, laptop, maupun ponsel (HP).',
                            'Masukkan Email resmi sekolah dan Kata Sandi yang telah didaftarkan oleh Admin.',
                            'Klik tombol Masuk; sistem otomatis membuka dashboard sesuai peran pengguna.',
                        ],
                        'tip' => 'Akun nonaktif otomatis diblokir tanpa menghapus arsip jurnal yang pernah dibuat sebelumnya.',
                    ],
                ],
            ],
            [
                'roman' => 'BAB II',
                'role_key' => 'admin',
                'title' => 'Modul Admin & Wakasek Kurikulum',
                'badge_class' => 'text-bg-info',
                'intro' => 'Pusat kendali seluruh konfigurasi sekolah, data master akademik, jadwal sistem blok, ekstrakurikuler, manajemen akun, dan log notifikasi WhatsApp.',
                'items' => [
                    [
                        'num' => '02',
                        'name' => 'Dashboard Admin / Kurikulum',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin',
                        'shot' => '02-admin-dashboard.png',
                        'purpose' => 'Menampilkan ringkasan jumlah Guru Aktif, Siswa Aktif, Rombel/Kelas, Jadwal KBM Aktif, status WhatsApp Gateway, pintasan cepat, dan log pengiriman terbaru.',
                        'steps' => [
                            'Pantau 4 kartu KPI utama untuk memastikan kelengkapan data master semester aktif.',
                            'Gunakan panel Akses Cepat Administrasi untuk melompat langsung ke menu prioritas.',
                            'Cek status WA Gateway (Aktif/Nonaktif) dan daftar log WhatsApp terbaru.',
                        ],
                        'tip' => 'Tersedia tombol Mode Gelap/Terang dan Layar Penuh di bilah atas untuk kenyamanan kerja.',
                    ],
                    [
                        'num' => '03',
                        'name' => 'Profil Sekolah, Kop Surat, Zona Waktu & WhatsApp',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/school-settings',
                        'shot' => '03-admin-school-settings.png',
                        'purpose' => 'Mengatur identitas resmi sekolah, jenjang pendidikan (Kemendikdasmen/Kemenag/Kustom), pratinjau langsung Kop Surat PDF, Zona Waktu (WIB/WITA/WIT), serta konfigurasi WhatsApp Gateway.',
                        'steps' => [
                            'Lengkapi nama sekolah, instansi/Pemda, NPSN, alamat, Kepala Sekolah + NIP, dan Wakasek Kurikulum.',
                            'Unggah Logo Pemda, Logo Sekolah, dan Tanda Tangan Kepala Sekolah; pratinjau kop surat langsung diperbarui.',
                            'Atur Zona Waktu (WIB/WITA/WIT) dan masukkan token API WhatsApp, lalu klik Uji Kirim WA.',
                        ],
                        'tip' => 'Logo sekolah otomatis tersinkron ke Favicon tab browser, sidebar, halaman login, dan seluruh laporan PDF.',
                    ],
                    [
                        'num' => '04',
                        'name' => 'Master Tahun Ajaran & Semester',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/academic-years',
                        'shot' => '04-admin-academic-years.png',
                        'purpose' => 'Mengelola periode Tahun Ajaran beserta Semester Ganjil/Genap dan mengontrol satu periode aktif yang menjadi acuan seluruh jadwal, kelas, serta jurnal.',
                        'steps' => [
                            'Isi nama tahun ajaran baru dan pilih semester (Ganjil/Genap) pada panel tambah.',
                            'Klik Aktifkan pada periode berjalan untuk mengalihkan operasional ke semester tersebut.',
                            'Data semester sebelumnya tetap tersimpan aman sebagai arsip historis sekolah.',
                        ],
                        'tip' => 'Hanya satu Tahun Ajaran & Semester yang aktif pada satu waktu agar laporan tetap presisi.',
                    ],
                    [
                        'num' => '05',
                        'name' => 'Master Jam Pelajaran & Generator Istirahat Otomatis',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/lesson-periods',
                        'shot' => '05-admin-lesson-periods.png',
                        'purpose' => 'Menentukan rentang waktu setiap Jam Pelajaran (JP) reguler sekaligus jadwal khusus Hari Jumat, dilengkapi Generator Otomatis Jam & Istirahat.',
                        'steps' => [
                            'Klik tombol Generator Otomatis Jam & Istirahat untuk menyusun seluruh slot jam sekaligus.',
                            'Masukkan Jam Mulai, Durasi per JP (misal 40/45 menit), Jumlah JP, jeda Istirahat 1 & ISHOMA, serta opsi Jumat.',
                            'Sistem otomatis menghitung seluruh jam dan memunculkan baris istirahat di tabel & Matriks Jadwal.',
                        ],
                        'tip' => 'Jeda istirahat otomatis tampil sebagai baris ISTIRAHAT / ISHOMA di Matriks Web maupun PDF Cetak.',
                    ],
                    [
                        'num' => '06',
                        'name' => 'Kalender Hari Libur Nasional & Sekolah',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/holidays',
                        'shot' => '06-admin-holidays.png',
                        'purpose' => 'Mencatat tanggal merah, cuti bersama, atau agenda khusus sekolah agar sistem mengecualikan hari tersebut dari kewajiban pengisian jurnal dan pengingat WA.',
                        'steps' => [
                            'Masukkan Tanggal Libur dan Keterangan (misal: Hari Kemerdekaan RI atau Rapat Dinas).',
                            'Klik Simpan; pada tanggal tersebut guru tidak dihitung alpa mengisi jurnal.',
                            'Gunakan kotak centang massal jika ingin menghapus beberapa entri sekaligus.',
                        ],
                        'tip' => 'Menjaga akurasi persentase Laporan Kepatuhan Guru agar tidak terpotong hari libur resmi.',
                    ],
                    [
                        'num' => '07',
                        'name' => 'Jadwal Piket Harian Guru',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/duty-schedules',
                        'shot' => '07-admin-duty-schedules.png',
                        'purpose' => 'Menetapkan daftar guru piket harian (Senin–Sabtu) untuk mendukung pengisian jurnal pengganti dan pemantauan ketertiban harian.',
                        'steps' => [
                            'Pilih Hari Piket, lalu centang satu atau beberapa guru yang bertugas pada hari tersebut.',
                            'Tambahkan catatan tugas (opsional, misal Koordinator Piket) dan klik Simpan.',
                            'Daftar guru piket otomatis tampil pada Dashboard Kepala Sekolah, Dashboard Guru, dan PDF Matriks.',
                        ],
                        'tip' => 'Guru piket menerima penanda khusus di dashboard-nya pada hari tugasnya.',
                    ],
                    [
                        'num' => '08',
                        'name' => 'Master Mata Pelajaran & Import Excel',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/subjects',
                        'shot' => '08-admin-subjects.png',
                        'purpose' => 'Mengelola daftar kode singkatan dan nama resmi mata pelajaran yang digunakan pada matriks sistem blok, jadwal mengajar, dan rekap jurnal.',
                        'steps' => [
                            'Tambahkan mata pelajaran secara satuan (Kode seperti IPA, MTK, BIN dan Nama Mapel) atau klik Import Excel.',
                            'Unduh Template Excel terlebih dahulu jika ingin mengimpor banyak mata pelajaran sekaligus.',
                            'Gunakan edit cepat atau aksi centang massal untuk pemeliharaan data.',
                        ],
                        'tip' => 'Gunakan kode singkat 2–4 huruf kapital agar tampilan sel Matriks Blok (misal IPA-11) rapi.',
                    ],
                    [
                        'num' => '09',
                        'name' => 'Master Kelas, Wali Kelas & Statistik Gender (L/P)',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/classrooms',
                        'shot' => '09-admin-classrooms.png',
                        'purpose' => 'Mengelola daftar rombel, tingkat kelas, penugasan wali kelas, serta menampilkan rekap otomatis jumlah siswa Laki-laki (L), Perempuan (P), Total per kelas, dan Total sekolah.',
                        'steps' => [
                            'Tambahkan Nama Kelas (misal VII-A), Tingkat (VII/VIII/IX), dan pilih Wali Kelas.',
                            'Pantau kartu ringkasan total siswa L/P di bagian atas serta kolom L, P, dan Total di setiap baris.',
                            'Kelas baru juga terbentuk otomatis saat Admin mengimpor Excel Data Siswa lintas kelas.',
                        ],
                        'tip' => 'Memudahkan pelaporan demografi rombel kepada Kepala Sekolah dan Dinas dalam satu layar.',
                    ],
                    [
                        'num' => '10',
                        'name' => 'Data Guru, Kode Matriks & Beban Mengajar (JP)',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/teachers',
                        'shot' => '10-admin-teachers.png',
                        'purpose' => 'Mengelola profil tenaga pendidik terpisah dari akun non-guru, termasuk Kode Guru (untuk matriks blok), NIP, Nomor WA, serta kalkulasi otomatis beban JP mingguan.',
                        'steps' => [
                            'Tambah guru secara manual atau impor massal melalui tombol Template & Import Excel.',
                            'Pastikan setiap guru memiliki Kode Guru unik untuk identitas warna pada Matriks Jadwal.',
                            'Pantau kolom Beban JP untuk memastikan distribusi jam mengajar sesuai SK Pembagian Tugas.',
                        ],
                        'tip' => 'Pemisahan menu Data Guru dan Manajemen Pengguna membuat tata kelola pendidik lebih tertib.',
                    ],
                    [
                        'num' => '11',
                        'name' => 'Data Siswa, Filter Tampilan & Import Lintas Kelas',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/students',
                        'shot' => '11-admin-students.png',
                        'purpose' => 'Mengelola database peserta didik (NISN, Nama, L/P, Kelas, No. WA Orang Tua, Status Aktif) yang terhubung langsung ke absensi jurnal guru.',
                        'steps' => [
                            'Gunakan pencarian, filter Kelas, L/P, Status, serta jumlah baris tampilan (10, 25, 50, 100 data/halaman).',
                            'Klik Import Excel untuk mengunggah ratusan siswa sekaligus; kelas baru otomatis dibuatkan.',
                            'Gunakan kotak centang massal untuk pemeliharaan status atau penghapusan data secara cepat.',
                        ],
                        'tip' => 'Nomor WA orang tua dapat dimanfaatkan untuk peringatan otomatis saat siswa tercatat Alpa.',
                    ],
                    [
                        'num' => '12',
                        'name' => 'Jadwal Mengajar — Tampilan Matriks Sistem Blok',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/schedules?view=matrix',
                        'shot' => '12-admin-schedules-matrix.png',
                        'purpose' => 'Menyajikan seluruh roster KBM dalam format Matriks Sistem Blok (Hari × Jam × Seluruh Kelas) dengan kode warna guru, baris istirahat otomatis, Cetak PDF Blok, dan ringkasan Beban JP.',
                        'steps' => [
                            'Gunakan pil filter hari (Semua Hari / Senin–Jumat) untuk fokus memeriksa jadwal per hari.',
                            'Arahkan kursor ke sel kosong lalu klik (+) untuk menambah jadwal cepat langsung di posisi tersebut.',
                            'Klik sel berwarna untuk edit, klik nama guru di tabel Beban JP untuk menyorot jadwalnya, atau klik Cetak PDF Blok.',
                        ],
                        'tip' => 'Klik tombol Atur Jam & Istirahat kapan saja untuk memperbarui jam pelajaran & jeda istirahat.',
                    ],
                    [
                        'num' => '13',
                        'name' => 'Jadwal Mengajar — Mode Daftar, Filter & Import Excel',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/schedules?view=list',
                        'shot' => '13-admin-schedules-list.png',
                        'purpose' => 'Menampilkan seluruh blok jadwal dalam bentuk tabel terperinci dengan nomor urut, filter multi-kriteria (Hari, Kelas, Mapel, Guru), import Excel, dan aksi massal.',
                        'steps' => [
                            'Beralih ke mode Daftar jika ingin mencari atau menyaring jadwal tertentu secara cepat.',
                            'Gunakan Import Excel (kode_guru & kode_mapel) untuk memasukkan jadwal satu sekolah dalam detik.',
                            'Sistem otomatis menolak jadwal bentrok (guru mengajar di 2 kelas atau kelas ganda di jam sama).',
                        ],
                        'tip' => 'Validasi anti-bentrok menjaga ketepatan pembagian jam sebelum jadwal resmi dicetak.',
                    ],
                    [
                        'num' => '14',
                        'name' => 'Master Kegiatan Ekstrakurikuler',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/extracurriculars',
                        'shot' => '14-admin-extracurriculars.png',
                        'purpose' => 'Mengelola daftar kegiatan ekstrakurikuler (Pramuka, Paskibra, PMR, Futsal, dll.), kategori Wajib/Pilihan, jadwal latihan, lokasi, dan penugasan multi-pembina.',
                        'steps' => [
                            'Tambahkan ekskul baru beserta kode, kategori, hari/jam latihan, dan centang pembinanya.',
                            'Klik tombol Anggota untuk mengatur daftar peserta didik dan pengurus ekskul.',
                            'Gunakan Import Anggota Massal untuk mengunggah anggota semua ekskul dari 1 file Excel.',
                        ],
                        'tip' => 'Mendukung multi-pembina (gabungan Guru internal sekolah maupun Pembina/Pelatih eksternal).',
                    ],
                    [
                        'num' => '15',
                        'name' => 'Manajemen Anggota & Struktur Pengurus Ekskul',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/extracurriculars/1/members',
                        'shot' => '15-admin-extracurricular-members.png',
                        'purpose' => 'Mengelola anggota ekstrakurikuler lintas kelas beserta struktur jabatan berhierarki (Ketua/Pratama/Komandan di atas, Wakil, Sekretaris, Bendahara, hingga Anggota).',
                        'steps' => [
                            'Ketik potongan nama siswa lintas kelas dan centang beberapa siswa sekaligus tanpa kehilangan pilihan sebelumnya.',
                            'Atau gunakan Import Excel Anggota khusus untuk ekskul tersebut.',
                            'Ubah jabatan anggota melalui dropdown; pengurus inti otomatis berurut di bagian atas.',
                        ],
                        'tip' => 'Daftar anggota ini otomatis menjadi daftar absensi saat pembina mengisi Jurnal Ekskul.',
                    ],
                    [
                        'num' => '16',
                        'name' => 'Master Data Pembina Ekstrakurikuler (Eksternal)',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/coaches',
                        'shot' => '16-admin-coaches.png',
                        'purpose' => 'Mengelola akun login khusus bagi Pembina/Pelatih dari luar sekolah lengkap dengan asal instansi/komunitas dan penugasan ekskul binaan.',
                        'steps' => [
                            'Tambahkan data pembina (Nama, Email login, Kata Sandi, No. WA, Asal Instansi) atau impor Excel.',
                            'Centang ekskul yang dibina; pembina hanya dapat mengakses jurnal ekskul binaannya.',
                            'Guru internal yang membina ekskul cukup memakai 1 akun guru yang sudah ada.',
                        ],
                        'tip' => 'Akses ekskul terkunci memastikan pembina tidak dapat melihat atau mengubah ekskul lain.',
                    ],
                    [
                        'num' => '17',
                        'name' => 'Manajemen Akun Pengguna Sistem',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/users',
                        'shot' => '17-admin-users.png',
                        'purpose' => 'Mengelola akun login administratif (Admin/Kurikulum dan Kepala Sekolah), reset kata sandi, serta aktivasi/nonaktivasi akun secara terpusat.',
                        'steps' => [
                            'Gunakan filter Peran dan pencarian nama/email untuk menemukan akun pengguna.',
                            'Klik Edit untuk mengganti kata sandi atau mengubah status aktif/nonaktif.',
                            'Gunakan aksi centang massal untuk pemeliharaan akun secara cepat.',
                        ],
                        'tip' => 'Perubahan akun tidak mengganggu keutuhan riwayat jurnal yang telah dibuat.',
                    ],
                    [
                        'num' => '18',
                        'name' => 'Audit Log Pengiriman Notifikasi WhatsApp',
                        'role' => 'Admin',
                        'role_key' => 'admin',
                        'url' => '/admin/whatsapp-logs',
                        'shot' => '18-admin-whatsapp-logs.png',
                        'purpose' => 'Menampilkan riwayat lengkap setiap pesan WhatsApp otomatis (pengingat guru, ringkasan harian Kepsek, peringatan Alpa) beserta status terkirim/gagal dan tombol kirim ulang.',
                        'steps' => [
                            'Saring log berdasarkan Status (Terkirim/Gagal) atau Tipe Pesan.',
                            'Jika ada pesan gagal akibat jaringan, klik Kirim Ulang (Retry).',
                            'Gunakan hapus massal secara berkala untuk membersihkan log lama.',
                        ],
                        'tip' => 'Memberikan jejak audit transparan atas seluruh notifikasi kedisiplinan sistem.',
                    ],
                ],
            ],
            [
                'roman' => 'BAB III',
                'role_key' => 'kepsek',
                'title' => 'Modul Kepala Sekolah & Pusat Laporan Resmi',
                'badge_class' => 'text-bg-success',
                'intro' => 'Dirancang bagi Kepala Sekolah untuk memantau KBM secara real-time, memverifikasi jurnal KBM & Ekstrakurikuler, serta mencetak laporan resmi siap arsip dan akreditasi.',
                'items' => [
                    [
                        'num' => '19',
                        'name' => 'Dashboard Monitoring KBM Real-Time',
                        'role' => 'Kepala Sekolah',
                        'role_key' => 'kepsek',
                        'url' => '/kepsek',
                        'shot' => '19-kepsek-dashboard.png',
                        'purpose' => 'Menyajikan kondisi KBM hari ini secara langsung: total sesi terjadwal, jurnal sudah diisi vs belum diisi, daftar tunggu verifikasi, guru piket hari ini, dan rekap kehadiran siswa.',
                        'steps' => [
                            'Buka Dashboard Monitoring pada pagi, siang, atau menjelang pulang sekolah.',
                            'Identifikasi cepat sesi jadwal berstatus Belum Diisi untuk koordinasi dengan Guru Piket.',
                            'Pantau angka siswa Sakit/Izin/Alpa harian serta pintasan menuju Supervisi Jurnal.',
                        ],
                        'tip' => 'Memantau keterlaksanaan kelas secara real-time langsung dari laptop maupun ponsel.',
                    ],
                    [
                        'num' => '20',
                        'name' => 'Supervisi & Verifikasi Jurnal KBM',
                        'role' => 'Kepala Sekolah',
                        'role_key' => 'kepsek',
                        'url' => '/kepsek/supervision',
                        'shot' => '20-kepsek-supervision.png',
                        'purpose' => 'Memeriksa detail isi jurnal guru (KD/TP, materi, kegiatan, evaluasi, bukti foto, absensi siswa) lalu menetapkan status Terverifikasi atau Perlu Revisi dengan catatan pembinaan.',
                        'steps' => [
                            'Filter jurnal berdasarkan Tanggal, Guru, Kelas, atau Status verifikasi.',
                            'Klik Detail untuk menelaah jurnal, lalu klik Verifikasi atau Minta Revisi beserta catatan.',
                            'Centang beberapa jurnal yang sudah sesuai lalu klik Verifikasi Massal untuk percepatan.',
                        ],
                        'tip' => 'Jurnal terverifikasi otomatis terkunci dan sah masuk ke Laporan Bulanan bertanda tangan digital.',
                    ],
                    [
                        'num' => '21',
                        'name' => 'Supervisi Jurnal Kegiatan Ekstrakurikuler',
                        'role' => 'Kepala Sekolah',
                        'role_key' => 'kepsek',
                        'url' => '/kepsek/extracurricular-supervision',
                        'shot' => '21-kepsek-ekskul-supervision.png',
                        'purpose' => 'Memantau dan memverifikasi laporan pelaksanaan latihan ekstrakurikuler beserta kehadiran peserta dan dokumentasi kegiatan.',
                        'steps' => [
                            'Saring laporan berdasarkan Ekstrakurikuler, Pembina, periode tanggal, atau status.',
                            'Periksa materi latihan, capaian kegiatan, kendala, dan absensi anggota ekskul.',
                            'Lakukan verifikasi satuan maupun verifikasi/revisi massal langsung dari tabel.',
                        ],
                        'tip' => 'Memastikan program pengembangan bakat dan minat siswa terdokumentasi terukur setiap pekan.',
                    ],
                    [
                        'num' => '22',
                        'name' => 'Pusat Laporan Resmi PDF & Excel + Deteksi Siswa Bolos',
                        'role' => 'Kepsek / Admin / Guru',
                        'role_key' => 'kepsek',
                        'url' => '/laporan',
                        'shot' => '22-reports-center.png',
                        'purpose' => 'Menghasilkan laporan resmi ber-Kop Surat & QR Code verifikasi: Jurnal Bulanan Guru (PDF), Kepatuhan Guru, Ketidakhadiran Siswa, Laporan Ekskul & Predikat Rapor, serta Peringkat Siswa Sering Bolos (Alpa).',
                        'steps' => [
                            'Pilih Preset Waktu Cepat (Hari Ini, 7/30 Hari, Bulan Ini, Semester, Tahun Ini, atau Rentang Kustom).',
                            'Klik PDF untuk mencetak dokumen resmi siap tanda tangan, atau Excel untuk olah data.',
                            'Pantau Peringkat Siswa Sering Bolos (Alpa) untuk tindak lanjut dini Wali Kelas & BK.',
                        ],
                        'tip' => 'Setiap dokumen PDF dilengkapi QR Code unik untuk verifikasi keaslian dokumen.',
                    ],
                ],
            ],
            [
                'roman' => 'BAB IV',
                'role_key' => 'guru',
                'title' => 'Modul Guru Pengajar & Pembina Ekstrakurikuler',
                'badge_class' => 'text-bg-warning',
                'intro' => 'Antarmuka ringan, cepat, dan ramah ponsel (mobile-friendly) agar guru dan pembina dapat mengisi jurnal KBM serta absensi siswa kurang dari 2 menit.',
                'items' => [
                    [
                        'num' => '23',
                        'name' => 'Dashboard Guru & Jadwal Mengajar Hari Ini',
                        'role' => 'Guru',
                        'role_key' => 'guru',
                        'url' => '/guru',
                        'shot' => '23-guru-dashboard.png',
                        'purpose' => 'Menampilkan kartu jadwal mengajar guru hari berjalan beserta status pengisian jurnal (Belum Diisi, Menunggu Verifikasi, Terverifikasi, atau Revisi) dan status tugas piket.',
                        'steps' => [
                            'Setelah login, langsung lihat daftar kelas dan jam mengajar Anda hari ini.',
                            'Klik Isi Jurnal pada kartu jadwal terkait; Kelas, Mapel, dan Jam otomatis terisi.',
                            'Jika ada jurnal berstatus Perlu Revisi, klik Edit untuk segera memperbaikinya.',
                        ],
                        'tip' => 'Tidak perlu mengetik ulang jadwal — cukup 1 klik langsung dari kartu jadwal hari ini.',
                    ],
                    [
                        'num' => '24',
                        'name' => 'Formulir Input Jurnal KBM Komponen Lengkap',
                        'role' => 'Guru',
                        'role_key' => 'guru',
                        'url' => '/guru/journals/create',
                        'shot' => '24-guru-journal-create.png',
                        'purpose' => 'Mencatat komponen wajib standar kurikulum: Identitas & Waktu + Pertemuan Ke- (otomatis), KD/TP/ATP, Materi Pokok, Kegiatan KBM, Evaluasi/Tindak Lanjut, Foto Bukti, dan Absensi Siswa cepat.',
                        'steps' => [
                            'Pastikan Identitas, Minggu Ke-, dan Pertemuan Ke- sudah tepat (terhitung otomatis).',
                            'Isi KD/TP/ATP, Materi Pokok, Kegiatan Pembelajaran, serta Evaluasi dan unggah foto (opsional).',
                            'Pada panel Kehadiran (default semua Hadir), klik hanya siswa Sakit/Izin/Alpa lalu klik Simpan & Kirim ke Kepsek.',
                        ],
                        'tip' => 'Tersedia opsi Simpan sebagai Draft jika ingin melengkapi refleksi sebelum dikirim.',
                    ],
                    [
                        'num' => '25',
                        'name' => 'Riwayat Jurnal Mengajar Saya',
                        'role' => 'Guru',
                        'role_key' => 'guru',
                        'url' => '/guru/journals',
                        'shot' => '25-guru-journals.png',
                        'purpose' => 'Menyimpan seluruh arsip jurnal guru bersangkutan lengkap dengan status verifikasi Kepala Sekolah, catatan umpan balik supervisi, filter pencarian, dan cetak PDF bulanan.',
                        'steps' => [
                            'Saring riwayat berdasarkan bulan, kelas, mata pelajaran, atau status verifikasi.',
                            'Baca catatan revisi Kepala Sekolah bila ada jurnal yang diminta untuk dilengkapi.',
                            'Unduh rekap PDF Jurnal Bulanan pribadi sebagai bukti kinerja (PKG/SKP).',
                        ],
                        'tip' => 'Jurnal yang telah terverifikasi Kepala Sekolah terkunci aman dari perubahan tidak disengaja.',
                    ],
                    [
                        'num' => '26',
                        'name' => 'Daftar Jurnal Kegiatan Ekstrakurikuler',
                        'role' => 'Guru / Pembina',
                        'role_key' => 'guru',
                        'url' => '/guru/extracurricular-journals',
                        'shot' => '26-guru-ekskul-journals.png',
                        'purpose' => 'Menampilkan riwayat jurnal latihan ekskul khusus pada ekstrakurikuler yang dibina oleh guru atau pembina eksternal tersebut (terkunci sesuai penugasan).',
                        'steps' => [
                            'Lihat daftar ekskul binaan Anda beserta status verifikasi setiap sesi latihan.',
                            'Klik tombol Isi Jurnal Ekskul untuk mencatat pertemuan latihan terbaru.',
                            'Pantau catatan pembinaan Kepala Sekolah pada setiap laporan yang disupervisi.',
                        ],
                        'tip' => 'Akses terkunci otomatis hanya pada ekskul yang menjadi tanggung jawab pembina.',
                    ],
                    [
                        'num' => '27',
                        'name' => 'Formulir Input Jurnal & Absensi Ekstrakurikuler',
                        'role' => 'Guru / Pembina',
                        'role_key' => 'guru',
                        'url' => '/guru/extracurricular-journals/create',
                        'shot' => '27-guru-ekskul-create.png',
                        'purpose' => 'Mencatat pelaksanaan latihan ekskul: Ekskul Binaan, Tanggal & Waktu, Pertemuan Ke-, Materi Latihan, Capaian & Evaluasi, Foto Kegiatan, dan Absensi Anggota Ekskul.',
                        'steps' => [
                            'Pilih Ekskul binaan (jika hanya membina 1 ekskul, otomatis terkunci pada ekskul tersebut).',
                            'Isi tanggal, jam latihan, materi/kegiatan, capaian/kendala, dan foto dokumentasi.',
                            'Tandai kehadiran anggota (Hadir/Sakit/Izin/Alpa) yang otomatis termuat, lalu klik Simpan & Kirim.',
                        ],
                        'tip' => 'Rekap kehadiran ini otomatis membantu penyusunan rekomendasi Predikat Rapor Ekskul (SB/B/C/K).',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    protected function guideFaqs(): array
    {
        return [
            [
                'question' => 'Bagaimana cara mendapatkan akun login aplikasi?',
                'answer' => 'Akun login (Email & Kata Sandi) untuk Guru, Pembina Ekskul, Kepala Sekolah, dan Admin dibuat dan didistribusikan oleh Admin / Wakasek Kurikulum sekolah. Jika belum menerima akun atau lupa kata sandi, silakan hubungi Admin sekolah.',
            ],
            [
                'question' => 'Apakah jurnal mengajar dan ekskul bisa diisi langsung melalui HP?',
                'answer' => 'Ya! Seluruh halaman aplikasi responsif (mobile-friendly). Guru dan Pembina cukup membuka alamat aplikasi lewat browser Chrome/Safari di HP tanpa perlu menginstal aplikasi tambahan.',
            ],
            [
                'question' => 'Bagaimana cara mengisi jurnal secepat mungkin di dalam kelas?',
                'answer' => 'Setelah login sebagai Guru, klik tombol "Isi Jurnal" pada kartu jadwal hari ini. Kelas, Mata Pelajaran, Jam Pelajaran, dan Pertemuan Ke- sudah terisi otomatis. Semua siswa otomatis berstatus Hadir — cukup klik siswa yang Sakit, Izin, atau Alpa saja, lalu klik Simpan & Kirim.',
            ],
            [
                'question' => 'Bagaimana jika saya menggantikan guru lain yang berhalangan hadir atau sedang piket?',
                'answer' => 'Gunakan menu "Isi Jurnal Piket / Pengganti" di sidebar kiri. Pilih kelas, mata pelajaran, dan jam pelajaran yang digantikan, lalu lengkapi materi dan absensi siswa seperti biasa.',
            ],
            [
                'question' => 'Apakah jurnal yang sudah dikirim masih bisa diubah?',
                'answer' => 'Jurnal dengan status Draft, Menunggu Verifikasi, atau Perlu Revisi masih bisa diperbarui melalui menu Riwayat Jurnal Saya. Setelah diverifikasi oleh Kepala Sekolah, jurnal otomatis terkunci demi keabsahan arsip resmi.',
            ],
            [
                'question' => 'Mengapa Pembina Ekskul hanya dapat memilih ekstrakurikuler tertentu?',
                'answer' => 'Demi keamanan dan kerapian data, sistem mengunci akses Pembina (baik Guru internal maupun Pembina eksternal) agar hanya dapat mengisi dan melihat jurnal pada ekstrakurikuler yang ditugaskan kepadanya.',
            ],
        ];
    }
}
