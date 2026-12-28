<x-layouts.app title="Inspeccionar solicitud">
    <p class="breadcrumb"><a href="{{ route('reviews.index') }}">Revisión de anuncios</a> / Solicitud #{{ $review->id }}</p>
    <section class="page-heading"><p class="eyebrow">Revisión {{ $revision->revision_number }} · {{ $review->statusLabel() }}</p><h1>Inspecciona la oferta enviada.</h1><p>Evalúa el contenido y todas las fotografías. La aprobación no certifica identidad, propiedad ni calidad.</p></section>
    <x-listing-details :listing="$listing" :revision="$revision"/>
    @if ($review->status === 'pending' && $listing->current_revision_id === $revision->id)
        {{-- Ningún control se marca automáticamente: la aprobación exige las seis comprobaciones humanas en servidor. --}}
        <form class="panel form-stack separated" method="POST" action="{{ route('reviews.decide', $review) }}">@csrf<input type="hidden" name="version" value="{{ $listing->version }}">
            <fieldset><legend>Comprobaciones para aprobar</legend>@foreach (config('tradevector.listings.review_checks') as $code => $label)<label class="check"><input type="checkbox" name="checks[]" value="{{ $code }}" @checked(in_array($code, (array) old('checks', [])))>{{ $label }}</label>@endforeach</fieldset>
            <label for="reason-code">Motivo de rechazo, si corresponde</label><select id="reason-code" name="reason_code"><option value="">Selecciona un motivo si rechazas</option>@foreach (\App\Enums\ReviewReason::cases() as $reason)<option value="{{ $reason->value }}" @selected(old('reason_code') === $reason->value)>{{ $reason->label() }}</option>@endforeach</select>
            <label for="reason-text">Motivo registrado y orientación al vendedor</label><textarea id="reason-text" name="reason_text" minlength="10" maxlength="1000" rows="4" required>{{ old('reason_text') }}</textarea><small>No incluyas datos privados, identidades de terceros o información innecesaria. Es obligatorio explicar también una aprobación.</small>
            <div class="actions"><button class="button primary" name="decision" value="approve" type="submit">Aprobar y publicar</button><button class="button danger" name="decision" value="reject" type="submit">Rechazar con motivo</button></div>
        </form>
    @else<p class="notice separated">Esta solicitud ya no admite decisiones. Resultado: {{ $review->reason_text ?? 'Retirada o sustituida; consulta el estado actual.' }}</p>@endif
    <p class="actions"><a class="button" href="{{ route('reviews.measure', $listing) }}">Retirar oferta o revisar una medida</a></p>
</x-layouts.app>
