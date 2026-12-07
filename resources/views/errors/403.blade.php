@extends('errors.layout')
@section('code', '403')
@section('title', 'No access')
@section('message', 'Your role in this store does not allow this page. Ask the store owner if you need access.')
@if (request()->is('admin', 'admin/*'))
    @section('home_url', '/admin')
    @section('home_label', 'Back to admin')
@endif
