<?php

// Identitas dan rekening pada INV A4. Ubah di sini, lalu: php artisan config:clear
return [
    'arjuna' => [
        'brand' => 'decaa.id',
        'company' => 'CV. ARJUNA MEGA PERSADA',
        'address' => ['Jl. Letjen R. Suprapto Pacitan', 'Jawa Timur'],
        'phone' => '081910101161',
        'banks' => [
            ['bank' => 'BNI', 'number' => '1902650877', 'holder' => 'Arjuna Mega Persada CV'],
        ],
        'qr' => 'images/nota/qr-finance.png',
        'signer' => 'Titis Dwi Agustin',
        'signer_title' => 'Finance',
    ],
    'decaa' => [
        'company' => 'PT Decaaindo Surya Persada',
        'address' => ['Jl. Letjen R. Suprapto,', 'Pacitan - Jawa Timur'],
        'phone' => '081910101161',
        'logo' => 'images/nota/logo-decaa.png',
        'banks' => [
            ['bank' => 'BNI', 'number' => '3053059994', 'holder' => 'DECAAINDO SURYA PERSADA PT'],
            ['bank' => 'Bank Jatim', 'number' => '0211011963', 'holder' => 'DECAAINDO SURYA PERSADA PT'],
        ],
        'qr' => 'images/nota/qr-finance.png',
        'signer' => 'Titis Dwi Agustin',
        'signer_title' => 'Finance',
    ],
];