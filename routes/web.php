<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Candidate;
use App\Http\Controllers\JobController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Recruiter;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// ─── Page d'accueil ───────────────────────────────────────────────────────────
Route::get('/', [JobController::class, 'index'])->name('home');
Route::get('/offres', [JobController::class, 'index'])->name('jobs.index');
Route::get('/offres/{jobOffer:slug}', [JobController::class, 'show'])->name('jobs.show');
Route::get('/entreprises/{company:slug}', [\App\Http\Controllers\CompanyController::class, 'show'])->name('companies.show');
Route::get('/recherche', [SearchController::class, 'index'])->name('search');

// ─── Authentification ─────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/inscription', [Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/inscription', [Auth\RegisterController::class, 'register']);
    Route::get('/connexion', [Auth\LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/connexion', [Auth\LoginController::class, 'login']);

    // OAuth
    Route::get('/auth/{provider}/redirect', [Auth\SocialAuthController::class, 'redirect'])->name('auth.social.redirect');
    Route::get('/auth/{provider}/callback', [Auth\SocialAuthController::class, 'callback'])->name('auth.social.callback');

    // 2FA Challenge
    Route::get('/2fa/challenge', [Auth\TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/2fa/verify', [Auth\TwoFactorController::class, 'verify'])->name('2fa.verify');
});

Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [Auth\LoginController::class, 'logout'])->name('logout');

    // Email verification
    Route::get('/email/verify', fn () => view('auth.verify-email'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (\Illuminate\Foundation\Auth\EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect()->intended('/');
    })->middleware('signed')->name('verification.verify');
    Route::post('/email/verify/resend', function (\Illuminate\Http\Request $r) {
        $r->user()->sendEmailVerificationNotification();
        return back()->with('success', 'Email de vérification envoyé.');
    })->middleware('throttle:6,1')->name('verification.resend');

    // Password Reset
    Route::get('/mot-de-passe/oublier', fn () => view('auth.forgot-password'))->name('password.request');
    Route::post('/mot-de-passe/oublier', [\App\Http\Controllers\Auth\PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('/mot-de-passe/reset/{token}', [\App\Http\Controllers\Auth\PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/mot-de-passe/reset', [\App\Http\Controllers\Auth\PasswordResetController::class, 'reset'])->name('password.update');

    // 2FA Setup
    Route::get('/2fa/setup', [Auth\TwoFactorController::class, 'showSetup'])->name('2fa.setup');
    Route::post('/2fa/enable', [Auth\TwoFactorController::class, 'enable'])->name('2fa.enable');
    Route::post('/2fa/disable', [Auth\TwoFactorController::class, 'disable'])->name('2fa.disable');
});

// ─── Candidat ─────────────────────────────────────────────────────────────────
Route::middleware(['auth', 'verified', 'role:candidate'])->prefix('candidat')->name('candidate.')->group(function () {
    Route::get('/tableau-de-bord', [Candidate\DashboardController::class, 'index'])->name('dashboard');

    // Profil
    Route::get('/profil', [Candidate\ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profil/modifier', [Candidate\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [Candidate\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profil/photo', [Candidate\ProfileController::class, 'uploadPhoto'])->name('profile.photo');

    // Parcours : expériences, stages, diplômes, formations, projets, langues
    $sections = 'experiences|stages|diplomes|formations|projets|langues';
    Route::post('/profil/{section}', [Candidate\ProfileItemController::class, 'store'])->where('section', $sections)->name('profile.items.store');
    Route::put('/profil/{section}/{id}', [Candidate\ProfileItemController::class, 'update'])->where('section', $sections)->whereNumber('id')->name('profile.items.update');
    Route::delete('/profil/{section}/{id}', [Candidate\ProfileItemController::class, 'destroy'])->where('section', $sections)->whereNumber('id')->name('profile.items.destroy');

    // Compétences
    Route::post('/profil/competences', [Candidate\ProfileSkillController::class, 'store'])->name('profile.skills.store');
    Route::put('/profil/competences/{skill}', [Candidate\ProfileSkillController::class, 'update'])->name('profile.skills.update');
    Route::delete('/profil/competences/{skill}', [Candidate\ProfileSkillController::class, 'destroy'])->name('profile.skills.destroy');

    // CV
    Route::get('/cv', [Candidate\CvController::class, 'index'])->name('cv.index');
    Route::post('/cv/generer', [Candidate\CvController::class, 'generate'])->name('cv.generate');
    Route::get('/cv/{cv}/telecharger', [Candidate\CvController::class, 'download'])->name('cv.download');
    Route::get('/cv/importer', [Candidate\CvController::class, 'importForm'])->name('cv.import');
    // Chaque analyse peut solliciter une API payante : 10 imports par heure au plus
    Route::post('/cv/importer', [Candidate\CvController::class, 'import'])->middleware('throttle:10,60')->name('cv.import.store');
    Route::get('/cv/importer/{cvImport}', [Candidate\CvController::class, 'importReview'])->name('cv.import.review');
    Route::post('/cv/importer/{cvImport}/confirmer', [Candidate\CvController::class, 'importConfirm'])->name('cv.import.confirm');

    // Candidatures
    Route::get('/candidatures', [\App\Http\Controllers\Candidate\ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/candidatures/{application}', [\App\Http\Controllers\Candidate\ApplicationController::class, 'show'])->name('applications.show');
    Route::post('/offres/{jobOffer}/postuler', [\App\Http\Controllers\Candidate\ApplicationController::class, 'apply'])->name('applications.apply');
    Route::delete('/candidatures/{application}', [\App\Http\Controllers\Candidate\ApplicationController::class, 'withdraw'])->name('applications.withdraw');

    // Offres externes (recherche limitée : chaque requête peut consommer un quota d'API)
    Route::get('/offres-externes', [\App\Http\Controllers\Candidate\ExternalJobController::class, 'index'])->middleware('throttle:30,1')->name('external-jobs.index');

    // Assistant IA
    Route::prefix('assistant')->name('assistant.')->controller(\App\Http\Controllers\AssistantController::class)->group(function () {
        Route::get('/', 'index')->name('index')->defaults('audience', 'candidate');
        Route::post('/', 'store')->middleware('throttle:assistant')->name('store')->defaults('audience', 'candidate');
        Route::get('/{conversation}', 'show')->name('show')->defaults('audience', 'candidate');
        Route::get('/{conversation}/etat', 'status')->middleware('throttle:120,1')->name('status')->defaults('audience', 'candidate');
        Route::post('/{conversation}/messages', 'message')->middleware('throttle:assistant')->name('message')->defaults('audience', 'candidate');
        Route::post('/{conversation}/relancer', 'retry')->middleware('throttle:assistant')->name('retry')->defaults('audience', 'candidate');
        Route::delete('/{conversation}', 'destroy')->name('destroy')->defaults('audience', 'candidate');
    });

    // Offres sauvegardées
    Route::post('/offres/{jobOffer}/sauvegarder', [\App\Http\Controllers\Candidate\SavedJobController::class, 'toggle'])->name('jobs.save');
    Route::get('/offres-sauvegardees', [\App\Http\Controllers\Candidate\SavedJobController::class, 'index'])->name('jobs.saved');

    // RGPD
    Route::get('/donnees', [\App\Http\Controllers\Candidate\GdprController::class, 'index'])->name('gdpr.index');
    Route::post('/donnees/exporter', [\App\Http\Controllers\Candidate\GdprController::class, 'requestExport'])->name('gdpr.export');
    Route::post('/donnees/supprimer', [\App\Http\Controllers\Candidate\GdprController::class, 'requestDeletion'])->name('gdpr.delete');
});

// ─── Recruteur ────────────────────────────────────────────────────────────────
Route::middleware(['auth', 'verified', 'role:recruiter'])->prefix('recruteur')->name('recruiter.')->group(function () {
    Route::get('/tableau-de-bord', [Recruiter\DashboardController::class, 'index'])->name('dashboard');

    // Entreprise
    Route::get('/entreprise', [\App\Http\Controllers\Recruiter\CompanyController::class, 'edit'])->name('company.edit');
    Route::put('/entreprise', [\App\Http\Controllers\Recruiter\CompanyController::class, 'update'])->name('company.update');

    // Offres d'emploi
    Route::resource('offres', Recruiter\JobOfferController::class)->parameters(['offres' => 'jobOffer']);
    Route::post('/offres/{jobOffer}/publier', [Recruiter\JobOfferController::class, 'publish'])->name('jobs.publish');
    Route::post('/offres/{jobOffer}/archiver', [Recruiter\JobOfferController::class, 'archive'])->name('jobs.archive');

    // Candidatures
    Route::get('/candidatures', [Recruiter\ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/candidatures/{application}', [Recruiter\ApplicationController::class, 'show'])->name('applications.show');
    Route::post('/candidatures/{application}/statut', [Recruiter\ApplicationController::class, 'updateStatus'])->name('applications.status');
    Route::post('/candidatures/{application}/note', [Recruiter\ApplicationController::class, 'addNote'])->name('applications.note');
    Route::post('/candidatures/{application}/entretien', [Recruiter\ApplicationController::class, 'scheduleInterview'])->name('applications.interview');

    // Recherche de candidats
    Route::get('/candidats', [\App\Http\Controllers\Recruiter\CandidateSearchController::class, 'index'])->name('candidates.index');
    Route::get('/candidats/{candidate}', [\App\Http\Controllers\Recruiter\CandidateSearchController::class, 'show'])->name('candidates.show');
    Route::post('/candidats/{candidate}/sauvegarder', [\App\Http\Controllers\Recruiter\CandidateSearchController::class, 'save'])->name('candidates.save');

    // Assistant IA
    Route::prefix('assistant')->name('assistant.')->controller(\App\Http\Controllers\AssistantController::class)->group(function () {
        Route::get('/', 'index')->name('index')->defaults('audience', 'recruiter');
        Route::post('/', 'store')->middleware('throttle:assistant')->name('store')->defaults('audience', 'recruiter');
        Route::get('/{conversation}', 'show')->name('show')->defaults('audience', 'recruiter');
        Route::get('/{conversation}/etat', 'status')->middleware('throttle:120,1')->name('status')->defaults('audience', 'recruiter');
        Route::post('/{conversation}/messages', 'message')->middleware('throttle:assistant')->name('message')->defaults('audience', 'recruiter');
        Route::post('/{conversation}/relancer', 'retry')->middleware('throttle:assistant')->name('retry')->defaults('audience', 'recruiter');
        Route::delete('/{conversation}', 'destroy')->name('destroy')->defaults('audience', 'recruiter');
    });
});

// ─── Compte : jetons d'API (skill Saw Recruitment) ───────────────────────────
Route::middleware(['auth', 'verified'])->prefix('compte/jetons-api')->name('account.api-tokens.')
    ->controller(\App\Http\Controllers\Account\ApiTokenController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:10,60')->name('store');
        Route::delete('/{token}', 'destroy')->whereNumber('token')->name('destroy');
    });

// ─── Administration ───────────────────────────────────────────────────────────
Route::middleware(['auth', 'verified', 'role:admin|super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/tableau-de-bord', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::resource('utilisateurs', \App\Http\Controllers\Admin\UserController::class);
    Route::resource('entreprises', \App\Http\Controllers\Admin\CompanyController::class);
    Route::get('/offres', [\App\Http\Controllers\Admin\JobOfferController::class, 'index'])->name('jobs.index');
    Route::patch('/offres/{jobOffer}/valider', [\App\Http\Controllers\Admin\JobOfferController::class, 'validate'])->name('jobs.validate');
    Route::get('/statistiques', [\App\Http\Controllers\Admin\StatisticsController::class, 'index'])->name('statistics');
    Route::get('/audit', [\App\Http\Controllers\Admin\AuditController::class, 'index'])->name('audit');
    Route::get('/rgpd', [\App\Http\Controllers\Admin\GdprController::class, 'index'])->name('gdpr.index');
    Route::post('/rgpd/{request}/traiter', [\App\Http\Controllers\Admin\GdprController::class, 'process'])->name('gdpr.process');
    Route::get('/export/{type}', [\App\Http\Controllers\Admin\ExportController::class, 'export'])->name('export');
});

// ─── Messagerie (tous utilisateurs auth) ─────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::post('/messages/{conversation}/envoyer', [MessageController::class, 'send'])->name('messages.send');
    Route::post('/messages/{conversation}/fichier', [MessageController::class, 'sendAttachment'])->name('messages.attachment');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/lire', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/tout-lire', [NotificationController::class, 'markAllRead'])->name('notifications.read.all');
});
