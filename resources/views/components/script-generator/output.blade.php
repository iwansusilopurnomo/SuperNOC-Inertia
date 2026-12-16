{{-- resources/views/components/script-generator/output.blade.php --}}
@props(['script' => '', 'id' => '', 'lines' => 0])

<div class="sg-card sg-output-wrap" x-data="{ copied: false }">
    <div class="sg-output-toolbar">
        <div class="sg-card-head" style="margin-bottom:0;">
            <div class="sg-card-icon"><svg><use href="#sg-i-code"></use></svg></div>
            <div>
                <p class="sg-card-title">Generated Script</p>
                <p class="sg-card-desc">Konfigurasi otomatis ter-generate sesuai input di samping.</p>
            </div>
        </div>
        <div class="sg-output-meta">
            <span class="sg-output-badge">{{ $lines }} baris</span>
            <button
                type="button"
                class="sg-copy-btn"
                :class="{ copied: copied }"
                x-on:click="
                    navigator.clipboard.writeText($refs.pre_{{ $id }}.innerText);
                    copied = true;
                    setTimeout(() => copied = false, 1500);
                "
            >
                <svg x-show="!copied"><use href="#sg-i-copy"></use></svg>
                <svg x-show="copied" x-cloak><use href="#sg-i-check"></use></svg>
                <span x-show="!copied">Copy</span>
                <span x-show="copied" x-cloak>Copied!</span>
            </button>
        </div>
    </div>

    @if (trim($script) === '')
        <pre class="sg-pre sg-pre-empty" x-ref="pre_{{ $id }}">// Isi parameter di samping untuk melihat script di sini</pre>
    @else
        <pre class="sg-pre" x-ref="pre_{{ $id }}">{{ $script }}</pre>
    @endif
</div>