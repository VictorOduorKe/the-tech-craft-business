@extends('layouts.admin')

@section('title', 'Account Onboarding & Invitations Management')

@section('content')
<div class="monitoring-shell">
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Account Invitations'],
      ]" />
      <h1 class="edit-page-header__title">Account Onboarding & Invitations</h1>
      <p class="edit-page-header__subtitle">
        Issue, track, resend, and revoke secure single-use account onboarding invitations for approved partners, collaborators, volunteers, and staff.
      </p>
    </div>

    <div class="edit-page-header__actions">
      <a href="{{ route('admin.applications.index') }}" class="secondary-button">
        <x-icon name="dashboard" class="btn-icon" />
        <span>View Applications</span>
      </a>
      @if (auth()->user()?->isSuperAdmin())
        <a href="{{ route('admin.users.index') }}" class="primary-button">
          <x-icon name="groups" class="btn-icon" />
          <span>User Management</span>
        </a>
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

  {{-- Onboarding KPI Cards --}}
  <div class="analytics-kpi-grid">
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Total Issued</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(20, 26, 112, 0.08); color: var(--navy-primary);">
          <x-icon name="mail" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($stats['total_issued']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Cumulative invitations</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Pending Activation</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(245, 158, 11, 0.1); color: #d97706;">
          <x-icon name="calendar" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $stats['pending'] > 0 ? '#d97706' : 'var(--navy-primary)' }};">
        {{ number_format($stats['pending']) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Active unexpired tokens</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Accepted Accounts</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(16, 185, 129, 0.1); color: #059669;">
          <x-icon name="check" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: #059669;">
        {{ number_format($stats['accepted']) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Onboarded users</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Awaiting Invite</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(233, 121, 38, 0.1); color: var(--orange);">
          <x-icon name="add" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $stats['awaiting_onboarding'] > 0 ? 'var(--orange)' : 'var(--navy-primary)' }};">
        {{ number_format($stats['awaiting_onboarding']) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Approved applicants ready</span>
      </div>
    </div>
  </div>

  {{-- Section 1: Approved Applicants Awaiting Onboarding --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.25rem;">
      <div>
        <h2 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--navy-primary);">
          Approved Applicants Awaiting Invitation ({{ count($pendingApprovalApps) }})
        </h2>
        <p style="margin: 0.25rem 0 0 0; font-size: 0.82rem; color: #64748b;">
          Approved Partner, Collaborator, and Volunteer submissions ready for single or bulk invitation dispatch.
        </p>
      </div>

      @if ($pendingApprovalApps->isNotEmpty())
        <div>
          <button type="submit" form="bulk-invite-form" class="primary-button" id="btn-bulk-invite" disabled style="opacity: 0.6; cursor: not-allowed;">
            <x-icon name="mail" class="btn-icon" />
            <span id="bulk-invite-label">Send Selected Invitations (0)</span>
          </button>
        </div>
      @endif
    </div>

    @if ($pendingApprovalApps->isNotEmpty())
      <form id="bulk-invite-form" method="POST" action="{{ route('admin.invitations.bulk_send') }}">
        @csrf
        <div style="overflow-x: auto;">
          <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
            <thead>
              <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                <th style="padding: 0.75rem 1rem; width: 40px; text-align: center;">
                  <input type="checkbox" id="select-all-apps" style="cursor: pointer;" />
                </th>
                <th style="padding: 0.75rem 1rem; font-weight: 600; color: #475569;">Applicant Name & Organization</th>
                <th style="padding: 0.75rem 1rem; font-weight: 600; color: #475569;">Category</th>
                <th style="padding: 0.75rem 1rem; font-weight: 600; color: #475569;">Email Address</th>
                <th style="padding: 0.75rem 1rem; font-weight: 600; color: #475569;">Approved On</th>
                <th style="padding: 0.75rem 1rem; font-weight: 600; color: #475569; text-align: right;">Action</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($pendingApprovalApps as $app)
                <tr style="border-bottom: 1px solid #f1f5f9;">
                  <td style="padding: 0.75rem 1rem; text-align: center;">
                    <input type="checkbox" name="application_ids[]" value="{{ $app->id }}" class="app-checkbox" style="cursor: pointer;" />
                  </td>
                  <td style="padding: 0.75rem 1rem;">
                    <div style="font-weight: 600; color: var(--navy-primary);">{{ $app->name }}</div>
                    @if ($app->organization_name)
                      <div style="font-size: 0.78rem; color: #64748b;">{{ $app->organization_name }}</div>
                    @endif
                  </td>
                  <td style="padding: 0.75rem 1rem;">
                    @php
                      $catBadge = match($app->type) {
                        'partner' => ['bg' => '#ede9fe', 'color' => '#6d28d9', 'label' => 'Partner'],
                        'volunteer' => ['bg' => '#fef3c7', 'color' => '#b45309', 'label' => 'Volunteer'],
                        default => ['bg' => '#e0e7ff', 'color' => '#3730a3', 'label' => 'Collaborator'],
                      };
                    @endphp
                    <span class="status-badge" style="background: {{ $catBadge['bg'] }}; color: {{ $catBadge['color'] }}; font-weight: 700; font-size: 0.72rem; text-transform: uppercase;">
                      {{ $catBadge['label'] }}
                    </span>
                  </td>
                  <td style="padding: 0.75rem 1rem; color: #334155; font-family: monospace; font-size: 0.82rem;">
                    {{ $app->email }}
                  </td>
                  <td style="padding: 0.75rem 1rem; color: #64748b; font-size: 0.8rem;">
                    {{ $app->reviewed_at ? $app->reviewed_at->format('M d, Y') : 'Recently' }}
                  </td>
                  <td style="padding: 0.75rem 1rem; text-align: right;">
                    <form action="{{ route('admin.invitations.send') }}" method="POST" style="display: inline;">
                      @csrf
                      <input type="hidden" name="application_id" value="{{ $app->id }}">
                      <button type="submit" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.78rem;">
                        <x-icon name="mail" class="btn-icon" style="width: 13px; height: 13px;" />
                        <span>Send Invitation</span>
                      </button>
                    </form>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </form>
    @else
      <div style="text-align: center; padding: 2rem 1rem; color: #64748b;">
        <div style="font-size: 1.75rem; margin-bottom: 0.5rem;">✓</div>
        <div style="font-weight: 600; color: var(--navy-primary);">All Approved Applicants Have Been Invited</div>
        <p style="font-size: 0.85rem; margin-top: 0.25rem;">
          No approved applications are currently pending account invitation dispatch.
        </p>
      </div>
    @endif
  </div>

  {{-- Section 2: Active & Historical Invitations --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.25rem;">
      <div>
        <h2 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--navy-primary);">
          Invitation Audit Trail & History ({{ $invitations->total() }})
        </h2>
        <p style="margin: 0.25rem 0 0 0; font-size: 0.82rem; color: #64748b;">
          Single-use cryptographic onboarding tokens issued with expiry, acceptance, and revocation status.
        </p>
      </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.invitations.index') }}" style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: flex-end; margin-bottom: 1.25rem; background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0;">
      <div style="flex: 2; min-width: 200px;">
        <label for="inv-search" style="display: block; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Applicant Name or Email
        </label>
        <input type="text" id="inv-search" name="search" value="{{ request('search') }}" placeholder="Search by name or email..." class="form-input" style="width: 100%; height: 36px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;" />
      </div>

      <div style="flex: 1; min-width: 130px;">
        <label for="inv-status" style="display: block; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Status
        </label>
        <select id="inv-status" name="status" class="form-select" style="width: 100%; height: 36px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;">
          <option value="">All Statuses</option>
          <option value="pending" @selected(request('status') === 'pending')>Pending</option>
          <option value="accepted" @selected(request('status') === 'accepted')>Accepted</option>
          <option value="expired" @selected(request('status') === 'expired')>Expired</option>
          <option value="revoked" @selected(request('status') === 'revoked')>Revoked</option>
        </select>
      </div>

      <div style="flex: 1; min-width: 140px;">
        <label for="inv-cat" style="display: block; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Category
        </label>
        <select id="inv-cat" name="category" class="form-select" style="width: 100%; height: 36px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;">
          <option value="">All Categories</option>
          <option value="collaborator" @selected(request('category') === 'collaborator')>Technical Collaborator</option>
          <option value="partner" @selected(request('category') === 'partner')>Business Partner</option>
          <option value="volunteer" @selected(request('category') === 'volunteer')>Community Volunteer</option>
          <option value="staff" @selected(request('category') === 'staff')>Platform Staff</option>
        </select>
      </div>

      <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="primary-button" style="height: 36px; padding: 0 1.25rem;">Filter</button>
        <a href="{{ route('admin.invitations.index') }}" class="secondary-button" style="height: 36px; padding: 0 1rem;">Reset</a>
      </div>
    </form>

    {{-- Invitations Table --}}
    <div style="overflow-x: auto;">
      <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
        <thead>
          <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Recipient</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Category</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Status</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Invited By</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569;">Expires / Accepted</th>
            <th style="padding: 0.85rem 1rem; font-weight: 600; color: #475569; text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($invitations as $inv)
            @php
              $isPending = $inv->isPending();
              $statusBadge = match($inv->status) {
                'accepted' => ['bg' => '#d1fae5', 'color' => '#065f46', 'label' => 'Accepted'],
                'revoked' => ['bg' => '#fee2e2', 'color' => '#991b1b', 'label' => 'Revoked'],
                'expired' => ['bg' => '#f1f5f9', 'color' => '#475569', 'label' => 'Expired'],
                default => $inv->isExpired()
                  ? ['bg' => '#f1f5f9', 'color' => '#475569', 'label' => 'Expired']
                  : ['bg' => '#fef3c7', 'color' => '#92400e', 'label' => 'Pending'],
              };
            @endphp
            <tr style="border-bottom: 1px solid #f1f5f9;">
              <td style="padding: 0.85rem 1rem;">
                <div style="font-weight: 600; color: var(--navy-primary);">{{ $inv->name }}</div>
                <div style="font-size: 0.78rem; color: #64748b; font-family: monospace;">{{ $inv->email }}</div>
              </td>

              <td style="padding: 0.85rem 1rem;">
                <span class="status-badge" style="background: #e2e8f0; color: #334155; font-size: 0.72rem; font-weight: 600;">
                  {{ $inv->categoryLabel() }}
                </span>
              </td>

              <td style="padding: 0.85rem 1rem;">
                <span class="status-badge" style="background: {{ $statusBadge['bg'] }}; color: {{ $statusBadge['color'] }}; font-weight: 700; font-size: 0.72rem; text-transform: uppercase;">
                  {{ $statusBadge['label'] }}
                </span>
              </td>

              <td style="padding: 0.85rem 1rem; color: #64748b; font-size: 0.8rem;">
                {{ $inv->sender?->name ?? 'System' }}
              </td>

              <td style="padding: 0.85rem 1rem; font-size: 0.8rem; color: #64748b;">
                @if ($inv->isAccepted())
                  <div style="color: #059669; font-weight: 600;">Activated</div>
                  <div>{{ $inv->accepted_at?->format('M d, Y H:i') }}</div>
                @elseif ($inv->isRevoked())
                  <div style="color: #dc2626;">Revoked</div>
                  <div>{{ $inv->revoked_at?->format('M d, Y') }}</div>
                @elseif ($inv->isExpired())
                  <div style="color: #94a3b8;">Expired</div>
                  <div>{{ $inv->expires_at->diffForHumans() }}</div>
                @else
                  <div style="color: #d97706; font-weight: 600;">Expires {{ $inv->expires_at->diffForHumans() }}</div>
                  <div>{{ $inv->expires_at->format('M d, H:i') }}</div>
                @endif
              </td>

              <td style="padding: 0.85rem 1rem; text-align: right; white-space: nowrap;">
                <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                  @if (!$inv->isAccepted())
                    {{-- Resend invitation button --}}
                    <form action="{{ route('admin.invitations.resend', $inv) }}" method="POST" style="display: inline;" onsubmit="return confirm('Generate and email a fresh invitation token?');">
                      @csrf
                      <button type="submit" class="secondary-button" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;">
                        <x-icon name="mail" class="btn-icon" style="width: 12px; height: 12px;" />
                        <span>Resend</span>
                      </button>
                    </form>
                  @endif

                  @if ($isPending)
                    {{-- Revoke invitation button --}}
                    <form action="{{ route('admin.invitations.revoke', $inv) }}" method="POST" style="display: inline;" onsubmit="return confirm('Revoke this pending invitation token?');">
                      @csrf
                      <button type="submit" class="secondary-button" style="padding: 0.3rem 0.6rem; font-size: 0.75rem; color: #dc2626; border-color: #fee2e2;">
                        <x-icon name="trash" class="btn-icon" style="width: 12px; height: 12px;" />
                        <span>Revoke</span>
                      </button>
                    </form>
                  @endif

                  @if ($inv->user_id && auth()->user()?->isSuperAdmin())
                    <a href="{{ route('admin.users.show', $inv->user_id) }}" class="secondary-button" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" title="View User Account">
                      <x-icon name="person" class="btn-icon" style="width: 12px; height: 12px;" />
                      <span>User</span>
                    </a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="padding: 3rem 1rem; text-align: center; color: #64748b;">
                <div style="font-size: 1.75rem; margin-bottom: 0.5rem;">📫</div>
                <div style="font-weight: 600; color: var(--navy-primary);">No Invitations Match Filter Criteria</div>
                <p style="font-size: 0.85rem; margin-top: 0.25rem;">
                  Issued account onboarding invitations will appear in this audit log.
                </p>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($invitations->hasPages())
      <div style="padding: 1rem 1.25rem; border-top: 1px solid #e2e8f0; background: #f8fafc;">
        {{ $invitations->links() }}
      </div>
    @endif
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const selectAll = document.getElementById('select-all-apps');
  const checkboxes = document.querySelectorAll('.app-checkbox');
  const bulkBtn = document.getElementById('btn-bulk-invite');
  const bulkLabel = document.getElementById('bulk-invite-label');

  function updateBulkState() {
    const checked = document.querySelectorAll('.app-checkbox:checked').length;
    if (bulkBtn && bulkLabel) {
      if (checked > 0) {
        bulkBtn.disabled = false;
        bulkBtn.style.opacity = '1';
        bulkBtn.style.cursor = 'pointer';
        bulkLabel.textContent = 'Send Selected Invitations (' + checked + ')';
      } else {
        bulkBtn.disabled = true;
        bulkBtn.style.opacity = '0.6';
        bulkBtn.style.cursor = 'not-allowed';
        bulkLabel.textContent = 'Send Selected Invitations (0)';
      }
    }
  }

  selectAll?.addEventListener('change', function () {
    checkboxes.forEach(function (cb) {
      cb.checked = selectAll.checked;
    });
    updateBulkState();
  });

  checkboxes.forEach(function (cb) {
    cb.addEventListener('change', updateBulkState);
  });
});
</script>
@endsection
