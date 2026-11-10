@extends('layouts.admin')

@section('title', "User Details: {$user->name}")

@section('content')
<div class="monitoring-shell">
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'User Management', 'url' => route('admin.users.index')],
        ['label' => $user->name],
      ]" />
      <div style="display: flex; align-items: center; gap: 0.75rem; margin-top: 0.25rem;">
        <h1 class="edit-page-header__title" style="margin: 0;">{{ $user->name }}</h1>
        <span class="status-badge" style="background: {{ $user->isSuperAdmin() ? '#ede9fe' : '#e0f2fe' }}; color: {{ $user->isSuperAdmin() ? '#6d28d9' : '#0369a1' }}; font-weight: 700;">
          {{ $user->role->label() }}
        </span>
        @if ($user->isBlocked())
          <span class="status-badge" style="background: #fee2e2; color: #991b1b; font-weight: 700;">
            BLOCKED
          </span>
        @elseif ($user->status === \App\Enums\UserStatus::PENDING_INVITATION)
          <span class="status-badge" style="background: #fef3c7; color: #92400e; font-weight: 700;">
            PENDING INVITATION
          </span>
        @else
          <span class="status-badge" style="background: #d1fae5; color: #065f46; font-weight: 700;">
            ACTIVE
          </span>
        @endif
      </div>
      <p class="edit-page-header__subtitle" style="font-family: monospace; font-size: 0.85rem;">
        {{ $user->email }}
      </p>
    </div>

    <div class="edit-page-header__actions">
      <a href="{{ route('admin.users.edit', $user) }}" class="secondary-button">
        <x-icon name="edit" class="btn-icon" />
        <span>Edit Role</span>
      </a>

      @if ($user->isBlocked())
        <form action="{{ route('admin.users.unblock', $user) }}" method="POST" style="display: inline;" onsubmit="return confirm('Restore access and unblock {{ $user->name }}?');">
          @csrf
          <button type="submit" class="primary-button" style="background: #059669; border-color: #059669;">
            <x-icon name="check" class="btn-icon" />
            <span>Unblock Account</span>
          </button>
        </form>
      @elseif ($user->id !== auth()->id() && !$user->isSuperAdmin())
        <button type="button" class="secondary-button btn-open-block-modal" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" style="color: #dc2626; border-color: #fee2e2;">
          <x-icon name="warning" class="btn-icon" />
          <span>Block Account</span>
        </button>
      @endif

      @if (!$user->isBlocked())
        <form action="{{ route('admin.users.reset_password', $user) }}" method="POST" style="display: inline;" onsubmit="return confirm('Dispatch a secure password reset link to {{ $user->email }}?');">
          @csrf
          <button type="submit" class="secondary-button">
            <x-icon name="settings" class="btn-icon" />
            <span>Reset Password</span>
          </button>
        </form>
      @endif

      @if ($user->id !== auth()->id() && !$user->isSuperAdmin())
        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" style="display: inline;" onsubmit="return confirm('Soft-delete account for {{ $user->name }}?');">
          @csrf
          @method('DELETE')
          <button type="submit" class="secondary-button" style="color: #dc2626; border-color: #fee2e2;" title="Delete Account">
            <x-icon name="trash" class="btn-icon" />
          </button>
        </form>
      @endif
    </div>
  </div>

  @if (session('status'))
    <div class="form-feedback form-feedback--success" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1rem; border-radius: 8px; background: #ecfdf5; border: 1px solid #10b981; color: #065f46;">
      <x-icon name="check" class="ui-icon" />
      <span>{{ session('status') }}</span>
    </div>
  @endif

  @if ($errors->any())
    <div class="form-feedback form-feedback--error" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1rem; border-radius: 8px; background: #fef2f2; border: 1px solid #fee2e2; color: #991b1b;">
      <x-icon name="warning" class="ui-icon" />
      <span>{{ $errors->first() }}</span>
    </div>
  @endif

  {{-- Block Notice Banner if Blocked --}}
  @if ($user->isBlocked())
    <div style="background: #fef2f2; border: 1px solid #fecaca; border-left: 5px solid #dc2626; border-radius: 8px; padding: 1.25rem 1.5rem; margin-bottom: 2rem;">
      <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: #991b1b; font-size: 1rem;">
        <x-icon name="warning" class="ui-icon" style="color: #dc2626;" />
        <span>This account is currently BLOCKED</span>
      </div>
      <p style="margin: 0.5rem 0 0 0; font-size: 0.88rem; color: #7f1d1d;">
        <strong>Reason:</strong> {{ $user->blocked_reason ?: 'No specific reason recorded.' }}
      </p>
      <div style="margin-top: 0.5rem; font-size: 0.78rem; color: #991b1b;">
        Blocked by <strong>{{ $user->blockedByAdmin?->name ?? 'System Administrator' }}</strong> on {{ $user->blocked_at?->format('M d, Y H:i T') ?? 'N/A' }}
      </div>
    </div>
  @endif

  {{-- Account Profile Grid --}}
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
    {{-- Card 1: Identity & Authentication --}}
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <h3 style="margin: 0 0 1rem 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">
        Identity & Access Credentials
      </h3>

      <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem;">
        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
          <span style="color: #64748b;">Full Name</span>
          <span style="font-weight: 600; color: #0f172a;">{{ $user->name }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
          <span style="color: #64748b;">Primary Email</span>
          <span style="font-weight: 600; color: #0f172a; font-family: monospace;">{{ $user->email }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
          <span style="color: #64748b;">Phone Number</span>
          <span style="font-weight: 600; color: #0f172a;">{{ $user->phone ?: 'Not provided' }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
          <span style="color: #64748b;">Email Verification</span>
          <span style="font-weight: 600; color: {{ $user->email_verified_at ? '#059669' : '#d97706' }};">
            {{ $user->email_verified_at ? 'Verified (' . $user->email_verified_at->format('M d, Y') . ')' : 'Pending Verification' }}
          </span>
        </div>
        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
          <span style="color: #64748b;">Account Registered</span>
          <span style="font-weight: 600; color: #0f172a;">{{ $user->created_at?->format('M d, Y H:i T') ?? 'N/A' }}</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Last Login</span>
          <span style="font-weight: 600; color: #0f172a;">
            {{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i T') . ' (' . $user->last_login_at->diffForHumans() . ')' : 'Never' }}
          </span>
        </div>
      </div>
    </div>

    {{-- Card 2: Attached Specialized Profile --}}
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <h3 style="margin: 0 0 1rem 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">
        Specialized Profile Metadata
      </h3>

      @if ($user->collaboratorProfile)
        <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem;">
          <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
            <span style="color: #64748b;">Specialist Title</span>
            <span style="font-weight: 600; color: #0f172a;">{{ $user->collaboratorProfile->title }}</span>
          </div>
          <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
            <span style="color: #64748b;">Availability Status</span>
            <span class="status-badge" style="background: #d1fae5; color: #065f46; text-transform: capitalize;">
              {{ $user->collaboratorProfile->availability_status }}
            </span>
          </div>
          <div>
            <span style="display: block; font-size: 0.75rem; color: #64748b; margin-bottom: 0.25rem;">Skills & Competencies:</span>
            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
              @foreach ($user->collaboratorProfile->skills ?? [] as $sk)
                <span style="background: #f1f5f9; color: #334155; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem;">{{ $sk }}</span>
              @endforeach
            </div>
          </div>
        </div>
      @elseif ($user->partnerProfile)
        <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem;">
          <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
            <span style="color: #64748b;">Organization</span>
            <span style="font-weight: 600; color: #0f172a;">{{ $user->partnerProfile->organization_name }}</span>
          </div>
          <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
            <span style="color: #64748b;">Industry Sector</span>
            <span style="font-weight: 600; color: #0f172a;">{{ $user->partnerProfile->industry }}</span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: #64748b;">Website</span>
            <a href="{{ $user->partnerProfile->website_url }}" target="_blank" style="color: #141a70; font-size: 0.8rem;">Visit Site &nearr;</a>
          </div>
        </div>
      @else
        <p style="font-size: 0.85rem; color: #64748b; margin: 0;">
          No specialized external profile attached. This user account operates with internal <strong>{{ $user->role->label() }}</strong> privileges.
        </p>
      @endif
    </div>
  </div>

  {{-- Associated Applications & Submissions --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <h3 style="margin: 0 0 1rem 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">
      Associated Applications ({{ $applications->count() }})
    </h3>

    @if ($applications->isNotEmpty())
      <div style="overflow-x: auto;">
        <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
          <thead>
            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
              <th style="padding: 0.65rem 0.85rem;">Application Type</th>
              <th style="padding: 0.65rem 0.85rem;">Status</th>
              <th style="padding: 0.65rem 0.85rem;">Submitted On</th>
              <th style="padding: 0.65rem 0.85rem;">Reviewed On</th>
              <th style="padding: 0.65rem 0.85rem; text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($applications as $app)
              <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.65rem 0.85rem; font-weight: 600; text-transform: capitalize;">{{ $app->type }}</td>
                <td style="padding: 0.65rem 0.85rem;">
                  <span class="status-badge" style="background: #d1fae5; color: #065f46; text-transform: uppercase; font-size: 0.72rem;">{{ $app->status }}</span>
                </td>
                <td style="padding: 0.65rem 0.85rem; color: #64748b;">{{ $app->created_at->format('M d, Y') }}</td>
                <td style="padding: 0.65rem 0.85rem; color: #64748b;">{{ $app->reviewed_at?->format('M d, Y') ?? '—' }}</td>
                <td style="padding: 0.65rem 0.85rem; text-align: right;">
                  <a href="{{ route('admin.applications.show', $app) }}" class="secondary-button" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">View Application</a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p style="font-size: 0.85rem; color: #64748b; margin: 0;">No applicant submissions linked to this email address.</p>
    @endif
  </div>

  {{-- Historical Invitations for This User --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <h3 style="margin: 0 0 1rem 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">
      Onboarding Invitation Tokens History ({{ $invitations->count() }})
    </h3>

    @if ($invitations->isNotEmpty())
      <div style="overflow-x: auto;">
        <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
          <thead>
            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
              <th style="padding: 0.65rem 0.85rem;">Category</th>
              <th style="padding: 0.65rem 0.85rem;">Status</th>
              <th style="padding: 0.65rem 0.85rem;">Issued By</th>
              <th style="padding: 0.65rem 0.85rem;">Issued At</th>
              <th style="padding: 0.65rem 0.85rem;">Accepted / Expired</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($invitations as $inv)
              <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.65rem 0.85rem; font-weight: 600;">{{ $inv->categoryLabel() }}</td>
                <td style="padding: 0.65rem 0.85rem;">
                  <span class="status-badge" style="background: {{ $inv->isAccepted() ? '#d1fae5' : '#f1f5f9' }}; color: {{ $inv->isAccepted() ? '#065f46' : '#475569' }}; text-transform: uppercase; font-size: 0.72rem;">
                    {{ $inv->status }}
                  </span>
                </td>
                <td style="padding: 0.65rem 0.85rem; color: #64748b;">{{ $inv->sender?->name ?? 'System' }}</td>
                <td style="padding: 0.65rem 0.85rem; color: #64748b;">{{ $inv->created_at->format('M d, Y H:i') }}</td>
                <td style="padding: 0.65rem 0.85rem; color: #64748b;">{{ $inv->accepted_at ? $inv->accepted_at->format('M d, Y H:i') : $inv->expires_at->format('M d, Y H:i') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p style="font-size: 0.85rem; color: #64748b; margin: 0;">No onboarding invitations recorded for this email.</p>
    @endif
  </div>

  {{-- Recent Activity History --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <h3 style="margin: 0 0 1rem 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">
      Recent Operational Audit Trail (Last {{ $activities->count() }} Actions)
    </h3>

    @if ($activities->isNotEmpty())
      <div style="overflow-x: auto;">
        <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
          <thead>
            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
              <th style="padding: 0.65rem 0.85rem;">Timestamp</th>
              <th style="padding: 0.65rem 0.85rem;">Event Type</th>
              <th style="padding: 0.65rem 0.85rem;">Module</th>
              <th style="padding: 0.65rem 0.85rem;">Description</th>
              <th style="padding: 0.65rem 0.85rem;">Status</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($activities as $act)
              <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.65rem 0.85rem; color: #64748b; white-space: nowrap;">{{ $act->created_at->format('M d, H:i') }}</td>
                <td style="padding: 0.65rem 0.85rem; font-family: monospace; font-size: 0.78rem;">{{ $act->event_type }}</td>
                <td style="padding: 0.65rem 0.85rem; text-transform: uppercase; font-size: 0.72rem; font-weight: 600;">{{ $act->module }}</td>
                <td style="padding: 0.65rem 0.85rem; color: #334155;">{{ $act->description }}</td>
                <td style="padding: 0.65rem 0.85rem;">
                  <span class="status-badge" style="background: {{ $act->status === 'success' ? '#d1fae5' : '#fee2e2' }}; color: {{ $act->status === 'success' ? '#065f46' : '#991b1b' }}; text-transform: uppercase; font-size: 0.7rem;">
                    {{ $act->status }}
                  </span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p style="font-size: 0.85rem; color: #64748b; margin: 0;">No recorded activity events for this user.</p>
    @endif
  </div>
</div>

{{-- Block Account Modal --}}
<div id="block-user-modal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
  <div style="background: #ffffff; border-radius: 12px; max-width: 500px; width: 100%; padding: 1.75rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
    <h3 style="margin: 0 0 0.5rem 0; font-size: 1.2rem; font-weight: 700; color: #991b1b;">
      Block User Account
    </h3>
    <p style="margin: 0 0 1.25rem 0; font-size: 0.85rem; color: #64748b;">
      Blocking <strong>{{ $user->name }}</strong> will terminate active sessions and deny future authentication attempts.
    </p>

    <form method="POST" action="{{ route('admin.users.block', $user) }}">
      @csrf
      <div style="margin-bottom: 1.5rem;">
        <label for="block-reason" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Reason for Blocking <span style="color: #ef4444;">*</span>
        </label>
        <textarea id="block-reason" name="reason" rows="3" required placeholder="Specify why this account is being blocked..." style="width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.6rem 0.75rem; font-size: 0.85rem; box-sizing: border-box;"></textarea>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
        <button type="button" id="modal-block-cancel" class="secondary-button">Cancel</button>
        <button type="submit" class="primary-button" style="background: #dc2626; border-color: #dc2626;">
          Confirm & Block Account
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modal = document.getElementById('block-user-modal');
  const cancelBtn = document.getElementById('modal-block-cancel');

  document.querySelectorAll('.btn-open-block-modal').forEach(function (btn) {
    btn.addEventListener('click', function () {
      modal.style.display = 'flex';
    });
  });

  cancelBtn?.addEventListener('click', function () {
    modal.style.display = 'none';
  });

  modal?.addEventListener('click', function (e) {
    if (e.target === modal) modal.style.display = 'none';
  });
});
</script>
@endsection
