<?php

namespace App\Http\Controllers;

use App\Support\LandingHeroBuild;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class PublicLandingController
{
    public function __invoke(Request $request, LandingHeroBuild $hero): View
    {
        $signInRoute = match (true) {
            Route::has('login') => 'login',
            Route::has('public.sign-in') => 'public.sign-in',
            default => null,
        };

        $page = [
            'label' => __('public.home'),
            'title' => __('public.welcome', ['app' => config('app.name')]),
            'description' => __($signInRoute === null ? 'public.intro_public' : 'public.intro'),
            'signIn' => $signInRoute === null ? null : ['href' => route($signInRoute), 'label' => __('public.sign_in')],
        ];
        $pilot = config('app.landing_pilot') === true && config('app.react_workspace') === true
            && $request->routeIs('public.home');

        return view('pages.public.home.index', [
            'reactLanding' => $request->routeIs('public.home.pilot') || config('app.react_workspace') === true,
            'page' => $page,
            'builtHero' => $pilot ? $hero->bind($page) : null,
        ]);
    }
}
