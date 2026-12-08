@props([
    'title',
    'description',
    'importRoute',
    'sampleRoute',
])

<details class="card" style="margin-bottom: 20px;" @if($errors->has('csv_file') || session('import_errors')) open @endif>
    <summary style="cursor: pointer; font-weight: 700; font-size: 14px; display: flex; justify-content: space-between; align-items: center;">
        <span>📥 {{ $title }}</span>
        <span class="muted" style="font-size: 12px; font-weight: 500;">Click to expand CSV upload</span>
    </summary>

    <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border-light);">
        <p class="muted" style="font-size: 13px; margin: 0 0 12px;">{{ $description }}</p>

        @error('csv_file')
            <div class="alert alert-danger" style="margin-bottom: 12px;">{{ $message }}</div>
        @enderror

        @if(session('import_errors'))
            <div class="alert alert-danger" style="margin-bottom: 12px;">
                <div>
                    <strong>Some rows were skipped:</strong>
                    <ul style="margin: 6px 0 0; padding-left: 18px;">
                        @foreach(session('import_errors') as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ $importRoute }}" enctype="multipart/form-data" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
            @csrf
            <div style="flex: 1; min-width: 240px;">
                <label for="csv_file_{{ md5($importRoute) }}">Choose CSV File (.csv) *</label>
                <input id="csv_file_{{ md5($importRoute) }}" type="file" name="csv_file" accept=".csv,text/csv" required>
            </div>
            <button type="submit" class="button">Upload &amp; Import CSV</button>
            <a href="{{ $sampleRoute }}" class="button button-secondary">Download Sample CSV</a>
        </form>
    </div>
</details>
