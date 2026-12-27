<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\Seo\SeoLocaleService;
use App\Services\Seo\SeoSchemaBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(Request $request): View
    {
        $slug = (string) $request->route('slug', '');
        $page = Page::where('slug', $slug)->firstOrFail();

        $localeService = app(SeoLocaleService::class);
        $schemaBuilder = app(SeoSchemaBuilder::class);

        $canonicalUrl = $localeService->localizedUrl('page.show', ['slug' => $page->slug]);
        $schemas = [
            $schemaBuilder->breadcrumb([
                ['name' => 'Home', 'url' => $localeService->localizedUrl('home')],
                ['name' => $page->title, 'url' => $canonicalUrl],
            ]),
        ];

        return view('page', compact('page', 'canonicalUrl', 'schemas'));
    }
}
