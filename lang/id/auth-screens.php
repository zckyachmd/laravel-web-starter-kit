<?php

return [
    'catalog_description' => 'Pilih alur akun yang ingin kamu buka.',
    'public_group' => 'Masuk dan pemulihan',
    'public_description' => 'Akses akun, pendaftaran, dan atur ulang kata sandi.',
    'security_group' => 'Pemeriksaan keamanan',
    'security_description' => 'Verifikasi sebelum masuk atau melanjutkan.',
    'catalog_back' => 'Semua layar',
    'appearance' => 'Ganti tema',
    'catalog' => 'Akses akun',
    'remember' => 'Ingat saya di perangkat ini',
    'or' => 'atau',
    'workspace' => [
        'label' => 'Ruang kerja',
        'title' => 'Satu pintu masuk ke ruang kerjamu.',
        'note' => 'Gunakan akun yang terdaftar untuk mengakses ruang kerjamu.',
    ],
    'security' => [
        'label' => 'Keamanan akun',
        'title' => 'Jaga akses ke akunmu.',
        'note' => 'Langkah ini membantu memastikan hanya kamu yang dapat mengakses akunmu.',
    ],
    'screens' => [
        'login' => [
            'title' => 'Masuk ke akun',
            'description' => 'Gunakan email atau nama pengguna untuk melanjutkan.',
            'action' => 'Masuk',
        ],
        'register' => [
            'title' => 'Buat akun',
            'description' => 'Siapkan akunmu untuk mulai menggunakan aplikasi.',
            'action' => 'Buat akun',
        ],
        'forgot-password' => [
            'title' => 'Lupa kata sandi?',
            'description' => 'Masukkan alamat email akunmu untuk meminta tautan reset.',
            'action' => 'Minta tautan reset',
        ],
        'forgot-sent' => [
            'title' => 'Periksa emailmu',
            'description' => 'Jika alamat email terdaftar, instruksi untuk mengatur ulang kata sandi akan dikirim ke alamat tersebut.',
            'action' => '',
        ],
        'reset-password' => [
            'title' => 'Atur ulang kata sandi',
            'description' => 'Pilih kata sandi baru yang belum pernah kamu gunakan.',
            'action' => 'Simpan kata sandi',
        ],
        'verify-email' => [
            'title' => 'Verifikasi alamat email',
            'description' => 'Buka tautan verifikasi dari email untuk melanjutkan.',
            'action' => 'Kirim ulang tautan',
        ],
        'confirm-password' => [
            'title' => 'Konfirmasi kata sandi',
            'description' => 'Masukkan kata sandi sekali lagi untuk melanjutkan ke tindakan sensitif ini.',
            'action' => 'Konfirmasi',
        ],
        'passkey' => [
            'title' => 'Masuk dengan passkey',
            'description' => 'Verifikasi identitasmu dengan perangkat yang menyimpan passkey akunmu.',
            'action' => 'Lanjutkan dengan passkey',
        ],
        'two-factor' => [
            'title' => 'Verifikasi dua langkah',
            'description' => 'Masukkan kode dari aplikasi autentikator untuk melanjutkan.',
            'action' => 'Verifikasi',
        ],
        'recovery-code' => [
            'title' => 'Gunakan kode pemulihan',
            'description' => 'Masukkan salah satu kode pemulihan akun yang belum pernah dipakai.',
            'action' => 'Verifikasi kode',
        ],
    ],
    'fields' => [
        'login' => 'Email atau nama pengguna',
        'name' => 'Nama lengkap',
        'email' => 'Alamat email',
        'password' => 'Kata sandi',
        'new_password' => 'Kata sandi baru',
        'password_confirmation' => 'Konfirmasi kata sandi',
        'code' => 'Kode autentikator',
        'recovery_code' => 'Kode pemulihan',
    ],
    'hints' => [
        'new_password' => 'Gunakan kata sandi yang kuat dan unik.',
        'code' => 'Masukkan atau tempel kode enam digit.',
        'recovery_code' => 'Setiap kode hanya bisa digunakan sekali.',
    ],
    'prompts' => [
        'no_passkey' => 'Tidak bisa memakai passkey?',
        'new_account' => 'Belum punya akun?',
        'existing_account' => 'Sudah punya akun?',
        'no_authenticator' => 'Tidak bisa membuka autentikator?',
    ],
    'links' => [
        'use_password' => 'Gunakan kata sandi',
        'change_email' => 'Gunakan email lain',
        'register' => 'Daftar',
        'forgot' => 'Lupa kata sandi?',
        'login' => 'Masuk',
        'back_to_login' => 'Kembali ke halaman masuk',
        'cancel' => 'Batal dan kembali',
        'recovery' => 'Gunakan kode pemulihan',
        'authenticator' => 'Kembali ke kode autentikator',
    ],
    'messages' => [
        'passkey_device' => 'Saat memakai passkey, ikuti petunjuk browser atau perangkat untuk verifikasi.',
        'check_spam' => 'Kalau pesannya belum terlihat, periksa folder spam sebelum meminta tautan baru.',
    ],
    'providers' => [
        'google' => 'Lanjutkan dengan Google',
        'apple' => 'Lanjutkan dengan Apple',
    ],
    'feedback' => [
        'preview_javascript' => 'Aktifkan JavaScript untuk mencoba tindakan ini di preview.',
        'preview_only' => 'Preview ini tidak mengirim isian atau memverifikasi akunmu.',
        'otp_incomplete' => 'Masukkan semua enam digit dari aplikasi autentikator.',
        'google' => 'Masuk dengan Google belum tersedia. Gunakan email atau nama pengguna.',
        'apple' => 'Masuk dengan Apple belum tersedia. Gunakan email atau nama pengguna.',
        'unavailable' => 'Tindakan ini belum tersedia saat ini.',
    ],
];
