@extends('layouts.admin')

@section('title', 'Testimonials Management')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Client Endorsements & Testimonials</h1>
    <p class="page-subheading">Manage verified executive reviews, ratings, and quotes displayed on the public portal.</p>
  </div>
  <a href="{{ route('admin.testimonials.create') }}" class="primary-button">
    <x-icon name="add" class="btn-icon" />
    <span>Add Testimonial</span>
  </a>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($testimonials->isEmpty())
      <div class="empty-state">
        <p>No testimonials recorded. Click "Add Testimonial" to add executive endorsements.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Client / Executive</th>
              <th>Company</th>
              <th>Rating</th>
              <th>Quote Excerpt</th>
              <th>Order</th>
              <th>Status</th>
              <th style="text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($testimonials as $testimonial)
              <tr>
                <td>
                  <strong>{{ $testimonial->client_name }}</strong>
                  @if ($testimonial->client_title)
                    <div style="font-size: 0.8rem; color: #64748b;">{{ $testimonial->client_title }}</div>
                  @endif
                </td>
                <td>{{ $testimonial->company }}</td>
                <td>
                  <span style="color: #f59e0b; font-weight: 700;">
                    ★ {{ $testimonial->rating }}/5
                  </span>
                </td>
                <td style="max-width: 320px;">
                  <span style="color: #475569; font-style: italic; font-size: 0.85rem;">
                    "{{ \Illuminate\Support\Str::limit($testimonial->content, 90) }}"
                  </span>
                </td>
                <td>{{ $testimonial->order_index }}</td>
                <td>
                  @if ($testimonial->is_published)
                    <span class="status-pill status-pill--active">Published</span>
                  @else
                    <span class="status-pill" style="background: #f1f5f9; color: #475569;">Draft</span>
                  @endif
                </td>
                <td style="text-align: right;">
                  <div style="display: inline-flex; gap: 0.5rem; align-items: center;">
                    <a href="{{ route('admin.testimonials.edit', $testimonial) }}" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                      Edit
                    </a>
                    <form method="POST" action="{{ route('admin.testimonials.destroy', $testimonial) }}" onsubmit="return confirm('Delete testimonial from \'{{ $testimonial->client_name }}\'?');" style="display: inline;">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem; color: #dc2626; border-color: #fca5a5;">
                        Delete
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>
@endsection
