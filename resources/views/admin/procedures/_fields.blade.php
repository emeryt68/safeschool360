<div class="mb-3"><label class="form-label required" for="content">Treść (HTML: akapity, nagłówki, listy, pogrubienie, linki, tabele)</label>
    <textarea id="content" name="content" rows="12" class="form-control font-monospace @error('content') is-invalid @enderror">{{ old('content', $content ?? '') }}</textarea><x-field-error name="content"/>
    <div class="form-hint">Treść musi pochodzić z zatwierdzonego dokumentu szkoły. System nie generuje treści procedur.</div></div>
<div class="row g-2">
    <div class="col-md-6"><label class="form-label required" for="source">Źródło dokumentu</label><input id="source" name="source" value="{{ old('source', $source ?? '') }}" class="form-control @error('source') is-invalid @enderror"><x-field-error name="source"/></div>
    <div class="col-md-3"><label class="form-label required" for="effective_from">Obowiązuje od</label><input id="effective_from" type="date" name="effective_from" value="{{ old('effective_from') }}" class="form-control @error('effective_from') is-invalid @enderror"><x-field-error name="effective_from"/></div>
    <div class="col-md-3"><label class="form-label required" for="review_at">Termin przeglądu</label><input id="review_at" type="date" name="review_at" value="{{ old('review_at') }}" class="form-control @error('review_at') is-invalid @enderror"><x-field-error name="review_at"/></div>
</div>
<label class="form-check mt-3"><input type="hidden" name="offline_allowed" value="0"><input class="form-check-input" type="checkbox" name="offline_allowed" value="1" @checked(old('offline_allowed'))><span class="form-check-label">Dopuszczona do zapisu offline (treść niespersonalizowana)</span></label>
