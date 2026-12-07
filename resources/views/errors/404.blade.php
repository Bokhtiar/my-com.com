@extends('errors.layout')
@section('code', '404')
@section('title', 'Page not found')
@section('message', 'The page or product you are looking for may have been moved or is no longer available.')
@section('actions')
    <a href="/products" class="inline-flex items-center rounded-xl border border-line bg-surface px-5 py-2.5 text-sm font-semibold text-ink transition hover:border-primary-300">Browse products</a>
@endsection
