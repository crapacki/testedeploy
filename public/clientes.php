<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$term = trim((string) ($_GET['q'] ?? ''));
$stage = (string) ($_GET['stage'] ?? '');
$followup = (string) ($_GET['followup'] ?? '');

$customers = CustomerRepository::search($term, $stage, $followup);
$stages = CustomerRepository::distinctStages();

layout_header('Clientes', 'clientes');
?>

<form method="get" class="card p-4 mb-6 flex flex-col sm:flex-row gap-3">
  <input
    type="text"
    name="q"
    value="<?= e($term) ?>"
    placeholder="Buscar por nome, empresa, telefone, e-mail ou CNPJ..."
    class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
  >
  <select name="stage" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <option value="">Todos os estagios</option>
    <option value="__none__" <?= $stage === '__none__' ? 'selected' : '' ?>>Sem estagio</option>
    <?php foreach ($stages as $s): ?>
      <option value="<?= e($s) ?>" <?= $stage === $s ? 'selected' : '' ?>><?= e($s) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="followup" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <option value="">Todos</option>
    <option value="pending" <?= $followup === 'pending' ? 'selected' : '' ?>>Follow-up pendente</option>
  </select>
  <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium rounded-lg px-4 py-2 transition">Filtrar</button>
  <?php if ($term !== '' || $stage !== '' || $followup !== ''): ?>
    <a href="clientes.php" class="text-sm text-slate-500 hover:text-slate-700 self-center">Limpar</a>
  <?php endif; ?>
</form>

<div class="card overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
        <tr>
          <th class="text-left px-4 py-3 font-medium">Cliente</th>
          <th class="text-left px-4 py-3 font-medium">Empresa</th>
          <th class="text-left px-4 py-3 font-medium">Telefone</th>
          <th class="text-left px-4 py-3 font-medium">Estagio</th>
          <th class="text-left px-4 py-3 font-medium">Ultima interacao</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php if ($customers === []): ?>
          <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Nenhum cliente encontrado.</td></tr>
        <?php endif; ?>
        <?php foreach ($customers as $customer): ?>
          <tr class="hover:bg-slate-50 transition">
            <td class="px-4 py-3">
              <a href="cliente.php?phone=<?= urlencode((string) $customer['phone_number']) ?>" class="font-medium text-slate-800 hover:text-indigo-600">
                <?= e($customer['name'] ?: '(sem nome)') ?>
              </a>
              <?php if (!empty($customer['followup']) && empty($customer['replied_fu'])): ?>
                <span class="ml-1 text-[11px] font-medium text-amber-600">&bull; follow-up</span>
              <?php endif; ?>
            </td>
            <td class="px-4 py-3 text-slate-600"><?= e($customer['razao_social'] ?: '-') ?></td>
            <td class="px-4 py-3 text-slate-600"><?= e(format_phone($customer['phone_number'])) ?></td>
            <td class="px-4 py-3">
              <span class="text-xs font-medium px-2.5 py-1 rounded-full <?= stage_badge_classes($customer['prospect_stage']) ?>">
                <?= e(stage_label($customer['prospect_stage'])) ?>
              </span>
            </td>
            <td class="px-4 py-3 text-slate-500"><?= e(format_date($customer['last_msg'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="text-xs text-slate-400 mt-3"><?= count($customers) ?> cliente(s) exibido(s) (limite de 500 por busca).</p>

<?php layout_footer(); ?>
