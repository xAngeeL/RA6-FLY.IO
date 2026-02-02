<?php
// index.php — Demo sin base de datos (persistencia en JSON local)
// Funciona en cualquier hosting PHP. En Fly puede reiniciarse si el contenedor se recrea.

declare(strict_types=1);

$DATA_FILE = __DIR__ . '/data.json';

function load_items(string $file): array {
  if (!file_exists($file)) return [];
  $raw = file_get_contents($file);
  if ($raw === false || trim($raw) === '') return [];
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

function save_items(string $file, array $items): void {
  $json = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
  if ($json === false) $json = "[]";
  file_put_contents($file, $json, LOCK_EX);
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$items = load_items($DATA_FILE);

// Mini API: /?api=items (GET)
if (isset($_GET['api']) && $_GET['api'] === 'items') {
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode([
    'ok' => true,
    'count' => count($items),
    'items' => array_values($items),
    'server_time' => date('c'),
  ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
  exit;
}

// Acciones
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'add') {
    $title = trim((string)($_POST['title'] ?? ''));
    $desc  = trim((string)($_POST['desc'] ?? ''));

    if ($title === '') {
      $flash = ['type' => 'error', 'msg' => 'El título no puede estar vacío.'];
    } else {
      $id = bin2hex(random_bytes(6));
      $items[$id] = [
        'id' => $id,
        'title' => $title,
        'desc' => $desc,
        'created_at' => date('Y-m-d H:i:s'),
        'done' => false,
      ];
      save_items($DATA_FILE, $items);
      header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
      exit;
    }
  }

  if ($action === 'toggle') {
    $id = (string)($_POST['id'] ?? '');
    if (isset($items[$id])) {
      $items[$id]['done'] = !$items[$id]['done'];
      save_items($DATA_FILE, $items);
    }
    header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
  }

  if ($action === 'delete') {
    $id = (string)($_POST['id'] ?? '');
    if (isset($items[$id])) {
      unset($items[$id]);
      save_items($DATA_FILE, $items);
    }
    header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
  }

  if ($action === 'reset') {
    $items = [];
    save_items($DATA_FILE, $items);
    header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
  }
}

$total = count($items);
$done  = count(array_filter($items, fn($it) => !empty($it['done'])));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Demo PHP sin BD</title>
  <style>
    :root { color-scheme: dark; }
    body { margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial; background:#0b1220; color:#e5e7eb; }
    .wrap { max-width: 920px; margin: 0 auto; padding: 26px 16px 60px; }
    .card { background: rgba(255,255,255,.04); border: 1px solid rgba(255,255,255,.10); border-radius: 16px; padding: 18px; }
    .grid { display:grid; gap: 14px; }
    @media (min-width: 860px) { .grid { grid-template-columns: 1.2fr .8fr; align-items:start; } }
    h1 { margin: 0 0 10px; font-size: 22px; }
    p { margin: 6px 0; color:#cbd5e1; }
    .muted { color:#94a3b8; font-size: 13px; }
    input, textarea { width:100%; padding: 10px 12px; border-radius: 12px; border:1px solid rgba(255,255,255,.14); background: rgba(2,6,23,.65); color:#e5e7eb; }
    textarea { min-height: 90px; resize: vertical; }
    .row { display:flex; gap: 10px; flex-wrap:wrap; align-items:center; }
    button, a.btn {
      appearance:none; border:0; cursor:pointer;
      padding: 10px 12px; border-radius: 12px;
      background:#2563eb; color:white; font-weight:600;
      text-decoration:none; display:inline-flex; align-items:center; gap:8px;
    }
    button.secondary { background: rgba(255,255,255,.08); }
    button.danger { background: #dc2626; }
    .flash { padding: 10px 12px; border-radius: 12px; margin: 10px 0 0; }
    .flash.error { background: rgba(220,38,38,.18); border:1px solid rgba(220,38,38,.35); }
    ul { list-style:none; padding:0; margin:0; }
    li { padding: 12px; border-radius: 14px; border:1px solid rgba(255,255,255,.10); background: rgba(255,255,255,.03); margin-top: 10px; }
    .badge { font-size: 12px; padding: 3px 8px; border-radius: 999px; background: rgba(34,197,94,.18); border:1px solid rgba(34,197,94,.35); color:#bbf7d0; }
    .badge.todo { background: rgba(245,158,11,.18); border-color: rgba(245,158,11,.35); color:#fde68a; }
    .title { font-weight: 700; }
    .desc { margin-top: 4px; color:#cbd5e1; }
    code { background: rgba(255,255,255,.08); padding: 2px 6px; border-radius: 8px; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="grid">
      <section class="card">
        <h1>✅ Demo PHP funcionando (sin base de datos)</h1>
        <p>Guarda datos en <code>data.json</code> (fichero local). También expone un endpoint JSON.</p>
        <p class="muted">Servidor: <?= h($_SERVER['SERVER_SOFTWARE'] ?? 'N/A') ?> · Hora: <?= h(date('d/m/Y H:i:s')) ?></p>

        <?php if ($flash): ?>
          <div class="flash <?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
        <?php endif; ?>

        <hr style="border:0;border-top:1px solid rgba(255,255,255,.10);margin:16px 0">

        <form method="post" class="grid" style="grid-template-columns: 1fr; gap:10px;">
          <input type="hidden" name="action" value="add">
          <div>
            <label class="muted">Título</label>
            <input name="title" placeholder="Ej: Incidencia #123 - Login" required />
          </div>
          <div>
            <label class="muted">Descripción</label>
            <textarea name="desc" placeholder="Ej: El usuario no puede iniciar sesión..."></textarea>
          </div>
          <div class="row">
            <button type="submit">Añadir</button>
            <a class="btn" href="?api=items" target="_blank" rel="noreferrer">Ver JSON</a>
            <form method="post" style="display:inline">
              <input type="hidden" name="action" value="reset">
            </form>
          </div>
        </form>
      </section>

      <aside class="card">
        <h1>📌 Items</h1>
        <p class="muted">Total: <?= $total ?> · Hechos: <?= $done ?></p>

        <?php if ($total === 0): ?>
          <p>No hay nada todavía. Añade el primero.</p>
        <?php else: ?>
          <ul>
            <?php foreach (array_reverse($items) as $it): ?>
              <li>
                <div class="row" style="justify-content:space-between;">
                  <div>
                    <span class="title"><?= h($it['title']) ?></span>
                    <span class="badge <?= $it['done'] ? '' : 'todo' ?>">
                      <?= $it['done'] ? 'Hecho' : 'Pendiente' ?>
                    </span>
                    <div class="muted">#<?= h($it['id']) ?> · <?= h($it['created_at']) ?></div>
                  </div>
                </div>

                <?php if (!empty($it['desc'])): ?>
                  <div class="desc"><?= nl2br(h($it['desc'])) ?></div>
                <?php endif; ?>

                <div class="row" style="margin-top:10px;">
                  <form method="post">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= h($it['id']) ?>">
                    <button class="secondary" type="submit">Toggle</button>
                  </form>
                  <form method="post" onsubmit="return confirm('¿Borrar este item?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= h($it['id']) ?>">
                    <button class="danger" type="submit">Borrar</button>
                  </form>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <hr style="border:0;border-top:1px solid rgba(255,255,255,.10);margin:16px 0">
        <form method="post" onsubmit="return confirm('¿Vaciar todo?');">
          <input type="hidden" name="action" value="reset">
          <button class="danger" type="submit">Vaciar todo</button>
        </form>
      </aside>
    </div>

    <p class="muted" style="margin-top:14px;">
      Tip: si Fly te reinicia el contenedor, esta demo puede perder datos. Para “persistencia real” necesitas DB o volumen.
    </p>
  </div>
</body>
</html>
