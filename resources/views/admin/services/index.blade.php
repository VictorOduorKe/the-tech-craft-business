@extends('layouts.admin')

@section('title', 'Services Management')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Services & Practice Areas</h1>
    <p class="page-subheading">Manage public technical solutions, deliverables, and capabilities.</p>
  </div>
  <a href="{{ route('admin.services.create') }}" class="primary-button">
    <x-icon name="add" class="btn-icon" />
    <span>Add Service</span>
  </a>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($services->isEmpty())
      <div class="empty-state">
        <p>No services registered. Click "Add Service" to create your first capability.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Icon</th>
              <th>Name</th>
              <th>Category</th>
              <th>Order</th>
              <th>Status</th>
              <th style="text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($services as $service)
              <tr>
                <td>
                  <span class="icon-bubble">
                    <x-icon :name="$service->icon" class="ui-icon" />
                  </span>
                </td>
                <td>
                  <strong>{{ $service->name }}</strong>
                  <div class="text-muted" style="font-size: 0.8rem; color: #64748b;">/solutions/{{ $service->slug }}</div>
                </td>
                <td>{{ $service->category }}</td>
                <td>{{ $service->order_index }}</td>
                <td>
                  @if ($service->is_published)
                    <span class="status-pill status-pill--active">Published</span>
                  @else
                    <span class="status-pill" style="background: #f1f5f9; color: #475569;">Draft</span>
                  @endif
                </td>
                <td style="text-align: right;">
                  <div style="display: inline-flex; gap: 0.5rem; align-items: center;">
                    <a href="{{ route('solutions.show', $service->slug) }}" target="_blank" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;" title="View public page" aria-label="View public solutions page">
                      <x-icon name="open_in_new" class="table-action-icon" ariaLabel="Open public solution page" />
                    </a>
                    <a href="{{ route('admin.services.edit', $service) }}" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                      Edit
                    </a>
                    <form method="POST" action="{{ route('admin.services.destroy', $service) }}" onsubmit="return confirm('Delete service \'{{ $service->name }}\'?');" style="display: inline;">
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
