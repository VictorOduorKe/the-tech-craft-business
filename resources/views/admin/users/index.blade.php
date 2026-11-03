@extends('layouts.admin')

@section('title', 'User Roles & Access Control')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">User Roles & Access Control</h1>
    <p class="page-subheading">Super Admin administration of user accounts, staff elevations, and system permissions.</p>
  </div>
</div>

<div class="dashboard-split-grid">
  <!-- Left Column: User directory -->
  <div class="content-panel">
    <div class="panel-header">
      <h2 class="panel-title">User Accounts Directory</h2>
    </div>
    <div class="panel-body">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>User</th>
              <th>Role</th>
              <th>Status</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($users as $u)
              <tr>
                <td>
                  <strong>{{ $u->name }}</strong>
                  <div style="font-size: 0.78rem; color: #64748b;">{{ $u->email }}</div>
                </td>
                <form method="POST" action="{{ route('admin.users.update', $u) }}">
                  @csrf
                  @method('PUT')
                  <td>
                    <select name="role" class="form-input" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; width: auto;">
                      @foreach ($roles as $r)
                        <option value="{{ $r->value }}" {{ $u->role === $r ? 'selected' : '' }}>
                          {{ $r->label() }}
                        </option>
                      @endforeach
                    </select>
                  </td>
                  <td>
                    <select name="status" class="form-input" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; width: auto;">
                      @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" {{ $u->status === $st ? 'selected' : '' }}>
                          {{ $st->label() }}
                        </option>
                      @endforeach
                    </select>
                  </td>
                  <td style="text-align: right;">
                    <button type="submit" class="secondary-button" style="padding: 0.3rem 0.6rem; font-size: 0.78rem;">
                      Save
                    </button>
                  </td>
                </form>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div style="margin-top: 1.5rem;">
        {{ $users->links() }}
      </div>
    </div>
  </div>

  <!-- Right Column: Invite Staff Member -->
  <div class="content-panel">
    <div class="panel-header">
      <h2 class="panel-title">Invite Platform Administrator</h2>
    </div>
    <div class="panel-body">
      <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf

        <div class="form-group">
          <label class="form-label" for="name">Staff Member Full Name <span class="required-indicator">*</span></label>
          <input type="text" id="name" name="name" class="form-input" placeholder="e.g. Victor Omondi" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="email">Corporate Email Address <span class="required-indicator">*</span></label>
          <input type="email" id="email" name="email" class="form-input" placeholder="e.g. victor@thetechcraft.co.ke" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="role">Administrative Role <span class="required-indicator">*</span></label>
          <select id="role" name="role" class="form-input" required>
            <option value="admin">Platform Administrator (Operations & Content)</option>
            <option value="super_admin">Super Administrator (Full System Diagnostics & Roles)</option>
          </select>
        </div>

        <div style="margin-top: 1.5rem;">
          <button type="submit" class="primary-button" style="width: 100%;">
            <x-icon name="add" class="btn-icon" />
            <span>Issue Staff Invitation</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
