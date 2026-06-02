@extends('layouts.app')
@section('title', 'Modifier ' . $user->full_name)
@section('content')
<div class="max-w-2xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Modifier l'utilisateur</h1>
    <form action="{{ route('admin.utilisateurs.update', $user) }}" method="POST" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-sm font-medium mb-1.5">Statut</label>
            <select name="status" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                @foreach(['active', 'inactive', 'suspended'] as $s)
                    <option value="{{ $s }}" {{ $user->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1.5">Rôle</label>
            <select name="role" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                @foreach(['candidate', 'recruiter', 'admin', 'super_admin'] as $r)
                    <option value="{{ $r }}" {{ $user->role === $r ? 'selected' : '' }}>{{ ucfirst($r) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.utilisateurs.show', $user) }}" class="px-6 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">Annuler</a>
            <button type="submit" class="flex-1 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium">Enregistrer</button>
        </div>
    </form>
</div>
@endsection
