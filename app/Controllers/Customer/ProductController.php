<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Libraries\ImageUpload;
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
                'image' => $path !== '' ? (str_starts_with($path, 'products/') ? site_url('api/products/' . (int) $item['product_id'] . '/image') : base_url($path)) : null,
                'photo' => $path === '' ? ($legacyPhotos[$item['product_name']] ?? null) : null,
                'available' => $item['availability'] === 'Available',
            ];
        }, $items);

        return $this->response->setJSON($catalogue);
    }

    public function image(int $productId)
    {
        $row = db_connect()->table('products')->select('image_path')->where('product_id', $productId)->get()->getRowArray();
        $path = $row && $row['image_path'] ? ImageUpload::resolve($row['image_path'], 'products') : null;
        if ($path === null) return $this->response->setStatusCode(404)->setBody('Image not found.');

        $image = getimagesize($path);
        return $this->response->setHeader('Content-Type', $image['mime'])->setHeader('Cache-Control', 'public, max-age=86400')->setBody(file_get_contents($path));
    }
}
