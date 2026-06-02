@extends('layouts.app')
@section('title', 'Profil candidat')
@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <a href="{{ route('recruiter.candidates.index') }}" class="text-sm text-indigo-600 hover:underline mb-4 inline-block">← Retour aux candidats</a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profil principal -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-start gap-4">
                    <img src="{{ $candidate->photo_url }}" alt="" class="w-20 h-20 rounded-xl object-cover">
                    <div>
                        <h1 class="text-xl font-bold">{{ $candidate->user->full_name }}</h1>
                        <p class="text-gray-500">{{ $candidate->headline }}</p>
                        <div class="text-sm text-gray-500 mt-2 space-y-1">
                            @if($candidate->city)<p>📍 {{ $candidate->city }}</p>@endif
                            @if($candidate->availability)<p>⏰ Disponible : @php echo ['immediate' => 'Immédiatement', '1_month' => 'Dans 1 mois', '2_months' => 'Dans 2 mois', '3_months' => 'Dans 3 mois'][$candidate->availability] ?? ''; @endphp</p>@endif
                            @if($candidate->salary_min)<p>💰 {{ number_format($candidate->salary_min) }} – {{ number_format($candidate->salary_max) }} {{ $candidate->salary_currency }}/mois</p>@endif
                        </div>
                    </div>
                </div>

                @if($candidate->summary)
                <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-750 rounded-lg text-sm text-gray-700 dark:text-gray-300">
                    {{ $candidate->summary }}
                </div>
                @endif
            </div>

            <!-- Expériences -->
            @if($candidate->experiences->count())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold mb-3">Expériences</h2>
                @foreach($candidate->experiences as $exp)
                <div class="mb-3 pl-3 border-l-2 border-indigo-200 dark:border-indigo-800">
                    <div class="font-medium text-sm">{{ $exp->position }}</div>
                    <div class="text-indigo-600 text-sm">{{ $exp->company_name }}</div>
                    <div class="text-xs text-gray-400">{{ $exp->start_date->format('m/Y') }} — {{ $exp->current ? 'Présent' : $exp->end_date?->format('m/Y') }}</div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Compétences</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($candidate->skills as $skill)
                    <span class="px-2.5 py-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-xs">{{ $skill->name }}</span>
                    @endforeach
                </div>
            </div>

            <form action="{{ route('recruiter.candidates.save', $candidate) }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 border border-indigo-600 text-indigo-600 rounded-lg text-sm font-medium hover:bg-indigo-50 transition-colors">
                    💾 Sauvegarder le profil
                </button>
            </form>

            <form action="{{ route('messages.store') }}" method="POST">
                @csrf
                <input type="hidden" name="recipient_id" value="{{ $candidate->user_id }}">
                <input type="hidden" name="subject" value="Opportunité - CVthèque">
                <textarea name="message" placeholder="Message au candidat..." rows="3"
                          class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none resize-none mb-2"></textarea>
                <button type="submit" class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition-colors">
                    Contacter
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
