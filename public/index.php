<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$kpis = DashboardRepository::kpis();
$byStage = DashboardRepository::byStage();
$pendingFollowups = DashboardRepository::pendingFollowups();
$topChats = ChatRepository::topByVolume(6);

// Resolve nomes para o grafico de engajamento (top conversas)
$topChatLabels = [];
$topChatValues = [];
foreach ($topChats as $row) {
    $customer = CustomerRepository::find((string) $row['session_id']);
    $label = $customer['name'] ?? null;
    if ($label === null || $label === '') {
        $label = format_phone((string) $row['session_id']);
    }
    $topChatLabels[] = $label;
    $topChatValues[] = (int) $row['total'];
}

$stageLabels = array_map(static fn (array $row): string => (string) $row['stage'], $byStage);
$stageValues = array_map(static fn (array $row): int => (int) $row['total'], $byStage);
$stageColors = array_map(
    static fn (string $stage): string => stage_dot_color($stage === 'Sem estagio' ? null : $stage),
    $stageLabels
);

layout_header('Dashboard', 'dashboard');
?>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
  <div class="card p-5">
    <p class="text-sm text-slate-500">Total de clientes</p>
    <p class="text-3xl font-bold mt-1"><?= number_format($kpis['total'], 0, ',', '.') ?></p>
  </div>
  <div class="card p-5">
    <p class="text-sm text-slate-500">Associados</p>
    <p class="text-3xl font-bold mt-1 text-emerald-600"><?= number_format($kpis['associados'], 0, ',', '.') ?></p>
    <p class="text-xs text-slate-400 mt-1"><?= e((string) $kpis['conversao']) ?>% de conversao</p>
  </div>
  <div class="card p-5">
    <p class="text-sm text-slate-500">Follow-ups pendentes</p>
    <p class="text-3xl font-bold mt-1 text-amber-600"><?= number_format($kpis['followups_pendentes'], 0, ',', '.') ?></p>
  </div>
  <div class="card p-5">
    <p class="text-sm text-slate-500">Pagamentos em aberto</p>
    <p class="text-3xl font-bold mt-1 text-indigo-600"><?= number_format($kpis['pagamentos_abertos'], 0, ',', '.') ?></p>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-5 gap-6 mb-8">
  <div class="card p-5 lg:col-span-2">
    <h2 class="font-semibold text-slate-800 mb-4">Clientes por estagio</h2>
    <div class="h-64"><canvas id="stageChart"></canvas></div>
  </div>
  <div class="card p-5 lg:col-span-3">
    <h2 class="font-semibold text-slate-800 mb-4">Clientes mais engajados (mensagens no WhatsApp)</h2>
    <div class="h-64"><canvas id="engagementChart"></canvas></div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <div class="card p-5">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-semibold text-slate-800">Follow-ups pendentes</h2>
      <a href="clientes.php?followup=pending" class="text-sm text-indigo-600 hover:underline">Ver todos</a>
    </div>
    <?php if ($pendingFollowups === []): ?>
      <p class="text-sm text-slate-500">Nenhum follow-up pendente. 🎉</p>
    <?php else: ?>
      <ul class="divide-y divide-slate-100">
        <?php foreach ($pendingFollowups as $customer): ?>
          <li class="py-3 flex items-center justify-between gap-3">
            <div class="min-w-0">
              <a href="cliente.php?phone=<?= urlencode((string) $customer['phone_number']) ?>" class="font-medium text-slate-800 hover:text-indigo-600 truncate block">
                <?= e($customer['name'] ?: format_phone((string) $customer['phone_number'])) ?>
              </a>
              <p class="text-xs text-slate-500">Ultima interacao: <?= e(format_date($customer['last_msg'])) ?></p>
            </div>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full shrink-0 <?= stage_badge_classes($customer['prospect_stage']) ?>">
              <?= e(stage_label($customer['prospect_stage'])) ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-semibold text-slate-800">Atividade recente</h2>
      <a href="clientes.php" class="text-sm text-indigo-600 hover:underline">Ver todos</a>
    </div>
    <?php $recent = DashboardRepository::recentCustomers(8); ?>
    <?php if ($recent === []): ?>
      <p class="text-sm text-slate-500">Nenhum cliente cadastrado ainda.</p>
    <?php else: ?>
      <ul class="divide-y divide-slate-100">
        <?php foreach ($recent as $customer): ?>
          <li class="py-3 flex items-center justify-between gap-3">
            <div class="min-w-0">
              <a href="cliente.php?phone=<?= urlencode((string) $customer['phone_number']) ?>" class="font-medium text-slate-800 hover:text-indigo-600 truncate block">
                <?= e($customer['name'] ?: format_phone((string) $customer['phone_number'])) ?>
              </a>
              <p class="text-xs text-slate-500"><?= e(format_date($customer['last_msg'])) ?></p>
            </div>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full shrink-0 <?= stage_badge_classes($customer['prospect_stage']) ?>">
              <?= e(stage_label($customer['prospect_stage'])) ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js"></script>
<script>
const stageChart = document.getElementById('stageChart');
new Chart(stageChart, {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($stageLabels, JSON_THROW_ON_ERROR) ?>,
    datasets: [{
      data: <?= json_encode($stageValues, JSON_THROW_ON_ERROR) ?>,
      backgroundColor: <?= json_encode($stageColors, JSON_THROW_ON_ERROR) ?>,
      borderWidth: 0,
    }],
  },
  options: {
    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 14, font: { family: 'Inter', size: 11 } } } },
    cutout: '65%',
  },
});

const engagementChart = document.getElementById('engagementChart');
new Chart(engagementChart, {
  type: 'bar',
  data: {
    labels: <?= json_encode($topChatLabels, JSON_THROW_ON_ERROR) ?>,
    datasets: [{
      label: 'Mensagens',
      data: <?= json_encode($topChatValues, JSON_THROW_ON_ERROR) ?>,
      backgroundColor: '#6366f1',
      borderRadius: 6,
      maxBarThickness: 36,
    }],
  },
  options: {
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { family: 'Inter', size: 11 } } },
      x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 11 } } },
    },
  },
});
</script>

<?php layout_footer(); ?>
