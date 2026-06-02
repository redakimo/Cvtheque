@extends('layouts.app')
@section('title', 'Offres d\'emploi — Administration')
@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Offres d'emploi</h1>
    </div>

    <div class="flex gap-3 mb-6">
        @foreach(['all' => 'Toutes', 'pending' => 'En attente', 'published' => 'Publiées', 'expired' => 'Expirées'] as $v => $l)
        <a href="{{ route('admin.jobs.index', $v !== 'all' ? ['status' => $v] : []) }}"
           class="px-4 py-1.5 rounded-full text-sm font-medium {{ (request('status', 'all') === $v) ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 hover:border-indigo-400' }}">
            {{ $l }}
        </a>
        @endforeach
    </div>

    <div class="space-y-3">
        @foreach($jobs as $job)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 flex justify-between items-center">
            <div>
                <div class="font-medium">{{ $job->title }}</div>
                <div class="text-sm text-gray-500">{{ $job->company?->name }} • {{ $job->city }} • {{ strtoupper($job->contract_type) }}</div>
                <div class="text-xs text-gray-400 mt-0.5">{{ $job->created_at->format('d/m/Y') }}</div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">{{ ucfirst($job->status) }}</span>
                @if($job->status === 'pending')
                <form action="{{ route('admin.jobs.validate', $job) }}" method="POST">
                    @csrf @method('PATCH')
                    <button type="submit" class="px-3 py-1 bg-green-600 hover:bg-green-700 text-white text-xs rounded-lg transition-colors">
                        Valider
                    </button>
                </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    <div class="mt-6">{{ $jobs->links() }}</div>
</div>
@endsection
