<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// 🔑 Clave para pgcrypto
$clave = "123456789";

/* =====================
   CRUD OPERATIONS
===================== */

// CREATE
if (isset($_POST['crear'])) {
    $sql = "INSERT INTO personas (documento, nombre, correo, celular) 
            VALUES (:d, :n, pgp_sym_encrypt(:c, :k), pgp_sym_encrypt(:cel, :k))";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':d'   => $_POST['documento'],
        ':n'   => $_POST['nombre'],
        ':c'   => $_POST['correo'],
        ':cel' => $_POST['celular'],
        ':k'   => $clave
    ]);
    header("Location: index.php");
    exit;
}

// UPDATE
if (isset($_POST['actualizar'])) {
    $sql = "UPDATE personas 
            SET nombre=:n,
                correo=pgp_sym_encrypt(:c, :k),
                celular=pgp_sym_encrypt(:cel, :k)
            WHERE id=:id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id'  => $_POST['id'],
        ':n'   => $_POST['nombre'],
        ':c'   => $_POST['correo'],
        ':cel' => $_POST['celular'],
        ':k'   => $clave
    ]);
    header("Location: index.php");
    exit;
}

// DELETE
if (isset($_GET['eliminar'])) {
    $sql = "DELETE FROM personas WHERE id=:id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $_GET['eliminar']]);
    header("Location: index.php");
    exit;
}

// READ
$sql = "SELECT id, documento, nombre, 
               encode(correo, 'hex')   AS correo_enc, 
               encode(celular, 'hex')  AS celular_enc,
               pgp_sym_decrypt(correo, :k)   AS correo_dec,
               pgp_sym_decrypt(celular, :k)  AS celular_dec
        FROM personas ORDER BY id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':k' => $clave]);
$personas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <!-- NAVBAR -->
  <nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid d-flex justify-content-between">
      <span class="navbar-brand">📋 Panel de Personas</span>
      <div class="d-flex align-items-center gap-3">
        <span class="text-white">👤 <?= htmlspecialchars($_SESSION['user']) ?></span>
      </div>
    </div>
  </nav>

  <div class="container">
    <!-- FORMULARIO -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-success text-white">
        Registrar Persona
      </div>
      <div class="card-body">
        <form method="post" class="row g-3">
          <div class="col-md-6 col-lg-3">
            <input type="text" name="documento" class="form-control" placeholder="Documento" required>
          </div>
          <div class="col-md-6 col-lg-3">
            <input type="text" name="nombre" class="form-control" placeholder="Nombre" required>
          </div>
          <div class="col-md-6 col-lg-3">
            <input type="email" name="correo" class="form-control" placeholder="Correo" required>
          </div>
          <div class="col-md-6 col-lg-3">
            <input type="text" name="celular" class="form-control" placeholder="Celular" required>
          </div>
          <div class="col-12 text-end">
            <button type="submit" name="crear" class="btn btn-success">➕ Crear</button>
          </div>
        </form>
      </div>
    </div>

    <!-- TABLA -->
    <div class="card shadow-sm">
      <div class="card-header bg-dark text-white">
        Personas Registradas
      </div>
      <div class="card-body table-responsive">
        <table class="table table-striped table-bordered align-middle">
          <thead class="table-dark">
            <tr>
              <th>ID</th>
              <th>Documento</th>
              <th>Nombre</th>
              <th>Correo (Enc)</th>
              <th>Correo (Dec)</th>
              <th>Celular (Enc)</th>
              <th>Celular (Dec)</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($personas as $p): ?>
              <tr>
                <td><?= $p['id'] ?></td>
                <td><?= $p['documento'] ?></td>
                <td><?= htmlspecialchars($p['nombre']) ?></td>
                <td><small class="text-muted"><?= $p['correo_enc'] ?></small></td>
                <td><?= $p['correo_dec'] ?></td>
                <td><small class="text-muted"><?= $p['celular_enc'] ?></small></td>
                <td><?= $p['celular_dec'] ?></td>
                <td>
                  <!-- UPDATE -->
                  <form method="post" class="d-flex flex-column gap-1">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <input type="text" name="nombre" value="<?= htmlspecialchars($p['nombre']) ?>" class="form-control form-control-sm">
                    <input type="email" name="correo" value="<?= $p['correo_dec'] ?>" class="form-control form-control-sm">
                    <input type="text" name="celular" value="<?= $p['celular_dec'] ?>" class="form-control form-control-sm">
                    <button type="submit" name="actualizar" class="btn btn-warning btn-sm">✏️ Actualizar</button>
                  </form>
                  <!-- DELETE -->
                  <a href="index.php?eliminar=<?= $p['id'] ?>" 
                     onclick="return confirm('¿Eliminar este registro?')" 
                     class="btn btn-danger btn-sm mt-1 w-100">🗑️ Eliminar</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

