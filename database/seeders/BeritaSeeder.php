<?php

namespace Database\Seeders;

use App\Models\Berita;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Contoh berita untuk demo. Admin bisa mengubah atau menghapusnya dari menu Berita.
 */
class BeritaSeeder extends Seeder
{
    public function run(): void
    {
        $img = fn (string $file) => 'images/desainKMID/Hi-fi-design/'.$file;

        $items = [
            [
                'judul' => 'Open Recruitment Pengurus KMID 2026/2027 Resmi Dibuka',
                'kategori' => 'pengumuman',
                'label' => 'Oprec 2026',
                'lokasi' => 'Daring',
                'ringkasan' => 'KMID UGM membuka pendaftaran pengurus baru untuk delapan divisi. Pendaftaran dilakukan lewat portal Join KMID dengan akun email UGM.',
                'isi' => "Komunitas Mahasiswa Inovasi Digital (KMID) UGM resmi membuka open recruitment pengurus periode 2026/2027. Pendaftaran terbuka untuk mahasiswa aktif UGM dari semua fakultas dan sekolah.\n\nCalon pengurus cukup membuat akun dengan email @mail.ugm.ac.id, melengkapi data diri, memilih divisi, lalu mengunggah berkas. Pendaftar yang lolos seleksi berkas akan memilih sendiri jadwal wawancara melalui portal.\n\nInformasi lengkap mengenai persyaratan dan guidebook tersedia di halaman Information.",
                'cover' => $img('about_hero_building.png'),
                'tags' => ['Oprec', 'Pendaftaran', 'Pengurus 2026/2027'],
                'is_featured' => true,
                'published_at' => '2026-11-24 09:00',
            ],
            [
                'judul' => 'EduQuest Interactive Raih Medali Emas LIDM 2024',
                'kategori' => 'prestasi',
                'label' => 'Emas • LIDM 2024',
                'lokasi' => 'Puspresnas Kemdikbudristek',
                'ringkasan' => 'Platform gamifikasi pembelajaran adaptif untuk daerah 3T karya tim KMID UGM meraih medali emas di Lomba Inovasi Digital Mahasiswa 2024.',
                'isi' => "Tim EduQuest Interactive dari KMID UGM meraih medali emas pada Lomba Inovasi Digital Mahasiswa (LIDM) 2024. EduQuest adalah platform gamifikasi pembelajaran adaptif yang dirancang untuk sekolah di daerah 3T dengan koneksi internet terbatas.\n\nAplikasi ini menyesuaikan tingkat kesulitan soal dengan kemampuan siswa dan tetap bisa dipakai secara luring. Juri menilai EduQuest unggul pada sisi dampak sosial dan kesiapan implementasi.\n\nTim beranggotakan mahasiswa lintas divisi KMID, didampingi pembina komunitas sejak tahap proposal hingga final.",
                'cover' => $img('activity_img_0.png'),
                'tags' => ['LIDM 2024', 'Emas', 'EduQuest', 'Gamifikasi'],
                'is_featured' => true,
                'published_at' => '2026-11-20 10:00',
            ],
            [
                'judul' => 'Hands-on UI/UX Prototyping & Modern Frontend Clinic',
                'kategori' => 'kegiatan',
                'label' => 'Lab Inovasi',
                'lokasi' => 'Laboratorium Terpadu Gedung Tahir UGM',
                'ringkasan' => 'Sesi mentoring intensif pembedahan desain sistem atomik dan pengkabelan API bersama mahasiswa Sekolah Vokasi dan Fasilkom.',
                'isi' => "Divisi Media Creative dan ITDP KMID menggelar klinik UI/UX dan frontend selama dua hari. Peserta belajar menyusun design system berbasis atomic design, lalu langsung menyambungkannya ke API sederhana.\n\nSetiap kelompok membawa satu masalah nyata di kampus dan pulang dengan prototipe yang bisa diuji. Mentor berasal dari alumni KMID yang kini bekerja sebagai product designer dan frontend engineer.",
                'cover' => $img('activity_img_0.png'),
                'tags' => ['UI/UX', 'Workshop', 'Media Creative'],
                'is_featured' => true,
                'published_at' => '2026-11-15 13:00',
            ],
            [
                'judul' => 'Delegasi KMID UGM Dinobatkan Juara Umum LIDM 2024',
                'kategori' => 'prestasi',
                'label' => 'Juara Umum • LIDM 2024',
                'lokasi' => 'Puspresnas Kemdikbudristek',
                'ringkasan' => 'Kontingen inovasi digital UGM membawa pulang medali emas dan penghargaan poster terbaik, sekaligus gelar juara umum.',
                'isi' => "Kontingen KMID UGM menutup LIDM 2024 dengan gelar juara umum. Total delegasi membawa pulang satu medali emas, dua perak, dan penghargaan poster terbaik.\n\nCapaian ini merupakan hasil pembinaan internal yang dimulai sejak seleksi proposal di tingkat universitas. KMID berterima kasih kepada Subdirektorat Kreativitas Mahasiswa UGM atas pendampingan selama kompetisi.",
                'cover' => $img('activity_img_0.png'),
                'tags' => ['LIDM 2024', 'Juara Umum'],
                'is_featured' => true,
                'published_at' => '2026-11-12 08:00',
            ],
            [
                'judul' => 'Pendaftaran Seleksi Internal LIDM 2027 Dibuka',
                'kategori' => 'kompetisi',
                'label' => 'LIDM 2027',
                'lokasi' => 'Subdit Kreativitas Mahasiswa UGM',
                'ringkasan' => 'Divisi Inovasi Pembelajaran Digital dan Microlearning. Batas pengumpulan proposal internal UGM 15 Maret 2027.',
                'isi' => "Seleksi internal UGM untuk Lomba Inovasi Digital Mahasiswa 2027 resmi dibuka. Tim terdiri dari tiga mahasiswa aktif dan satu dosen pendamping.\n\nProposal dikumpulkan paling lambat 15 Maret 2027. Tim yang lolos seleksi internal akan mendapat pendampingan dari KMID hingga tahap nasional.",
                'cover' => $img('activity_img_2.jpeg'),
                'tags' => ['LIDM 2027', 'Pendaftaran'],
                'is_featured' => false,
                'published_at' => '2026-11-10 09:00',
            ],
            [
                'judul' => 'Mikrolearn.id Sabet Medali Perak Divisi Microlearning',
                'kategori' => 'prestasi',
                'label' => 'Perak • LIDM 2024',
                'lokasi' => 'Puspresnas Kemdikbudristek',
                'ringkasan' => 'Platform video pembelajaran singkat berbasis kurikulum merdeka meraih medali perak pada divisi Microlearning.',
                'isi' => "Mikrolearn.id menghadirkan materi pembelajaran berdurasi tiga sampai lima menit yang dipetakan ke capaian kurikulum merdeka. Guru dapat menyusun playlist sesuai kebutuhan kelas.\n\nTim menyampaikan bahwa umpan balik dari uji coba di dua sekolah mitra menjadi kunci penyempurnaan produk sebelum final.",
                'cover' => $img('activity_img_1.jpeg'),
                'tags' => ['LIDM 2024', 'Perak', 'Microlearning'],
                'is_featured' => false,
                'published_at' => '2026-11-08 10:00',
            ],
            [
                'judul' => 'Affinity Mapping Ide Solusi',
                'kategori' => 'kegiatan',
                'label' => 'Design Sprint',
                'lokasi' => 'Sekolah Vokasi UGM',
                'ringkasan' => 'Sesi 48 jam validasi pain point civitas kampus sebelum ide masuk tahap prototipe.',
                'isi' => "Design sprint KMID dibuka dengan wawancara pengguna di lingkungan kampus. Temuan lalu dikelompokkan lewat affinity mapping untuk menemukan masalah yang paling sering muncul.\n\nDari 120 catatan wawancara, peserta merumuskan lima pernyataan masalah yang menjadi dasar ide produk di sprint berikutnya.",
                'cover' => $img('activity_img_1.jpeg'),
                'tags' => ['Design Sprint', 'Riset Pengguna'],
                'is_featured' => false,
                'published_at' => '2026-11-05 15:00',
            ],
            [
                'judul' => 'Gemastik XIX: Seleksi Delegasi UGM',
                'kategori' => 'kompetisi',
                'label' => 'Gemastik 2026',
                'lokasi' => 'Daring',
                'ringkasan' => 'Seleksi delegasi UGM untuk Pagelaran Mahasiswa Nasional Bidang TIK. Tersedia sepuluh divisi lomba.',
                'isi' => "Gemastik kembali membuka seleksi delegasi tingkat universitas. Mahasiswa dapat memilih divisi seperti pengembangan perangkat lunak, desain pengalaman pengguna, dan keamanan siber.\n\nKMID membuka sesi konsultasi proposal setiap Jumat bagi tim yang ingin mendaftar.",
                'cover' => $img('activity_img_2.jpeg'),
                'tags' => ['Gemastik', 'Pendaftaran'],
                'is_featured' => false,
                'published_at' => '2026-11-03 09:00',
            ],
            [
                'judul' => 'Pitch Deck Live Presentation',
                'kategori' => 'kegiatan',
                'label' => 'Demo Day',
                'lokasi' => 'Gedung Pusat UGM',
                'ringkasan' => 'Demo prototipe aplikasi di depan kurator industri dan dosen pembina.',
                'isi' => "Demo Day menjadi penutup rangkaian inkubasi KMID semester ini. Delapan tim mempresentasikan prototipe beserta model bisnisnya dalam waktu tujuh menit.\n\nKurator memberikan masukan langsung, dan tiga tim terpilih mendapat pendampingan lanjutan untuk kompetisi nasional.",
                'cover' => $img('activity_img_2.jpeg'),
                'tags' => ['Demo Day', 'Inkubasi'],
                'is_featured' => false,
                'published_at' => '2026-10-28 14:00',
            ],
            [
                'judul' => 'PKM 2027 Bidang Karsa Cipta',
                'kategori' => 'kompetisi',
                'label' => 'PKM 2027',
                'lokasi' => 'Ditmawa UGM',
                'ringkasan' => 'Program Kreativitas Mahasiswa skema Karsa Cipta untuk karya teknologi tepat guna. Klinik proposal dibuka mulai Desember.',
                'isi' => "Skema PKM Karsa Cipta ditujukan bagi karya berbasis teknologi yang siap dibuat prototipenya. KMID membuka klinik proposal untuk membantu tim menyusun latar belakang dan rencana anggaran.\n\nJadwal klinik akan diumumkan melalui Instagram KMID.",
                'cover' => $img('activity_img_1.jpeg'),
                'tags' => ['PKM 2027'],
                'is_featured' => false,
                'published_at' => '2026-10-25 09:00',
            ],
            [
                'judul' => 'Temu Akrab & Welcoming Party',
                'kategori' => 'kegiatan',
                'label' => 'Community',
                'lokasi' => 'Gelanggang UGM',
                'ringkasan' => 'Membangun koneksi lintas angkatan di Gelanggang UGM.',
                'isi' => "Temu akrab mempertemukan pengurus baru dengan alumni dan pengurus lama. Acara diisi perkenalan divisi, permainan kelompok, dan sesi berbagi pengalaman lomba.\n\nKegiatan ini menjadi awal kolaborasi lintas angkatan sepanjang periode kepengurusan.",
                'cover' => $img('activity_img_0.png'),
                'tags' => ['Community', 'Pengurus 2026/2027'],
                'is_featured' => false,
                'published_at' => '2026-10-20 18:00',
            ],
            [
                'judul' => 'SignEdu Raih Penghargaan Poster Terbaik',
                'kategori' => 'prestasi',
                'label' => 'Poster Terbaik • LIDM 2024',
                'lokasi' => 'Puspresnas Kemdikbudristek',
                'ringkasan' => 'Aplikasi belajar bahasa isyarat untuk siswa inklusi mendapat penghargaan poster terbaik.',
                'isi' => "SignEdu membantu siswa dan guru belajar bahasa isyarat lewat pengenalan gerakan tangan berbasis kamera. Poster tim dinilai paling jelas menyampaikan masalah, solusi, dan dampak.\n\nTim berencana menguji SignEdu di sekolah inklusi mitra pada semester depan.",
                'cover' => $img('activity_img_1.jpeg'),
                'tags' => ['LIDM 2024', 'Poster Terbaik', 'Inklusi'],
                'is_featured' => false,
                'published_at' => '2026-10-15 10:00',
            ],
        ];

        foreach ($items as $item) {
            Berita::updateOrCreate(
                ['slug' => Berita::uniqueSlug($item['judul'], Berita::where('judul', $item['judul'])->value('id'))],
                $item + [
                    'status' => Berita::STATUS_PUBLISHED,
                    'published_at' => Carbon::parse($item['published_at']),
                ]
            );
        }

        Berita::updateOrCreate(
            ['slug' => 'draf-jadwal-wawancara-oprec-tahap-2'],
            [
                'judul' => 'Draf: Jadwal Wawancara Oprec Tahap 2',
                'kategori' => 'pengumuman',
                'ringkasan' => 'Contoh berita berstatus Draf. Tidak tampil di website sampai dipublikasikan.',
                'isi' => 'Isi berita draf.',
                'status' => Berita::STATUS_DRAFT,
                'tags' => ['Oprec'],
            ]
        );
    }
}
