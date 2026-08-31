<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

if (UserRepository::countAll() > 0) {
    redirect(base_path('login.php'));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    if (UserRepository::countAll() > 0) {
        redirect(base_path('login.php'));
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($name === '') {
        $errors[] = 'Informe o seu nome.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Informe um e-mail valido.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'A senha deve ter pelo menos 8 caracteres.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'As senhas nao conferem.';
    }

    if ($errors === []) {
        $userId = UserRepository::create($name, $email, $password, 'admin');
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        flash_set('success', 'Conta de administrador criada com sucesso. Bem-vindo(a)!');
        redirect(base_path('index.php'));
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Configuracao inicial - <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="bg-slate-950 min-h-screen flex items-center justify-center px-4">
<div class="w-full max-w-md">
  <div class="text-center mb-8">
    <div class="h-12 w-12 rounded-xl bg-indigo-500 text-white flex items-center justify-center font-bold text-xl mx-auto mb-3">A</div>
    <h1 class="text-2xl font-bold text-white"><?= e(APP_NAME) ?></h1>
    <p class="text-slate-400 text-sm mt-1">Primeiro acesso - crie a conta de administrador</p>
  </div>

  <div class="card p-6">
    <?php if ($errors !== []): ?>
      <div class="rounded-xl border border-rose-200 bg-rose-50 text-rose-700 px-4 py-3 text-sm mb-4">
        <ul class="list-disc pl-4 space-y-1">
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <?= Csrf::field() ?>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Nome</label>
        <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" value="<?= e($_POST['name'] ?? '') ?>">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">E-mail</label>
        <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Senha</label>
        <input type="password" name="password" required minlength="8" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Confirmar senha</label>
        <input type="password" name="password_confirm" required minlength="8" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
      </div>
      <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-medium rounded-lg px-4 py-2.5 text-sm transition">Criar conta de administrador</button>
    </form>
  </div>
</div>
</body>
</html>
