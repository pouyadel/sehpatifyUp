<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home()
    {
        return view('player');
    }

    public function tracks()
    {
        return view('player');
    }

    public function track(string $slug)
    {
        return view('player');
    }

    public function artists()
    {
        return view('player');
    }

    public function artist(string $slug)
    {
        return view('player');
    }

    public function albums()
    {
        return view('player');
    }

    public function album(string $slug)
    {
        return view('player');
    }

    public function playlists()
    {
        return view('player');
    }

    public function playlist(string $slug)
    {
        return view('player');
    }

    public function genre(string $slug)
    {
        return view('player');
    }

    public function search(Request $request)
    {
        return view('player');
    }

    public function sitemap()
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>', 200)
            ->header('Content-Type', 'application/xml');
    }
}