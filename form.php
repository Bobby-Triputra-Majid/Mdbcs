<?php
require __DIR__ . '/lib/app.php';

$id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];

$data = [
    'nim' => '', 'nama' => '', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '',
    'prodi' => PRODI[0], 'angkatan' => date('Y'), 'ipk' => '0.00',
    'email' => '', 'no_hp' => '', 'kota' => '', 'status' => 'Aktif',
];

if ($isEdit && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = db()->prepare('SELECT * FROM mahasiswa WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('Data tidak ditemukan.', 'danger');
        redirect('index.php');
    }
    $data = array_intersect_key($row, $data);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($data as $k => $_) {
        $data[$k] = trim($_POST[$k] ?? '');
    }

    if (!preg_match('/^\d{10}$/', $data['nim']))                      $errors['nim'] = 'NIM harus 10 digit angka.';
    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100)       $errors['nama'] = 'Nama wajib diisi (maks 100 karakter).';
    if (!in_array($data['jenis_kelamin'], ['L', 'P'], true))          $errors['jenis_kelamin'] = 'Pilih jenis kelamin.';
    if (!strtotime($data['tanggal_lahir']))                           $errors['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
    if (!in_array($data['prodi'], PRODI, true))                       $errors['prodi'] = 'Pilih prodi.';
    if (!ctype_digit($data['angkatan']) || $data['angkatan'] < 2000 || $data['angkatan'] > 2100) $errors['angkatan'] = 'Angkatan tidak valid.';
    if (!is_numeric($data['ipk']) || $data['ipk'] < 0 || $data['ipk'] > 4) $errors['ipk'] = 'IPK 0.00 – 4.00.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL))           $errors['email'] = 'Email tidak valid.';
    if (!preg_match('/^\+?\d{8,15}$/', $data['no_hp']))               $errors['no_hp'] = 'No HP 8–15 digit.';
    if ($data['kota'] === '')                                         $errors['kota'] = 'Kota wajib diisi.';
    if (!in_array($data['status'], STATUS, true))                     $errors['status'] = 'Pilih status.';

    // Cek duplikat NIM / email (memanfaatkan UNIQUE index uk_nim & uk_email)
    if (!$errors) {
        $stmt = db()->prepare('SELECT nim, email FROM mahasiswa WHERE (nim = ? OR email = ?) AND id <> ?');
        $stmt->execute([$data['nim'], $data['email'], $id]);
        foreach ($stmt->fetchAll() as $dup) {
            if ($dup['nim'] === $data['nim'])     $errors['nim'] = 'NIM sudah terdaftar.';
            if ($dup['email'] === $data['email']) $errors['email'] = 'Email sudah terdaftar.';
        }
    }

    if (!$errors) {
        $cols = array_keys($data);
        if ($isEdit) {
            $set  = implode(', ', array_map(fn($c) => "$c = ?", $cols));
            $stmt = db()->prepare("UPDATE mahasiswa SET $set WHERE id = ?");
            $stmt->execute([...array_values($data), $id]);
            flash("Data {$data['nama']} berhasil diperbarui.");
        } else {
            $stmt = db()->prepare('INSERT INTO mahasiswa (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ')');
            $stmt->execute(array_values($data));
            flash("Data {$data['nama']} berhasil ditambahkan.");
        }
        redirect('index.php');
    }
}

function field(string $name, string $label, array $errors, string $input): void
{
    $err = $errors[$name] ?? null;
    echo '<div class="col-12 col-md-6"><label class="form-label">' . e($label) . '</label>' . $input;
    if ($err) echo '<div class="text-danger small">' . e($err) . '</div>';
    echo '</div>';
}

$title = $isEdit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa';
require __DIR__ . '/partials/header.php';
?>
<h4 class="mb-3"><?= e($title) ?></h4>
<form method="post" class="card card-body">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="id" value="<?= $id ?>">
  <div class="row g-3">
    <?php
    field('nim', 'NIM', $errors, '<input name="nim" class="form-control" maxlength="10" inputmode="numeric" value="' . e($data['nim']) . '" required>');
    field('nama', 'Nama Lengkap', $errors, '<input name="nama" class="form-control" value="' . e($data['nama']) . '" required>');

    $jk = '<select name="jenis_kelamin" class="form-select">';
    foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $v => $l) {
        $jk .= '<option value="' . $v . '"' . ($data['jenis_kelamin'] === $v ? ' selected' : '') . '>' . $l . '</option>';
    }
    field('jenis_kelamin', 'Jenis Kelamin', $errors, $jk . '</select>');

    field('tanggal_lahir', 'Tanggal Lahir', $errors, '<input type="date" name="tanggal_lahir" class="form-control" value="' . e($data['tanggal_lahir']) . '" required>');

    $pr = '<select name="prodi" class="form-select">';
    foreach (PRODI as $p) {
        $pr .= '<option' . ($data['prodi'] === $p ? ' selected' : '') . '>' . e($p) . '</option>';
    }
    field('prodi', 'Program Studi', $errors, $pr . '</select>');

    field('angkatan', 'Angkatan', $errors, '<input type="number" name="angkatan" class="form-control" min="2000" max="2100" value="' . e($data['angkatan']) . '" required>');
    field('ipk', 'IPK', $errors, '<input type="number" step="0.01" min="0" max="4" name="ipk" class="form-control" value="' . e($data['ipk']) . '" required>');
    field('email', 'Email', $errors, '<input type="email" name="email" class="form-control" value="' . e($data['email']) . '" required>');
    field('no_hp', 'No HP', $errors, '<input name="no_hp" class="form-control" inputmode="tel" value="' . e($data['no_hp']) . '" required>');
    field('kota', 'Kota', $errors, '<input name="kota" class="form-control" value="' . e($data['kota']) . '" required>');

    $st = '<select name="status" class="form-select">';
    foreach (STATUS as $s) {
        $st .= '<option' . ($data['status'] === $s ? ' selected' : '') . '>' . $s . '</option>';
    }
    field('status', 'Status', $errors, $st . '</select>');
    ?>
  </div>
  <div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan' ?></button>
    <a href="index.php" class="btn btn-outline-secondary">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
