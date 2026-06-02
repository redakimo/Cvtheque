@extends('layouts.app')
@section('title', 'Utilisateur — ' . $user->full_name)
@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <a href="{{ route('admin.utilisateurs.index') }}" class="text-sm text-indigo-600 hover:underline mb-4 inline-block">← Retour</a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center gap-4 mb-4">
                    <img src="{{ $user->avatar_url }}" alt="" class="w-16 h-16 rounded-full object-cover">
                    <div>
                        <h1 class="text-xl font-bold">{{ $user->full_name }}</h1>
                        <p class="text-gray-500 text-sm">{{ $user->email }}</p>
                        <p class="text-gray-400 text-xs mt-1">Inscrit le {{ $user->created_at->format('d/m/Y') }}</p>
                    </div>
                </div>

                <form action="{{ route('admin.utilisateurs.update', $user) }}" method="POST" class="grid grid-cols-2 gap-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-sm font-medium mb-1">Statut</label>
                        <select name="status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 outline-none">
                            @foreach(['active', 'inactive', 'suspended'] as $s)
                                <option value="{{ $s }}" {{ $user->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Rôle</label>
                        <select name="role" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 outline-none">
                            @foreach(['candidate', 'recruiter', 'admin', 'super_admin'] as $r)
                                <option value="{{ $r }}" {{ $user->role === $r ? 'selected' : '' }}>{{ ucfirst($r) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium">Mettre à jour</button>
                    </div>
                </form>
            </div>

            <!-- Historique connexions -->
            @if($user->loginHistories->count())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold mb-3">Dernières connexions</h2>
                <div class="space-y-2">
                    @foreach($user->loginHistories as $login)
                    <div class="flex items-center justify-between text-sm py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                        <div>
                            <span class="{{ $login->success ? 'text-green-600' : 'text-red-500' }}">{{ $login->success ? '✓' : '✗' }}</span>
                            <span class="ml-2 text-gray-600 dark:text-gray-400">{{ $login->ip_address }}</span>
                        </div>
                        <span class="text-xs text-gray-400">{{ $login->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <div class="space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Informations</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Rôle</span><span>{{ ucfirst($user->role) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Statut</span><span>{{ ucfirst($user->status) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Email vérifié</span><span>{{ $user->email_verified_at ? 'Oui' : 'Non' }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">2FA</span><span>{{ $user->two_factor_enabled ? 'Activé' : 'Non' }}</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
