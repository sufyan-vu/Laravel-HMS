<?php

namespace App\Http\Controllers;

use App\Models\IndividualAsset;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Picqer\Barcode\Types\TypeCode128;
use Picqer\Barcode\Renderers\SvgRenderer;

class AssetBarcodeController extends Controller
{
    /**
     * Generate the machine-readable Code 128 barcode as SVG.
     */
    public function image(IndividualAsset $asset): Response
    {
        abort_if(empty($asset->barcode), 404, 'Asset barcode not found.');

        $barcode = (new TypeCode128())->getBarcode($asset->barcode);

        $svg = (new SvgRenderer())->render(
            $barcode,
            $barcode->getWidth() * 2,
            90
        );

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Display a printable asset label.
     */
    public function label(IndividualAsset $asset): View
    {
        $asset->load([
            'inventoryItem',
            'location',
            'department',
        ]);

        abort_if(empty($asset->barcode), 404, 'Asset barcode not found.');

        return view('inventory.assets.barcode', compact('asset'));
    }
}
