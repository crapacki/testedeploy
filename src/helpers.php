<?php

declare(strict_types=1);

/**
 * Escapa uma string para saida segura em HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * PDO com parametros associativos envia PHP `false` como string vazia (''), que o
 * Postgres rejeita para colunas boolean ("invalid input syntax for type boolean").
 * Usar esta funcao ao passar valores booleanos como parametro de query.
 */
function pg_bool(bool $value): string
{
    return $value ? 'true' : 'false';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function base_path(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * @return array<int, array{type: string, message: string}>
 */
function flash_take(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function format_phone(?string $phone): string
{
    if ($phone === null || $phone === '') {
        return '-';
    }

    $digits = preg_replace('/\D+/', '', $phone) ?? $phone;

    if (strlen($digits) === 13 && str_starts_with($digits, '55')) {
        $ddi = substr($digits, 0, 2);
        $ddd = substr($digits, 2, 2);
        $part1 = substr($digits, 4, 5);
        $part2 = substr($digits, 9, 4);

        return "+{$ddi} ({$ddd}) {$part1}-{$part2}";
    }

    return $phone;
}

function format_date(?string $value): string
{
    if ($value === null || $value === '') {
        return '-';
    }

    try {
        $date = new DateTimeImmutable($value);
    } catch (Exception) {
        return $value;
    }

    return $date->format('d/m/Y H:i');
}

function format_date_short(?string $value): string
{
    if ($value === null || $value === '') {
        return '-';
    }

    try {
        $date = new DateTimeImmutable($value);
    } catch (Exception) {
        return $value;
    }

    return $date->format('d/m/Y');
}

/**
 * Ordem canonica dos estagios do funil. Estagios fora dessa lista aparecem no final.
 *
 * @return array<int, string>
 */
function known_stage_order(): array
{
    return ['CONTATADO', 'FOLLOW UP 1', 'FOLLOW UP 2', 'ASSOCIADO'];
}

function stage_label(?string $stage): string
{
    if ($stage === null || trim($stage) === '') {
        return 'Sem estagio';
    }

    return $stage;
}

/**
 * Retorna as classes Tailwind (fundo/texto) usadas para representar um estagio do funil.
 */
function stage_badge_classes(?string $stage): string
{
    return match (true) {
        $stage === null || trim($stage) === '' => 'bg-slate-100 text-slate-600',
        $stage === 'ASSOCIADO' => 'bg-emerald-100 text-emerald-700',
        $stage === 'CONTATADO' => 'bg-sky-100 text-sky-700',
        $stage === 'FOLLOW UP 1' => 'bg-amber-100 text-amber-700',
        $stage === 'FOLLOW UP 2' => 'bg-orange-100 text-orange-700',
        str_contains(strtoupper($stage), 'PERD') => 'bg-rose-100 text-rose-700',
        default => 'bg-indigo-100 text-indigo-700',
    };
}

function stage_dot_color(?string $stage): string
{
    return match (true) {
        $stage === null || trim($stage) === '' => '#94a3b8',
        $stage === 'ASSOCIADO' => '#10b981',
        $stage === 'CONTATADO' => '#0ea5e9',
        $stage === 'FOLLOW UP 1' => '#f59e0b',
        $stage === 'FOLLOW UP 2' => '#f97316',
        str_contains(strtoupper($stage), 'PERD') => '#f43f5e',
        default => '#6366f1',
    };
}

function initials(?string $name): string
{
    $name = trim($name ?? '');
    if ($name === '') {
        return '?';
    }

    $parts = preg_split('/\s+/', $name) ?: [$name];
    $first = mb_substr($parts[0], 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';

    return mb_strtoupper($first . $last);
}
