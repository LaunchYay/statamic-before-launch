@extends('statamic::layout')
@section('title', 'Before You Launch')

@section('content')
    <header class="mb-6">
        @include('statamic::partials.breadcrumb', ['url' => cp_route('utilities.index'), 'title' => __('Utilities')])
        <h1>Before You Launch</h1>
    </header>

    <div class="card">
        @include('before-launch::list')
    </div>
@endsection
