@extends('components.layouts.app') {{-- ← on utilise le même layout Blade Component --}}

@section('title', 'Accueil Task App')

@section('content')
<div class="d-flex flex-column justify-content-center align-items-center" style="height:100vh;">
    <h1 class="mb-4">Bienvenue sur ma liste de tâches</h1>
    <p class="mb-4">Cliquez ci-dessous pour accéder à votre liste de tâches.</p>
    <a href="{{ url('/tasks') }}" class="btn btn-primary btn-lg">Voir la liste des tâches</a>
</div>
@endsection
