<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\GdprRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GdprController extends Controller
{
    public function index(): View
    {
        $requests = auth()->user()->gdprRequests()->latest()->get();
        return view('candidate.gdpr', compact('requests'));
    }

    public function requestExport(): RedirectResponse
    {
        GdprRequest::create([
            'user_id' => auth()->id(),
            'type' => 'export',
            'status' => 'pending',
        ]);

        return back()->with('success', 'Votre demande d\'export a été soumise. Vous recevrez un email avec vos données dans les 72 heures.');
    }

    public function requestDeletion(): RedirectResponse
    {
        $user = auth()->user();
        $user->update(['gdpr_deletion_requested_at' => now()]);

        GdprRequest::create([
            'user_id' => $user->id,
            'type' => 'deletion',
            'status' => 'pending',
        ]);

        return back()->with('success', 'Votre demande de suppression a été soumise. Elle sera traitée dans les 30 jours.');
    }
}
