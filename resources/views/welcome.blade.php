@extends('components.layouts.app') {{-- ← on utilise le même layout Blade Component --}}

@section('title', 'Accueil Todo App')

@section('content')
<div class="d-flex flex-column justify-content-center align-items-center" style="height:100vh;">
    <h1 class="mb-4">Bienvenue sur ma Todo App</h1>
    <p class="mb-4">Cliquez ci-dessous pour accéder à votre liste de tâches.</p>
    <a href="{{ url('/todo') }}" class="btn btn-primary btn-lg">Voir Todo List</a>
</div>
@endsection