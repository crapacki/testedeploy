<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$user = Auth::requireLogin();

$phone = trim((string) ($_GET['phone'] ?? ''));
if ($phone === '') {
    redirect(base_path('clientes.php'));
}

$customer = CustomerRepository::find($phone);
if ($customer === null) {
    http_response_code(404);
    require __DIR__ . '/../src/not_found.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_note') {
        $note = trim((string) ($_POST['note'] ?? ''));
        if ($note !== '') {
            NoteRepository::create($phone, (string) $user['id'], $note);
            flash_set('success', 'Nota adicionada.');
        }
    } elseif ($action === 'update_stage') {
        $newStage = (string) ($_POST['stage'] ?? '');
        CustomerRepository::updateStage($phone, $newStage, (string) $user['id']);
        flash_set('success', 'Estagio atualizado.');
    } elseif ($action === 'toggle_followup') {
        CustomerRepository::toggleFollowupReplied($phone, true);
        flash_set('success', 'Follow-up marcado como respondido.');
    }

    redirect(base_path('cliente.php?phone=' . urlencode($phone)));
}

$notes = NoteRepository::forCustomer($phone);
$history = ChatRepository::history($phone);
$stageHistory = CustomerRepository::stageHistory($phone);
$stages = array_unique([...known_stage_order(), ...CustomerRepository::distinctStages()]);

layout_header($customer['name'] ?: format_phone($phone), 'clientes');
?>

<a href="clientes.php" class="text-sm text-slate-500 hover:text-slate-700 -mt-4 mb-4 inline-flex items-center gap-1">
  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
  Voltar para clientes
</a>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  <div class="lg:col-span-1 space-y-6">
    <div class="card p-5">
      <div class="flex items-center gap-3 mb-4">
        <div class="h-12 w-12 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-semibold"><?= e(initials($customer['name'])) ?></div>
        <div class="min-w-0">
          <h2 class="font-semibold text-slate-800 truncate"><?= e($customer['name'] ?: '(sem nome)') ?></h2>
          <p class="text-sm text-slate-500 truncate"><?= e(format_phone($customer['phone_number'])) ?></p>
        </div>
      </div>

      <form method="post" class="mb-4">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="update_stage">
        <label class="block text-xs font-medium text-slate-500 mb-1">Estagio do funil</label>
        <div class="flex gap-2">
          <select name="stage" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Sem estagio</option>
            <?php foreach ($stages as $s): ?>
              <option value="<?= e($s) ?>" <?= $customer['prospect_stage'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium rounded-lg px-3 py-2 transition">Salvar</button>
        </div>
      </form>

      <dl class="space-y-2 text-sm">
        <div class="flex justify-between gap-2"><dt class="text-slate-500">E-mail</dt><dd class="text-slate-800 text-right truncate"><?= e($customer['email'] ?: '-') ?></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">Razao social</dt><dd class="text-slate-800 text-right truncate"><?= e($customer['razao_social'] ?: '-') ?></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">CNPJ</dt><dd class="text-slate-800 text-right"><?= e($customer['cnpj'] ?: '-') ?></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">CPF socio</dt><dd class="text-slate-800 text-right"><?= e($customer['cpf_socio'] ?: '-') ?></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">Tipo</dt><dd class="text-slate-800 text-right"><?= e($customer['customer_type'] ?: '-') ?></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">Ultima interacao</dt><dd class="text-slate-800 text-right"><?= e(format_date($customer['last_msg'])) ?></dd></div>
      </dl>

      <?php if (!empty($customer['followup'])): ?>
        <div class="mt-4 pt-4 border-t border-slate-100">
          <?php if (empty($customer['replied_fu'])): ?>
            <form method="post">
              <?= Csrf::field() ?>
              <input type="hidden" name="action" value="toggle_followup">
              <button type="submit" class="w-full bg-amber-500 hover:bg-amber-400 text-white text-sm font-medium rounded-lg px-3 py-2 transition">Marcar follow-up como respondido</button>
            </form>
          <?php else: ?>
            <p class="text-sm text-emerald-600 font-medium">Follow-up ja respondido.</p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($customer['payment_url']) || !empty($customer['deltapag_invoice_id'])): ?>
      <div class="card p-5">
        <h3 class="font-semibold text-slate-800 mb-3 text-sm">Pagamento</h3>
        <dl class="space-y-2 text-sm">
          <?php if (!empty($customer['deltapag_invoice_id'])): ?>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Fatura</dt><dd class="text-slate-800"><?= e($customer['deltapag_invoice_id']) ?></dd></div>
          <?php endif; ?>
          <?php if (!empty($customer['payment_due_at'])): ?>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Vencimento</dt><dd class="text-slate-800"><?= e(format_date($customer['payment_due_at'])) ?></dd></div>
          <?php endif; ?>
        </dl>
        <?php if (!empty($customer['payment_url'])): ?>
          <a href="<?= e($customer['payment_url']) ?>" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex items-center gap-1 text-sm text-indigo-600 hover:underline">Abrir link de pagamento &rarr;</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($stageHistory !== []): ?>
      <div class="card p-5">
        <h3 class="font-semibold text-slate-800 mb-3 text-sm">Historico de estagio</h3>
        <ul class="space-y-3">
          <?php foreach ($stageHistory as $h): ?>
            <li class="text-xs">
              <p class="text-slate-700">
                <span class="font-medium"><?= e(stage_label($h['from_stage'])) ?></span>
                &rarr;
                <span class="font-medium"><?= e(stage_label($h['to_stage'])) ?></span>
              </p>
              <p class="text-slate-400"><?= e(format_date($h['changed_at'])) ?><?= $h['changed_by_name'] ? ' - ' . e($h['changed_by_name']) : '' ?></p>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>

  <div class="lg:col-span-2 space-y-6">
    <div class="card p-5">
      <h3 class="font-semibold text-slate-800 mb-4 text-sm">Conversa no WhatsApp</h3>
      <?php if ($history === []): ?>
        <p class="text-sm text-slate-500">Nenhuma mensagem registrada.</p>
      <?php else: ?>
        <div class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
          <?php foreach ($history as $message): ?>
            <?php $isHuman = $message['type'] === 'human'; ?>
            <div class="flex <?= $isHuman ? 'justify-end' : 'justify-start' ?>">
              <div class="max-w-[75%] rounded-2xl px-4 py-2 text-sm <?= $isHuman ? 'bg-indigo-600 text-white rounded-br-sm' : 'bg-slate-100 text-slate-800 rounded-bl-sm' ?>">
                <?= nl2br(e($message['content'])) ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="card p-5">
      <h3 class="font-semibold text-slate-800 mb-4 text-sm">Notas internas</h3>
      <form method="post" class="mb-4">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="add_note">
        <textarea name="note" rows="3" required placeholder="Escreva uma anotacao sobre esse cliente..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        <button type="submit" class="mt-2 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium rounded-lg px-4 py-2 transition">Adicionar nota</button>
      </form>

      <?php if ($notes === []): ?>
        <p class="text-sm text-slate-500">Nenhuma nota registrada ainda.</p>
      <?php else: ?>
        <ul class="space-y-4">
          <?php foreach ($notes as $note): ?>
            <li class="border-l-2 border-indigo-200 pl-3">
              <p class="text-sm text-slate-800 whitespace-pre-wrap"><?= e($note['note']) ?></p>
              <p class="text-xs text-slate-400 mt-1"><?= e($note['author_name'] ?: 'Usuario removido') ?> &bull; <?= e(format_date($note['created_at'])) ?></p>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php layout_footer(); ?>
