<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class BarcodeCameraScanner extends Component
{
    public function __construct(
        public string $targetId = 'scanned-barcode-input',
        public string $label = 'Scan Barcode via Kamera',
    ) {}

    public function render(): View
    {
        return view('components.barcode-camera-scanner');
    }
}
