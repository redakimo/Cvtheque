@extends('layouts.app')
@section('title', 'Candidatures reçues')
@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Candidatures reçues</h1>

    <!-- Filtres -->
    <form method="GET" class="flex flex-wrap gap-3 mb-6">
        <select name="status" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800 focus:ring-2 focus:ring-indigo-500 outline-none" onchange="this.form.submit()">
            <option value="">Tous les statuts</option>
            @foreach(\App\Models\Application::STATUSES as $v => $l)
                <option value="{{ $v }}" {{ request('status') === $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        <select name="job_id" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800 focus:ring-2 focus:ring-indigo-500 outline-none" onchange="this.form.submit()">
            <option value="">Toutes les offres</option>
            @foreach($jobOffers as $job)
                <option value="{{ $job->id }}" {{ request('job_id') == $job->id ? 'selected' : '' }}>{{ $job->title }}</option>
            @endforeach
        </select>
    </form>

    @php $statusColors = ['received' => 'bg-blue-100 text-blue-800', 'pre_selected' => 'bg-yellow-100 text-yellow-800', 'interview_scheduled' => 'bg-purple-100 text-purple-800', 'evaluated' => 'bg-orange-100 text-orange-800', 'retained' => 'bg-green-100 text-green-800', 'rejected' => 'bg-red-100 text-red-800', 'withdrawn' => 'bg-gray-100 text-gray-700']; @endphp

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        @forelse($applications as $app)
        <a href="{{ route('recruiter.applications.show', $app) }}" class="flex items-center gap-4 p-4 hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors border-b border-gray-100 dark:border-gray-700 last:border-0">
            <img src="{{ $app->candidate->user->avatar_url }}" alt="" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
            <div class="flex-1 min-w-0">
                <div class="font-medium text-sm">{{ $app->candidate->user->full_name }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ $app->jobOffer->title }}</div>
            </div>
            <div class="flex items-center gap-3 flex-shrink-0">
                @if($app->matching_score !== null)
                    <span class="text-sm font-bold text-indigo-600">{{ $app->matching_score }}%</span>
                @endif
                <span class="text-xs px-2.5 py-1 rounded-full {{ $statusColors[$app->status] ?? 'bg-gray-100 text-gray-700' }}">
                    {{ \App\Models\Application::STATUSES[$app->status] ?? $app->status }}
                </span>
                <span class="text-xs text-gray-400">{{ $app->created_at->diffForHumans() }}</span>
            </div>
        </a>
        @empty
        <div class="p-12 text-center text-gray-500">Aucune candidature trouvée.</div>
        @endforelse
    </div>

    <div class="mt-6">{{ $applications->links() }}</div>
</div>
@endsection
