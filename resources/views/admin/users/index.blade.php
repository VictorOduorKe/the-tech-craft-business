@extends('layouts.admin')

@section('title', 'Centralized User Directory & Access Management')

@section('content')
<div class="monitoring-shell">
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'User Management'],
      ]" />
      <h1 class="edit-page-header__title">Centralized User Management</h1>
      <p class="edit-page-header__subtitle">
        Super Admin authority for system permissions, role delegations, account security states, blocking controls, and password resets.
      </p>
    </div>

    <div class="edit-page-header__actions">
      <a href="{{ route('admin.invitations.index') }}" class="secondary-button">
        <x-icon name="mail" class="btn-icon" />
        <span>Manage Invitations</span>
      </a>
      <a href="#invite-staff-panel" class="primary-button">
        <x-icon name="add" class="btn-icon" />
        <span>Invite Staff</span>
      </a>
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

  {{-- User Statistics Cards --}}
  <div class="analytics-kpi-grid">
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Total Accounts</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(20, 26, 112, 0.08); color: var(--navy-primary);">
          <x-icon name="groups" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($stats['total_users']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Platform accounts</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Active Accounts</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(16, 185, 129, 0.1); color: #059669;">
          <x-icon name="check" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: #059669;">{{ number_format($stats['active_users']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Can authenticate</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Blocked / Suspended</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(239, 68, 68, 0.1); color: #dc2626;">
          <x-icon name="warning" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $stats['blocked_users'] > 0 ? '#dc2626' : 'var(--navy-primary)' }};">
        {{ number_format($stats['blocked_users']) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Access denied</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Pending Onboarding</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(245, 158, 11, 0.1); color: #d97706;">
          <x-icon name="calendar" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $stats['pending_invitation'] > 0 ? '#d97706' : 'var(--navy-primary)' }};">
        {{ number_format($stats['pending_invitation']) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Awaiting password</span>
      </div>
    </div>
  </div>

  {{-- Filters Bar --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.25rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <form method="GET" action="{{ route('admin.users.index') }}" style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: flex-end;">
      <div style="flex: 2; min-width: 220px;">
        <label for="usr-search" style="display: block; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Search User
        </label>
        <input type="text" id="usr-search" name="search" value="{{ request('search') }}" placeholder="Search by name or email..." class="form-input" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;" />
      </div>

      <div style="flex: 1; min-width: 140px;">
        <label for="usr-role" style="display: block; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Account Role
        </label>
        <select id="usr-role" name="role" class="form-select" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;">
          <option value="">All Roles</option>
          @foreach ($roles as $r)
            <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
          @endforeach
        </select>
      </div>

      <div style="flex: 1; min-width: 140px;">
        <label for="usr-status" style="display: block; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Account Status
        </label>
        <select id="usr-status" name="status" class="form-select" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;">
          <option value="">All Statuses</option>
          <option value="active" @selected(request('status') === 'active')>Active</option>
          <option value="blocked" @selected(request('status') === 'blocked')>Blocked / Suspended</option>
          <option value="pending_invitation" @selected(request('status') === 'pending_invitation')>Pending Invitation</option>
          <option value="deleted" @selected(request('status') === 'deleted')>Deleted (Archived)</option>
        </select>
      </div>

      <div style="flex: 1; min-width: 140px;">
        <label for="usr-ver" style="display: block; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Email Verified
        </label>
        <select id="usr-ver" name="verified" class="form-select" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;">
          <option value="">All</option>
          <option value="verified" @selected(request('verified') === 'verified')>Verified</option>
          <option value="unverified" @selected(request('verified') === 'unverified')>Unverified</option>
        </select>
      </div>

      <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="primary-button" style="height: 38px; padding: 0 1.25rem;">Filter</button>
        <a href="{{ route('admin.users.index') }}" class="secondary-button" style="height: 38px; padding: 0 1rem;">Reset</a>
      </div>
    </form>
  </div>

  {{-- Users Table --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <div style="overflow-x: auto;">
      <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
        <thead>
          <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">User Identity</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Role</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Status</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Email Verified</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Registered</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Last Login</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569; text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($users as $u)
            @php
              $isTrashed = $u->trashed();
              $isBlocked = $u->isBlocked();
              $isActive = $u->status === \App\Enums\UserStatus::ACTIVE && !$isTrashed;
              $isSuperAdmin = $u->isSuperAdmin();

              $roleBadge = match($u->role) {
                \App\Enums\UserRole::SUPER_ADMIN => ['bg' => '#ede9fe', 'color' => '#6d28d9'],
                \App\Enums\UserRole::ADMIN => ['bg' => '#e0f2fe', 'color' => '#0369a1'],
                \App\Enums\UserRole::PARTNER => ['bg' => '#fef3c7', 'color' => '#b45309'],
                \App\Enums\UserRole::VOLUNTEER => ['bg' => '#f1f5f9', 'color' => '#475569'],
                default => ['bg' => '#e0e7ff', 'color' => '#3730a3'],
              };
            @endphp
            <tr style="border-bottom: 1px solid #f1f5f9; background: {{ $isTrashed ? '#fff1f2' : ($isBlocked ? '#fef2f2' : 'transparent') }};">
              <td style="padding: 0.85rem 1rem;">
                <div style="font-weight: 700; color: var(--navy-primary);">
                  <a href="{{ route('admin.users.show', $u) }}" style="color: inherit; text-decoration: none;">
                    {{ $u->name }}
                  </a>
                  @if ($u->id === auth()->id())
                    <span style="font-size: 0.7rem; color: #64748b; font-weight: 500;">(You)</span>
                  @endif
                </div>
                <div style="font-size: 0.78rem; color: #64748b; font-family: monospace;">{{ $u->email }}</div>
                @if ($u->phone)
                  <div style="font-size: 0.72rem; color: #94a3b8;">{{ $u->phone }}</div>
                @endif
              </td>

              <td style="padding: 0.85rem 1rem;">
                <span class="status-badge" style="background: {{ $roleBadge['bg'] }}; color: {{ $roleBadge['color'] }}; font-weight: 700; font-size: 0.72rem;">
                  {{ $u->role->label() }}
                </span>
              </td>

              <td style="padding: 0.85rem 1rem;">
                @if ($isTrashed)
                  <span class="status-badge" style="background: #f1f5f9; color: #64748b; font-weight: 700; font-size: 0.72rem;">
                    DELETED
                  </span>
                @elseif ($isBlocked)
                  <span class="status-badge" style="background: #fee2e2; color: #991b1b; font-weight: 700; font-size: 0.72rem;">
                    BLOCKED
                  </span>
                @elseif ($u->status === \App\Enums\UserStatus::PENDING_INVITATION)
                  <span class="status-badge" style="background: #fef3c7; color: #92400e; font-weight: 700; font-size: 0.72rem;">
                    PENDING INVITE
                  </span>
                @else
                  <span class="status-badge" style="background: #d1fae5; color: #065f46; font-weight: 700; font-size: 0.72rem;">
                    ACTIVE
                  </span>
                @endif
              </td>

              <td style="padding: 0.85rem 1rem; font-size: 0.8rem;">
                @if ($u->email_verified_at)
                  <span style="color: #059669; font-weight: 600;">✓ Verified</span>
                @else
                  <span style="color: #94a3b8;">Unverified</span>
                @endif
              </td>

              <td style="padding: 0.85rem 1rem; color: #64748b; font-size: 0.8rem; white-space: nowrap;">
                {{ $u->created_at ? $u->created_at->format('M d, Y') : '—' }}
              </td>

              <td style="padding: 0.85rem 1rem; color: #64748b; font-size: 0.8rem; white-space: nowrap;">
                @if ($u->last_login_at)
                  <div>{{ $u->last_login_at->format('M d, H:i') }}</div>
                  <div style="font-size: 0.72rem; color: #94a3b8;">{{ $u->last_login_at->diffForHumans() }}</div>
                @else
                  <span style="color: #94a3b8;">Never</span>
                @endif
              </td>

              <td style="padding: 0.85rem 1rem; text-align: right; white-space: nowrap;">
                <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                  <a href="{{ route('admin.users.show', $u) }}" class="secondary-button" style="padding: 0.3rem 0.55rem; font-size: 0.75rem;" title="View Details">
                    <x-icon name="search" class="btn-icon" style="width: 12px; height: 12px;" />
                    <span>View</span>
                  </a>

                  <a href="{{ route('admin.users.edit', $u) }}" class="secondary-button" style="padding: 0.3rem 0.55rem; font-size: 0.75rem;" title="Edit Role & Permissions">
                    <x-icon name="edit" class="btn-icon" style="width: 12px; height: 12px;" />
                    <span>Role</span>
                  </a>

                  @if ($isTrashed)
                    <form action="{{ route('admin.users.restore', $u->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Restore this user account?');">
                      @csrf
                      <button type="submit" class="secondary-button" style="padding: 0.3rem 0.55rem; font-size: 0.75rem; color: #059669; border-color: #a7f3d0;" title="Restore Account">
                        <x-icon name="check" class="btn-icon" style="width: 12px; height: 12px;" />
                        <span>Restore</span>
                      </button>
                    </form>
                  @else
                    @if ($isBlocked)
                      <form action="{{ route('admin.users.unblock', $u) }}" method="POST" style="display: inline;" onsubmit="return confirm('Restore access and unblock {{ $u->name }}?');">
                        @csrf
                        <button type="submit" class="secondary-button" style="padding: 0.3rem 0.55rem; font-size: 0.75rem; color: #059669; border-color: #a7f3d0;" title="Unblock Account">
                          <x-icon name="check" class="btn-icon" style="width: 12px; height: 12px;" />
                          <span>Unblock</span>
                        </button>
                      </form>
                    @elseif ($u->id !== auth()->id() && !$isSuperAdmin)
                      <button type="button" class="secondary-button btn-open-block-modal" data-user-id="{{ $u->id }}" data-user-name="{{ $u->name }}" style="padding: 0.3rem 0.55rem; font-size: 0.75rem; color: #dc2626; border-color: #fee2e2;" title="Block Account">
                        <x-icon name="warning" class="btn-icon" style="width: 12px; height: 12px;" />
                        <span>Block</span>
                      </button>
                    @endif

                    @if (!$isBlocked)
                      <form action="{{ route('admin.users.reset_password', $u) }}" method="POST" style="display: inline;" onsubmit="return confirm('Dispatch password reset link to {{ $u->email }}?');">
                        @csrf
                        <button type="submit" class="secondary-button" style="padding: 0.3rem 0.45rem; font-size: 0.75rem;" title="Initiate Password Reset">
                          <x-icon name="settings" class="btn-icon" style="width: 12px; height: 12px;" />
                        </button>
                      </form>
                    @endif

                    @if ($u->id !== auth()->id() && !$isSuperAdmin)
                      <form action="{{ route('admin.users.destroy', $u) }}" method="POST" style="display: inline;" onsubmit="return confirm('Soft-delete account for {{ $u->name }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="secondary-button" style="padding: 0.3rem 0.45rem; color: #dc2626; border-color: #fee2e2;" title="Delete Account">
                          <x-icon name="trash" class="btn-icon" style="width: 12px; height: 12px;" />
                        </button>
                      </form>
                    @endif
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="padding: 3rem 1rem; text-align: center; color: #64748b;">
                <div style="font-size: 1.75rem; margin-bottom: 0.5rem;">👥</div>
                <div style="font-weight: 600; color: var(--navy-primary);">No User Accounts Match Your Filters</div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($users->hasPages())
      <div style="padding: 1rem 1.25rem; border-top: 1px solid #e2e8f0; background: #f8fafc;">
        {{ $users->links() }}
      </div>
    @endif
  </div>

  {{-- Invite Platform Staff Panel --}}
  <div id="invite-staff-panel" class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.75rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <h3 style="margin: 0 0 0.25rem 0; font-size: 1.15rem; font-weight: 700; color: var(--navy-primary);">
      Invite Internal Platform Staff
    </h3>
    <p style="margin: 0 0 1.25rem 0; font-size: 0.85rem; color: #64748b;">
      Issue an onboarding invitation to a new technical administrator or staff member. The recipient will receive a secure activation link to set their own credentials.
    </p>

    <form method="POST" action="{{ route('admin.users.store') }}" style="max-width: 600px;">
      @csrf

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="name" class="form-label" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Staff Member Full Name <span class="required-indicator" style="color: #ef4444;">*</span>
        </label>
        <input type="text" id="name" name="name" class="form-input" placeholder="e.g. Victor Omondi" required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.88rem;" />
      </div>

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="email" class="form-label" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Corporate Email Address <span class="required-indicator" style="color: #ef4444;">*</span>
        </label>
        <input type="email" id="email" name="email" class="form-input" placeholder="e.g. victor@thetechcraft.co.ke" required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.88rem;" />
      </div>

      <div class="form-group" style="margin-bottom: 1.5rem;">
        <label for="role" class="form-label" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Administrative Role <span class="required-indicator" style="color: #ef4444;">*</span>
        </label>
        <select id="role" name="role" class="form-select" required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.88rem;">
          <option value="admin">Platform Administrator (Operations & Content)</option>
          <option value="super_admin">Super Administrator (Full Diagnostics, Roles & Users)</option>
        </select>
      </div>

      <button type="submit" class="primary-button" style="height: 42px; padding: 0 1.5rem;">
        <x-icon name="mail" class="btn-icon" />
        <span>Issue Staff Invitation</span>
      </button>
    </form>
  </div>
</div>

{{-- Block Account Modal --}}
<div id="block-user-modal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
  <div style="background: #ffffff; border-radius: 12px; max-width: 500px; width: 100%; padding: 1.75rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
    <h3 style="margin: 0 0 0.5rem 0; font-size: 1.2rem; font-weight: 700; color: #991b1b;">
      Block User Account
    </h3>
    <p style="margin: 0 0 1.25rem 0; font-size: 0.85rem; color: #64748b;">
      Blocking <strong id="modal-block-username"></strong> will revoke all active sessions, invalidate remember-me tokens, and prevent future authentication.
    </p>

    <form id="modal-block-form" method="POST" action="">
      @csrf
      <div style="margin-bottom: 1.5rem;">
        <label for="block-reason" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Reason for Blocking <span style="color: #ef4444;">*</span>
        </label>
        <textarea id="block-reason" name="reason" rows="3" required placeholder="Specify why this account is being blocked (security violation, terms breach, etc.)..." style="width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.6rem 0.75rem; font-size: 0.85rem; box-sizing: border-box;"></textarea>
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
  const form = document.getElementById('modal-block-form');
  const usernameSpan = document.getElementById('modal-block-username');
  const cancelBtn = document.getElementById('modal-block-cancel');

  document.querySelectorAll('.btn-open-block-modal').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const userId = this.dataset.userId;
      const userName = this.dataset.userName;
      usernameSpan.textContent = userName;
      form.action = '/admin/users/' + userId + '/block';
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
