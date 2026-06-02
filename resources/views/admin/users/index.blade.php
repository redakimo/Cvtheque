@extends('layouts.app')
@section('title', 'Gestion des utilisateurs')
@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Utilisateurs</h1>
        <a href="{{ route('admin.utilisateurs.create') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium">+ Nouveau</a>
    </div>

    <!-- Filtres -->
    <form method="GET" class="flex flex-wrap gap-3 mb-6">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nom ou email..."
               class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800 focus:ring-2 focus:ring-indigo-500 outline-none">
        <select name="role" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800 focus:ring-2 focus:ring-indigo-500 outline-none" onchange="this.form.submit()">
            <option value="">Tous les rôles</option>
            @foreach(['candidate', 'recruiter', 'admin', 'super_admin'] as $r)
                <option value="{{ $r }}" {{ request('role') === $r ? 'selected' : '' }}>{{ ucfirst($r) }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm">Filtrer</button>
        <a href="{{ route('admin.utilisateurs.index') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-700">Réinitialiser</a>
    </form>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Utilisateur</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Rôle</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Statut</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Inscription</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600 dark:text-gray-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach($users as $user)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $user->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover">
                            <div>
                                <div class="font-medium">{{ $user->full_name }}</div>
                                <div class="text-xs text-gray-500">{{ $user->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        @php $roleColors = ['super_admin' => 'bg-purple-100 text-purple-800', 'admin' => 'bg-red-100 text-red-800', 'recruiter' => 'bg-blue-100 text-blue-800', 'candidate' => 'bg-green-100 text-green-800']; @endphp
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $roleColors[$user->role] ?? 'bg-gray-100 text-gray-700' }}">{{ ucfirst($user->role) }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $user->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ ucfirst($user->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-400">{{ $user->created_at->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.utilisateurs.show', $user) }}" class="text-indigo-600 hover:underline text-xs mr-3">Voir</a>
                        <a href="{{ route('admin.utilisateurs.edit', $user) }}" class="text-gray-600 hover:underline text-xs mr-3">Modifier</a>
                        @if(!$user->isSuperAdmin())
                        <form action="{{ route('admin.utilisateurs.destroy', $user) }}" method="POST" class="inline" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-500 hover:underline text-xs">Supprimer</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $users->links() }}</div>
</div>
@endsection
