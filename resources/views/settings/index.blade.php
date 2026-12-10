@extends('layouts.app')
@section('title','Settings')
@section('content')
@php
    $authUser = auth()->user();
    $tab = $activeTab ?? 'general';
@endphp
<h2 class="h4 fw-bold mb-3">Settings & administration</h2>
<ul class="nav nav-tabs mb-3">
    @if($authUser->canManageSettings())
        <li class="nav-item"><a class="nav-link @if($tab === 'general') active @endif" href="{{ route('settings.index', ['tab' => 'general']) }}">General & AI</a></li>
    @endif
    @if($authUser->canManageUsers())
        <li class="nav-item"><a class="nav-link @if($tab === 'users') active @endif" href="{{ route('settings.index', ['tab' => 'users']) }}">Users</a></li>
    @endif
    @if($authUser->hasPermission(\App\Support\PmoPermissions::MANAGE_ROLES))
        <li class="nav-item"><a class="nav-link @if($tab === 'roles') active @endif" href="{{ route('settings.index', ['tab' => 'roles']) }}">Roles & permissions</a></li>
    @endif
</ul>

@if($tab === 'general' && $authUser->canManageSettings())
<section class="row g-3">
<section class="col-lg-6"><section class="pmo-card p-3"><h6>General</h6>
<form method="post" action="{{ route('settings.general') }}">@csrf @method('PUT')
<input class="form-control mb-2" name="app_name" value="{{ $settings['app_name'] ?? 'PMO AI' }}">
<input class="form-control mb-2" name="company_name" value="{{ $settings['company_name'] ?? 'PMO AI' }}">
<input class="form-control mb-2" name="company_email" value="{{ $settings['company_email'] ?? '' }}">
<input class="form-control mb-2" name="timezone" value="{{ $settings['timezone'] ?? 'UTC' }}">
<input class="form-control mb-2" name="currency" value="{{ $settings['currency'] ?? 'PKR' }}">
<input class="form-control mb-2" name="deadline_warning_days" type="number" value="{{ $settings['deadline_warning_days'] ?? 7 }}">
<input class="form-control mb-2" name="budget_warning_threshold" type="number" value="{{ $settings['budget_warning_threshold'] ?? 85 }}">
<input class="form-control mb-2" name="project_inactivity_days" type="number" value="{{ $settings['project_inactivity_days'] ?? 7 }}">
<button class="btn btn-primary btn-sm">Save General</button></form></section></section>
<section class="col-lg-6"><section class="pmo-card p-3"><h6>AI Configuration</h6>
@php $selectedProvider = old('ai_provider', $aiProvider ?? 'groq'); @endphp
<p class="small mb-1">Active now: <strong>{{ $pmoAiProviderLabel ?? 'Groq' }}</strong> · <code>{{ $pmoAiModel ?? 'allam-2-7b' }}</code></p>
<p class="small mb-1">Groq key: <strong>{{ $maskedGroqKey ?? $maskedKey }}</strong></p>
<p class="small mb-2">OpenAI key: <strong>{{ $maskedOpenAiKey ?? 'Not set' }}</strong></p>
<p class="small text-muted mb-2">Paste the OpenAI key in the field below. Leave it blank to keep the key already saved. It is stored encrypted and is not shown again.</p>
<form method="post" action="{{ route('settings.ai') }}">@csrf @method('PUT')
<p class="small fw-semibold mb-1">AI provider</p>
<section class="row g-2 mb-3">
    <section class="col-sm-6">
        <label class="border rounded p-2 d-block h-100 ai-provider-option">
            <input class="form-check-input me-1" type="radio" name="ai_provider" value="groq" @checked($selectedProvider !== 'openai')>
            <strong>Groq</strong>
            <span class="d-block small text-muted">Current AI. Uses the Groq model below.</span>
        </label>
    </section>
    <section class="col-sm-6">
        <label class="border rounded p-2 d-block h-100 ai-provider-option">
            <input class="form-check-input me-1" type="radio" name="ai_provider" value="openai" @checked($selectedProvider === 'openai')>
            <strong>OpenAI</strong>
            <span class="d-block small text-muted">Whole project uses gpt-4o.</span>
        </label>
    </section>
</section>
<label class="small fw-semibold" for="openai_api_key">OpenAI API key</label>
<input class="form-control mb-1" type="password" name="openai_api_key" id="openai_api_key" autocomplete="off" placeholder="Paste sk-... here" value="">
<p class="small text-muted mb-3">Saved key: <strong>{{ $maskedOpenAiKey ?? 'Not set' }}</strong>. Paste a new key to replace it, or leave this blank and save.</p>
<section id="groqProviderFields" @if($selectedProvider === 'openai') hidden @endif>
<label class="small text-muted">Groq model</label>
<input class="form-control mb-2" name="groq_model" value="{{ old('groq_model', $settings['groq_model'] ?? config('services.groq.model')) }}" placeholder="allam-2-7b">
<p class="small text-muted mb-2">Use models your Groq account supports (e.g. <code>allam-2-7b</code>, <code>qwen/qwen3.8-27b</code>). On free/on_demand tiers, set <code>GROQ_OUTPUT_TOKEN_CEILING=896</code> in <code>.env</code> if you see OTPM “Request too large” errors.</p>
<p class="small mb-0">App-side limits: spacing <strong>{{ ($groqEnforceSpacing ?? false) ? 'on' : 'off' }}</strong> · cached Groq 429 <strong>{{ ($groqCacheProviderLimit ?? false) ? 'on' : 'off' }}</strong> (from <code>.env</code> on this server).</p>
</section>
<section id="openaiProviderFields" @if($selectedProvider !== 'openai') hidden @endif>
<label class="small text-muted">OpenAI model</label>
<input class="form-control mb-2" value="gpt-4o" readonly>
<p class="small text-muted mb-0">When OpenAI is enabled, portfolio analysis, project analysis, auto-refresh, suggested risks, and both chats use <strong>gpt-4o</strong>.</p>
</section>
<label class="small text-muted mt-2">Analysis interval (minutes)</label>
<input class="form-control mb-2" name="ai_analysis_interval" type="number" value="{{ old('ai_analysis_interval', $settings['ai_analysis_interval'] ?? config('services.groq.analysis_interval')) }}">
<section class="form-check mb-2"><input class="form-check-input" type="checkbox" name="ai_auto_analysis" value="1" @checked(($settings['ai_auto_analysis'] ?? '1')==='1')><label class="form-check-label">Automatic analysis enabled</label></section>
<button class="btn btn-primary btn-sm">Save AI Settings</button>
<button type="button" class="btn btn-outline-secondary btn-sm" id="testGroq">Test Connection</button>
</form>
<form method="post" action="{{ route('settings.groq-clear-rate-limit') }}" class="mt-2" id="groqCooldownForm" @if($selectedProvider === 'openai') hidden @endif>@csrf
<button type="submit" class="btn btn-outline-warning btn-sm">Clear AI cooldown cache</button>
<p class="small text-muted mb-0 mt-2">If users see “AI rate limit reached … seconds” but Groq should allow calls, set <code>GROQ_ENFORCE_SPACING=false</code> and <code>GROQ_CACHE_PROVIDER_RATE_LIMIT=false</code> in server <code>.env</code>, delete <code>bootstrap/cache/config.php</code>, then click above.</p>
</form>
</section></section>
</section>
@include('settings.partials.stage-templates', ['stages' => $stages])
<section class="pmo-card p-3 mt-3"><h6>Priority Scoring Weights (must total 100%)</h6>
<form method="post" action="{{ route('settings.priority') }}" class="row g-2">@csrf @method('PUT')
@foreach($weights as $key=>$value)
<section class="col-md-3"><label class="small text-muted">{{ str_replace('_',' ',$key) }}</label><input class="form-control" type="number" step="0.01" min="0" max="100" name="weights[{{ $key }}]" value="{{ $value }}" data-pmo-percent></section>
@endforeach
<section class="col-12"><button class="btn btn-outline-primary btn-sm">Save Weights</button></section>
</form></section>
<section class="pmo-card p-3 mt-3"><h6>AI Request History</h6>
<ul class="list-group list-group-flush">@foreach($aiRuns as $run)<li class="list-group-item small">{{ $run->created_at }} — {{ $run->status }} — trigger {{ $run->trigger }}</li>@endforeach</ul>
</section>
@endif

@if($tab === 'users' && $authUser->canManageUsers())
<section class="pmo-card p-3 mb-3">
    <h6 class="fw-semibold">Add user</h6>
    <form class="row g-2" method="post" action="{{ route('users.store') }}">@csrf
        <section class="col-md-3"><input class="form-control" name="name" placeholder="Full name" required></section>
        <section class="col-md-3"><input class="form-control" type="email" name="email" placeholder="Email" required></section>
        <section class="col-md-2"><input class="form-control" type="password" name="password" placeholder="Password" required minlength="8"></section>
        <section class="col-md-2">
            <select class="form-select" name="role_id" required>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
        </section>
        <section class="col-md-2"><button class="btn btn-primary w-100">Create user</button></section>
    </form>
</section>
<section class="pmo-card table-responsive">
    <table class="table table-compact mb-0 align-middle">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Active</th><th></th></tr></thead>
        <tbody>
        @foreach($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->assignedRole?->name ?? $user->role }}</td>
                <td>{{ $user->is_active ? 'Yes' : 'No' }}</td>
                <td><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editUser{{ $user->id }}">Edit</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
{{ $users->appends(['tab' => 'users'])->links() }}
@foreach($users as $user)
<section class="modal fade" id="editUser{{ $user->id }}"><section class="modal-dialog"><section class="modal-content">
<form method="post" action="{{ route('users.update', $user) }}">@csrf @method('PUT')
<section class="modal-header"><h5 class="modal-title">Edit {{ $user->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></section>
<section class="modal-body">
<input class="form-control mb-2" name="name" value="{{ $user->name }}" required>
<input class="form-control mb-2" type="email" name="email" value="{{ $user->email }}" required>
<select class="form-select mb-2" name="role_id" required>
@foreach($roles as $role)
<option value="{{ $role->id }}" @selected($user->role_id == $role->id)>{{ $role->name }}</option>
@endforeach
</select>
<input class="form-control mb-2" name="designation" value="{{ $user->designation }}" placeholder="Designation">
<input class="form-control mb-2" type="password" name="password" placeholder="New password (optional)" minlength="8">
<section class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($user->is_active)><label class="form-check-label">Active account</label></section>
</section>
<section class="modal-footer"><button class="btn btn-primary">Save</button></section>
</form></section></section></section>
@endforeach
@endif

@if($tab === 'roles' && $authUser->hasPermission(\App\Support\PmoPermissions::MANAGE_ROLES))
<section class="pmo-card p-3 mb-3">
    <h6 class="fw-semibold">Create role</h6>
    <form method="post" action="{{ route('roles.store') }}">@csrf
        <section class="row g-2">
            <section class="col-md-4"><input class="form-control" name="name" placeholder="Role name" required></section>
            <section class="col-md-4"><input class="form-control" name="slug" placeholder="slug (optional)"></section>
            <section class="col-md-4"><button class="btn btn-primary w-100">Add role</button></section>
        </section>
        <p class="small text-muted mt-2 mb-2">Assign permissions after creating the role using Edit.</p>
    </form>
</section>
<section class="pmo-card table-responsive mb-3">
<table class="table table-compact mb-0">
<thead><tr><th>Role</th><th>Users</th><th>Permissions</th><th></th></tr></thead>
<tbody>
@foreach($roles as $role)
<tr>
    <td>
        <strong>{{ $role->name }}</strong>
        @if($role->is_system)<span class="badge text-bg-light border ms-1">System</span>@endif
        <span class="d-block small text-muted">{{ $role->description }}</span>
    </td>
    <td>{{ $role->users_count }}</td>
    <td class="small">{{ $role->permissions->pluck('name')->join(', ') }}</td>
    <td class="text-end">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editRole{{ $role->id }}">Edit</button>
        @if(!$role->is_system)
            <form method="post" action="{{ route('roles.destroy', $role) }}" class="d-inline" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
        @endif
    </td>
</tr>
@endforeach
</tbody>
</table>
</section>
@foreach($roles as $role)
<section class="modal fade" id="editRole{{ $role->id }}"><section class="modal-dialog modal-lg"><section class="modal-content">
<form method="post" action="{{ route('roles.update', $role) }}">@csrf @method('PUT')
<section class="modal-header"><h5 class="modal-title">Role: {{ $role->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></section>
<section class="modal-body">
<input class="form-control mb-2" name="name" value="{{ $role->name }}" required>
<textarea class="form-control mb-3" name="description" rows="2" placeholder="Description">{{ $role->description }}</textarea>
@foreach($permissions as $group => $items)
<p class="small fw-semibold text-muted mb-1">{{ $group }}</p>
<section class="row g-1 mb-2">
@foreach($items as $perm)
<section class="col-md-6">
<label class="small d-flex gap-2"><input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked($role->permissions->contains('id', $perm->id))> {{ $perm->name }}</label>
</section>
@endforeach
</section>
@endforeach
</section>
<section class="modal-footer"><button class="btn btn-primary">Save permissions</button></section>
</form></section></section></section>
@endforeach
@endif
@endsection
@push('scripts')
<script>
function syncAiProviderFields() {
  const openai = $('input[name="ai_provider"]:checked').val() === 'openai';
  $('#groqProviderFields').prop('hidden', openai);
  $('#openaiProviderFields').prop('hidden', !openai);
  $('#groqCooldownForm').prop('hidden', openai);
  $('.ai-provider-option').removeClass('border-primary');
  $('input[name="ai_provider"]:checked').closest('.ai-provider-option').addClass('border-primary');
}
$('input[name="ai_provider"]').on('change', syncAiProviderFields);
syncAiProviderFields();
$('#testGroq').on('click', function(){
  $.post('{{ route('ai.test') }}', {_token:'{{ csrf_token() }}'}).done(r=>Swal.fire('Success', r.message, 'success')).fail(x=>Swal.fire('Failed', x.responseJSON?.message || 'Error', 'error'));
});
</script>
@endpush