<?php

namespace App\Http\Controllers;

use App\Exports\InventoryExport;
use App\Support\Inventory;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class InventoryController extends Controller
{
    /** Downloads the whole warehouse as an Excel sheet (admin only). */
    public function export(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);
        abort_unless(Inventory::ready(), 503, 'Inventory tables are not installed.');

        $category = $request->query('category');
        $category = array_key_exists((string) $category, Inventory::CATEGORIES) ? $category : null;

        return Excel::download(
            new InventoryExport($category),
            'inventory-' . ($category ? $category . '-' : '') . now()->format('Y-m-d') . '.xlsx'
        );
    }
}
