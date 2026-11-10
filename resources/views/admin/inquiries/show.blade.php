@extends('layouts.admin')

@section('title', 'Inquiry ' . $inquiry->reference)

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.inquiries.index') }}" class="back-link">
      &larr; Back to Inquiries Pipeline
    </a>
    <div style="display: flex; align-items: center; gap: 0.75rem; margin-top: 0.25rem;">
      <h1 class="page-heading" style="margin: 0;">{{ $inquiry->reference }}</h1>
      @php
        $statusStyles = [
          'new' => 'background: #e0f2fe; color: #0369a1;',
          'under_review' => 'background: #fef3c7; color: #92400e;',
          'contacted' => 'background: #e0e7ff; color: #4338ca;',
          'in_discussion' => 'background: #f3e8ff; color: #7e22ce;',
          'proposal_sent' => 'background: #fef08a; color: #854d0e;',
          'converted' => 'background: #dcfce7; color: #15803d;',
          'closed' => 'background: #f1f5f9; color: #64748b;',
        ];
      @endphp
      <span class="status-pill" style="{{ $statusStyles[$inquiry->status] ?? '' }}; font-size: 0.85rem; padding: 0.25rem 0.75rem;">
        {{ ucwords(str_replace('_', ' ', $inquiry->status)) }}
      </span>
    </div>
    <p class="page-subheading">Inbound project proposal submitted on {{ $inquiry->created_at->format('M d, Y \a\t h:i A') }}</p>
  </div>

  @if ($inquiry->status !== 'converted')
    <form method="POST" action="{{ route('admin.inquiries.convert', $inquiry) }}" onsubmit="return confirm('Convert this inquiry into a live Client and Project record?');">
      @csrf
      <button type="submit" class="primary-button" style="background: #16a34a; border-color: #16a34a;">
        <x-icon name="check" class="btn-icon" />
        <span>Convert to Project</span>
      </button>
    </form>
  @else
    <span class="status-pill" style="background: #dcfce7; color: #15803d; font-weight: 700;">
      Already Converted to Project
    </span>
  @endif
</div>

<div class="dashboard-split-grid">
  <!-- Left Column: Inquiry Brief & Notes Thread -->
  <div>
    <div class="content-panel" style="margin-bottom: 1.5rem;">
      <div class="panel-header">
        <h2 class="panel-title">Requester Information</h2>
      </div>
      <div class="panel-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
          <div>
            <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Contact Person</div>
            <div style="font-size: 0.95rem; font-weight: 600; color: #1e293b;">{{ $inquiry->name }}</div>
          </div>

          <div>
            <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Organization</div>
            <div style="font-size: 0.95rem; font-weight: 600; color: #1e293b;">{{ $inquiry->organization ?: 'Not specified' }}</div>
          </div>

          <div>
            <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Email Address</div>
            <div>
              <a href="mailto:{{ $inquiry->email }}" style="color: #2563eb; font-size: 0.95rem;">{{ $inquiry->email }}</a>
            </div>
          </div>

          <div>
            <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Telephone</div>
            <div style="font-size: 0.95rem; color: #1e293b;">{{ $inquiry->phone ?: 'Not provided' }}</div>
          </div>

          <div>
            <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Area of Interest</div>
            <div style="font-size: 0.95rem; color: var(--navy-primary); font-weight: 600;">
              {{ $inquiry->service ? $inquiry->service->name : 'General Inbound' }}
            </div>
          </div>

          <div>
            <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Estimated Budget</div>
            <div style="font-size: 0.95rem; color: #1e293b;">{{ $inquiry->budget_range ?: 'Open to discussion' }}</div>
          </div>

          <div>
            <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Target Timeline</div>
            <div style="font-size: 0.95rem; color: #1e293b;">{{ $inquiry->timeline ?: 'Flexible' }}</div>
          </div>

          <div>
            <div style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Inquiry Type</div>
            <div style="font-size: 0.95rem; color: #1e293b; text-transform: capitalize;">{{ $inquiry->type }} Inquiry</div>
          </div>
        </div>

        <div style="margin-top: 1.5rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
          <div style="font-size: 0.78rem; text-transform: uppercase; color: #64748b; font-weight: 700; margin-bottom: 0.5rem;">
            Project Scope & Problem Statement
          </div>
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 1rem; font-size: 0.92rem; line-height: 1.6; color: #334155; white-space: pre-wrap;">{{ $inquiry->description }}</div>
        </div>
      </div>
    </div>

    <!-- Team Discussion & Notes -->
    <div class="content-panel">
      <div class="panel-header">
        <h2 class="panel-title">Internal Team Collaboration Notes</h2>
      </div>
      <div class="panel-body">
        @if ($inquiry->notes->isEmpty())
          <p class="empty-state" style="padding: 1.5rem 0;">No internal notes recorded yet. Add the first scoping note below.</p>
        @else
          <div class="activity-timeline" style="margin-bottom: 2rem;">
            @foreach ($inquiry->notes as $note)
              <div class="activity-item">
                <div class="activity-dot"></div>
                <div class="activity-body">
                  <div class="activity-action" style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span>{{ $note->user ? $note->user->name : 'Staff' }}</span>
                    <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 400;">
                      {{ $note->created_at->diffForHumans() }} ({{ $note->created_at->format('M d, H:i') }})
                    </span>
                  </div>
                  <div style="font-size: 0.88rem; color: #475569; margin-top: 0.25rem; white-space: pre-wrap;">{{ $note->note }}</div>
                </div>
              </div>
            @endforeach
          </div>
        @endif

        <form method="POST" action="{{ route('admin.inquiries.notes.store', $inquiry) }}">
          @csrf
          <div class="form-group">
            <label class="form-label" for="note">Add New Internal Note</label>
            <textarea id="note" name="note" class="form-input" rows="3" placeholder="Record discovery call notes, budget alignments, or technical follow-ups..." required></textarea>
          </div>
          <div class="form-actions" style="margin-top: 1rem; padding-top: 0; border-top: none;">
            <button type="submit" class="secondary-button">
              <x-icon name="add" class="btn-icon" />
              <span>Post Note</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Right Column: Status Pipeline & Tracking Link -->
  <div>
    <div class="content-panel" style="margin-bottom: 1.5rem;">
      <div class="panel-header">
        <h2 class="panel-title">Pipeline Stage & Assignee</h2>
      </div>
      <div class="panel-body">
        <form method="POST" action="{{ route('admin.inquiries.status.update', $inquiry) }}">
          @csrf
          @method('PUT')

          <div class="form-group">
            <label class="form-label" for="status">Stage in Funnel <span class="required-indicator">*</span></label>
            <select id="status" name="status" class="form-input" required>
              @foreach ($statuses as $val => $label)
                <option value="{{ $val }}" {{ $inquiry->status === $val ? 'selected' : '' }}>
                  {{ $label }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="assigned_to">Assigned Lead Engineer / Admin</label>
            <select id="assigned_to" name="assigned_to" class="form-input">
              <option value="">-- Unassigned --</option>
              @foreach ($admins as $adm)
                <option value="{{ $adm->id }}" {{ $inquiry->assigned_to == $adm->id ? 'selected' : '' }}>
                  {{ $adm->name }} ({{ $adm->role->label() }})
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-actions" style="margin-top: 1.25rem; padding-top: 0; border-top: none;">
            <button type="submit" class="primary-button" style="width: 100%;">
              <x-icon name="check" class="btn-icon" />
              <span>Update Pipeline State</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="content-panel">
      <div class="panel-header">
        <h2 class="panel-title">Public Client Tracker</h2>
      </div>
      <div class="panel-body">
        <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5; margin-top: 0;">
          The client can check the current progress and confirmation of their request on the public status tracker using reference:
        </p>
        <div style="background: #f1f5f9; padding: 0.75rem 1rem; border-radius: 6px; font-family: monospace; font-size: 0.95rem; font-weight: 700; color: var(--navy-primary); margin-bottom: 1rem; text-align: center;">
          {{ $inquiry->reference }}
        </div>
        <a href="{{ route('inquiries.status', ['reference' => $inquiry->reference]) }}" target="_blank" class="secondary-button" style="display: block; text-align: center;">
          <x-icon name="open_in_new" class="btn-icon" />
          <span>Open Public Status Page</span>
        </a>
      </div>
    </div>
  </div>
</div>
@endsection
