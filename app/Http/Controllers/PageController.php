<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\Seo\SeoLocaleService;
use App\Services\Seo\SeoSchemaBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(Request $request): View
    {
        $slug = (string) $request->route('slug', '');
        $page = Page::where('slug', $slug)->firstOrFail();

        $localeService = app(SeoLocaleService::class);
        $schemaBuilder = app(SeoSchemaBuilder::class);
        $currentLocale = $localeService->currentLocale();
        $siteName = $schemaBuilder->siteName();

        $isLocalizedAbout = ($page->slug === 'about' && $currentLocale !== 'en' && Lang::has('pages.about.title'));
        $displayPage = clone $page;

        if ($isLocalizedAbout) {
            $displayPage->title = __('pages.about.title', ['site' => $siteName]);
            $displayPage->content = '<p>' . e(__('pages.about.p1', ['site' => $siteName])) . '</p>'
                . '<p class="mt-4">' . e(__('pages.about.p2', ['site' => $siteName])) . '</p>';
        }

        $isUntranslatedCustomPage = ($page->slug !== 'about' && $currentLocale !== 'en');
        $canonicalUrl = $isUntranslatedCustomPage
            ? route('page.show', $page->slug)
            : $localeService->localizedUrl('page.show', ['slug' => $page->slug]);
        $robotsContent = $isUntranslatedCustomPage ? 'noindex, follow' : null;
        $alternates = $page->slug === 'about'
            ? null
            : $localeService->alternatesForCurrentRoute('page.show', ['slug' => $page->slug], ['en']);

        $homeLabel = Lang::has('seo.nav.home') ? __('seo.nav.home') : 'Home';
        $schemas = [
            $schemaBuilder->breadcrumb([
                ['name' => $homeLabel, 'url' => $localeService->localizedUrl('home')],
                ['name' => $displayPage->title, 'url' => $canonicalUrl],
            ]),
        ];

        return view('page', [
            'page' => $displayPage,
            'canonicalUrl' => $canonicalUrl,
            'robotsContent' => $robotsContent,
            'alternates' => $alternates,
            'schemas' => $schemas,
        ]);
    }
}
