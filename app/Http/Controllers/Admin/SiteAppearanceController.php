<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin > Apparence du site : largeur du site public.
 *  - « boxed » : contenu centré sur 1440 px au plus (réglage par défaut) ;
 *  - « full »  : pleine largeur de l'écran.
 * Lu par resources/views/site/layout.blade.php (classe site--boxed / site--full).
 */
class SiteAppearanceController extends Controller
{
    public const WIDTHS = ['boxed', 'full'];

    public function edit(): View
    {
        return view('admin.site-appearance.edit', [
            'width' => SiteSettings::get('site.layout_width', 'boxed') === 'full' ? 'full' : 'boxed',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'layout_width' => ['required', Rule::in(self::WIDTHS)],
        ]);

        SiteSettings::set(['site.layout_width' => $validated['layout_width']]);

        $label = $validated['layout_width'] === 'full' ? 'pleine largeur' : 'centrée (boxed)';
        ActivityLogger::log('updated', 'Largeur du site public : ' . $label);

        return redirect()->route('admin.site-appearance.edit')->with('status', 'Le site public s’affiche maintenant en ' . $label . '.');
    }
}
