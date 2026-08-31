create table if not exists public.login_attempts (
  id bigserial primary key,
  email varchar not null,
  succeeded boolean not null default false,
  attempted_at timestamptz not null default now()
);

create index if not exists idx_login_attempts_email_time on public.login_attempts(email, attempted_at desc);

alter table public.login_attempts enable row level security;
