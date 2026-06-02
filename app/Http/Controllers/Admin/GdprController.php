<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GdprRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GdprController extends Controller
{
    public function index(): View
    {
        $requests = GdprRequest::with('user')->latest()->paginate(20);
        return view('admin.gdpr', compact('requests'));
    }

    public function process(Request $request, GdprRequest $gdprRequest): RedirectResponse
    {
        $request->validate(['status' => 'required|in:completed,rejected', 'notes' => 'nullable|string']);

        $gdprRequest->update([
            'status' => $request->status,
            'notes' => $request->notes,
            'processed_at' => now(),
            'processed_by' => auth()->id(),
        ]);

        if ($gdprRequest->type === 'deletion' && $request->status === 'completed') {
            $gdprRequest->user->delete();
        }

        return back()->with('success', 'Demande RGPD traitée.');
    }
}
