@props([
    'id' => 'body_html',
    'name' => 'body_html',
    'value' => '',
    'required' => false,
    'minHeight' => '260px',
])

<div class="html-editor-shell" data-html-editor="{{ $id }}" style="border: 1px solid var(--border-strong); border-radius: 10px; overflow: hidden; background: #fff;">
    <div class="html-editor-toolbar" style="display: flex; flex-wrap: wrap; gap: 4px; align-items: center; padding: 8px 10px; background: var(--bg-subtle); border-bottom: 1px solid var(--border-light);">
        <button type="button" class="button button-secondary button-sm" data-cmd="bold" title="Bold"><strong>B</strong></button>
        <button type="button" class="button button-secondary button-sm" data-cmd="italic" title="Italic"><em>I</em></button>
        <button type="button" class="button button-secondary button-sm" data-cmd="underline" title="Underline"><u>U</u></button>
        <span style="width: 1px; height: 20px; background: var(--border-light); margin: 0 4px;"></span>
        <button type="button" class="button button-secondary button-sm" data-block="H2" title="Heading 2">H2</button>
        <button type="button" class="button button-secondary button-sm" data-block="H3" title="Heading 3">H3</button>
        <button type="button" class="button button-secondary button-sm" data-block="P" title="Paragraph">P</button>
        <span style="width: 1px; height: 20px; background: var(--border-light); margin: 0 4px;"></span>
        <button type="button" class="button button-secondary button-sm" data-cmd="insertUnorderedList" title="Bullet List">• List</button>
        <button type="button" class="button button-secondary button-sm" data-cmd="insertOrderedList" title="Numbered List">1. List</button>
        <button type="button" class="button button-secondary button-sm" data-link title="Insert Link">🔗 Link</button>
        <button type="button" class="button button-secondary button-sm" data-cmd="removeFormat" title="Clear Formatting">Clear</button>
        <div style="margin-left: auto; display: flex; gap: 4px;">
            <button type="button" class="button button-sm" data-mode="visual">Visual</button>
            <button type="button" class="button button-secondary button-sm" data-mode="source">&lt;/&gt; HTML</button>
        </div>
    </div>

    <div
        class="html-editor-visual"
        contenteditable="true"
        style="min-height: {{ $minHeight }}; padding: 14px 16px; outline: none; font-size: 14px; line-height: 1.65; color: var(--text-primary); overflow-y: auto;"
    >{!! $value !!}</div>

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        @if($required) required @endif
        class="html-editor-source"
        rows="12"
        hidden
        style="width: 100%; min-height: {{ $minHeight }}; border: 0; border-radius: 0; padding: 14px 16px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 13px; line-height: 1.55; resize: vertical;"
    >{{ $value }}</textarea>
</div>

@once
    @push('scripts')
    <script>
        (() => {
            const editors = new Map();

            function initEditor(shell) {
                const id = shell.dataset.htmlEditor;
                const visual = shell.querySelector('.html-editor-visual');
                const source = shell.querySelector('.html-editor-source');
                const btnVisual = shell.querySelector('[data-mode="visual"]');
                const btnSource = shell.querySelector('[data-mode="source"]');
                let mode = 'visual';

                const syncToSource = () => {
                    if (mode === 'visual') {
                        source.value = visual.innerHTML;
                    }
                };

                const syncToVisual = () => {
                    visual.innerHTML = source.value;
                };

                const setMode = (nextMode) => {
                    if (nextMode === mode) return;
                    if (nextMode === 'source') {
                        syncToSource();
                        visual.hidden = true;
                        source.hidden = false;
                        btnSource.classList.remove('button-secondary');
                        btnVisual.classList.add('button-secondary');
                    } else {
                        syncToVisual();
                        source.hidden = true;
                        visual.hidden = false;
                        btnVisual.classList.remove('button-secondary');
                        btnSource.classList.add('button-secondary');
                    }
                    mode = nextMode;
                };

                shell.querySelectorAll('[data-cmd]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        if (mode !== 'visual') setMode('visual');
                        visual.focus();
                        document.execCommand(btn.dataset.cmd, false, null);
                        syncToSource();
                    });
                });

                shell.querySelectorAll('[data-block]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        if (mode !== 'visual') setMode('visual');
                        visual.focus();
                        document.execCommand('formatBlock', false, btn.dataset.block);
                        syncToSource();
                    });
                });

                const linkBtn = shell.querySelector('[data-link]');
                if (linkBtn) {
                    linkBtn.addEventListener('click', () => {
                        if (mode !== 'visual') setMode('visual');
                        const url = window.prompt('Enter URL (https://...):', 'https://');
                        if (!url) return;
                        visual.focus();
                        document.execCommand('createLink', false, url);
                        syncToSource();
                    });
                }

                btnVisual.addEventListener('click', () => setMode('visual'));
                btnSource.addEventListener('click', () => setMode('source'));
                visual.addEventListener('input', syncToSource);
                source.addEventListener('input', () => {
                    if (mode === 'source') visual.innerHTML = source.value;
                });

                const form = shell.closest('form');
                if (form) {
                    form.addEventListener('submit', syncToSource);
                }

                editors.set(id, {
                    getValue: () => {
                        syncToSource();
                        return source.value;
                    },
                    setValue: (html) => {
                        source.value = html || '';
                        visual.innerHTML = html || '';
                    },
                    insertToken: (token) => {
                        if (mode === 'source') {
                            const start = source.selectionStart ?? source.value.length;
                            const end = source.selectionEnd ?? source.value.length;
                            source.value = source.value.slice(0, start) + token + source.value.slice(end);
                            source.focus();
                            source.selectionStart = source.selectionEnd = start + token.length;
                            visual.innerHTML = source.value;
                        } else {
                            visual.focus();
                            document.execCommand('insertText', false, token);
                            syncToSource();
                        }
                    },
                });
            }

            document.querySelectorAll('[data-html-editor]').forEach(initEditor);
            window.JsrHtmlEditors = editors;
        })();
    </script>
    @endpush
@endonce
