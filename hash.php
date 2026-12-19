<?php
$hasil = '';
if (!empty($_POST['pw'])) {
    $hasil = password_hash($_POST['pw'], PASSWORD_DEFAULT);
}
?>
<form method="POST">
    <input type="text" name="pw" placeholder="Ketik password baru" size="30">
    <button type="submit">Buat hash</button>
</form>
<?php if ($hasil): ?>
    <p>Salin hash ini:</p>
    <textarea rows="3" cols="70" readonly><?= htmlspecialchars($hasil) ?></textarea>
<?php endif; ?>