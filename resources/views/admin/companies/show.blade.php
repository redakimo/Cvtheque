@extends('layouts.app')
@section('title', $company->name)
@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <a href="{{ route('admin.entreprises.index') }}" class="text-sm text-indigo-600 hover:underline mb-4 inline-block">← Retour</a>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 mb-4">
        <div class="flex justify-between items-start">
            <div>
                <h1 class="text-xl font-bold">{{ $company->name }}</h1>
                <p class="text-gray-500 text-sm">{{ $company->industry }} • {{ $company->city }}</p>
            </div>
            <form action="{{ route('admin.entreprises.update', $company) }}" method="POST" class="flex gap-2">
                @csrf @method('PUT')
                <select name="status" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 outline-none">
                    @foreach(['pending', 'active', 'suspended', 'rejected'] as $s)
                        <option value="{{ $s }}" {{ $company->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm transition-colors">Mettre à jour</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-3">Recruteurs ({{ $company->recruiters->count() }})</h2>
            @foreach($company->recruiters as $rec)
            <div class="text-sm py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                {{ $rec->user->full_name }} — {{ $rec->position }}
            </div>
            @endforeach
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-3">Offres ({{ $company->jobOffers->count() }})</h2>
            @foreach($company->jobOffers->take(5) as $job)
            <div class="text-sm py-2 border-b border-gray-100 dark:border-gray-700 last:border-0 flex justify-between">
                <span>{{ $job->title }}</span>
                <span class="text-gray-400">{{ ucfirst($job->status) }}</span>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
