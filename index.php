<?php
// index.php — demo simple sin base de datos
$usuarios = [
  ["id" => 1, "nombre" => "Admin"],
  ["id" => 2, "nombre" => "User"],
  ["id" => 3, "nombre" => "Admin"],
  ["id" => 4, "nombre" => "User"],
  ["id" => 5, "nombre" => "Admin"],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Demo PHP</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 40px;
    }
    h1 {
      margin-bottom: 10px;
    }
  </style>
</head>
<body>

  <h1>Conexión exitosa</h1>

  <h3>Cuentas de usuarios:</h3>
  <ul>
    <?php foreach ($usuarios as $u): ?>
      <li>ID: <?= $u["id"] ?> - Nombre: <?= $u["nombre"] ?></li>
    <?php endforeach; ?>
  </ul>

  <p><strong>Servidor:</strong> <?= $_SERVER["SERVER_SOFTWARE"] ?? "N/A" ?></p>
  <p><strong>Fecha:</strong> <?= date("d/m/Y H:i:s") ?></p>
<br><br>

  <h1>Tarea Realiza por Angel Beltran Molina</h1>

</body>
</html>
