<?php

declare(strict_types=1);

/**
 * @param array<int, array{type: string, message: string}> $flashes
 */
function render_flashes(array $flashes): void
{
    foreach ($flashes as $flash) {
        $classes = match ($flash['type']) {
            'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'error' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-sky-50 text-sky-700 border-sky-200',
        };
        echo '<div class="rounded-xl border px-4 py-3 text-sm mb-4 ' . $classes . '">' . e($flash['message']) . '</div>';
    }
}

function layout_header(string $title, string $active): void
{
    $user = Auth::user();
    $navItems = [
        ['key' => 'dashboard', 'href' => 'index.php', 'label' => 'Dashboard'],
        ['key' => 'pipeline', 'href' => 'pipeline.php', 'label' => 'Pipeline'],
        ['key' => 'clientes', 'href' => 'clientes.php', 'label' => 'Clientes'],
    ];

    if (Auth::isAdmin()) {
        $navItems[] = ['key' => 'usuarios', 'href' => 'usuarios.php', 'label' => 'Usuarios'];
    }

    $icons = [
        'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h12.75M3.75 3h-1.5m1.5 0h16.5M3.75 3v.75m16.5-.75v.75m0 0v11.25A2.25 2.25 0 0 1 18 17.25M20.25 3.75h1.5m-1.5 0v.75m0 0-4.5 4.5-3-3-4.5 4.5" />',
        'pipeline' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v12a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18V6ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v8a2.25 2.25 0 0 1-2.25 2.25h-2.25A2.25 2.25 0 0 1 13.5 14V6Z" />',
        'clientes' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />',
        'usuarios' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
    ];

    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' - ' . e(APP_NAME) . '</title>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">';
    echo '<script src="https://cdn.tailwindcss.com"></script>';
    echo '<link rel="stylesheet" href="assets/css/app.css">';
    echo '</head><body class="bg-slate-50 text-slate-900 antialiased">';

    echo '<div class="flex min-h-screen">';

    // Sidebar
    echo '<aside class="hidden lg:flex lg:flex-col w-64 shrink-0 bg-slate-900 text-slate-200">';
    echo '<div class="h-16 flex items-center gap-2 px-6 border-b border-slate-800">';
    echo '<div class="h-8 w-8 rounded-lg bg-indigo-500 flex items-center justify-center font-bold text-white">A</div>';
    echo '<span class="font-semibold text-white tracking-tight">' . e(APP_NAME) . '</span>';
    echo '</div>';
    echo '<nav class="flex-1 px-3 py-4 space-y-1">';
    foreach ($navItems as $item) {
        $isActive = $item['key'] === $active;
        $classes = $isActive
            ? 'bg-indigo-500/15 text-white'
            : 'text-slate-400 hover:bg-slate-800 hover:text-white';
        echo '<a href="' . e($item['href']) . '" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition ' . $classes . '">';
        echo '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">' . $icons[$item['key']] . '</svg>';
        echo e($item['label']);
        echo '</a>';
    }
    echo '</nav>';
    echo '<div class="px-3 py-4 border-t border-slate-800">';
    echo '<div class="flex items-center gap-3 px-3 py-2">';
    echo '<div class="h-9 w-9 rounded-full bg-indigo-500 text-white flex items-center justify-center text-sm font-semibold">' . e(initials($user['name'] ?? null)) . '</div>';
    echo '<div class="min-w-0">';
    echo '<p class="text-sm font-medium text-white truncate">' . e($user['name'] ?? '') . '</p>';
    echo '<p class="text-xs text-slate-400 truncate">' . e($user['role'] === 'admin' ? 'Administrador' : 'Vendedor') . '</p>';
    echo '</div></div>';
    echo '<form method="post" action="logout.php" class="mt-1">';
    echo Csrf::field();
    echo '<button type="submit" class="w-full flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-400 hover:bg-slate-800 hover:text-white transition">';
    echo '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" /></svg>';
    echo 'Sair</button></form>';
    echo '</div>';
    echo '</aside>';

    // Mobile top bar
    echo '<div class="lg:hidden fixed top-0 inset-x-0 h-14 bg-slate-900 text-white flex items-center justify-between px-4 z-30">';
    echo '<span class="font-semibold">' . e(APP_NAME) . '</span>';
    echo '<div class="flex items-center gap-3 text-sm">';
    foreach ($navItems as $item) {
        echo '<a href="' . e($item['href']) . '" class="' . ($item['key'] === $active ? 'text-indigo-400' : 'text-slate-300') . '">' . e($item['label']) . '</a>';
    }
    echo '</div></div>';

    echo '<main class="flex-1 min-w-0 pt-14 lg:pt-0">';
    echo '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 py-8">';
    echo '<h1 class="text-2xl font-bold tracking-tight text-slate-900 mb-6">' . e($title) . '</h1>';

    render_flashes(flash_take());
}

function layout_footer(): void
{
    echo '</div></main></div></body></html>';
}
