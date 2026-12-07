@extends('errors.layout')
@section('code', '419')
@section('title', 'This page has expired')
@section('message', 'The form was open for too long. Please go back, refresh the page and try again.')
@section('actions')
    <a href="javascript:history.back()" class="inline-flex items-center rounded-xl border border-line bg-surface px-5 py-2.5 text-sm font-semibold text-ink transition hover:border-primary-300">Go back</a>
@endsection
