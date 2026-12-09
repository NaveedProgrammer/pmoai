@php $tabValue = $activeProjectTab ?? \App\Support\ProjectTabRedirect::sanitize(request('tab')); @endphp
<input type="hidden" name="return_tab" value="{{ $tabValue }}" class="js-project-return-tab">