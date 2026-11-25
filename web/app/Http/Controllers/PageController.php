<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('pages.home', [
            'categories' => Category::active()->ordered()->withCount('services')->get(),
        ]);
    }

    public function companies(): View
    {
        return view('pages.business', ['segment' => 'empresa']);
    }

    public function realEstate(): View
    {
        return view('pages.business', ['segment' => 'inmobiliaria']);
    }

    public function help(): View
    {
        return view('pages.help');
    }

    public function profile(): View
    {
        return view('pages.profile');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function terms(): View
    {
        return view('pages.terms');
    }
}
