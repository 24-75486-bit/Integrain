<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ImageUpload;
use App\Models\Product\ProductModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class ProductController extends BaseController
{
    public function index(): ResponseInterface
    {
        $rows = (new ProductModel())->catalogue(trim((string) $this->request->getGet('q')));
        $products = array_map(static fn (array $row): array => [
            'id' => (int) $row['product_id'],
            'name' => $row['product_name'],
            'type' => $row['category'],
            'price' => (float) $row['unit_price'],
            'weight' => 'per ' . $row['unit'],
            'image' => empty($row['image_path']) ? '' : site_url('api/products/' . $row['product_id'] . '/image'),
        ], $rows);

        return $this->response->setJSON($products);
    }

    public function create(): ResponseInterface
    {
        return $this->save();
    }

    public function update(int $productId): ResponseInterface
    {
        return $this->save($productId);
    }

    private function save(?int $productId = null): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        $name = trim((string) ($data['name'] ?? ''));
        $category = trim((string) ($data['type'] ?? ''));
        $price = $data['price'] ?? null;
        $unitLabel = trim((string) ($data['weight'] ?? ''));
        $unitMap = ['per kg' => 'kg', 'per sack' => 'sack', 'kg' => 'kg', 'sack' => 'sack'];
        if ($name === '' || mb_strlen($name) > 100 || ! is_numeric($price) || (float) $price <= 0 || ! isset($unitMap[$unitLabel])) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a product name, valid category, price, and unit.']);
        }

        $db = db_connect();
        $categoryRow = $db->table('product_categories')->select('category_id')->where('category_name', $category)->get()->getRowArray();
        if (! $categoryRow) return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a valid product category.']);

        $model = new ProductModel();
        $existing = $productId ? $model->find($productId) : null;
        if ($productId && ! $existing) return $this->response->setStatusCode(404)->setJSON(['message' => 'Product not found.']);
        $newImagePath = null;
        try {
            $imageData = (string) ($data['image'] ?? '');
            if (str_starts_with($imageData, 'data:image/')) {
                $newImagePath = ImageUpload::saveDataUri($imageData, 'products');
            }
            $record = [
                'product_code' => $existing['product_code'] ?? 'RC-' . strtoupper(bin2hex(random_bytes(5))),
                'product_name' => $name,
                'category_id' => (int) $categoryRow['category_id'],
                'description' => $existing['description'] ?? null,
                'image_path' => $newImagePath ?? ($existing['image_path'] ?? null),
                'unit' => $unitMap[$unitLabel],
                'unit_price' => round((float) $price, 2),
                'updated_by' => (int) session()->get('user_id'),
            ];
            if ($productId) {
                $saved = $model->update($productId, $record);
                if (! $saved) throw new \RuntimeException('Product changes could not be saved.');
                if ($newImagePath !== null && ! empty($existing['image_path'])) ImageUpload::delete($existing['image_path'], 'products');
                $savedId = $productId;
            } else {
                $savedId = (int) $model->insert($record, true);
                if (! $savedId) throw new \RuntimeException('Product could not be saved.');
            }

            return $this->response->setStatusCode($productId ? 200 : 201)->setJSON(['message' => 'Product saved.', 'product_id' => $savedId]);
        } catch (Throwable $e) {
            ImageUpload::delete($newImagePath, 'products');
            log_message('error', 'Product save failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'The product could not be saved. Please try again.']);
        }
    }
}
