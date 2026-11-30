{{-- Penanda DRAF. Muncul hanya bila snapshot membawa is_draft = true (PRD M10: draf dibedakan dari dokumen terbit). --}}
@if (data_get($snapshot, 'is_draft'))
    <div class="draft-mark">DRAF - BELUM DISAHKAN</div>
@endif
