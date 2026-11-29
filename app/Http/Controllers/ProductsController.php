<?php

namespace App\Http\Controllers;
use App\Models\Products;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductsController extends Controller
{
    // home page
    public function home(Request $request)
    {
        $products = Products::orderBy('id', 'ASC')->get();

        $menu = [
            ['id' => 1, 'name' => 'Home', 'url' => '/'],
            ['id' => 2, 'name' => 'Products', 'url' => '/view-product'],
        ];

        if ($this->isApiRequest($request)) {
            return $this->apiSuccess([
                'products' => $products,
                'menu'     => $menu,
            ], 'Home data retrieved successfully.');
        }

        return view('Frontend.home', compact('products', 'menu'));
    }

    public function index(Request $request)
    {
        if ($this->isApiRequest($request)) {
            return $this->apiSuccess([
                'base_currency' => 'USD',
                'currencies'    => ['USD', 'KHR', 'THB'],
            ], 'Exchange information retrieved successfully.');
        }

        return view('Frontend.index');
    }
}