-- M Nas Admin biometric/passkey sign-in
alter table public.admin_accounts
  add column if not exists passkey_credential_id text,
  add column if not exists passkey_public_key text,
  add column if not exists passkey_counter bigint not null default 0,
  add column if not exists passkey_transports text[] not null default '{}';
create unique index if not exists admin_accounts_passkey_credential_id_uidx
  on public.admin_accounts(passkey_credential_id)
  where passkey_credential_id is not null;
