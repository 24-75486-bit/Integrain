<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\Product\ProductModel;

class ProductController extends BaseController
{
    public function index()
    {
        $items = (new ProductModel())->catalogue($this->request->getGet('q'));

        // The imported records have no image_path values. Keep the original
        // catalogue photography as a display fallback without changing data.
        $legacyPhotos = [
            'Dinorado Premium' => 'photo-1592997571659-0b21ff64313b',
            'Jasmine Rice' => 'photo-1516684732162-798a0062be99',
            'NFA Regular Milled' => 'photo-1586201375761-83865001e31c',
            'Sinandomeng 25kg' => 'photo-1574323347407-f5e1ad6d020b',
        ];

        $catalogue = array_map(static function (array $item) use ($legacyPhotos): array {
            $path = trim((string) ($item['image_path'] ?? ''));
            return [
                'id' => (int) $item['product_id'],
                'name' => $item['product_name'],
                'type' => $item['category'],
                'price' => (float) $item['unit_price'],
                'weight' => 'per ' . $item['unit'],
                'image' => $path !== '' ? base_url($path) : null,
                'photo' => $path === '' ? ($legacyPhotos[$item['product_name']] ?? null) : null,
                'available' => $item['availability'] === 'Available',
            ];
        }, $items);

        return $this->response->setJSON($catalogue);
    }
}
