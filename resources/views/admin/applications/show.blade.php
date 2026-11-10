@extends('layouts.admin')

@section('title', 'Application Review - ' . $application->name)

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.applications.index') }}" class="back-link">
      &larr; Back to Applications
    </a>
    <div style="display: flex; align-items: center; gap: 0.75rem; margin-top: 0.25rem;">
      <h1 class="page-heading" style="margin: 0;">{{ $application->name }}</h1>
      <span class="status-pill" style="background: {{ $application->type === 'collaborator' ? '#e0f2fe; color: #0369a1;' : '#fef3c7; color: #92400e;' }}; font-size: 0.85rem; padding: 0.25rem 0.75rem;">
        {{ $application->type === 'collaborator' ? 'Technical Collaborator Application' : 'Business Partner Application' }}
      </span>
      <span class="status-pill" style="font-size: 0.85rem; padding: 0.25rem 0.75rem; background: {{ $application->status === 'approved' ? '#dcfce7; color: #15803d;' : ($application->status === 'rejected' ? '#fee2e2; color: #991b1b;' : ($application->status === 'under_review' ? '#e0e7ff; color: #4338ca;' : '#fef3c7; color: #92400e;')) }}">
        {{ ucfirst(str_replace('_', ' ', $application->status)) }}
      </span>
    </div>
    <p class="page-subheading">Received on {{ $application->created_at->format('M d, Y \a\t h:i A') }}</p>
  </div>
</div>

<div class="dashboard-split-grid">
  <!-- Left Column: Dossier -->
  <div class="content-panel">
    <div class="panel-header">
      <h2 class="panel-title">Application Dossier</h2>
    </div>
    <div class="panel-body">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div>
          <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Full Name</div>
          <div style="font-size: 0.95rem; font-weight: 600; color: #1e293b;">{{ $application->name }}</div>
        </div>

        <div>
          <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Email Address</div>
          <div>
            <a href="mailto:{{ $application->email }}" style="color: #2563eb; font-size: 0.95rem;">{{ $application->email }}</a>
          </div>
        </div>

        <div>
          <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Telephone</div>
          <div style="font-size: 0.95rem; color: #1e293b;">{{ $application->phone ?: 'Not provided' }}</div>
        </div>

        <div>
          <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Organization</div>
          <div style="font-size: 0.95rem; font-weight: 600; color: #1e293b;">{{ $application->organization_name ?: 'Independent Specialist' }}</div>
        </div>

        <div>
          <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Website / Portfolio</div>
          <div>
            @if ($application->website_or_portfolio)
              <a href="{{ $application->website_or_portfolio }}" target="_blank" rel="noopener" style="color: #2563eb; font-size: 0.95rem;">
                {{ $application->website_or_portfolio }} &nearr;
              </a>
            @else
              <span style="color: #64748b; font-size: 0.95rem;">None provided</span>
            @endif
          </div>
        </div>

        <div>
          <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Skills / Domain Focus</div>
          <div style="font-size: 0.95rem; color: var(--navy-primary); font-weight: 600;">
            {{ $application->skills_or_services ?: 'Full-stack' }}
          </div>
        </div>
      </div>

      <div style="border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
        <div style="font-size: 0.78rem; text-transform: uppercase; color: #64748b; font-weight: 700; margin-bottom: 0.5rem;">
          Applicant Statement / Pitch
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 1.2rem; font-size: 0.92rem; line-height: 1.6; color: #334155; white-space: pre-wrap;">{{ $application->message }}</div>
      </div>

      @if ($application->reviewed_by)
        <div style="margin-top: 1.5rem; background: #f1f5f9; padding: 1rem; border-radius: 6px; font-size: 0.85rem; color: #475569;">
          <strong>Review Record:</strong> Reviewed by {{ $application->reviewer ? $application->reviewer->name : 'Staff' }} on {{ $application->reviewed_at?->format('M d, Y') ?? $application->updated_at->format('M d, Y') }}.
          @if ($application->admin_notes)
            <div style="margin-top: 0.35rem; font-style: italic;">"{{ $application->admin_notes }}"</div>
          @endif
        </div>
      @endif

      {{-- Activity Logs / History --}}
      @if (isset($history) && $history->isNotEmpty())
        <div style="margin-top: 1.5rem; border-top: 1px solid #e2e8f0; padding-top: 1.25rem;">
          <h4 style="font-size: 0.95rem; font-weight: 700; color: #0f172a; margin-bottom: 0.75rem;">Audit Trail & Event History</h4>
          <ul style="list-style: none; padding: 0; margin: 0;">
            @foreach ($history as $h)
              <li style="padding: 8px 10px; background: #f8fafc; border-radius: 4px; margin-bottom: 6px; font-size: 0.85rem; display: flex; justify-content: space-between;">
                <span><strong>{{ $h->action }}</strong> by {{ $h->user?->name ?? 'System' }}</span>
                <span style="color: #64748b;">{{ $h->created_at->format('Y-m-d H:i') }}</span>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
    </div>
  </div>

  <!-- Right Column: Decision Actions -->
  <div>
    @if (in_array($application->status, ['pending', 'under_review']))
      {{-- Approve --}}
      <div class="content-panel" style="margin-bottom: 1.5rem;">
        <div class="panel-header">
          <h2 class="panel-title">Approve & Issue Invitation</h2>
        </div>
        <div class="panel-body">
          <p style="font-size: 0.88rem; color: #475569; line-height: 1.5; margin-top: 0;">
            Approving this application will create a user account in <strong>Pending Invitation</strong> status and count toward capacity.
          </p>

          <form method="POST" action="{{ route('admin.applications.approve', $application) }}" onsubmit="return confirm('Approve this application and issue invitation?');">
            @csrf
            <div class="form-group">
              <label class="form-label" for="admin_notes">Internal Approval Notes</label>
              <textarea id="admin_notes" name="admin_notes" class="form-input" rows="2" placeholder="e.g. Approved based on verified systems engineering expertise."></textarea>
            </div>

            <button type="submit" class="primary-button" style="width: 100%; background: #16a34a; border-color: #16a34a;">
              <x-icon name="check" class="btn-icon" />
              <span>Approve & Generate Invite</span>
            </button>
          </form>
        </div>
      </div>

      {{-- Mark Under Review --}}
      @if ($application->status === 'pending')
        <div class="content-panel" style="margin-bottom: 1.5rem;">
          <div class="panel-header">
            <h2 class="panel-title">Mark Under Review</h2>
          </div>
          <div class="panel-body">
            <form method="POST" action="{{ route('admin.applications.under_review', $application) }}">
              @csrf
              <button type="submit" class="secondary-button" style="width: 100%;">
                <x-icon name="folder" class="btn-icon" />
                <span>Move to Under Review</span>
              </button>
            </form>
          </div>
        </div>
      @endif

      {{-- Decline --}}
      <div class="content-panel" style="margin-bottom: 1.5rem;">
        <div class="panel-header">
          <h2 class="panel-title">Decline Application</h2>
        </div>
        <div class="panel-body">
          <form method="POST" action="{{ route('admin.applications.reject', $application) }}" onsubmit="return confirm('Decline this application?');">
            @csrf
            <div class="form-group">
              <label class="form-label" for="reject_notes">Reason / Internal Note</label>
              <textarea id="reject_notes" name="admin_notes" class="form-input" rows="2" placeholder="e.g. Outside our current architectural focus."></textarea>
            </div>

            <div class="form-actions" style="margin-top: 1rem; padding-top: 0; border-top: none;">
              <button type="submit" class="secondary-button" style="width: 100%; color: #dc2626; border-color: #fca5a5;">
                <x-icon name="close" class="btn-icon" />
                <span>Decline Application</span>
              </button>
            </div>
          </form>
        </div>
      </div>

      {{-- Withdraw --}}
      <div class="content-panel">
        <div class="panel-header">
          <h2 class="panel-title">Mark as Withdrawn</h2>
        </div>
        <div class="panel-body">
          <form method="POST" action="{{ route('admin.applications.withdraw', $application) }}" onsubmit="return confirm('Mark this application as withdrawn?');">
            @csrf
            <button type="submit" class="secondary-button" style="width: 100%; color: #64748b;">
              <span>Mark as Withdrawn</span>
            </button>
          </form>
        </div>
      </div>
    @else
      <div class="content-panel" style="margin-bottom: 1.5rem;">
        <div class="panel-header">
          <h2 class="panel-title">Decision Concluded</h2>
        </div>
        <div class="panel-body">
          <p style="color: #475569; font-size: 0.9rem; margin: 0;">
            This application is currently marked as <strong>{{ ucfirst(str_replace('_', ' ', $application->status)) }}</strong>.
          </p>
        </div>
      </div>

      {{-- Account Invitation Status for Approved Applications --}}
      @if ($application->status === 'approved')
        <div class="content-panel" style="margin-bottom: 1.5rem;">
          <div class="panel-header">
            <h2 class="panel-title">Account Invitation Status</h2>
          </div>
          <div class="panel-body">
            @php $invite = $application->latestInvitation; @endphp
            @if ($invite)
              <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                <span class="status-pill status-pill--{{ $invite->status->value }}">
                  {{ $invite->status->label() }}
                </span>
                <span style="font-size: 0.8rem; color: #64748b;">
                  Expires: {{ $invite->expires_at->format('M d, Y H:i') }}
                </span>
              </div>
              <p style="font-size: 0.85rem; color: #475569; margin-bottom: 1rem;">
                Recipient: <strong>{{ $invite->email }}</strong><br>
                Invited By: {{ $invite->inviter?->name ?? 'System' }} on {{ $invite->created_at->format('M d, Y') }}
              </p>

              @if ($invite->status === \App\Enums\InvitationStatus::PENDING)
                <div style="display: flex; gap: 0.5rem;">
                  <form method="POST" action="{{ route('admin.invitations.resend', $invite) }}" style="flex: 1;">
                    @csrf
                    <button type="submit" class="secondary-button" style="width: 100%; font-size: 0.85rem;">
                      <x-icon name="mail" class="btn-icon" />
                      <span>Resend</span>
                    </button>
                  </form>
                  <form method="POST" action="{{ route('admin.invitations.revoke', $invite) }}" onsubmit="return confirm('Revoke this invitation?');">
                    @csrf
                    <button type="submit" class="secondary-button" style="color: #dc2626; border-color: #fca5a5; font-size: 0.85rem;">
                      <x-icon name="close" class="btn-icon" />
                      <span>Revoke</span>
                    </button>
                  </form>
                </div>
              @elseif ($invite->status === \App\Enums\InvitationStatus::ACCEPTED)
                <div style="padding: 0.75rem; background: #ecfdf5; border-radius: 6px; font-size: 0.85rem; color: #065f46;">
                  ✓ Account activated on {{ $invite->accepted_at?->format('M d, Y H:i') }}
                  @if ($invite->user)
                    <div style="margin-top: 0.35rem;">
                      <a href="{{ route('admin.users.show', $invite->user) }}" style="font-weight: 600; color: #047857; text-decoration: underline;">View User Account &rarr;</a>
                    </div>
                  @endif
                </div>
              @else
                <form method="POST" action="{{ route('admin.invitations.send', $application) }}">
                  @csrf
                  <button type="submit" class="primary-button" style="width: 100%; font-size: 0.85rem;">
                    <x-icon name="mail" class="btn-icon" />
                    <span>Send New Invitation</span>
                  </button>
                </form>
              @endif
            @else
              <p style="font-size: 0.88rem; color: #475569; margin-bottom: 1rem;">
                This application has been approved, but an invitation has not been issued yet.
              </p>
              <form method="POST" action="{{ route('admin.invitations.send', $application) }}">
                @csrf
                <button type="submit" class="primary-button" style="width: 100%; font-size: 0.85rem;">
                  <x-icon name="mail" class="btn-icon" />
                  <span>Send Invitation Email</span>
                </button>
              </form>
            @endif
          </div>
        </div>
      @endif

      {{-- Update Internal Notes --}}
      <div class="content-panel">
        <div class="panel-header">
          <h2 class="panel-title">Update Internal Notes</h2>
        </div>
        <div class="panel-body">
          <form method="POST" action="{{ route('admin.applications.notes.update', $application) }}">
            @csrf
            @method('PUT')
            <div class="form-group">
              <label class="form-label" for="update_notes">Internal Admin Notes</label>
              <textarea id="update_notes" name="admin_notes" class="form-input" rows="3">{{ old('admin_notes', $application->admin_notes) }}</textarea>
            </div>
            <div class="form-actions" style="margin-top: 1rem; padding-top: 0; border-top: none;">
              <button type="submit" class="secondary-button" style="width: 100%;">
                <span>Update Notes</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    @endif
  </div>
</div>
@endsection
