-- Run once in Supabase SQL Editor to enable the Products & Media feature.
create extension if not exists pgcrypto;

create table if not exists public.products (
 id uuid primary key default gen_random_uuid(),
 name text not null,
 category text not null default 'Other Products',
 description text not null default '',
 price text,
 image_url text,
 image_path text,
 video_url text,
 video_path text,
 is_published boolean not null default false,
 sort_order integer not null default 0,
 created_at timestamptz not null default now(),
 updated_at timestamptz not null default now()
);

alter table public.products enable row level security;
revoke all on public.products from anon, authenticated;

insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values (
 'product-media',
 'product-media',
 true,
 31457280,
 array['image/jpeg','image/png','image/webp','image/gif','video/mp4','video/webm']
)
on conflict (id) do update set
 public = true,
 file_size_limit = 31457280,
 allowed_mime_types = array['image/jpeg','image/png','image/webp','image/gif','video/mp4','video/webm'];
