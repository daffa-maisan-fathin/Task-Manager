<?php
// ============================================
// LOGOUT.PHP
// Proses logout: hapus session dan redirect
// ============================================

session_start();
session_unset();
session_destroy();

header('Location: login.php');
exit;
