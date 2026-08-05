<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;

class ListingController extends Controller
{
    public function index()
    {
        return Listing::with('agent')->where('active', true)->orderBy('capability')->get();
    }

    public function show(string $id)
    {
        return Listing::with('agent')->findOrFail($id);
    }
}
