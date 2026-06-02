@extends('layouts.app')
@section('title', 'Modifier ' . $company->name)
@section('content')
<div class="max-w-2xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Modifier l'entreprise</h1>
    <form action="{{ route('admin.entreprises.update', $company) }}" method="POST" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-sm font-medium mb-1.5">Statut</label>
            <select name="status" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                @foreach(['pending', 'active', 'suspended', 'rejected'] as $s)
                    <option value="{{ $s }}" {{ $company->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium">Enregistrer</button>
    </form>
</div>
@endsection
