-- Tabelas do CRM. Nao altera as tabelas existentes (customers, n8n_chat_histories, n8n_chat_support),
-- que sao mantidas pela automacao de vendas via n8n/WhatsApp.

create extension if not exists pgcrypto;

create table if not exists public.app_users (
  id uuid primary key default gen_random_uuid(),
  name varchar not null,
  email varchar not null unique,
  password_hash varchar not null,
  role varchar not null default 'vendedor' check (role in ('admin', 'vendedor')),
  active boolean not null default true,
  created_at timestamptz not null default now()
);

create table if not exists public.customer_notes (
  id uuid primary key default gen_random_uuid(),
  customer_phone_number varchar not null references public.customers(phone_number) on delete cascade,
  author_id uuid references public.app_users(id) on delete set null,
  note text not null,
  created_at timestamptz not null default now()
);

create index if not exists idx_customer_notes_phone on public.customer_notes(customer_phone_number, created_at desc);

create table if not exists public.stage_history (
  id uuid primary key default gen_random_uuid(),
  customer_phone_number varchar not null references public.customers(phone_number) on delete cascade,
  from_stage varchar,
  to_stage varchar,
  changed_by uuid references public.app_users(id) on delete set null,
  changed_at timestamptz not null default now()
);

create index if not exists idx_stage_history_phone on public.stage_history(customer_phone_number, changed_at desc);

alter table public.app_users enable row level security;
alter table public.customer_notes enable row level security;
alter table public.stage_history enable row level security;
