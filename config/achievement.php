<?php

return [
    'categories' => [
        'ممتاز' => [
            'label' => 'Mumtaz',
            'range' => '90–100',
            'description' => 'Nilai tertinggi atau istimewa, biasanya 90–100. Hafalan sangat lancar dan minim kesalahan.',
            'aliases' => ['mumtaz'],
        ],
        'جيد جدا' => [
            'label' => 'Jayyid Jiddan',
            'range' => '80–89',
            'description' => 'Nilai baik sekali, biasanya 80–89. Hafalan lancar dengan sedikit kesalahan.',
            'aliases' => ['jayyid_jiddan', 'جيد جداً', 'جيد جدّاً'],
        ],
        'جيد' => [
            'label' => 'Jayyid',
            'range' => '70–79',
            'description' => 'Nilai baik, biasanya 70–79. Hafalan cukup lancar, tetapi masih memerlukan beberapa perbaikan.',
            'aliases' => ['jayyid'],
        ],
        'مقبول' => [
            'label' => 'Maqbul',
            'range' => '60–69',
            'description' => 'Nilai cukup, biasanya 60–69. Hafalan memenuhi standar minimum, tetapi masih memerlukan banyak perbaikan.',
            'aliases' => ['maqbul'],
        ],
        'ناقص' => [
            'label' => 'Naqish',
            'range' => 'Di bawah 60',
            'description' => 'Nilai belum memenuhi standar, biasanya di bawah 60. Memerlukan bimbingan dan pengulangan hafalan.',
            'aliases' => ['naqish', 'راسب', 'rasib'],
        ],
    ],
];
