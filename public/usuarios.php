<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$currentUser = Auth::requireAdmin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? 'vendedor');
        $role = in_array($role, ['admin', 'vendedor'], true) ? $role : 'vendedor';

        if ($name === '') {
            $errors[] = 'Informe o nome.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail valido.';
        } elseif (UserRepository::emailExists($email)) {
            $errors[] = 'Ja existe um usuario com esse e-mail.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'A senha deve ter pelo menos 8 caracteres.';
        }

        if ($errors === []) {
            UserRepository::create($name, $email, $password, $role);
            flash_set('success', 'Usuario criado com sucesso.');
            redirect(base_path('usuarios.php'));
        }
    } elseif ($action === 'toggle_active') {
        $id = (string) ($_POST['id'] ?? '');
        $active = (string) ($_POST['active'] ?? '') === '1';

        if ($id === (string) $currentUser['id'] && !$active) {
            flash_set('error', 'Voce nao pode desativar a sua propria conta.');
        } else {
            UserRepository::setActive($id, $active);
            flash_set('success', $active ? 'Usuario reativado.' : 'Usuario desativado.');
        }
        redirect(base_path('usuarios.php'));
    } elseif ($action === 'reset_password') {
        $id = (string) ($_POST['id'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if (strlen($password) < 8) {
            flash_set('error', 'A nova senha deve ter pelo menos 8 caracteres.');
        } else {
            UserRepository::resetPassword($id, $password);
            flash_set('success', 'Senha redefinida com sucesso.');
        }
        redirect(base_path('usuarios.php'));
    }
}

$users = UserRepository::all();

layout_header('Usuarios', 'usuarios');
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  <div class="lg:col-span-2">
    <div class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
            <tr>
              <th class="text-left px-4 py-3 font-medium">Nome</th>
              <th class="text-left px-4 py-3 font-medium">E-mail</th>
              <th class="text-left px-4 py-3 font-medium">Perfil</th>
              <th class="text-left px-4 py-3 font-medium">Status</th>
              <th class="text-right px-4 py-3 font-medium">Acoes</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($users as $u): ?>
              <tr class="hover:bg-slate-50 transition">
                <td class="px-4 py-3 font-medium text-slate-800"><?= e($u['name']) ?></td>
                <td class="px-4 py-3 text-slate-600"><?= e($u['email']) ?></td>
                <td class="px-4 py-3 text-slate-600"><?= e($u['role'] === 'admin' ? 'Administrador' : 'Vendedor') ?></td>
                <td class="px-4 py-3">
                  <span class="text-xs font-medium px-2.5 py-1 rounded-full <?= $u['active'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                    <?= $u['active'] ? 'Ativo' : 'Inativo' ?>
                  </span>
                </td>
                <td class="px-4 py-3">
                  <div class="flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('reset-<?= e($u['id']) ?>').classList.toggle('hidden')" class="text-xs text-slate-500 hover:text-indigo-600">Redefinir senha</button>
                    <form method="post" onsubmit="return confirm('<?= $u['active'] ? 'Desativar' : 'Reativar' ?> este usuario?');">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="action" value="toggle_active">
                      <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                      <input type="hidden" name="active" value="<?= $u['active'] ? '0' : '1' ?>">
                      <button type="submit" class="text-xs <?= $u['active'] ? 'text-rose-600 hover:text-rose-700' : 'text-emerald-600 hover:text-emerald-700' ?>">
                        <?= $u['active'] ? 'Desativar' : 'Reativar' ?>
                      </button>
                    </form>
                  </div>
                  <form id="reset-<?= e($u['id']) ?>" method="post" class="hidden mt-2 flex gap-2 justify-end">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                    <input type="password" name="password" minlength="8" placeholder="Nova senha" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs w-32 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <button type="submit" class="text-xs bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg px-2 py-1">Salvar</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="lg:col-span-1">
    <div class="card p-5">
      <h3 class="font-semibold text-slate-800 mb-4 text-sm">Novo usuario</h3>

      <?php if ($errors !== []): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 text-rose-700 px-4 py-3 text-sm mb-4">
          <ul class="list-disc pl-4 space-y-1">
            <?php foreach ($errors as $error): ?>
              <li><?= e($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" class="space-y-3">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="create">
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">Nome</label>
          <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" value="<?= e($_POST['name'] ?? '') ?>">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">E-mail</label>
          <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">Senha</label>
          <input type="password" name="password" required minlength="8" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">Perfil</label>
          <select name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="vendedor">Vendedor</option>
            <option value="admin">Administrador</option>
          </select>
        </div>
        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium rounded-lg px-4 py-2 transition">Criar usuario</button>
      </form>
    </div>
  </div>
</div>

<?php layout_footer(); ?>
