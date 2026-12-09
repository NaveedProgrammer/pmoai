@php
    $actions = $actions ?? null;
@endphp
<section class="pmo-page-head d-flex justify-content-between align-items-end flex-wrap gap-3">
    <section>
        <h1>{{ $title }}</h1>
        @if(!empty($subtitle))<p>{{ $subtitle }}</p>@endif
    </section>
    @if($actions)<section class="d-flex gap-2 flex-wrap">{!! $actions !!}</section>@endif
</section>