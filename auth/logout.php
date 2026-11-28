<?php
/**
 * Logout — hanya menerima POST dengan token CSRF yang valid.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

if (!is_post()) {
    redirect($user ? role_home($user['role']) : 'auth/login.php');
}

csrf_verify();
destroy_session();

// Mulai session baru hanya untuk menyampaikan pesan flash.
session_start();
session_regenerate_id(true);
set_flash('success', 'Anda telah keluar dari sistem.');
redirect('auth/login.php');
