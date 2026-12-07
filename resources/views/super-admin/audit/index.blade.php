@extends('super-admin.layouts.app')

@section('title', 'Audit log')
@section('heading', 'Audit log')

@section('content')
    <x-card padding="p-0" class="overflow-hidden">
        @include('super-admin.audit._list', ['logs' => $logs, 'showStore' => true])
    </x-card>
    <div class="mt-5">{{ $logs->links() }}</div>
@endsection
