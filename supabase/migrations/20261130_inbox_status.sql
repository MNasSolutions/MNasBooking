-- Add workflow status to customer inbox enquiries
alter table public.contact_messages add column if not exists status text not null default 'open';
