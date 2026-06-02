@extends('layouts.app')
@section('title', 'Entreprises')
@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Entreprises</h1>

    <div class="flex gap-3 mb-6">
        @foreach(['all' => 'Toutes', 'pending' => 'En attente', 'active' => 'Actives', 'suspended' => 'Suspendues'] as $v => $l)
        <a href="{{ route('admin.entreprises.index', $v !== 'all' ? ['status' => $v] : []) }}"
           class="px-4 py-1.5 rounded-full text-sm font-medium {{ (request('status', 'all') === $v) ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 hover:border-indigo-400' }}">
            {{ $l }}
        </a>
        @endforeach
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Entreprise</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Secteur</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Offres</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Statut</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600 dark:text-gray-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach($companies as $company)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                    <td class="px-4 py-3">
                        <div class="font-medium">{{ $company->name }}</div>
                        <div class="text-xs text-gray-500">{{ $company->city }}</div>
                    </td>
                    <td class="px-4 py-3 text-gray-500">{{ $company->industry ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $company->job_offers_count }}</td>
                    <td class="px-4 py-3">
                        @php $statusColors = ['pending' => 'bg-yellow-100 text-yellow-800', 'active' => 'bg-green-100 text-green-800', 'suspended' => 'bg-red-100 text-red-800', 'rejected' => 'bg-gray-100 text-gray-700']; @endphp
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $statusColors[$company->status] ?? 'bg-gray-100 text-gray-700' }}">{{ ucfirst($company->status) }}</span>
                        @if($company->is_verified)<span class="ml-1 text-blue-500 text-xs">✓</span>@endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.entreprises.show', $company) }}" class="text-indigo-600 hover:underline text-xs mr-3">Voir</a>
                        @if($company->status === 'pending')
                        <form action="{{ route('admin.entreprises.update', $company) }}" method="POST" class="inline">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="active">
                            <button type="submit" class="text-green-600 hover:underline text-xs">Valider</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $companies->links() }}</div>
</div>
@endsection
