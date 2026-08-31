<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$grouped = CustomerRepository::allGroupedByStage();
$extraStages = array_values(array_diff(array_keys($grouped), [...known_stage_order(), '']));
sort($extraStages);

$columns = [];
foreach (known_stage_order() as $stage) {
    $columns[] = $stage;
}
foreach ($extraStages as $stage) {
    $columns[] = $stage;
}
$columns[] = ''; // Sem estagio, sempre por ultimo

layout_header('Pipeline', 'pipeline');
?>

<p class="text-sm text-slate-500 -mt-4 mb-6">Arraste os cartoes entre as colunas para atualizar o estagio do cliente.</p>

<div class="flex gap-4 overflow-x-auto pb-4" id="kanban-board">
  <?php foreach ($columns as $stage): ?>
    <?php $items = $grouped[$stage] ?? []; ?>
    <div class="kanban-column w-80 shrink-0 bg-slate-100/70 rounded-2xl p-3" data-stage="<?= e($stage) ?>">
      <div class="flex items-center justify-between px-2 py-1 mb-2">
        <div class="flex items-center gap-2">
          <span class="h-2.5 w-2.5 rounded-full" style="background-color: <?= e(stage_dot_color($stage === '' ? null : $stage)) ?>"></span>
          <h2 class="font-semibold text-slate-700 text-sm"><?= e(stage_label($stage === '' ? null : $stage)) ?></h2>
        </div>
        <span class="text-xs font-medium text-slate-400 bg-white rounded-full px-2 py-0.5"><?= count($items) ?></span>
      </div>
      <div class="space-y-2 min-h-[120px]" data-dropzone>
        <?php foreach ($items as $customer): ?>
          <div class="kanban-card card p-3 hover:shadow-md transition" draggable="true" data-phone="<?= e((string) $customer['phone_number']) ?>">
            <a href="cliente.php?phone=<?= urlencode((string) $customer['phone_number']) ?>" class="font-medium text-sm text-slate-800 hover:text-indigo-600 block truncate">
              <?= e($customer['name'] ?: format_phone((string) $customer['phone_number'])) ?>
            </a>
            <p class="text-xs text-slate-500 truncate mt-0.5"><?= e($customer['razao_social'] ?: format_phone((string) $customer['phone_number'])) ?></p>
            <div class="flex items-center justify-between mt-2">
              <span class="text-[11px] text-slate-400"><?= e(format_date_short($customer['last_msg'])) ?></span>
              <?php if (!empty($customer['followup']) && empty($customer['replied_fu'])): ?>
                <span class="text-[11px] font-medium text-amber-600">Follow-up</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>window.CSRF_TOKEN = <?= json_encode(Csrf::token(), JSON_THROW_ON_ERROR) ?>;</script>
<script src="assets/js/pipeline.js"></script>

<?php layout_footer(); ?>
