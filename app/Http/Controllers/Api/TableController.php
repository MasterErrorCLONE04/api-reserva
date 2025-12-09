<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;

class TableController extends Controller
{
    public function index()
    {
        $tables = DiningTable::select('id', 'number')->orderBy('number')->get();

        return response()->json([
            'success' => true,
            'data' => $tables,
        ]);
    }
}

