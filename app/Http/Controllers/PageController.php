<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    private const PAGES = [
        'about' => [
            'view' => 'pages.about',
            'title' => 'About Us — CashFlow Circle',
        ],
        'contact' => [
            'view' => 'pages.contact',
            'title' => 'Contact — CashFlow Circle',
        ],
        'pricing' => [
            'view' => 'pages.pricing',
            'title' => 'Pricing — CashFlow Circle',
        ],
        'privacy' => [
            'view' => 'pages.privacy',
            'title' => 'Privacy Policy — CashFlow Circle',
        ],
        'terms' => [
            'view' => 'pages.terms',
            'title' => 'Terms of Service — CashFlow Circle',
        ],
    ];

    public function show(string $page)
    {
        if (! isset(self::PAGES[$page])) {
            abort(404);
        }

        $page = self::PAGES[$page];

        return view($page['view'])->with('pageTitle', $page['title']);
    }
}
