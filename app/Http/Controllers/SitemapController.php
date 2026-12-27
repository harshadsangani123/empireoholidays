<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Support\Seo;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * XML sitemap with the public pages and published packages
     */
    public function __invoke(): Response
    {
        $urls = array_map(
            fn (string $path) => ['loc' => Seo::url($path)],
            ['/', '/about', '/international', '/domestic', '/contact'],
        );

        foreach (Package::published()->orderBy('type')->orderBy('sort_order')->orderBy('id')->get() as $package) {
            $urls[] = [
                'loc' => Seo::url(Seo::packagePath($package)),
                'lastmod' => $package->updated_at?->toAtomString(),
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= '    <url><loc>'.e($url['loc']).'</loc>'
                .(isset($url['lastmod']) ? "<lastmod>{$url['lastmod']}</lastmod>" : '')
                ."</url>\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
