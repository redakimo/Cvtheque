@extends('layouts.app')
@section('title', 'Candidature de ' . $application->candidate->user->full_name)
@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <a href="{{ route('recruiter.applications.index') }}" class="text-sm text-indigo-600 hover:underline mb-4 inline-block">← Retour aux candidatures</a>

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 rounded-lg text-sm">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profil candidat -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center gap-4 mb-4">
                    <img src="{{ $application->candidate->user->avatar_url }}" alt="" class="w-16 h-16 rounded-full object-cover">
                    <div>
                        <h1 class="text-xl font-bold">{{ $application->candidate->user->full_name }}</h1>
                        <p class="text-gray-500 text-sm">{{ $application->candidate->headline }}</p>
                        @if($application->matching_score !== null)
                            <p class="text-indigo-600 font-bold mt-1">{{ __('matching.score') }} : {{ $application->matching_score }}/100</p>
                        @endif
                    </div>
                </div>

                <!-- Compétences -->
                @if($application->candidate->skills->count())
                <div class="mb-4">
                    <h3 class="text-sm font-semibold text-gray-600 dark:text-gray-400 mb-2">Compétences</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($application->candidate->skills->take(10) as $skill)
                        <span class="px-2.5 py-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-xs">{{ $skill->name }}</span>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Lettre de motivation -->
                @if($application->cover_letter)
                <div>
                    <h3 class="text-sm font-semibold text-gray-600 dark:text-gray-400 mb-2">Lettre de motivation</h3>
                    <p class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-750 rounded-lg p-4">{{ $application->cover_letter }}</p>
                </div>
                @endif
            </div>

            <x-matching-report :score="$application->matching_score" :details="$application->matching_details" />

            <!-- Notes internes -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold mb-3">Notes internes</h2>
                @foreach($application->notes as $note)
                <div class="bg-yellow-50 dark:bg-yellow-900/10 rounded-lg p-3 mb-2 text-sm">
                    <p>{{ $note->content }}</p>
                    <p class="text-xs text-gray-400 mt-1">{{ $note->user->full_name }} — {{ $note->created_at->format('d/m/Y H:i') }}</p>
                </div>
                @endforeach

                <form action="{{ route('recruiter.applications.note', $application) }}" method="POST" class="mt-3">
                    @csrf
                    <textarea name="content" rows="2" placeholder="Ajouter une note..."
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none resize-none mb-2"></textarea>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-lg transition-colors">Ajouter</button>
                </form>
            </div>
        </div>

        <!-- Actions -->
        <div class="space-y-4">
            <!-- Changement de statut -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold mb-3">Statut de la candidature</h2>
                <p class="text-sm text-gray-500 mb-3">Statut actuel :
                    <strong>{{ \App\Models\Application::STATUSES[$application->status] ?? $application->status }}</strong>
                </p>

                <form action="{{ route('recruiter.applications.status', $application) }}" method="POST">
                    @csrf
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none mb-2">
                        @foreach(\App\Models\Application::STATUSES as $v => $l)
                            <option value="{{ $v }}" {{ $application->status === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                    <textarea name="comment" placeholder="Commentaire (optionnel)" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none resize-none mb-2"></textarea>
                    <button type="submit" class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-lg font-medium transition-colors">
                        Mettre à jour
                    </button>
                </form>
            </div>

            <!-- Lien candidat -->
            <a href="{{ route('recruiter.candidates.show', $application->candidate) }}"
               class="block text-center py-2.5 border border-indigo-600 text-indigo-600 rounded-lg text-sm font-medium hover:bg-indigo-50 transition-colors">
                Voir le profil complet
            </a>

            <!-- Message -->
            <form action="{{ route('messages.store') }}" method="POST">
                @csrf
                <input type="hidden" name="recipient_id" value="{{ $application->candidate->user_id }}">
                <input type="hidden" name="subject" value="Re: {{ $application->jobOffer->title }}">
                <textarea name="message" placeholder="Envoyer un message au candidat..." rows="3"
                          class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none resize-none mb-2"></textarea>
                <button type="submit" class="w-full py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Contacter
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
