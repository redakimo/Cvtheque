@extends('layouts.app')
@section('title', 'RGPD — Administration')
@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Demandes RGPD / Loi 09-08</h1>

    <div class="space-y-4">
        @forelse($requests as $request)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex justify-between items-start">
                <div>
                    <div class="font-medium">{{ $request->user->full_name }}</div>
                    <div class="text-sm text-gray-500">{{ $request->user->email }} • {{ ucfirst($request->type) }}</div>
                    <div class="text-xs text-gray-400 mt-1">{{ $request->created_at->diffForHumans() }}</div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs px-2.5 py-1 rounded-full {{ $request->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($request->status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700') }}">
                        {{ ucfirst($request->status) }}
                    </span>
                    @if($request->status === 'pending')
                    <form action="{{ route('admin.gdpr.process', $request) }}" method="POST" class="flex gap-2">
                        @csrf
                        <button name="status" value="completed" type="submit" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs rounded-lg">Approuver</button>
                        <button name="status" value="rejected" type="submit" class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs rounded-lg">Rejeter</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-12 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="text-4xl mb-3">🔒</div>
            <p class="text-gray-500">Aucune demande RGPD en attente.</p>
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
</div>
@endsection
