<?php

namespace App\Http\Controllers;

use App\Services\PublicCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly PublicCatalogService $publicCatalogService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->publicCatalogService->getLandingPageData(
            $request->only(['category', 'sort'])
        );

        return view('home', $data);
    }
}
