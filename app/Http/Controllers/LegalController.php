<?php
/** Shows the legal pages (terms and privacy). */

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalController extends Controller
{
    /** Shows one legal page. */
    public function show(Request $request, string $type): View
    {
        $content = require resource_path('legal/content.php');
        $user = $request->user();
        $role = $user?->role ?? 'passenger';
        if (! $user && in_array($request->query('role'), ['driver', 'passenger'], true)) {
            $role = $request->query('role');
        }
        if ($role === 'admin') {
            return view('pages.legal', ['doc' => $content['admin'], 'role' => 'admin', 'type' => 'guide']);
        }

        return view('pages.legal', ['doc' => $content[$type][$role], 'role' => $role, 'type' => $type]);
    }
}
