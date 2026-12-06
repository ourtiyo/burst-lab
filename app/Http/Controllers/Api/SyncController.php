<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataVersion;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function __invoke(Request $request)
    {
        return DataVersion::where('user_id', $request->user()->id)->pluck('version', 'key');
    }
}
