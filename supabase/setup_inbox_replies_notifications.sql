-- Run this migration once in Supabase SQL Editor.
-- Adds read tracking and stores the latest admin reply for each customer enquiry.
alter table public.contact_messages
  add column if not exists read_at timestamptz,
  add column if not exists admin_reply text,
  add column if not exists replied_at timestamptz,
  add column if not exists reply_status text;
