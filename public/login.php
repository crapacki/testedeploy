<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

if (UserRepository::countAll() === 0) {
    redirect(base_path('setup.php'));
}

if (Auth::check()) {
    redirect(base_path('index.php'));
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $result = Auth::attemptLogin($email, $password);

    if ($result['ok']) {
        redirect(base_path('index.php'));
    }

    $error = $result['error'] ?? 'Nao foi possivel entrar.';
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar - <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="bg-slate-950 min-h-screen flex items-center justify-center px-4">
<div class="w-full max-w-sm">
  <div class="text-center mb-8">
    <div class="h-12 w-12 rounded-xl bg-indigo-500 text-white flex items-center justify-center font-bold text-xl mx-auto mb-3">A</div>
    <h1 class="text-2xl font-bold text-white"><?= e(APP_NAME) ?></h1>
    <p class="text-slate-400 text-sm mt-1">Entre com sua conta da equipe</p>
  </div>

  <div class="card p-6">
    <?php if ($error !== null): ?>
      <div class="rounded-xl border border-rose-200 bg-rose-50 text-rose-700 px-4 py-3 text-sm mb-4">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <?= Csrf::field() ?>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">E-mail</label>
        <input type="email" name="email" required autofocus class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Senha</label>
        <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
      </div>
      <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-medium rounded-lg px-4 py-2.5 text-sm transition">Entrar</button>
    </form>
  </div>
  <p class="text-center text-slate-500 text-xs mt-6">Uso interno - equipe ABV</p>
</div>
</body>
</html>
