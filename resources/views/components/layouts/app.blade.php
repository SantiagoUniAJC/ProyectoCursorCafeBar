<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $title ?? 'Café Bar' }} — {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet" />
        <style>
            body { font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif; }
        </style>
    </head>
    <body class="bg-stone-100 text-stone-900 min-h-screen antialiased">
        <div class="flex min-h-screen">
            <aside class="w-64 bg-stone-800 text-stone-200 flex flex-col shrink-0">
                <div class="p-6 border-b border-stone-700">
                    <h1 class="text-xl font-bold text-amber-400">☕ Café Bar</h1>
                    <p class="text-sm text-stone-400 mt-0.5">Panel de administración</p>
                </div>
                <nav class="p-4 flex-1">
                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-amber-600/20 text-amber-400' : 'text-stone-300 hover:bg-stone-700 hover:text-white' }}">
                                <span>📊</span> Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('mesas.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('mesas.*') ? 'bg-amber-600/20 text-amber-400' : 'text-stone-300 hover:bg-stone-700 hover:text-white' }}">
                                <span>🪑</span> Mesas
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('pedidos.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('pedidos.*') ? 'bg-amber-600/20 text-amber-400' : 'text-stone-300 hover:bg-stone-700 hover:text-white' }}">
                                <span>📋</span> Pedidos
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('compras.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('compras.*') ? 'bg-amber-600/20 text-amber-400' : 'text-stone-300 hover:bg-stone-700 hover:text-white' }}">
                                <span>🛒</span> Compras
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('inventario.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('inventario.*') ? 'bg-amber-600/20 text-amber-400' : 'text-stone-300 hover:bg-stone-700 hover:text-white' }}">
                                <span>📦</span> Inventario
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('categorias.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('categorias.*') ? 'bg-amber-600/20 text-amber-400' : 'text-stone-300 hover:bg-stone-700 hover:text-white' }}">
                                <span>📁</span> Categorías
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('productos.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('productos.*') ? 'bg-amber-600/20 text-amber-400' : 'text-stone-300 hover:bg-stone-700 hover:text-white' }}">
                                <span>🍽️</span> Productos
                            </a>
                        </li>
                    </ul>
                </nav>
                <div class="p-4 border-t border-stone-700">
                    <p class="text-xs text-stone-500 truncate px-2" title="{{ auth()->user()->email }}">{{ auth()->user()->name }}</p>
                    <a href="{{ route('profile.edit') }}" class="block mt-2 px-4 py-2 text-sm text-stone-400 hover:text-white rounded-lg hover:bg-stone-700">Perfil</a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-1">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-stone-400 hover:text-white rounded-lg hover:bg-stone-700">
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </aside>
            <main class="flex-1 overflow-auto">
                <div class="p-8">
                    {{ $slot }}
                </div>
            </main>
        </div>
        @livewireScripts
    </body>
</html>
