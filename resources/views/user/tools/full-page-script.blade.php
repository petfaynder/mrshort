<x-user-dashboard-layout>
    <div class="max-w-4xl mx-auto space-y-6"
         x-data="{
            mode: 'exclude',
            domains: 'mrshort.io, google.com, youtube.com, facebook.com',
            copied: false,
            get snippet() {
                const list = this.domains.split(',').map(d => d.trim()).filter(Boolean);
                const pubToken = @js($user->referral_code);
                const quickBase = @js(url('/quick'));
                return `<script>\n(function(){\n  var token = '${pubToken}';\n  var mode = '${this.mode}';\n  var domains = ${JSON.stringify(list)};\n  document.addEventListener('DOMContentLoaded', function(){\n    var links = document.querySelectorAll('a[href^=\"http\"]');\n    links.forEach(function(a){\n      try {\n        var host = new URL(a.href).hostname.replace(/^www\\./, '');\n        if (host === window.location.hostname.replace(/^www\\./, '')) return;\n        var match = domains.some(function(d){ return host === d || host.endsWith('.' + d); });\n        if ((mode === 'include' && match) || (mode === 'exclude' && !match)) {\n          a.href = '${quickBase}?token=' + encodeURIComponent(token) + '&url=' + encodeURIComponent(a.href);\n        }\n      } catch(e) {}\n    });\n  });\n})();\n<\/script>`;
            }
         }">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('user.tools') }}" class="text-xs text-primary hover:underline flex items-center gap-1 mb-1">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Tools
                </a>
                <h1 class="text-2xl font-bold text-heading-light dark:text-heading-dark">Full Page Script Generator</h1>
                <p class="text-sm text-text-light dark:text-text-dark mt-1">Automatically convert outbound links on your website or blog into monetized short links.</p>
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
                        @click="navigator.clipboard.writeText(snippet); copied = true; setTimeout(() => copied = false, 2000)"
                        class="px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-blue-600 transition-colors">
                        <span x-text="copied ? 'Copied!' : 'Copy Script'">Copy Script</span>
                    </button>
                </div>
                <pre class="bg-gray-900 text-emerald-400 p-4 rounded-lg text-xs font-mono overflow-x-auto" x-text="snippet"></pre>
            </div>
        </div>
    </div>
</x-user-dashboard-layout>
