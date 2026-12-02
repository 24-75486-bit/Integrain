<?php

namespace App\Models\Product;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'product_id';
    protected $returnType = 'array';
    protected $updatedField = 'updated_at';
    protected $useTimestamps = true;
    protected $createdField = '';
    protected $allowedFields = ['product_code', 'product_name', 'category_id', 'description', 'image_path', 'unit', 'unit_price', 'is_available', 'updated_by'];

    public function catalogue(?string $keyword = null): array
    {
        $query = $this->db->table('v_product_list');
        if ($keyword !== null && $keyword !== '') $query->groupStart()->like('product_name', $keyword)->orLike('category', $keyword)->orLike('description', $keyword)->groupEnd();
        return $query->get()->getResultArray();
    }
}
