<?php

namespace App\Http\Controllers;

use App\Models\Build;
use App\Models\Brand;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\Setting;
use App\Services\ImageService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class SeoController extends Controller
{
    private const CRAWLER_REGEX = '/facebookexternalhit|facebot|twitterbot|whatsapp|whatsapp\/|telegrambot|linkedinbot|slackbot|slack-imgproxy|discordbot|googlebot|bingbot|yandex(bot)?|duckduckbot|applebot|embedly|pinterest|vkshare|w3c_validator|skypeuripreview|redditbot|snapchat|tiktok|line-poker|outbrain|quora link preview/i';

    public function __construct(private ImageService $images) {}

    public function product(Request $request, string $slug)
    {
        if (! $this->wantsCrawler($request)) {
            return $this->spa($request);
        }
        $product = Product::published()->with(['brand', 'mainCategory', 'images', 'attributeValues.attribute'])->where('slug', $slug)->first();

        if ($product) {
            $store = (string) Setting::get('store_name', 'تاون تك');
            $img = $this->absolute($this->images->thumbPath($product->mainImagePath()) ?: $product->mainImagePath(), true);
            $name = $product->name;
            $desc = $this->excerpt($product->description ?: ($product->name.' — '.($product->brand?->name ?? '').' من '.$store.'، متاح للشراء أونلاين في مصر مع ضمان '.($product->warranty_months ?: 12).' شهر والتوصيل لكل المحافظات.'));
            $price = Money::decimal($product->price_egp);
            $inStock = $product->stock_quantity > 0;
            $brandName = $product->brand?->name ?? $store;
            $breadcrumbs = [
                ['name' => 'الرئيسية', 'path' => '/'],
            ];
            if ($product->mainCategory) {
                $breadcrumbs[] = ['name' => $product->mainCategory->name, 'path' => '/category/'.$product->mainCategory->slug];
            }
            $breadcrumbs[] = ['name' => $name, 'path' => '/product/'.$product->slug];

            $jsonLd = [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'Product',
                    'name' => $name,
                    'image' => [$img],
                    'description' => $desc,
                    'sku' => $product->sku ?: (string) $product->id,
                    'brand' => ['@type' => 'Brand', 'name' => $brandName],
                    'offers' => [
                        '@type' => 'Offer',
                        'url' => $this->frontendUrl('/product/'.$product->slug),
                        'priceCurrency' => 'EGP',
                        'price' => $price,
                        'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        'itemCondition' => 'https://schema.org/NewCondition',
                    ],
                ],
                $this->breadcrumbLd($breadcrumbs),
            ];

            return $this->ogResponse($request, [
                'site_name' => $store,
                'title' => $name.' | '.$store,
                'description' => $desc,
                'image' => $img,
                'url' => $this->frontendUrl('/product/'.$product->slug),
                'type' => 'product',
                'json_ld' => $jsonLd,
                'body_heading' => $name,
                'body_text' => $desc,
                'price' => $price,
                'in_stock' => $inStock,
            ], 200);
        }

        return $this->fallbackResponse($request, 404, $slug);
    }

    public function build(Request $request, string $slug)
    {
        if (! $this->wantsCrawler($request)) {
            return $this->spa($request);
        }
        $build = Build::published()->with(['items.product.images'])->where('slug', $slug)->first();

        if ($build) {
            $store = (string) Setting::get('store_name', 'تاون تك');
            $imgPath = $build->image_path;
            if ($imgPath && ! Storage::disk('public')->exists($imgPath)) {
                $imgPath = null;
            }
            if (! $imgPath) {
                foreach ($build->items as $item) {
                    if ($item->product?->mainImagePath()) {
                        $imgPath = $item->product->mainImagePath();
                        break;
                    }
                }
            }
            $img = $this->absolute($this->images->thumbPath($imgPath) ?: $imgPath, true);
            $name = $build->name;
            $desc = $this->excerpt($build->description ?: ($name.' — تجميعة جاهزة للاستخدام من '.$store.'، قطع مختارة ومتوافقة مع بعضها، تشمل التجميع والاختبار والضمان.'));
            $price = Money::decimal($build->total_egp);
            $inStock = $build->items->count() > 0 && $build->items->every(fn ($i) => ($i->product?->stock_quantity ?? 0) >= max(1, (int) $i->quantity));
            $breadcrumbs = [
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'التجميعات', 'path' => '/builds'],
                ['name' => $name, 'path' => '/builds/'.$build->slug],
            ];

            $jsonLd = [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'Product',
                    'name' => $name,
                    'image' => [$img],
                    'description' => $desc,
                    'sku' => 'BUILD-'.$build->id,
                    'brand' => ['@type' => 'Brand', 'name' => $store],
                    'offers' => [
                        '@type' => 'Offer',
                        'url' => $this->frontendUrl('/builds/'.$build->slug),
                        'priceCurrency' => 'EGP',
                        'price' => $price,
                        'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        'itemCondition' => 'https://schema.org/NewCondition',
                    ],
                ],
                $this->breadcrumbLd($breadcrumbs),
            ];

            return $this->ogResponse($request, [
                'site_name' => $store,
                'title' => $name.' | تجميعة جاهزة | '.$store,
                'description' => $desc,
                'image' => $img,
                'url' => $this->frontendUrl('/builds/'.$build->slug),
                'type' => 'product',
                'json_ld' => $jsonLd,
                'body_heading' => $name,
                'body_text' => $desc,
                'price' => $price,
                'in_stock' => $inStock,
            ], 200);
        }

        return $this->fallbackResponse($request, 404, $slug);
    }

    public function category(Request $request, string $slug)
    {
        if (! $this->wantsCrawler($request)) {
            return $this->spa($request);
        }
        $category = MainCategory::where('slug', $slug)->where('is_active', true)
            ->withCount(['products as products_count' => fn ($q) => $q->published()])
            ->first();

        if ($category) {
            $store = (string) Setting::get('store_name', 'تاون تك');
            $img = $this->absolute($this->images->thumbPath($category->image_url) ?: $category->image_url, true);
            $name = $category->name;
            $desc = $this->excerpt($category->description ?: ('تسوق '.$name.' بأفضل الأسعار في مصر من '.$store.' — '.(int) $category->products_count.' منتج متاح مع ضمان والتوصيل لكل المحافظات.'));
            $breadcrumbs = [
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => $name, 'path' => '/category/'.$category->slug],
            ];
            $jsonLd = [$this->breadcrumbLd($breadcrumbs)];

            return $this->ogResponse($request, [
                'site_name' => $store,
                'title' => $name.' | '.$store,
                'description' => $desc,
                'image' => $img,
                'url' => $this->frontendUrl('/category/'.$category->slug),
                'type' => 'website',
                'json_ld' => $jsonLd,
                'body_heading' => $name,
                'body_text' => $desc,
            ], 200);
        }

        return $this->fallbackResponse($request, 404, $slug);
    }

    public function home(Request $request)
    {
        if (! $this->wantsCrawler($request)) {
            return $this->spa($request);
        }
        $store = (string) Setting::get('store_name', 'تاون تك');
        $desc = (string) Setting::get('delivery_note', '') ?: ('تسوق قطع الكمبيوتر والتجميعات الجاهزة من '.$store.' مع التوصيل لكل محافظات مصر.');
        $img = $this->absolute(null);
        $data = [
            'site_name' => $store,
            'title' => $store.' | قطع كمبيوتر وتجميعات جاهزة في مصر',
            'description' => $desc,
            'image' => $img,
            'url' => $this->frontendUrl('/'),
            'type' => 'website',
            'json_ld' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebSite',
                    'name' => $store,
                    'url' => $this->frontendUrl('/'),
                    'inLanguage' => 'ar-EG',
                ],
                $this->breadcrumbLd([['name' => 'الرئيسية', 'path' => '/']]),
            ],
            'body_heading' => $store,
            'body_text' => $desc,
        ];
        return $this->ogResponse($request, $data, 200);
    }

    public function sitemap(Request $request): Response
    {
        $base = rtrim((string) config('app.frontend_url', url('/')), '/');
        $urls = [
            ['loc' => $base.'/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => $base.'/products', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => $base.'/builds', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => $base.'/build', 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => $base.'/about', 'changefreq' => 'monthly', 'priority' => '0.4'],
            ['loc' => $base.'/contact', 'changefreq' => 'monthly', 'priority' => '0.4'],
            ['loc' => $base.'/delivery-returns', 'changefreq' => 'monthly', 'priority' => '0.4'],
            ['loc' => $base.'/warranty', 'changefreq' => 'monthly', 'priority' => '0.4'],
        ];

        foreach (MainCategory::where('is_active', true)->orderBy('id')->get() as $c) {
            $urls[] = ['loc' => $base.'/category/'.$c->slug, 'lastmod' => $c->updated_at?->toAtomString(), 'changefreq' => 'daily', 'priority' => '0.8'];
        }
        foreach (Brand::where('is_active', true)->orderBy('id')->get(['slug', 'updated_at']) as $brand) {
            $urls[] = ['loc' => $base.'/brand/'.$brand->slug, 'lastmod' => $brand->updated_at?->toAtomString(), 'changefreq' => 'weekly', 'priority' => '0.6'];
        }
        foreach (Product::published()->orderBy('id')->get(['slug', 'updated_at']) as $p) {
            $urls[] = ['loc' => $base.'/product/'.$p->slug, 'lastmod' => $p->updated_at?->toAtomString(), 'changefreq' => 'daily', 'priority' => '0.8'];
        }
        foreach (Build::published()->orderBy('id')->get(['slug', 'updated_at']) as $b) {
            $urls[] = ['loc' => $base.'/builds/'.$b->slug, 'lastmod' => $b->updated_at?->toAtomString(), 'changefreq' => 'daily', 'priority' => '0.8'];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n    <loc>".htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8')."</loc>\n";
            if (! empty($u['lastmod'])) {
                $xml .= '    <lastmod>'.$u['lastmod']."</lastmod>\n";
            }
            $xml .= '    <changefreq>'.$u['changefreq']."</changefreq>\n    <priority>".$u['priority']."</priority>\n  </url>\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $base = rtrim((string) config('app.frontend_url', url('/')), '/');
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /account',
            'Disallow: /api/',
            'Disallow: /checkout',
            'Disallow: /cart',
            '',
            'Sitemap: '.$base.'/sitemap.xml',
            '',
        ];
        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function wantsCrawler(Request $request): bool
    {
        if ($request->query('debug_og') === '1' || $request->query('debug_og') === 'true') {
            return true;
        }
        $ua = (string) $request->userAgent();
        if ($ua === '') {
            return false;
        }
        return (bool) preg_match(self::CRAWLER_REGEX, $ua);
    }

    private function absolute(?string $path, bool $preferOriginal = false): string
    {
        $store = (string) Setting::get('store_name', 'تاون تك');
        if (! $path) {
            $path = (string) Setting::get('logo_url');
        }
        if (! $path) {
            $path = 'settings/og-default.png';
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $relative = ltrim($path, '/');
        $url = Storage::disk('public')->url($relative);
        if (! preg_match('#^https?://#i', $url)) {
            $url = rtrim((string) config('app.url'), '/').'/'.ltrim($url, '/');
        }
        return $url;
    }

    private function frontendUrl(string $path): string
    {
        return rtrim((string) config('app.frontend_url', url('/')), '/').$path;
    }

    private function excerpt(?string $text, int $limit = 180): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');
        if ($clean === '') {
            return '';
        }
        return mb_strlen($clean) > $limit ? mb_substr($clean, 0, $limit - 1).'…' : $clean;
    }

    private function breadcrumbLd(array $items): array
    {
        $list = [];
        foreach ($items as $i => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['name'],
                'item' => $this->frontendUrl($item['path']),
            ];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    private function ogResponse(Request $request, array $data, int $status = 200): Response
    {
        if ($request->query('debug_og') === '1' || $request->query('debug_og') === 'true') {
            $lines = [
                'og:type='.($data['type'] ?? 'website'),
                'og:site_name='.($data['site_name'] ?? ''),
                'og:url='.($data['url'] ?? ''),
                'og:title='.($data['title'] ?? ''),
                'og:description='.($data['description'] ?? ''),
                'og:image='.($data['image'] ?? ''),
                'twitter:card=summary_large_image',
                'canonical='.($data['url'] ?? ''),
                'http_status='.$status,
            ];
            return response(implode("\n", $lines)."\n", $status, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $title = $data['title'] ?? '';
        $desc = $data['description'] ?? '';
        $image = $data['image'] ?? '';
        $url = $data['url'] ?? '';
        $site = $data['site_name'] ?? '';
        $type = $data['type'] ?? 'website';

        $html = "<!DOCTYPE html>\n<html lang=\"ar\" dir=\"rtl\">\n<head>\n";
        $html .= '<meta charset="utf-8">'."\n";
        $html .= '<meta name="viewport" content="width=device-width, initial-scale=1">'."\n";
        $html .= '<title>'.e($title).'</title>'."\n";
        $html .= '<meta name="description" content="'.e($desc).'">'."\n";
        $html .= '<link rel="canonical" href="'.e($url).'">'."\n";
        $html .= '<meta property="og:type" content="'.e($type).'">'."\n";
        $html .= '<meta property="og:site_name" content="'.e($site).'">'."\n";
        $html .= '<meta property="og:url" content="'.e($url).'">'."\n";
        $html .= '<meta property="og:title" content="'.e($title).'">'."\n";
        $html .= '<meta property="og:description" content="'.e($desc).'">'."\n";
        $html .= '<meta property="og:image" content="'.e($image).'">'."\n";
        $html .= '<meta property="og:image:alt" content="'.e($title).'">'."\n";
        $html .= '<meta property="og:locale" content="ar_EG">'."\n";
        $html .= '<meta name="twitter:card" content="summary_large_image">'."\n";
        $html .= '<meta name="twitter:title" content="'.e($title).'">'."\n";
        $html .= '<meta name="twitter:description" content="'.e($desc).'">'."\n";
        $html .= '<meta name="twitter:image" content="'.e($image).'">'."\n";
        foreach (($data['json_ld'] ?? []) as $ld) {
            $html .= '<script type="application/ld+json">'.json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).'</script>'."\n";
        }
        $html .= "</head>\n<body>\n";
        $html .= '<h1>'.e($data['body_heading'] ?? $title).'</h1>'."\n";
        $html .= '<p>'.e($data['body_text'] ?? $desc).'</p>'."\n";
        if (! empty($data['price'])) {
            $html .= '<p class="price">'.e($data['price']).' ج.م</p>'."\n";
        }
        $html .= '<p><a href="'.e($url).'">'.e('اعرض التفاصيل على '.$site).'</a></p>'."\n";
        $html .= '<img src="'.e($image).'" alt="'.e($title).'">'."\n";
        $html .= "</body>\n</html>\n";

        return response($html, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function fallbackResponse(Request $request, int $status, string $slug): Response
    {
        $store = (string) Setting::get('store_name', 'تاون تك');
        $desc = (string) Setting::get('delivery_note', '') ?: ('تسوق قطع الكمبيوتر والتجميعات الجاهزة من '.$store.' مع التوصيل لكل محافظات مصر.');
        $data = [
            'site_name' => $store,
            'title' => $store.' | قطع كمبيوتر وتجميعات جاهزة في مصر',
            'description' => $desc,
            'image' => $this->absolute(null),
            'url' => $this->frontendUrl($request->path() === '/' ? '/' : '/'.$request->path()),
            'type' => 'website',
            'json_ld' => [],
            'body_heading' => $store,
            'body_text' => $desc,
        ];
        return $this->ogResponse($request, $data, $status);
    }

    private function spa(Request $request)
    {
        $candidates = array_filter([
            config('app.spa_index_path'),
            base_path('../frontend/dist/index.html'),
            public_path('spa/index.html'),
        ]);
        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                return response()->file($path, ['Content-Type' => 'text/html; charset=UTF-8']);
            }
        }
        // Dev fallback when no built SPA index is available: send browser to the frontend dev server.
        $frontend = rtrim((string) config('app.frontend_url', ''), '/');
        if ($frontend && $frontend !== rtrim((string) config('app.url', ''), '/')) {
            return redirect()->away($frontend.'/'.ltrim($request->path(), '/'));
        }
        return response('<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>Town Tech</title></head><body><h1>Town Tech</h1></body></html>', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
