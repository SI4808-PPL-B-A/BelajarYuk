<?php

/*
| Pesan validasi Bahasa Indonesia untuk seluruh formulir BelajarYuk.
| Nama atribut diambil dari label field, jadi ":attribute" terbaca seperti "NIS".
*/

return [
    'accepted' => ':attribute harus disetujui.',
    'after' => ':attribute harus tanggal setelah :date.',
    'after_or_equal' => ':attribute harus tanggal setelah atau sama dengan :date.',
    'alpha' => ':attribute hanya boleh berisi huruf.',
    'alphanumeric' => ':attribute hanya boleh berisi huruf dan angka.',
    'array' => ':attribute harus berupa daftar.',
    'before' => ':attribute harus tanggal sebelum :date.',
    'before_or_equal' => ':attribute harus tanggal sebelum atau sama dengan :date.',
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date' => ':attribute bukan tanggal yang sah.',
    'date_equals' => ':attribute harus tanggal yang sama dengan :date.',
    'digits' => ':attribute harus tepat :digits digit, saat ini :size digit.',
    'digits_between' => ':attribute harus terdiri dari :min sampai :max digit.',
    'email' => ':attribute harus berupa email yang sah.',
    'exists' => ':attribute yang dipilih tidak ditemukan.',
    'file' => ':attribute harus berupa berkas.',
    'filled' => ':attribute wajib diisi.',
    'image' => ':attribute harus berupa gambar.',
    'in' => ':attribute yang dipilih tidak sah.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'file' => ':attribute tidak boleh lebih besar dari :max kilobyte.',
        'numeric' => ':attribute tidak boleh lebih besar dari :max.',
        'string' => ':attribute tidak boleh lebih panjang dari :max karakter.',
    ],
    'mimes' => ':attribute harus berupa berkas berjenis: :values.',
    'min' => [
        'file' => ':attribute tidak boleh lebih kecil dari :min kilobyte.',
        'numeric' => ':attribute tidak boleh lebih kecil dari :min.',
        'string' => ':attribute harus minimal :min karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak sah.',
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi apabila :other bernilai :value.',
    'required_with' => ':attribute wajib diisi apabila :values terisi.',
    'same' => ':attribute dan :other harus sama.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah dipakai data lain, gunakan nilai yang berbeda.',
    'url' => 'Format :attribute tidak sah.',
];
