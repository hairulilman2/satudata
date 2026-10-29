<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar Akses Portal
    |--------------------------------------------------------------------------
    |
    | Daftar ini membatasi akses admin dan akun yang tidak terhubung ke OPD.
    | Operator aktif yang terhubung ke Perangkat Daerah terdaftar dapat login
    | menggunakan akun yang dibuat admin. Satu email/domain per baris:
    |
    |   admin@satudata.co.id   -> hanya email persis ini
    |   @sulteng.go.id         -> semua email pada domain ini
    |   *@sulteng.go.id        -> semua email pada domain ini (sama seperti di atas)
    |
    | Environment: PORTAL_ALLOWED_EMAILS. Kalau daftar kosong, admin dan akun
    | yang tidak terhubung ke OPD ditolak sampai daftar diisi.
    |
    */

    'allowed_emails' => array_values(array_filter(array_map(
        fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('PORTAL_ALLOWED_EMAILS', '')),
    ))),

];
