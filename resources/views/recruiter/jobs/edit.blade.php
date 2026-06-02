@extends('layouts.app')
@section('title', 'Modifier l\'offre')
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Modifier l'offre</h1>
    <form action="{{ route('recruiter.offres.update', $jobOffer) }}" method="POST" class="space-y-6">
        @csrf @method('PUT')
        @include('recruiter.jobs._form', ['job' => $jobOffer])
        <div class="flex gap-3">
            <a href="{{ route('recruiter.offres.show', $jobOffer) }}" class="px-6 py-3 border border-gray-300 dark:border-gray-600 rounded-xl font-medium hover:bg-gray-50 transition-colors">
                Annuler
            </a>
            <button type="submit" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                Enregistrer les modifications
            </button>
        </div>
    </form>
</div>
@endsection
