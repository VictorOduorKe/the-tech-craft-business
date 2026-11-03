@extends('layouts.app')

@section('title', 'Track Inquiry Status | TheTechCraft')
@section('description', 'Check the progress, evaluation status, and review notes for your submitted TheTechCraft project inquiry.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <span class="page-kicker">Inquiry Tracking</span>
    <h1 class="page-title">Track Inquiry Status</h1>
    <p class="page-description">Enter your unique tracking reference code (e.g. INQ-2026-XXXX) to inspect current review progress.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--narrow">
    <div class="form-card">
      <form method="GET" action="{{ route('inquiries.status') }}" class="inquiry-lookup-form">
        <div class="form-group">
          <label for="ref" class="form-label">Inquiry Reference Code</label>
          <div class="lookup-input-group">
            <input
              type="text"
              id="ref"
              name="ref"
              value="{{ old('ref', $reference) }}"
              required
              class="form-input"
              placeholder="e.g. INQ-2026-ABC123"
            />
            <button type="submit" class="primary-button">Check Status</button>
          </div>
        </div>
      </form>

      @if ($reference)
        @if ($inquiry)
          <div class="inquiry-result-card">
            <div class="result-header">
              <div>
                <span class="result-label">Tracking Reference</span>
                <h2 class="result-ref">{{ $inquiry->reference }}</h2>
              </div>
              <span class="status-pill status-pill--{{ $inquiry->status }}">
                {{ ucfirst(str_replace('_', ' ', $inquiry->status)) }}
              </span>
            </div>

            <dl class="inquiry-details-grid">
              <div>
                <dt>Submitted By</dt>
                <dd>{{ $inquiry->name }}</dd>
              </div>
              <div>
                <dt>Organization</dt>
                <dd>{{ $inquiry->organization ?? 'Individual / Not specified' }}</dd>
              </div>
              <div>
                <dt>Solution Domain</dt>
                <dd>{{ $inquiry->service?->name ?? 'General Inquiry' }}</dd>
              </div>
              <div>
                <dt>Submission Date</dt>
                <dd>{{ $inquiry->created_at->format('F d, Y \a\t H:i') }}</dd>
              </div>
            </dl>

            <div class="status-timeline-block">
              <h3>Current Workflow Phase:</h3>
              <p class="status-description">
                @switch($inquiry->status)
                  @case('new')
                    Your inquiry has been safely received into our triage queue. Our operations team is reviewing your project requirements.
                    @break
                  @case('under_review')
                    An engineering lead is evaluating the technical architecture and feasibility of your request.
                    @break
                  @case('contacted')
                    Our team has initiated contact via your supplied email/phone to discuss details.
                    @break
                  @case('in_discussion')
                    Detailed scoping discussions are active between your team and TheTechCraft.
                    @break
                  @case('proposal_sent')
                    A formal project proposal has been issued for your review and approval.
                    @break
                  @case('converted')
                    Inquiry converted to an active project delivery workflow.
                    @break
                  @case('closed')
                    This inquiry cycle has been formally concluded.
                    @break
                  @default
                    Status: {{ ucfirst(str_replace('_', ' ', $inquiry->status)) }}
                @endswitch
              </p>
            </div>
          </div>
        @else
          <div class="alert alert--danger">
            <p>No inquiry record was found matching reference <strong>{{ e($reference) }}</strong>. Please check your reference code or contact support.</p>
          </div>
        @endif
      @endif
    </div>
  </div>
</section>
@endsection
