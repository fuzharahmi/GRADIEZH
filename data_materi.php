<?php
function gradiezh_materi()
{
    return [
        1 => [
            'title' => 'PENGERTIAN GRADIEN',
            'tag' => 'Konsep dasar',
            'summary' => 'Gradien adalah nilai kemiringan suatu garis pada bidang koordinat kartesius, yang dilambangkan dengan $m$. Kemiringan atau gradien juga digunakan untuk menyatakan tingkat kecuraman, suatu tanjakan, atau penyimpangan dari posisi horizontal.',
            'formula' => '$m = \\frac{\\text{komponen } y}{\\text{komponen } x}$',
            'detail' => [
                'Gradien adalah nilai kemiringan atau kecondongan suatu garis yang membandingkan antara dua komponen, yaitu komponen $x$ (absis) dengan komponen $y$ (ordinat).',
                'Gradien akan menentukan tingkat kemiringan yang terjadi pada suatu garis dalam koordinat kartesius (miring ke kanan, ke kiri, curam, maupun landai). Arah dan kemiringan garis ini tergantung dari nilai komponen $x$ dan komponen $y$.',
                'Jika gradien bernilai positif ($m > 0$) berarti garis condong ke kanan, dan jika gradien bernilai negatif ($m < 0$) berarti garis condong ke kiri.',
                'Jika gradien bernilai nol ($m = 0$) maka garis sejajar dengan sumbu $x$ atau garis horizontal, dan jika gradien tidak terdefinisi maka garis sejajar dengan sumbu $y$ atau garis vertikal.',
            ],
        ],
        2 => [
            'title' => 'GRADIEN GARIS YANG MELALUI TITIK (0,0) KE (X,Y)',
            'tag' => 'Titik pusat',
            'summary' => 'Jika garis melalui titik pusat koordinat $(0,0)$ dan titik $(x,y)$, gradiennya adalah $y$ dibagi $x$.',
            'formula' => '$m = \\frac{y}{x}$',
            'detail' => [
                'Jika sebuah garis melalui titik pusat $(0,0)$ dan titik $(x,y)$ maka untuk mencari gradien garis dapat dilakukan dengan menggunakan rumus $m = \\frac{y}{x}$.',
                'Titik awalnya adalah $(0,0)$, sehingga perubahan $y$ adalah $y$ dan perubahan $x$ adalah $x$.',
                'Jika $x = 0$, garis menjadi vertikal dan gradien tidak terdefinisi.',
            ],
        ],
        3 => [
            'title' => 'GRADIEN GARIS DENGAN PERSAMAAN Y = MX ATAU Y = MX + C',
            'tag' => 'Bentuk eksplisit',
            'summary' => 'Pada bentuk $y = mx$ atau $y = mx + c$, koefisien dari $x$ adalah gradien.',
            'formula' => '$\\text{gradien} = m$',
            'detail' => [
                'Untuk persamaan garis $y = mx$ atau $y = mx + c$ mempunyai gradien $m$ yang letaknya terletak di depan variabel $x$, dengan syarat persamaan tersebut harus dalam bentuk $y = mx$ atau $y = mx + c$.',
                'Semakin besar nilai $m$ atau gradien, maka semakin curam garisnya.',
            ],
        ],
        4 => [
            'title' => 'GRADIEN GARIS DENGAN PERSAMAAN AX + BY + C = 0',
            'tag' => 'Bentuk implisit',
            'summary' => 'Pada bentuk implisit, gradien dapat diperoleh dengan mengubah persamaan $ax + by + c = 0$ ke bentuk $y = mx + c$ atau menggunakan rumus $m = \\frac{-a}{b}$.',
            'formula' => '$m = \\frac{-a}{b}$',
            'detail' => [
                'Gradien pada persamaan garis $ax + by + c = 0$ dapat ditentukan dengan cara mengubah terlebih dahulu persamaan garis tersebut ke dalam bentuk $y = mx + c$. Kemudian nilai gradien diperoleh dari nilai koefisien di depan variabel $x$ atau bisa digunakan rumus $m = \\frac{-a}{b}$.',
                'Cara mengubah persamaan tersebut yaitu dengan:',
                '1. Pindahkan $ax$ dan $c$ ke ruas kanan, lalu bagi semua ruas dengan $b$.',
                '2. Koefisien $x$ setelah persamaan menjadi $y = mx + c$ adalah gradiennya.',
                '3. Jika $b = 0$, garisnya vertikal sehingga gradien tidak terdefinisi.',
            ],
        ],
        5 => [
            'title' => 'GRADIEN GARIS YANG MELALUI DUA TITIK',
            'tag' => 'Dua koordinat',
            'summary' => 'Gunakan selisih nilai $y$ dibagi selisih nilai $x$ dari dua titik.',
            'formula' => '$m = \\frac{y_2 - y_1}{x_2 - x_1}$',
            'detail' => [
                'Jika diketahui dua titik yang dilalui suatu garis lurus, misalnya $A(x_1, y_1)$ dan $B(x_2, y_2)$ maka gradiennya dapat diperoleh dengan rumus $m = \\frac{y_2 - y_1}{x_2 - x_1}$.',
                'Pilih dua titik, misalnya $(x_1, y_1)$ dan $(x_2, y_2)$.',
                'Hitung perubahan vertikal $y_2 - y_1$ dan perubahan horizontal $x_2 - x_1$.',
                'Jika $x_2 - x_1 = 0$, garis vertikal dan gradien tidak terdefinisi.',
            ],
        ], 
    ];
}

function gradiezh_contoh()
{
    return [
        1 => [
            [
                'soal' => 'Sebuah garis naik 3 langkah ke atas setiap bergerak 1 langkah ke kanan, berapa gradien garis tersebut?',
                'steps' => ['Garis naik 3 langkah ke atas berarti perubahan $y = 3$', 'Kemudian bergerak 1 langkah ke kanan berarti perubahan $x = 1$', '$m = \\frac{\\text{naik}}{\\text{ke kanan}}$', '$m = \\frac{\\text{komponen } y}{\\text{komponen } x}$', 'maka $m = \\frac{3}{1}$', 'maka $m = 3$'],
            ],
            [
                'soal' => 'Sebuah garis mendatar melewati titik $y = 4$, berapa gradien garis tersebut?',
                'steps' => ['Garis mendatar berarti garis berjalan lurus ke samping', 'Garis mendatar tidak ada gerakan naik atau turun', 'Kenaikan $= 0$ atau perubahan $y = 0$', 'Gradien garis mendatar adalah $0$', 'Garis horizontal selalu memiliki gradien nol'],
            ],
            [
                'soal' => 'Sebuah garis bergerak naik 6 kotak ke atas dan 3 kotak ke kanan, berapa gradien garis tersebut?',
                'steps' => ['Garis naik 6 langkah ke atas berarti perubahan $y = 6$', 'Kemudian bergerak 3 langkah ke kanan berarti perubahan $x = 3$', '$m = \\frac{\\text{naik}}{\\text{ke kanan}}$', '$m = \\frac{\\text{komponen } y}{\\text{komponen } x}$', 'maka $m = \\frac{6}{3}$', 'maka $m = 2$'],
            ],
        ],
        2 => [
            [
                'soal' => 'Tentukan gradien garis dari titik $(0,0)$ ke titik $(4,8)$!',
                'steps' => ['Diketahui $x = 4$ dan $y = 8$','Gunakan $m = \\frac{y}{x}$', '$m = \\frac{8}{4}$', '$m = 2$'],
            ],
            [
                'soal' => 'Tentukan gradien garis dari titik $(0,0)$ ke titik $(-3,6)$!',
                'steps' => ['Diketahui $x = -3$ dan $y = 6$', 'Gunakan $m = \\frac{y}{x}$', '$m = \\frac{6}{-3}$', '$m = -2$'],
            ],
            [
                'soal' => 'Tentukan gradien garis dari titik $(0,0)$ ke titik $(5,-10)$!',
                'steps' => ['Diketahui $x = 5$ dan $y = -10$', 'Gunakan $m = \\frac{y}{x}$', '$m = \\frac{-10}{5}$', '$m = -2$'],
            ],
        ],
        3 => [
            [
                'soal' => 'Tentukan gradien garis dari persamaan $y = 7x$!',
                'steps' => ['Bentuknya $y = mx$', 'Nilai $m = 7$', 'Gradiennya adalah $7$'],
            ],
            [
                'soal' => 'Tentukan gradien garis dari persamaan $y = -3x + 6$!',
                'steps' => ['Bentuknya $y = mx + c$', 'Nilai $m = -3$', 'Gradiennya adalah $-3$'],
            ],
            [
                'soal' => 'Tentukan gradien garis dari persamaan $y = \\frac{1}{2}x$!',
                'steps' => ['Bentuknya $y = mx$', 'Nilai $m = \\frac{1}{2}$', 'Gradiennya adalah $\\frac{1}{2}$'],
            ],
        ],
        4 => [
            [
                'soal' => 'Tentukan gradien garis dari persamaan $16x + 4y - 8 = 0$!',
                'steps' => ['Gunakan $m = \\frac{-a}{b}$', '$a = 16$ dan $b = 4$', '$m = \\frac{-16}{4}$', '$m = -4$'],
            ],
            [
                'soal' => 'Tentukan gradien garis dari persamaan $3x - 6y + 12 = 0$!',
                'steps' => ['Gunakan $m = \\frac{-a}{b}$', '$a = 3$ dan $b = -6$', '$m = \\frac{-3}{-6}$', '$m = \\frac{1}{2}$'],
            ],
            [
                'soal' => 'Tentukan gradien garis dari persamaan $-10x + 5y + 1 = 0$!',
                'steps' => ['Gunakan $m = \\frac{-a}{b}$', '$a = -10$ dan $b = 5$', '$m = \\frac{-(-10)}{5}$', '$m = 2$'],
            ],
        ],
        5 => [
            [
                'soal' => 'Tentukan gradien garis yang melalui titik $(1,3)$ dan titik $(3,7)$!',
                'steps' => ['Gunakan $m = \\frac{y_2 - y_1}{x_2 - x_1}$', '$m = \\frac{7 - 3}{3 - 1}$', '$m = \\frac{4}{2}$', '$m = 2$'],
            ],
            [
                'soal' => 'Tentukan gradien garis yang melalui titik $(-2,4)$ dan titik $(2,-4)$!',
                'steps' => ['Gunakan $m = \\frac{y_2 - y_1}{x_2 - x_1}$', '$m = \\frac{-4 - 4}{2 - (-2)}$', '$m = \\frac{-8}{4}$', '$m = -2$'],
            ],
            [
                'soal' => 'Tentukan gradien garis yang melalui titik $(0,5)$ dan titik $(5,5)$!',
                'steps' => ['Gunakan $m = \\frac{y_2 - y_1}{x_2 - x_1}$', '$m = \\frac{5 - 5}{5 - 0}$', '$m = \\frac{0}{5}$', '$m = 0$'],
            ],
        ],
    ];
}
?>
