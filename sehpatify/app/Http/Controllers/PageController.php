<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
{
    /**
     * رندر هوشمند صفحه: کامل (برای سئو و لود اولیه) یا Partial (برای جابه‌جایی بدون قطع صدا)
     */
    protected function renderPage(Request $request, string $view, array $data = [], array $seo = [])
    {
        $isPartial = $request->header('X-Partial') === '1' || $request->boolean('partial');

        $seoDefaults = [
            'title'       => 'سهپاتیفای | پخش آنلاین موسیقی',
            'description' => 'شنیدن آنلاین جدیدترین آهنگ‌ها، آلبوم‌ها و پلی‌لیست‌ها با کیفیت بالا در سهپاتیفای.',
            'image'       => asset('logo.png'),
            'url'         => $request->fullUrl(),
            'type'        => 'website',
        ];

        $viewData = array_merge($data, [
            'isPartial' => $isPartial,
            'seo'       => array_merge($seoDefaults, array_filter($seo)),
        ]);

        if (!view()->exists($view)) {
            $view = 'player';
        }

        $response = response()->view($view, $viewData);
        $response->header('Vary', 'X-Partial');

        if ($isPartial) {
            $response->header('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    public function home(Request $request)
    {
        $latestTracks = Track::published()->with(['artist', 'artists', 'album'])->latest()->take(12)->get();
        $topTracks    = Track::published()->with(['artist', 'artists'])->orderByDesc('streams')->take(12)->get();
        $artists      = Artist::latest()->take(12)->get();
        $albums       = Album::with('artist')->latest()->take(10)->get();
        $playlists    = Playlist::where('is_public', true)->latest()->take(10)->get();
        $genres       = Genre::orderBy('name')->get();

        return $this->renderPage($request, 'pages.home', compact(
            'latestTracks', 'topTracks', 'artists', 'albums', 'playlists', 'genres'
        ));
    }

    public function tracks(Request $request)
    {
        $tracks = Track::published()
            ->with(['artist', 'artists', 'album', 'genre'])
            ->latest()
            ->paginate(24);

        return $this->renderPage($request, 'pages.tracks', compact('tracks'), [
            'title'       => 'همه آهنگ‌ها | سهپاتیفای',
            'description' => 'آرشیو کامل و پخش آنلاین جدیدترین آهنگ‌ها در سهپاتیفای.',
        ]);
    }

    public function track(Request $request, string $slug)
    {
        // پشتیبانی از ID عددی قدیمی با ریدایرکت 301 به آدرس اسلاگ (برای حفظ سئو)
        if (ctype_digit($slug)) {
            $byId = Track::published()->find($slug);
            if ($byId && $byId->slug) {
                return redirect()->route('tracks.show', $byId->slug, 301);
            }
        }

        $track = Track::published()
            ->with(['artist', 'artists', 'album', 'genre'])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedTracks = Track::published()
            ->with(['artist', 'artists'])
            ->where('id', '!=', $track->id)
            ->when($track->artist_id, fn ($q) => $q->where('artist_id', $track->artist_id))
            ->latest()
            ->take(8)
            ->get();

        $artistName = $track->artist->name ?? ($track->artist ?? 'هنرمند');

        return $this->renderPage($request, 'pages.track', compact('track', 'relatedTracks'), [
            'title'       => "آهنگ {$track->title} از {$artistName} | سهپاتیفای",
            'description' => "پخش آنلاین و متن آهنگ {$track->title} با صدای {$artistName} در سهپاتیفای.",
            'image'       => $track->cover ? asset($track->cover) : asset('logo.png'),
            'type'        => 'music.song',
        ]);
    }

    public function artists(Request $request)
    {
        $artists = Artist::withCount('tracks')->orderByDesc('tracks_count')->paginate(24);

        return $this->renderPage($request, 'pages.artists', compact('artists'), [
            'title'       => 'خواننده‌ها | سهپاتیفای',
            'description' => 'لیست کامل خوانندگان و هنرمندان در سهپاتیفای.',
        ]);
    }

    public function artist(Request $request, string $slug)
    {
        if (ctype_digit($slug)) {
            $byId = Artist::find($slug);
            if ($byId && $byId->slug) {
                return redirect()->route('artists.show', $byId->slug, 301);
            }
        }

        $artist = Artist::with(['genres', 'albums'])->where('slug', $slug)->firstOrFail();

        $tracks = Track::published()
            ->where(function ($q) use ($artist) {
                $q->where('artist_id', $artist->id)
                  ->orWhereHas('artists', fn ($sub) => $sub->where('artists.id', $artist->id));
            })
            ->with(['artist', 'artists', 'album'])
            ->orderByDesc('streams')
            ->get();

        return $this->renderPage($request, 'pages.artist', compact('artist', 'tracks'), [
            'title'       => "آهنگ‌های {$artist->name} | سهپاتیفای",
            'description' => "پخش آنلاین تمامی آهنگ‌ها و آلبوم‌های {$artist->name} در سهپاتیفای.",
            'image'       => $artist->avatar ?? $artist->image ?? asset('logo.png'),
            'type'        => 'profile',
        ]);
    }

    public function albums(Request $request)
    {
        $albums = Album::with('artist')->withCount('tracks')->latest()->paginate(24);

        return $this->renderPage($request, 'pages.albums', compact('albums'), [
            'title'       => 'آلبوم‌ها | سهپاتیفای',
            'description' => 'آرشیو آلبوم‌های موسیقی برای پخش آنلاین در سهپاتیفای.',
        ]);
    }

    public function album(Request $request, string $slug)
    {
        if (ctype_digit($slug)) {
            $byId = Album::find($slug);
            if ($byId && $byId->slug) {
                return redirect()->route('albums.show', $byId->slug, 301);
            }
        }

        $album = Album::with('artist')->where('slug', $slug)->firstOrFail();
        $tracks = $album->tracks()->published()->with(['artist', 'artists'])->get();

        $albumTitle = $album->title ?? $album->name ?? 'آلبوم';

        return $this->renderPage($request, 'pages.album', compact('album', 'tracks'), [
            'title'       => "آلبوم {$albumTitle} | سهپاتیفای",
            'description' => "پخش آنلاین تمام قطعات آلبوم {$albumTitle} در سهپاتیفای.",
            'image'       => $album->cover ? asset($album->cover) : asset('logo.png'),
            'type'        => 'music.album',
        ]);
    }

    public function playlists(Request $request)
    {
        $playlists = Playlist::where('is_public', true)
            ->with('user:id,name,username')
            ->withCount('tracks')
            ->latest()
            ->paginate(24);

        return $this->renderPage($request, 'pages.playlists', compact('playlists'), [
            'title'       => 'پلی‌لیست‌ها | سهپاتیفای',
            'description' => 'گلچین بهترین پلی‌لیست‌های موسیقی در سهپاتیفای.',
        ]);
    }

    public function playlist(Request $request, string $slug)
    {
        if (ctype_digit($slug)) {
            $byId = Playlist::find($slug);
            if ($byId && $byId->slug) {
                return redirect()->route('playlists.show', $byId->slug, 301);
            }
        }

        $playlist = Playlist::with('user:id,name,username')->where('slug', $slug)->firstOrFail();

        $canView = $playlist->is_public
            || (Auth::check() && ($playlist->user_id === Auth::id() || Auth::user()->role === 'مدیر'));

        abort_unless($canView, 404);

        $tracks = $playlist->tracks()->published()->with(['artist', 'artists', 'album'])->get();

        return $this->renderPage($request, 'pages.playlist', compact('playlist', 'tracks'), [
            'title'       => "پلی‌لیست {$playlist->title} | سهپاتیفای",
            'description' => $playlist->desc ?: "پخش آنلاین پلی‌لیست {$playlist->title} در سهپاتیفای.",
            'image'       => $playlist->cover ? asset($playlist->cover) : asset('logo.png'),
            'type'        => 'music.playlist',
        ]);
    }

    public function genre(Request $request, string $slug)
    {
        $genre = Genre::where('slug', $slug)->firstOrFail();
        $tracks = $genre->tracks()->published()->with(['artist', 'artists'])->latest()->paginate(24);
        $artists = $genre->artists()->take(12)->get();

        return $this->renderPage($request, 'pages.genre', compact('genre', 'tracks', 'artists'), [
            'title'       => "آهنگ‌های سبک {$genre->name} | سهپاتیفای",
            'description' => "پخش آنلاین برترین آهنگ‌های سبک {$genre->name} در سهپاتیفای.",
            'image'       => $genre->cover ? asset($genre->cover) : asset('logo.png'),
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $tracks = collect();
        $artists = collect();
        $albums = collect();
        $playlists = collect();

        if ($q !== '') {
            $like = '%' . $q . '%';

            $tracks = Track::published()
                ->with(['artist', 'artists'])
                ->where(function ($query) use ($like) {
                    $query->where('title', 'like', $like)
                          ->orWhere('search_keywords', 'like', $like);
                })
                ->take(24)
                ->get();

            $artists = Artist::where('name', 'like', $like)
                ->orWhere('search_keywords', 'like', $like)
                ->take(12)
                ->get();

            $albums = Album::with('artist')
                ->where('title', 'like', $like)
                ->take(12)
                ->get();

            $playlists = Playlist::where('is_public', true)
                ->where('title', 'like', $like)
                ->take(12)
                ->get();
        }

        return $this->renderPage($request, 'pages.search', compact('q', 'tracks', 'artists', 'albums', 'playlists'), [
            'title'       => $q ? "نتایج جستجو برای «{$q}» | سهپاتیفای" : 'جستجو | سهپاتیفای',
            'description' => 'جستجوی آهنگ، خواننده، آلبوم و پلی‌لیست در سهپاتیفای.',
        ]);
    }

    public function sitemap()
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('tracks.index'), 'priority' => '0.9'],
            ['loc' => route('artists.index'), 'priority' => '0.8'],
            ['loc' => route('albums.index'), 'priority' => '0.8'],
            ['loc' => route('playlists.index'), 'priority' => '0.8'],
        ];

        Track::published()->whereNotNull('slug')->select('slug', 'updated_at')->chunk(200, function ($items) use (&$urls) {
            foreach ($items as $item) {
                $urls[] = ['loc' => route('tracks.show', $item->slug), 'lastmod' => optional($item->updated_at)->toAtomString(), 'priority' => '0.9'];
            }
        });

        Artist::whereNotNull('slug')->select('slug', 'updated_at')->chunk(200, function ($items) use (&$urls) {
            foreach ($items as $item) {
                $urls[] = ['loc' => route('artists.show', $item->slug), 'lastmod' => optional($item->updated_at)->toAtomString(), 'priority' => '0.8'];
            }
        });

        Album::whereNotNull('slug')->select('slug', 'updated_at')->chunk(200, function ($items) use (&$urls) {
            foreach ($items as $item) {
                $urls[] = ['loc' => route('albums.show', $item->slug), 'lastmod' => optional($item->updated_at)->toAtomString(), 'priority' => '0.7'];
            }
        });

        Playlist::where('is_public', true)->whereNotNull('slug')->select('slug', 'updated_at')->chunk(200, function ($items) use (&$urls) {
            foreach ($items as $item) {
                $urls[] = ['loc' => route('playlists.show', $item->slug), 'lastmod' => optional($item->updated_at)->toAtomString(), 'priority' => '0.7'];
            }
        });

        Genre::whereNotNull('slug')->select('slug', 'updated_at')->chunk(200, function ($items) use (&$urls) {
            foreach ($items as $item) {
                $urls[] = ['loc' => route('genres.show', $item->slug), 'lastmod' => optional($item->updated_at)->toAtomString(), 'priority' => '0.6'];
            }
        });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e($u['loc']) . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . e($u['lastmod']) . "</lastmod>\n";
            }
            $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}