@extends('layouts.app')
@section('title', 'Edit ' . $business->name)

@section('content')
<div x-data="builder(@js($payload))" class="flex h-screen flex-col">
    {{-- Top bar --}}
    <header class="flex flex-wrap items-center gap-3 border-b border-stone-200 bg-white px-4 py-2.5">
        <a href="{{ route('home') }}" class="display text-lg font-bold">AI Builds My Website</a>
        <span class="text-sm text-stone-500" x-text="settings.name"></span>
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <span x-show="toast" x-cloak x-text="toast" class="rounded bg-stone-900 px-2 py-1 text-xs text-white" role="status"></span>
            <a :href="published ? publicUrl : '{{ route('builder.preview', $business->edit_token) }}'" target="_blank" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm hover:bg-stone-50">Open site</a>
            <button x-show="!published" @click="publish()" class="rounded-lg bg-indigo-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-800">Publish</button>
            <template x-if="published">
                <div class="flex items-center gap-2">
                    <input readonly :value="publicUrl" class="w-56 rounded border border-stone-300 px-2 py-1 text-xs" @focus="$el.select()">
                    <button @click="unpublish()" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm hover:bg-stone-50">Unpublish</button>
                </div>
            </template>
        </div>
    </header>

    <div class="flex min-h-0 flex-1 flex-col md:flex-row">
        {{-- Editor column --}}
        <aside class="w-full overflow-y-auto border-b border-stone-200 bg-white md:w-[26rem] md:border-b-0 md:border-r">
            <div class="divide-y divide-stone-200">
                <template x-for="s in sections" :key="s.key">
                    <section>
                        <button @click="s.open = !s.open" class="flex w-full items-center justify-between px-4 py-3 text-left hover:bg-stone-50" :aria-expanded="s.open">
                            <span class="font-semibold" x-text="s.label"></span>
                            <span class="text-xs text-stone-500" x-text="s.visible ? 'Shown' : 'Hidden'"></span>
                        </button>

                        <div x-show="s.open" x-cloak class="space-y-4 bg-stone-50 px-4 pb-5 pt-2">
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="s.visible"> Show this section</label>

                            <template x-for="f in s.fields" :key="f.name">
                                <div>
                                    <label class="block text-sm font-medium" x-text="f.label"></label>

                                    <template x-if="f.type === 'text' || f.type === 'url'">
                                        <input x-model="s.content[f.name]" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                                    </template>
                                    <template x-if="f.type === 'textarea'">
                                        <textarea x-model="s.content[f.name]" rows="4" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm"></textarea>
                                    </template>

                                    <template x-if="f.type === 'list'">
                                        <div class="mt-1 space-y-2">
                                            <template x-for="(item, i) in s.content[f.name]" :key="i">
                                                <div class="rounded-lg border border-stone-300 bg-white p-2">
                                                    <template x-if="f.of_type === 'string'">
                                                        <input x-model="s.content[f.name][i]" class="w-full rounded border border-stone-300 px-2 py-1 text-sm">
                                                    </template>
                                                    <template x-if="f.of_type === 'object'">
                                                        <div class="space-y-1.5">
                                                            <template x-for="sf in f.of" :key="sf.name">
                                                                <div>
                                                                    <span class="text-xs text-stone-500" x-text="sf.label"></span>
                                                                    <template x-if="sf.type === 'textarea'"><textarea x-model="item[sf.name]" rows="3" class="w-full rounded border border-stone-300 px-2 py-1 text-sm"></textarea></template>
                                                                    <template x-if="sf.type !== 'textarea'"><input x-model="item[sf.name]" class="w-full rounded border border-stone-300 px-2 py-1 text-sm"></template>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>
                                                    <button @click="remove(s, f, i)" class="mt-1 text-xs text-red-700 hover:underline">Remove</button>
                                                </div>
                                            </template>
                                            <button @click="add(s, f)" class="text-sm font-medium text-indigo-700 hover:underline">Add item</button>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <div class="flex items-center gap-2">
                                <button @click="save(s)" :disabled="s.busy" class="rounded-lg bg-stone-900 px-3 py-1.5 text-sm font-semibold text-white disabled:opacity-50">Save changes</button>
                            </div>

                            <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-3">
                                <label class="block text-sm font-medium">Rewrite with AI</label>
                                <input x-model="s.instruction" placeholder="Optional: make it shorter, more playful…" class="mt-1 w-full rounded border border-indigo-200 bg-white px-2 py-1 text-sm">
                                <button @click="regen(s)" :disabled="s.busy" class="mt-2 rounded-lg bg-indigo-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50">
                                    <span x-show="!s.busy">Regenerate section</span><span x-show="s.busy" x-cloak>Working…</span>
                                </button>
                                <p class="mt-1 text-xs text-stone-500">Replaces this section's text. Unsaved edits above are overwritten.</p>
                            </div>
                        </div>
                    </section>
                </template>

                {{-- Look & SEO --}}
                <section>
                    <button @click="settingsOpen = !settingsOpen" class="flex w-full items-center justify-between px-4 py-3 text-left hover:bg-stone-50" :aria-expanded="settingsOpen">
                        <span class="font-semibold">Look and search listing</span>
                    </button>
                    <div x-show="settingsOpen" x-cloak class="space-y-3 bg-stone-50 px-4 pb-5 pt-2 text-sm">
                        <label class="block font-medium">Business name <input x-model="settings.name" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 font-normal"></label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="block font-medium">Main colour <input type="color" x-model="settings.primary" class="mt-1 h-9 w-full rounded border border-stone-300"></label>
                            <label class="block font-medium">Accent colour <input type="color" x-model="settings.accent" class="mt-1 h-9 w-full rounded border border-stone-300"></label>
                        </div>
                        <label class="block font-medium">Heading font
                            <select x-model="settings.font_heading" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 font-normal">@foreach($fonts as $f)<option>{{ $f }}</option>@endforeach</select>
                        </label>
                        <label class="block font-medium">Body font
                            <select x-model="settings.font_body" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 font-normal">@foreach($fonts as $f)<option>{{ $f }}</option>@endforeach</select>
                        </label>
                        <label class="block font-medium">Corner style
                            <select x-model="settings.style" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 font-normal">@foreach($styles as $st)<option>{{ $st }}</option>@endforeach</select>
                        </label>
                        <label class="block font-medium">Page title (Google) <input x-model="settings.seo_title" maxlength="70" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 font-normal"></label>
                        <label class="block font-medium">Description (Google) <textarea x-model="settings.seo_description" maxlength="320" rows="3" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 font-normal"></textarea></label>
                        <button @click="saveSettings()" class="rounded-lg bg-stone-900 px-3 py-1.5 font-semibold text-white">Save look and listing</button>
                    </div>
                </section>

                <section class="px-4 py-4">
                    <form method="POST" action="{{ route('builder.regenerate', $business->edit_token) }}"
                          onsubmit="return confirm('Rewrite the whole website? Your manual edits will be replaced.')">
                        @csrf
                        <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="refresh_research" value="1"> Also re-read links and re-search the web</label>
                        <button class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm font-medium hover:bg-white">Regenerate whole website</button>
                    </form>
                </section>
            </div>
        </aside>

        {{-- Live preview --}}
        <main class="min-h-[60vh] flex-1 bg-stone-200 p-0 md:p-4">
            <iframe x-ref="frame" src="{{ route('builder.preview', $business->edit_token) }}" title="Website preview" class="h-full w-full rounded-none border-0 bg-white md:rounded-lg md:shadow"></iframe>
        </main>
    </div>
</div>

<script>
function builder(init) {
    return {
        sections: init.sections, settings: init.settings, published: init.published,
        publicUrl: init.publicUrl, urls: init.urls, toast: '', settingsOpen: false,
        csrf: document.querySelector('meta[name=csrf-token]').content,

        async api(method, url, body) {
            const r = await fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                body: body ? JSON.stringify(body) : undefined,
            });
            const data = await r.json().catch(() => ({}));
            if (!r.ok) {
                const first = data.errors ? Object.values(data.errors)[0][0] : null;
                throw new Error(first || data.message || 'Something went wrong. Try again.');
            }
            return data;
        },
        say(m) { this.toast = m; clearTimeout(this._t); this._t = setTimeout(() => this.toast = '', 3500); },
        refresh() { this.$refs.frame.contentWindow.location.reload(); },
        sectionUrl(tpl, s) { return tpl.replace('__KEY__', s.key); },

        async save(s) {
            s.busy = true;
            try {
                const d = await this.api('PUT', this.sectionUrl(this.urls.section, s), { content: s.content, visible: s.visible });
                s.content = d.content; this.refresh(); this.say('Saved');
            } catch (e) { this.say(e.message); }
            s.busy = false;
        },
        async regen(s) {
            s.busy = true;
            try {
                const d = await this.api('POST', this.sectionUrl(this.urls.regenerate, s), { instruction: s.instruction });
                s.content = d.content; this.refresh(); this.say('Section rewritten');
            } catch (e) { this.say(e.message); }
            s.busy = false;
        },
        add(s, f) {
            s.content[f.name].push(f.of_type === 'string' ? '' : Object.fromEntries(f.of.map(x => [x.name, ''])));
        },
        remove(s, f, i) { s.content[f.name].splice(i, 1); },

        async saveSettings() {
            try { await this.api('PUT', this.urls.settings, this.settings); this.refresh(); this.say('Saved'); }
            catch (e) { this.say(e.message); }
        },
        async publish() {
            try { const d = await this.api('POST', this.urls.publish); this.published = true; this.publicUrl = d.url; this.say('Published'); }
            catch (e) { this.say(e.message); }
        },
        async unpublish() {
            try { await this.api('POST', this.urls.unpublish); this.published = false; this.say('Unpublished'); }
            catch (e) { this.say(e.message); }
        },
    };
}
</script>
@endsection
