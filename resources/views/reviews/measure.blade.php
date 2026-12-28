<x-layouts.app title="Medida de moderación">
    <p class="breadcrumb"><a href="{{ route('reviews.index') }}">Revisión de anuncios</a> / Medida</p>
    <section class="page-heading"><p class="eyebrow">{{ $listing->status->label() }}</p><h1>Registra la medida y su motivo.</h1><p>Retirar impide nuevas entregas de la ficha y sus fotografías. Admitir una revisión crea una solicitud nueva sujeta a cupos; no publica automáticamente.</p></section>
    <x-listing-details :listing="$listing" :revision="$revision"/>
    @if (in_array($listing->status, [\App\Enums\ListingStatus::Pending, \App\Enums\ListingStatus::Published, \App\Enums\ListingStatus::Paused, \App\Enums\ListingStatus::Removed], true))
        <form method="POST" action="{{ route('reviews.moderate', $listing) }}" class="panel form-stack separated">@csrf<input type="hidden" name="version" value="{{ $listing->version }}"><input type="hidden" name="action" value="{{ $listing->status === \App\Enums\ListingStatus::Removed ? 'reopen' : 'remove' }}">
            <label for="reason-code">Motivo</label><select id="reason-code" name="reason_code" required><option value="">Selecciona un motivo</option>@foreach (\App\Enums\ReviewReason::cases() as $reason)<option value="{{ $reason->value }}" @selected(old('reason_code') === $reason->value)>{{ $reason->label() }}</option>@endforeach</select>
            <label for="reason-text">Explicación de la medida o de su revisión</label><textarea id="reason-text" name="reason_text" minlength="10" maxlength="1000" rows="4" required>{{ old('reason_text') }}</textarea><button class="button {{ $listing->status === \App\Enums\ListingStatus::Removed ? 'primary' : 'danger' }}" type="submit">{{ $listing->status === \App\Enums\ListingStatus::Removed ? 'Admitir revisión y enviar de nuevo' : 'Retirar por moderación' }}</button>
        </form>
    @else<p class="notice separated">Este estado no admite una medida de retirada o recuperación.</p>@endif
    <section class="panel separated"><h2>Historial de medidas</h2>@forelse ($listing->moderationActions as $action)<p><strong>{{ $action->occurred_at->setTimezone('America/La_Paz')->format('d/m/Y H:i') }} · {{ $action->actionLabel() }}</strong> · {{ $action->reason_text }}</p>@empty<p>Sin medidas registradas.</p>@endforelse</section>
</x-layouts.app>
