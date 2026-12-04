{{-- SAF-450: Form balasan petugas untuk satu tanggapan pelapor. --}}
@if (Route::has('petugas.tanggapan.reply') && \App\Models\Response::isOpenFor($report))
    @php($bag = $errors->getBag('reply'.$response->id))
    <div class="ml-6 mt-2" x-data="{ replying: {{ $bag->any() ? 'true' : 'false' }} }">
        <x-btn type="button" variant="ghost" size="sm" icon="chat" x-show="! replying" x-on:click="replying = true" dusk="reply-response-{{ $response->id }}">Balas</x-btn>

        <form method="POST" action="{{ route('petugas.tanggapan.reply', $response) }}" x-show="replying" x-cloak class="space-y-2">
            @csrf
            <textarea name="pesan" rows="3" maxlength="2000" class="sc-input" placeholder="Tulis balasan untuk pelapor..." dusk="reply-input-{{ $response->id }}">{{ $bag->any() ? old('pesan') : '' }}</textarea>
            @if ($bag->has('pesan'))<p class="text-xs font-medium text-red-600" dusk="error-reply-{{ $response->id }}">{{ $bag->first('pesan') }}</p>@endif
            <p class="text-xs text-gray-500">Balasan dapat dibaca pelapor. Untuk catatan rahasia Satgas, gunakan Catatan Internal.</p>
            <div class="flex justify-end gap-2">
                <x-btn type="button" variant="secondary" size="sm" x-on:click="replying = false">Batal</x-btn>
                <x-btn size="sm" dusk="submit-reply-{{ $response->id }}">Kirim Balasan</x-btn>
            </div>
        </form>
    </div>
@endif
