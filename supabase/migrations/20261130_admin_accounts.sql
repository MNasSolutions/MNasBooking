-- M Nas Booking: secure administrator accounts and permissions
create extension if not exists pgcrypto;
create table if not exists public.admin_accounts (
 id uuid primary key default gen_random_uuid(),
 email text not null unique,
 password_hash text not null,
 role text not null default 'admin' check (role in ('super_admin','admin')),
 permissions jsonb not null default '[]'::jsonb,
 is_active boolean not null default true,
 created_at timestamptz not null default now(),
 updated_at timestamptz not null default now()
);
alter table public.admin_accounts enable row level security;
-- No browser-facing policies. Only the server-side service-role key accesses this table.
revoke all on public.admin_accounts from anon, authenticated;
