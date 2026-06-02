@extends('layouts.app')
@section('title', 'Journal d\'audit')
@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Journal d'audit</h1>

    <form method="GET" class="flex gap-3 mb-6">
        <input type="text" name="event" value="{{ request('event') }}" placeholder="Événement..."
               class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800 focus:ring-2 focus:ring-indigo-500 outline-none">
        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm">Filtrer</button>
    </form>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Événement</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Utilisateur</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">IP</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600 dark:text-gray-300">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach($logs as $log)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-750">
                    <td class="px-4 py-3 font-mono text-xs">{{ $log->event }}</td>
                    <td class="px-4 py-3 text-xs">{{ $log->user?->full_name ?? 'Système' }}</td>
                    <td class="px-4 py-3 text-xs text-gray-500">{{ $log->ip_address }}</td>
                    <td class="px-4 py-3 text-xs text-gray-400">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</div>
@endsection
