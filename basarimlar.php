<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'functions.php';
girisZorunlu(false);
header('Location: profil.php#basarimlar');
exit;
