{{-- @param \App\Models\ProjectRisk $risk --}}
<section class="modal fade" id="editRisk{{ $risk->id }}" tabindex="-1">
    <section class="modal-dialog modal-lg">
        <section class="modal-content">
            <form method="post" action="{{ route('risks.update', $risk) }}">@csrf @method('PUT')
                <section class="modal-header">
                    <h5 class="modal-title">Edit {{ $risk->risk_code }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </section>
                <section class="modal-body">
                    <section class="row g-2">
                        <section class="col-md-8">
                            <label class="form-label small">Title</label>
                            <input class="form-control" name="title" value="{{ $risk->title }}" required>
                        </section>
                        <section class="col-md-4">
                            <label class="form-label small">Type</label>
                            <select class="form-select" name="type">
                                <option value="Risk" @selected($risk->type === 'Risk')>Risk</option>
                                <option value="Issue" @selected($risk->type === 'Issue')>Issue</option>
                            </select>
                        </section>
                        <section class="col-md-4">
                            <label class="form-label small">Severity</label>
                            <select class="form-select" name="severity" required>
                                @foreach(\App\Support\PmoConstants::RISK_SEVERITY as $s)
                                    <option @selected($risk->severity === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                        </section>
                        <section class="col-md-4">
                            <label class="form-label small">Status</label>
                            <select class="form-select" name="status" required>
                                @foreach(\App\Support\PmoConstants::RISK_STATUSES as $s)
                                    <option @selected($risk->status === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                        </section>
                        <section class="col-md-4">
                            <label class="form-label small">Target resolution</label>
                            <input class="form-control" type="date" name="target_resolution_date" value="{{ $risk->target_resolution_date?->format('Y-m-d') }}">
                        </section>
                        <section class="col-12">
                            <label class="form-label small">Description</label>
                            <textarea class="form-control" name="description" rows="2">{{ $risk->description }}</textarea>
                        </section>
                        <section class="col-12">
                            <label class="form-label small">Mitigation / resolution notes</label>
                            <textarea class="form-control" name="mitigation_action" rows="2">{{ $risk->mitigation_action }}</textarea>
                        </section>
                    </section>
                </section>
                <section class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Save changes</button>
                </section>
            </form>
        </section>
    </section>
</section>