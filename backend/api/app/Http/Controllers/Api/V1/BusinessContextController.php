<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;


class BusinessContextController extends Controller
{
    public function show(Request $request)
    {
        $business = $request->attributes->get('currentBusiness');

        return response()->json([
            'success' => true,
            'message' => 'Business context verified',
            'data' => [
                'id' => $business->id,
                'name' => $business->name,
                'business_type' => $business->business_type,
            ],
        ]);
    }
}
