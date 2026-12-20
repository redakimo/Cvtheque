@extends('layouts.app')

@section('title', $jobOffer->title . ' - ' . $jobOffer->company->name)

@if($jobOffer->isPublished())
    @push('head')
        <script type="application/ld+json">{!! json_encode($jobOffer->structuredData(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endpush
@endif

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">

    <!-- Breadcrumb -->
    <nav class="text-sm text-gray-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-indigo-600">Accueil</a>
        <span class="mx-2">/</span>
        <a href="{{ route('jobs.index') }}" class="hover:text-indigo-600">Offres</a>
        <span class="mx-2">/</span>
        <span class="text-gray-900 dark:text-white">{{ $jobOffer->title }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Contenu principal -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Header -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-start gap-5">
                    <div class="w-16 h-16 rounded-xl overflow-hidden bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                        @if($jobOffer->company->logo)
                            <img src="{{ $jobOffer->company->logo_url }}" alt="" class="w-full h-full object-cover">
                        @else
                            <span class="text-indigo-700 dark:text-indigo-400 font-bold text-2xl">{{ strtoupper(substr($jobOffer->company->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div class="flex-1">
                        <h1 class="text-2xl font-bold mb-1">{{ $jobOffer->title }}</h1>
                        <div class="flex flex-wrap items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
                            <a href="{{ route('companies.show', $jobOffer->company) }}" class="font-semibold text-indigo-600 hover:underline">
                                {{ $jobOffer->company->name }}
                            </a>
                            @if($jobOffer->city)
                                <span class="flex items-center gap-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                    {{ $jobOffer->city }}@if($jobOffer->remote), {{ ucfirst(str_replace('_', ' ', $jobOffer->remote_type)) }}@endif
                                </span>
                            @endif
                            <span>Publiée {{ $jobOffer->published_at?->diffForHumans() }}</span>
                            <span>{{ $jobOffer->views }} vue{{ $jobOffer->views > 1 ? 's' : '' }}</span>
                        </div>

                        <div class="flex flex-wrap gap-2 mt-3">
                            <span class="px-3 py-1 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-sm font-medium">
                                {{ strtoupper($jobOffer->contract_type) }}
                            </span>
                            @if($jobOffer->remote)
                                <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm font-medium">
                                    🌐 Télétravail
                                </span>
                            @endif
                            @if($jobOffer->is_urgent)
                                <span class="px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-sm font-medium">
                                    🔥 Urgent
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold mb-4">Description du poste</h2>
                <div class="prose prose-sm dark:prose-invert max-w-none prose-job">
                    {!! nl2br(e($jobOffer->description)) !!}
                </div>
            </div>

            @if($jobOffer->requirements)
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold mb-4">Profil recherché</h2>
                <div class="prose prose-sm dark:prose-invert max-w-none prose-job">
                    {!! nl2br(e($jobOffer->requirements)) !!}
                </div>
            </div>
            @endif

            @if($jobOffer->benefits)
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold mb-4">Avantages</h2>
                <div class="prose prose-sm dark:prose-invert max-w-none prose-job">
                    {!! nl2br(e($jobOffer->benefits)) !!}
                </div>
            </div>
            @endif

            <!-- Compétences requises -->
            @if($jobOffer->skills->count())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold mb-4">Compétences</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($jobOffer->skills as $skill)
                        <span class="px-3 py-1.5 rounded-full text-sm font-medium {{ $skill->pivot->required ? 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
                            {{ $skill->name }}
                            @if($skill->pivot->required) <span class="text-xs opacity-60">*</span>@endif
                        </span>
                    @endforeach
                </div>
                <p class="text-xs text-gray-400 mt-2">* Compétences obligatoires</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-4">

            <!-- CTA Postuler -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 sticky top-20">
                @if($hasApplied)
                    <div class="flex items-center gap-2 text-green-600 dark:text-green-400 font-medium mb-4">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Candidature envoyée
                    </div>
                    <a href="{{ route('candidate.applications.index') }}"
                       class="block w-full text-center py-3 border border-indigo-600 text-indigo-600 rounded-xl font-medium hover:bg-indigo-50 transition-colors">
                        Voir mes candidatures
                    </a>
                @elseif(auth()->check() && auth()->user()->isCandidate())
                    <form action="{{ route('candidate.applications.apply', $jobOffer) }}" method="POST">
                        @csrf
                        <textarea name="cover_letter" rows="4" placeholder="Lettre de motivation (optionnel)"
                                  class="w-full mb-3 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none resize-none"></textarea>
                        <button type="submit"
                                class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                            Postuler maintenant
                        </button>
                    </form>

                    @auth
                    <form action="{{ route('candidate.jobs.save', $jobOffer) }}" method="POST" class="mt-2">
                        @csrf
                        <button type="submit" class="w-full py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            {{ $isSaved ? '💾 Sauvegardée' : '🔖 Sauvegarder' }}
                        </button>
                    </form>
                    @endauth
                @elseif(!auth()->check())
                    <a href="{{ route('login') }}"
                       class="block w-full text-center py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                        Se connecter pour postuler
                    </a>
                    <a href="{{ route('register') }}" class="block text-center text-sm text-indigo-600 hover:underline mt-2">
                        Créer un compte
                    </a>
                @endif
            </div>

            @if($match)
                <x-matching-report :score="$match['score']" :details="$match['details']" :hide-salary="! $jobOffer->salary_visible" />
            @endif

            <!-- Infos clés -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 space-y-4">
                <h3 class="font-semibold">Détails du poste</h3>

                @php
                $details = [
                    ['icon' => '📄', 'label' => 'Contrat', 'value' => strtoupper($jobOffer->contract_type)],
                    ['icon' => '📍', 'label' => 'Lieu', 'value' => ($jobOffer->city ?? 'Non précisé') . ($jobOffer->remote ? ' (+ télétravail)' : '')],
                    ['icon' => '🎓', 'label' => 'Expérience', 'value' => $jobOffer->experience_years_min ? $jobOffer->experience_years_min . '+  ans' : 'Non précisé'],
                    ['icon' => '👥', 'label' => 'Postes', 'value' => $jobOffer->positions . ' poste' . ($jobOffer->positions > 1 ? 's' : '')],
                ];
                if ($jobOffer->salary_visible && $jobOffer->salary_min) {
                    $details[] = ['icon' => '💰', 'label' => 'Salaire', 'value' => number_format($jobOffer->salary_min) . ' – ' . number_format($jobOffer->salary_max) . ' ' . $jobOffer->salary_currency . '/mois'];
                }
                if ($jobOffer->expires_at) {
                    $details[] = ['icon' => '⏰', 'label' => 'Expire', 'value' => $jobOffer->expires_at->format('d/m/Y')];
                }
                @endphp

                @foreach($details as $detail)
                    <div class="flex items-center gap-3 text-sm">
                        <span class="text-lg">{{ $detail['icon'] }}</span>
                        <div>
                            <div class="text-xs text-gray-500">{{ $detail['label'] }}</div>
                            <div class="font-medium">{{ $detail['value'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Entreprise -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">À propos de l'entreprise</h3>
                @if($jobOffer->company->logo)
                    <img src="{{ $jobOffer->company->logo_url }}" alt="" class="w-12 h-12 rounded-lg object-cover mb-2">
                @endif
                <div class="font-medium">{{ $jobOffer->company->name }}</div>
                @if($jobOffer->company->industry)
                    <div class="text-sm text-gray-500 mt-0.5">{{ $jobOffer->company->industry }}</div>
                @endif
                @if($jobOffer->company->description)
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-2 line-clamp-3">{{ $jobOffer->company->description }}</p>
                @endif
                <a href="{{ route('companies.show', $jobOffer->company) }}" class="inline-block text-sm text-indigo-600 hover:underline mt-2">
                    Voir le profil →
                </a>
            </div>

            <!-- Offres similaires -->
            @if($similarJobs->count())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Offres similaires</h3>
                <div class="space-y-3">
                    @foreach($similarJobs as $similar)
                    <a href="{{ route('jobs.show', $similar) }}" class="block hover:bg-gray-50 dark:hover:bg-gray-750 rounded-lg p-2 -mx-2 transition-colors">
                        <div class="text-sm font-medium line-clamp-1">{{ $similar->title }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">{{ $similar->company->name }} • {{ $similar->city }}</div>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
