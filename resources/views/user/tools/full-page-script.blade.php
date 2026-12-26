@php
    $appHost = strtolower(preg_replace('/^www\./i', '', (string) (parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost())));
    $requestHost = strtolower(preg_replace('/^www\./i', '', (string) request()->getHost()));
    $activeShortHosts = [];
    try {
        $activeShortHosts = \App\Models\Domain::where('is_active', true)
            ->pluck('domain')
            ->map(fn ($d) => strtolower(preg_replace('/^www\./i', '', trim((string) $d))))
            ->filter()
            ->values()
            ->all();
    } catch (\Throwable $e) {}
    $protectedHosts = array_values(array_unique(array_filter(array_merge([$appHost, $requestHost], $activeShortHosts))));
@endphp
<x-user-dashboard-layout>
    <div class="max-w-4xl mx-auto space-y-6"
         x-data="{
            mode: 'exclude',
            domains: 'google.com, youtube.com, facebook.com',
            copied: false,
            get snippet() {
                const list = this.domains
                    .split(',')
                    .map(d => d.trim().toLowerCase().replace(/^https?:\/\//, '').replace(/^www\./, '').replace(/[\/<>'\x22\s].*$/, ''))
                    .filter(Boolean);
                const safeDomainsJson = JSON.stringify(list).replace(/<\//g, '<\\/');
                const safeProtectedJson = JSON.stringify(@js($protectedHosts)).replace(/<\//g, '<\\/');
                const pubToken = @js($user->referral_code);
                const quickBase = @js(url('/quick'));
                return `<script>\n(function(){\n  var token = ${JSON.stringify(pubToken)};\n  var mode = ${JSON.stringify(this.mode)};\n  var domains = ${safeDomainsJson};\n  var protectedHosts = ${safeProtectedJson};\n  function rewriteLinks() {\n    var ownHost = window.location.hostname.toLowerCase().replace(/^www\\./, '');\n    var links = document.querySelectorAll('a[href^=\"http\"]');\n    links.forEach(function(a){\n      try {\n        if (a.dataset.mrshortWrapped === '1') return;\n        if (a.href.indexOf('/quick?token=') !== -1) return;\n        var parsed = new URL(a.href);\n        var host = parsed.hostname.toLowerCase().replace(/^www\\./, '');\n        if (!host || host === ownHost) return;\n        if (protectedHosts.some(function(p){ return host === p || host.endsWith('.' + p); })) return;\n        var match = domains.some(function(d){ return host === d || host.endsWith('.' + d); });\n        if ((mode === 'include' && match) || (mode === 'exclude' && !match)) {\n          a.href = ${JSON.stringify(quickBase)} + '?token=' + encodeURIComponent(token) + '&url=' + encodeURIComponent(a.href);\n          a.dataset.mrshortWrapped = '1';\n        }\n      } catch(e) {}\n    });\n  }\n  if (document.readyState !== 'loading') {\n    rewriteLinks();\n  } else {\n    document.addEventListener('DOMContentLoaded', rewriteLinks);\n  }\n})();\n<\/script>`;
            }
         }">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('user.tools') }}" class="text-xs text-primary hover:underline flex items-center gap-1 mb-1">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Tools
                </a>
                <h1 class="text-2xl font-bold text-heading-light dark:text-heading-dark">Full Page Script Generator</h1>
                <p class="text-sm text-text-light dark:text-text-dark mt-1">Automatically convert outbound links on your website or blog into monetized short links. Internal links and already-shortened MRShort links are automatically excluded.</p>
            </div>
        </div>

        <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6 space-y-5">
            <div>
                <label class="block text-sm font-semibold text-heading-light dark:text-heading-dark mb-2">Domain Filtering Mode</label>
                <div class="flex gap-4">
                    <label class="flex items-center gap-2 cursor-pointer text-sm text-heading-light dark:text-heading-dark">
                        <input type="radio" x-model="mode" value="exclude" class="text-primary focus:ring-primary">
                        <span>Exclude Domains (monetize all external links EXCEPT listed domains)</span>
                    </label>
                </div>
                <div class="flex gap-4 mt-2">
                    <label class="flex items-center gap-2 cursor-pointer text-sm text-heading-light dark:text-heading-dark">
                        <input type="radio" x-model="mode" value="include" class="text-primary focus:ring-primary">
                        <span>Include Only (ONLY monetize links pointing to listed domains)</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-heading-light dark:text-heading-dark mb-2">Domains (comma-separated)</label>
                <input type="text" x-model="domains" class="w-full rounded-lg border border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark text-heading-light dark:text-heading-dark px-4 py-2.5 text-sm font-mono" placeholder="mega.nz, mediafire.com, drive.google.com">
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="text-sm font-semibold text-heading-light dark:text-heading-dark">Generated HTML Embed Code (paste before <code>&lt;/body&gt;</code>)</label>
                    <button type="button"
                        @click="window.copyTextToClipboard(snippet, 'Full page script copied to clipboard!'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="px-3.5 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-blue-600 transition-colors flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                        <span x-text="copied ? 'Copied!' : 'Copy Script'">Copy Script</span>
                    </button>
                </div>
                <pre class="bg-gray-900 text-emerald-400 p-4 rounded-lg text-xs font-mono overflow-x-auto" x-text="snippet"></pre>
            </div>
        </div>
    </div>
</x-user-dashboard-layout>
