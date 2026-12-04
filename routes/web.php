<?php

use App\Http\Controllers\AccountApprovalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterWorkflowController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\PeriodManagementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicInquiryController;
use App\Http\Controllers\TrainingEventController;
use App\Http\Controllers\TrainingParticipantController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware(['auth', 'verified', 'session.lifetime'])->group(function () {
    Route::view('/account/pending', 'auth.pending')->name('account.pending');
    Route::get('/profile/security', [ProfileController::class, 'security'])->name('profile.security');
    Route::delete('/profile/sessions/{session}', [ProfileController::class, 'revokeSession'])->middleware('password.confirm')->name('profile.sessions.destroy');

    Route::middleware('active')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');

        Route::middleware('privileged.mfa')->group(function () {
            Route::get('/dashboard', DashboardController::class)->name('dashboard');
            Route::resource('organizations', OrganizationController::class)->except(['show', 'destroy']);
            Route::delete('/organizations/{organization}', [OrganizationController::class, 'destroy'])->middleware('password.confirm')->name('organizations.destroy');
            Route::resource('members', MemberController::class)->parameters(['members' => 'membership'])->except(['show', 'destroy']);
            Route::delete('/members/{membership}', [MemberController::class, 'destroy'])->middleware('password.confirm')->name('members.destroy');
            Route::resource('periods', PeriodController::class)->except(['show', 'destroy']);
            Route::delete('/periods/{period}', [PeriodController::class, 'destroy'])->middleware('password.confirm')->name('periods.destroy');
            Route::post('/periods/{period}/submit', [PeriodController::class, 'submit'])->name('periods.submit');
            Route::post('/periods/{period}/review', [PeriodController::class, 'review'])->middleware('password.confirm')->name('periods.review');
            Route::get('/periods/{period}/management', [PeriodManagementController::class, 'index'])->name('periods.management');
            Route::post('/periods/{period}/management', [PeriodManagementController::class, 'store'])->name('periods.management.store');
            Route::patch('/management/{assignment}', [PeriodManagementController::class, 'update'])->name('periods.management.update');
            Route::resource('trainings', TrainingEventController::class)->except(['show', 'destroy']);
            Route::delete('/trainings/{training}', [TrainingEventController::class, 'destroy'])->middleware('password.confirm')->name('trainings.destroy');
            Route::post('/trainings/{training}/submit', [TrainingEventController::class, 'submit'])->name('trainings.submit');
            Route::post('/trainings/{training}/review', [TrainingEventController::class, 'review'])->middleware('password.confirm')->name('trainings.review');
            Route::get('/trainings/{training}/participants', [TrainingParticipantController::class, 'index'])->name('trainings.participants');
            Route::post('/trainings/{training}/participants', [TrainingParticipantController::class, 'store'])->name('trainings.participants.store');
            Route::patch('/participants/{participant}', [TrainingParticipantController::class, 'update'])->name('trainings.participants.update');
            Route::resource('letters', LetterController::class)->except(['destroy']);
            Route::delete('/letters/{letter}', [LetterController::class, 'destroy'])->middleware('password.confirm')->name('letters.destroy');
            Route::post('/letters/{letter}/send', [LetterController::class, 'send'])->name('letters.send');
            Route::get('/letters/{letter}/file', [LetterController::class, 'download'])->name('letters.file');
            Route::get('/letters/{letter}/workflow', [LetterWorkflowController::class, 'index'])->name('letters.workflow');
            Route::post('/letters/{letter}/signers', [LetterWorkflowController::class, 'storeSigner'])->name('letters.signers.store');
            Route::post('/letters/{letter}/dispositions', [LetterWorkflowController::class, 'storeDisposition'])->name('letters.dispositions.store');
            Route::get('/dispositions/{disposition}', [LetterWorkflowController::class, 'editDisposition'])->name('letters.dispositions.edit');
            Route::patch('/dispositions/{disposition}', [LetterWorkflowController::class, 'updateDisposition'])->name('letters.dispositions.update');
            Route::resource('documents', DocumentController::class)->only(['index', 'create', 'store']);
            Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->middleware('password.confirm')->name('documents.destroy');
            Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
            Route::get('/inquiries', [PublicInquiryController::class, 'index'])->name('inquiries.index');
            Route::patch('/inquiries/{inquiry}', [PublicInquiryController::class, 'update'])->name('inquiries.update');
            Route::get('/approvals/accounts', [AccountApprovalController::class, 'index'])->name('approvals.accounts');
            Route::patch('/approvals/accounts/{user}', [AccountApprovalController::class, 'update'])->middleware('password.confirm')->name('approvals.accounts.update');
        });
    });
});
