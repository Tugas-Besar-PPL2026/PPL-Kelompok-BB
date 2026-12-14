<?php

/*
 * Pesan error dan nama kolom form proyek (PBI-9, PBI-10, PBI-22).
 * Dipakai oleh ProjectRequest dan PublishedProjectRequest.
 */

return [
    'messages' => [
        'required' => ':attribute wajib diisi.',
        'max' => ':attribute maksimal :max karakter.',
        'min' => ':attribute minimal :min.',
        'integer' => ':attribute harus berupa angka.',
        'numeric' => ':attribute harus berupa angka.',
        'date' => ':attribute harus berupa tanggal.',
        'exists' => ':attribute yang dipilih tidak tersedia.',
        'skills.min' => 'Pilih minimal satu keterampilan.',
        'application_deadline.after' => 'Tenggat lamaran paling cepat besok.',
        'target_completion_date.after' => 'Target penyelesaian harus setelah tenggat lamaran.',
        'quota.max' => 'Kuota kandidat maksimal :max orang.',
        'total_compensation.max' => 'Total kompensasi maksimal Rp9.999.999.999.',
        'payment_method.in' => 'Cara pembayaran tidak valid.',
        'terms.required' => 'Tambahkan minimal satu termin pembayaran.',
        'terms.*.amount.min' => 'Nominal termin minimal Rp1.',
        'terms.*.amount.max' => 'Nominal termin maksimal Rp9.999.999.999.',
    ],

    'attributes' => [
        'title' => 'Judul proyek',
        'category_id' => 'Kategori',
        'skills' => 'Keterampilan',
        'skills.*' => 'Keterampilan',
        'description' => 'Deskripsi pekerjaan',
        'expected_output' => 'Hasil yang diharapkan',
        'application_deadline' => 'Tenggat lamaran',
        'target_completion_date' => 'Target penyelesaian',
        'quota' => 'Kuota kandidat',
        'total_compensation' => 'Total kompensasi',
        'payment_method' => 'Cara pembayaran',
        'terms' => 'Termin pembayaran',
        'terms.*.amount' => 'Nominal termin',
        'terms.*.condition' => 'Kondisi pembayaran',
    ],
];
