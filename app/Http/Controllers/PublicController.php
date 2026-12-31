<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Selection;
use App\Models\Subscriber;
use App\Support\SiteContent;
use App\Support\SiteSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home()
    {
        $data = SiteContent::landing();
        $data['member'] = auth()->check();

        if ($data['member']) {
            $data['products'] = SiteContent::memberProducts(SiteContent::storeCount($data['s']));
            $data['selected'] = Selection::where('user_id', auth()->id())->pluck('quantity', 'product_id')->all();
        }

        return view('landing', $data);
    }

    public function team(): View
    {
        $data = SiteContent::landing();
        abort_unless(SiteContent::hasTeam($data), 404);
        [$executives, $people] = collect($data['items']['team'])->partition(fn ($m) => ($m['group'] ?? 'team') === 'executive');

        return view('team', [
            's' => $data['s'],
            'items' => $data['items'],
            'executives' => $executives->values(),
            'people' => $people->values(),
        ]);
    }

    /** Live search, sorting and "show more" for the landing store; returns ready-made cards. */
    public function catalog(Request $request): JsonResponse
    {
        $s = SiteContent::landing()['s'];
        abort_unless((bool) ($s['show_store'] ?? true), 404);

        $member = $request->user() !== null;
        $sorts = ['newest', 'name'];
        if ($member) {
            // members only: the order alone would tell guests how prices compare
            array_push($sorts, 'price_asc', 'price_desc');
        }
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in($sorts)],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        // names only: matching on descriptions would reveal members-only text to guests
        $query = Product::where('is_active', true)
            ->when($data['q'] ?? null, fn ($q, $term) => $q->where('name', 'like', "%{$term}%"));
        match ($data['sort'] ?? 'newest') {
            'name' => $query->orderBy('name'),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            default => $query->latest(),
        };
        $page = $query->latest('id')->paginate(SiteContent::storeCount($s), ['*'], 'page', (int) ($data['page'] ?? 1));

        $html = view('product-cards', [
            'products' => $page->getCollection()->map(fn ($p) => $member ? $p->toArray() : SiteContent::lockedProduct($p))->all(),
            'member' => $member,
            'selected' => $member ? Selection::where('user_id', $request->user()->id)->pluck('quantity', 'product_id')->all() : [],
            'sym' => $s['currency_symbol'],
            'lock' => SiteSchema::LOCK_ICON,
            'registerUrl' => route('login').'?tab=register',
        ])->render();

        return response()->json(['html' => $html, 'total' => $page->total(), 'more' => $page->hasMorePages()]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:255']]);
        Subscriber::firstOrCreate(['email' => strtolower($data['email'])]);

        return response()->json(['message' => 'Thanks! You are subscribed.']);
    }

    public function sitemap(): Response
    {
        $data = SiteContent::landing();
        $s = $data['s'];
        $lastmod = now()->toAtomString();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .'<url><loc>'.e(url('/')).'</loc><lastmod>'.$lastmod.'</lastmod><changefreq>weekly</changefreq><priority>1.0</priority></url>'
            .(SiteContent::hasTeam($data) ? '<url><loc>'.e(route('team')).'</loc><lastmod>'.$lastmod.'</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>' : '')
            .'</urlset>';

        return response($s['robots'] === 'noindex,nofollow' ? '<?xml version="1.0"?><urlset/>' : $xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $s = SiteContent::settings();
        $body = $s['robots'] === 'noindex,nofollow'
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nAllow: /\nDisallow: /dashboard\nDisallow: /admin\nDisallow: /shop\nDisallow: /notifications\nDisallow: /login\n\nSitemap: ".url('/sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }

    public function ogImage()
    {
        $file = SiteContent::renderDefaultOg(SiteContent::settings());

        return response()->file($file, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=86400']);
    }
}
