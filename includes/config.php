<?php
/*
 * SETTINGS FILE (sample).
 * 1. Copy this file and name the copy:  config.php   (same folder)
 * 2. Fill in your database details below.
 * Never share config.php or upload it to GitHub - it holds your database password.
 */
return [
    // ---- Database (XAMPP default: user "root", empty password) ----
    'db_host'    => 'localhost',
    'db_name'    => 'church_kalimar',
    'db_user'    => 'root',
    'db_pass'    => '',

    // ---- Site ----
    'timezone'   => 'Asia/Kolkata',   // used for announcement expiry
    'debug'      => true,            // true ONLY on your own computer: shows detailed errors

    // ---- First-time setup key ----
    // Type any long random phrase here BEFORE opening /install/. The installer asks for it,
    // so a stranger who finds the page cannot create the first Super Admin.
    'install_key' => 'joe-own-web-church',

    // ---- Uploaded files ----
    // Folders are relative to the website folder. On shared hosting you can point
    // 'storage_dir' to a folder ABOVE public_html (safer), e.g. '/home/youruser/church_storage'.
    'uploads_dir' => __DIR__ . '/../uploads',            // public images (gallery, leadership)
    'storage_dir' => __DIR__ . '/../storage',            // private files (announcement PDFs)

    'max_image_bytes' => 5 * 1024 * 1024,   // 5 MB per photo
    'max_pdf_bytes'   => 10 * 1024 * 1024,  // 10 MB per PDF

    // ---- Login protection ----
    'login_max_attempts'   => 5,    // wrong tries allowed...
    'login_window_minutes' => 15,   // ...within this many minutes, then locked for the rest of the window
];
