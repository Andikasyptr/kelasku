import os
v = 'resources/views/'
for bagian, halaman in [('data-uang', ['keuangan', 'pdf-keuangan']),
                        ('hitung-siswa', ['rekap-bimbel', 'pdf-bimbel'])]:
    isi = open(v + bagian + '.blade.php').read().rstrip() + '\n'
    panggil = "@include('%s')" % bagian
    for nama in halaman:
        f = v + nama + '.blade.php'
        if not os.path.exists(f):
            print('TIDAK ADA:', f)
            continue
        s = open(f).read()
        if panggil in s:
            open(f, 'w').write(s.replace(panggil, isi, 1))
            print('OK:', nama)
        else:
            print('Dilewati (tidak memakai include):', nama)
