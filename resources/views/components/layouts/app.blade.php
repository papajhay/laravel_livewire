<!DOCTYPE html>
<html lang="fr">

<head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>{{ $title ?? 'Todo List livewire ' }}</title>

              <!-- Bootstrap 5 CSS -->
              <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

              @livewireStyles
</head>

<body class="bg-light p-4">
              <div class="container">

                            {{-- Affiche le contenu si c'est un Page Component Livewire --}}
                            @isset($slot)
                            {{ $slot }}
                            @endisset

                            {{-- Affiche le contenu si c'est une vue Blade classique --}}
                            @yield('content')

              </div>

              <!-- Bootstrap 5 JS -->
              <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

              @livewireScripts
</body>

</html>