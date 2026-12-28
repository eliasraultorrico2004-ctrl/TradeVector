<section>
    <header class="page-heading"><p class="eyebrow">Tu presentación</p><h1>Perfil de vendedor.</h1><p>Solo tú puedes modificar este perfil. No incluyas documentos, teléfono ni dirección exacta.</p></header>
    <div class="panel narrow">
        @if (session('profile_saved'))<p class="notice" role="status">{{ session('profile_saved') }}</p>@endif
        <form wire:submit="save" class="form-stack">
            <label for="publicName">Nombre visible</label><input id="publicName" wire:model="publicName" maxlength="100" required @error('publicName') aria-invalid="true" @enderror>
            @error('publicName')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <label for="sellerType">Tipo de vendedor</label><select id="sellerType" wire:model="sellerType"><option value="individual">Particular</option><option value="business">Empresa</option></select>
            @error('sellerType')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <label for="bio">Presentación</label><textarea id="bio" wire:model="bio" maxlength="1000" rows="5"></textarea>
            @error('bio')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <div class="actions"><button class="button primary" type="submit" wire:loading.attr="disabled">Guardar cambios</button><a class="button" href="{{ route('dashboard') }}">Volver a mi cuenta</a></div>
        </form>
    </div>
</section>
