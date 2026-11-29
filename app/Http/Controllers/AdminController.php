<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function admin_dashboard(Request $request)
    {
        $user = $request->user();

        if ($this->isApiRequest($request)) {
            return $this->apiSuccess([
                'user' => $user,
            ], 'Admin dashboard retrieved successfully.');
        }

        return view('admin.dashboard', compact('user'));
    }

  
}