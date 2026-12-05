<?php
require_once '../includes/functions.php';
if (admin_login()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (hash_equals(ADMIN_USER, $_POST['user'] ?? '') && hash_equals(ADMIN_PASS, $_POST['pass'] ?? '')) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['admin_nama'] = ADMIN_USER;
        header('Location: index.php'); exit;
    }
    sleep(1);   // memperlambat tebak-tebakan password
    $err = 'Username atau password salah.';
}
$judul = 'Login Admin'; $root = '../';
$kembali = '../index.php';
include '../includes/header.php';
?>
<h1>Login admin</h1>
<form method="post" class="form kecil">
  <?php if ($err): ?><div class="galat"><p><?= e($err) ?></p></div><?php endif; ?>
  <label>Username <input name="user" required autofocus></label>
  <label>Password <input type="password" name="pass" required></label>
  <button class="tombol" type="submit">Masuk</button>
</form>
<?php include '../includes/footer.php'; ?>
