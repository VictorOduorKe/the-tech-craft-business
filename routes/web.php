<?php

use App\Http\Controllers\Admin\AddressController as AdminAddressController;
use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\CollaborationManagementController as AdminCollaborationManagementController;
use App\Http\Controllers\Admin\CollaboratorController as AdminCollaboratorController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DiagnosticsController as AdminDiagnosticsController;
use App\Http\Controllers\Admin\FounderController as AdminFounderController;
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Admin\InvitationController as AdminInvitationController;
use App\Http\Controllers\Admin\ManagedIconController as AdminManagedIconController;
use App\Http\Controllers\Admin\ManagedLinkController as AdminManagedLinkController;
use App\Http\Controllers\Admin\MonitoringController as AdminMonitoringController;
use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Admin\ProjectAssignmentController as AdminProjectAssignmentController;
use App\Http\Controllers\Admin\ProjectAttachmentController as AdminProjectAttachmentController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\ProjectImageController as AdminProjectImageController;
use App\Http\Controllers\Admin\SecurityMonitoringController as AdminSecurityMonitoringController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Collaborator\PortalController as CollaboratorPortalController;
use App\Http\Controllers\Partner\PortalController as PartnerPortalController;
use App\Http\Controllers\Public\PublicController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Telemetry\TelemetryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');

Route::get('/', [PublicController::class, 'home'])->name('home');

Route::prefix('solutions')->name('solutions.')->group(function () {
    Route::get('/', [PublicController::class, 'solutions'])->name('index');
    Route::get('/{slug}', [PublicController::class, 'solutionDetail'])->name('show');
});

Route::prefix('projects')->name('projects.')->group(function () {
    Route::get('/', [PublicController::class, 'projects'])->name('index');
    Route::get('/{slug}', [PublicController::class, 'projectDetail'])->name('show');
});

Route::get('/about', [PublicController::class, 'about'])->name('about');

Route::prefix('network')->name('network.')->group(function () {
    Route::get('/', [PublicController::class, 'network'])->name('index');
    Route::get('/apply/collaborator', [PublicController::class, 'applyCollaborator'])->name('apply.collaborator');
    Route::post('/apply/collaborator', [PublicController::class, 'submitCollaboratorApplication'])
        ->name('apply.collaborator.store')
        ->middleware('throttle:collaborator_application');
    Route::get('/apply/partner', [PublicController::class, 'applyPartner'])->name('apply.partner');
    Route::post('/apply/partner', [PublicController::class, 'submitPartnerApplication'])
        ->name('apply.partner.store')
        ->middleware('throttle:partner_application');
});

Route::prefix('insights')->name('articles.')->group(function () {
    Route::get('/', [PublicController::class, 'articles'])->name('index');
    Route::get('/{slug}', [PublicController::class, 'articleDetail'])->name('show');
});

Route::get('/contact', [PublicController::class, 'contact'])->name('contact');
Route::post('/inquiries', [PublicController::class, 'submitInquiry'])
    ->name('inquiries.store')
    ->middleware('throttle:inquiries');
Route::get('/inquiries/status', [PublicController::class, 'inquiryStatus'])->name('inquiries.status');

Route::get('/privacy', [PublicController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PublicController::class, 'terms'])->name('terms');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/accept-invitation/{token}', [AuthController::class, 'showInvitation'])->name('invitation.accept');
    Route::get('/invitation/{token}', [AuthController::class, 'showInvitation'])->name('invitation.accept.legacy');
    Route::post('/accept-invitation/{token}', [AuthController::class, 'acceptInvitation'])
        ->name('invitation.submit')
        ->middleware('throttle:invitations');
    Route::post('/invitation/{token}', [AuthController::class, 'acceptInvitation'])
        ->name('invitation.submit.legacy')
        ->middleware('throttle:invitations');

    // Password Reset Routes
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Administrative Routes (/admin/...)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:super_admin,admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Content Management & Practice Areas
        Route::resource('services', AdminServiceController::class)->except(['show']);
        Route::resource('projects', AdminProjectController::class)->except(['show']);
        Route::post('/projects/{project}/images', [AdminProjectImageController::class, 'store'])->name('projects.images.store');
        Route::patch('/projects/{project}/images/{image}', [AdminProjectImageController::class, 'update'])->name('projects.images.update');
        Route::delete('/projects/{project}/images/{image}', [AdminProjectImageController::class, 'destroy'])->name('projects.images.destroy');
        Route::post('/projects/{project}/images/{image}/featured', [AdminProjectImageController::class, 'setFeatured'])->name('projects.images.featured');
        Route::post('/projects/{project}/images/reorder', [AdminProjectImageController::class, 'reorder'])->name('projects.images.reorder');
        Route::resource('testimonials', AdminTestimonialController::class)->except(['show']);
        Route::resource('articles', AdminArticleController::class)->except(['show']);
        Route::resource('founders', AdminFounderController::class)->except(['show']);
        Route::post('/founders/{founder}/toggle', [AdminFounderController::class, 'toggleActive'])->name('founders.toggle');

        // Centralized Link Management
        Route::resource('links', AdminManagedLinkController::class)->except(['show']);
        Route::match(['post', 'patch'], '/links/{link}/toggle', [AdminManagedLinkController::class, 'toggle'])->name('links.toggle');
        Route::post('/links/reorder', [AdminManagedLinkController::class, 'reorder'])->name('links.reorder');

        // Centralized Icon Management
        Route::resource('icons', AdminManagedIconController::class)->except(['show']);
        Route::match(['post', 'patch'], '/icons/{icon}/toggle', [AdminManagedIconController::class, 'toggle'])->name('icons.toggle');

        // Account Invitation Management
        Route::get('/invitations', [AdminInvitationController::class, 'index'])->name('invitations.index');
        Route::post('/invitations/send', [AdminInvitationController::class, 'send'])->name('invitations.send');
        Route::post('/invitations/bulk-send', [AdminInvitationController::class, 'bulkSend'])->name('invitations.bulk_send');
        Route::post('/invitations/{invitation}/resend', [AdminInvitationController::class, 'resend'])->name('invitations.resend');
        Route::post('/invitations/{invitation}/revoke', [AdminInvitationController::class, 'revoke'])->name('invitations.revoke');

        // System Analytics & Monitoring
        Route::prefix('monitoring')->name('monitoring.')->group(function () {
            Route::get('/', [AdminMonitoringController::class, 'analytics'])->name('index');
            Route::get('/analytics', [AdminMonitoringController::class, 'analytics'])->name('analytics');
            Route::get('/analytics/data', [AdminMonitoringController::class, 'analyticsData'])->name('analytics.data');
            Route::get('/user-activities', [AdminMonitoringController::class, 'userActivities'])->name('user-activities');
            Route::get('/user-activities/{activity}', [AdminMonitoringController::class, 'activityDetail'])->name('user-activities.detail');
            Route::get('/activity/{activity}', [AdminMonitoringController::class, 'activityDetail'])->name('activity.detail');
            Route::get('/operations', [AdminMonitoringController::class, 'operations'])->name('operations');
            Route::get('/authentication', [AdminMonitoringController::class, 'authentication'])->name('authentication');
            Route::get('/errors', [AdminMonitoringController::class, 'errors'])->name('errors');
            Route::post('/errors/{error}/resolve', [AdminMonitoringController::class, 'resolveError'])->name('errors.resolve');
            Route::delete('/errors/{error}', [AdminMonitoringController::class, 'destroyError'])->name('errors.destroy');
            Route::post('/errors/clear-resolved', [AdminMonitoringController::class, 'clearResolvedErrors'])->name('errors.clear-resolved');
            Route::post('/errors/clear_resolved', [AdminMonitoringController::class, 'clearResolvedErrors'])->name('errors.clear_resolved');
            Route::get('/health', [AdminMonitoringController::class, 'health'])->name('health');
            Route::post('/health/refresh', [AdminMonitoringController::class, 'refreshHealth'])->name('health.refresh');
        });

        // Platform & Brand Settings
        Route::get('/settings/business', [AdminSettingController::class, 'business'])->name('settings.business');
        Route::put('/settings/business', [AdminSettingController::class, 'updateBusiness'])->name('settings.business.update');
        Route::get('/settings/addresses', [AdminAddressController::class, 'index'])->name('settings.addresses');
        Route::post('/settings/addresses', [AdminAddressController::class, 'store'])->name('settings.addresses.store');
        Route::get('/settings/addresses/{address}/edit', [AdminAddressController::class, 'edit'])->name('settings.addresses.edit');
        Route::put('/settings/addresses/{address}', [AdminAddressController::class, 'update'])->name('settings.addresses.update');
        Route::delete('/settings/addresses/{address}', [AdminAddressController::class, 'destroy'])->name('settings.addresses.destroy');
        Route::post('/settings/addresses/{address}/primary', [AdminAddressController::class, 'setPrimary'])->name('settings.addresses.primary');
        Route::post('/settings/addresses/{address}/toggle', [AdminAddressController::class, 'toggleActive'])->name('settings.addresses.toggle');
        Route::get('/settings/social', [AdminSettingController::class, 'social'])->name('settings.social');
        Route::post('/settings/social', [AdminSettingController::class, 'storeSocial'])->name('settings.social.store');
        Route::get('/settings/social/{socialLink}/edit', [AdminSettingController::class, 'editSocial'])->name('settings.social.edit');
        Route::put('/settings/social/{socialLink}', [AdminSettingController::class, 'updateSocial'])->name('settings.social.update');
        Route::post('/settings/social/{socialLink}/toggle', [AdminSettingController::class, 'toggleSocial'])->name('settings.social.toggle');
        Route::delete('/settings/social/{socialLink}', [AdminSettingController::class, 'destroySocial'])->name('settings.social.destroy');

        // Client Inquiries Pipeline
        Route::get('/inquiries', [AdminInquiryController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/{inquiry}', [AdminInquiryController::class, 'show'])->name('inquiries.show');
        Route::put('/inquiries/{inquiry}/status', [AdminInquiryController::class, 'updateStatus'])->name('inquiries.status.update');
        Route::post('/inquiries/{inquiry}/notes', [AdminInquiryController::class, 'addNote'])->name('inquiries.notes.store');
        Route::post('/inquiries/{inquiry}/convert', [AdminInquiryController::class, 'convert'])->name('inquiries.convert');

        // Network Applications & Roster Management
        Route::get('/applications', [AdminApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [AdminApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/approve', [AdminApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('/applications/{application}/reject', [AdminApplicationController::class, 'reject'])->name('applications.reject');
        Route::post('/applications/{application}/under-review', [AdminApplicationController::class, 'underReview'])->name('applications.under_review');
        Route::post('/applications/{application}/withdraw', [AdminApplicationController::class, 'withdraw'])->name('applications.withdraw');
        Route::put('/applications/{application}/notes', [AdminApplicationController::class, 'updateNotes'])->name('applications.notes.update');

        // Collaboration Lifecycle Management
        Route::get('/collaboration', [AdminCollaborationManagementController::class, 'index'])->name('collaboration.index');
        Route::post('/collaboration/open', [AdminCollaborationManagementController::class, 'open'])->name('collaboration.open');
        Route::post('/collaboration/close', [AdminCollaborationManagementController::class, 'close'])->name('collaboration.close');
        Route::post('/collaboration/capacity', [AdminCollaborationManagementController::class, 'updateCapacity'])->name('collaboration.capacity.update');

        // Security Monitoring Dashboard
        Route::get('/security', [AdminSecurityMonitoringController::class, 'index'])->name('security.index');
        Route::get('/security/{event}', [AdminSecurityMonitoringController::class, 'show'])->name('security.show');
        Route::post('/security/{event}/review', [AdminSecurityMonitoringController::class, 'review'])->name('security.review');

        Route::get('/collaborators', [AdminCollaboratorController::class, 'index'])->name('collaborators.index');
        Route::get('/collaborators/{collaborator}/edit', [AdminCollaboratorController::class, 'edit'])->name('collaborators.edit');
        Route::put('/collaborators/{collaborator}', [AdminCollaboratorController::class, 'update'])->name('collaborators.update');

        Route::get('/partners', [AdminPartnerController::class, 'index'])->name('partners.index');
        Route::get('/partners/{partner}/edit', [AdminPartnerController::class, 'edit'])->name('partners.edit');
        Route::put('/partners/{partner}', [AdminPartnerController::class, 'update'])->name('partners.update');

        // Project Assignments & Documentation
        Route::post('/projects/{project}/assignments', [AdminProjectAssignmentController::class, 'store'])->name('projects.assignments.store');
        Route::delete('/projects/{project}/assignments/{assignment}', [AdminProjectAssignmentController::class, 'destroy'])->name('projects.assignments.destroy');
        Route::post('/projects/{project}/attachments', [AdminProjectAttachmentController::class, 'store'])->name('projects.attachments.store');
        Route::delete('/projects/{project}/attachments/{attachment}', [AdminProjectAttachmentController::class, 'destroy'])->name('projects.attachments.destroy');

        // Super Admin Restricted Endpoints
        Route::middleware('role:super_admin')->group(function () {
            Route::get('/diagnostics/errors', [AdminDiagnosticsController::class, 'errors'])->name('diagnostics.errors');
            Route::get('/diagnostics/database', [AdminDiagnosticsController::class, 'database'])->name('diagnostics.database');
            Route::put('/diagnostics/errors/{error}/resolve', [AdminDiagnosticsController::class, 'resolve'])->name('diagnostics.errors.resolve');
            Route::delete('/diagnostics/errors/{error}', [AdminDiagnosticsController::class, 'destroy'])->name('diagnostics.errors.destroy');
            Route::post('/diagnostics/errors/clear-resolved', [AdminDiagnosticsController::class, 'clearResolved'])->name('diagnostics.errors.clear_resolved');
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
            Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::post('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
            Route::post('/users/{user}/block', [AdminUserController::class, 'block'])->name('users.block');
            Route::post('/users/{user}/unblock', [AdminUserController::class, 'unblock'])->name('users.unblock');
            Route::post('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset_password');
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
            Route::post('/users/{id}/restore', [AdminUserController::class, 'restore'])->name('users.restore');
        });
    });

// Project Secure Attachment Download
Route::get('/projects/{project}/attachments/{attachment}/download', [AdminProjectAttachmentController::class, 'download'])
    ->name('projects.attachments.download')
    ->middleware(['auth', 'active']);

// Telemetry Client Ingestion
Route::post('/api/telemetry/errors', [TelemetryController::class, 'reportClientError'])->name('telemetry.report');

/*
|--------------------------------------------------------------------------
| Collaborator Portal Routes (/collaborator/...)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:collaborator'])
    ->prefix('collaborator')
    ->name('collaborator.')
    ->group(function () {
        Route::get('/dashboard', [CollaboratorPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [CollaboratorPortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [CollaboratorPortalController::class, 'updateProfile'])->name('profile.update');
        Route::get('/projects', [CollaboratorPortalController::class, 'projects'])->name('projects');
        Route::get('/projects/{project}', [CollaboratorPortalController::class, 'projectDetail'])->name('projects.show');
        Route::post('/projects/{project}/updates', [CollaboratorPortalController::class, 'storeProjectUpdate'])->name('projects.updates.store');
    });

/*
|--------------------------------------------------------------------------
| Business Partner Portal Routes (/partner/...)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:partner'])
    ->prefix('partner')
    ->name('partner.')
    ->group(function () {
        Route::get('/dashboard', [PartnerPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [PartnerPortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [PartnerPortalController::class, 'updateProfile'])->name('profile.update');
        Route::get('/projects', [PartnerPortalController::class, 'projects'])->name('projects');
        Route::get('/projects/{project}', [PartnerPortalController::class, 'projectDetail'])->name('projects.show');
    });
