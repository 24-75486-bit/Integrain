<?php

namespace App\Models\Store;

use CodeIgniter\Model;

class StoreSettingModel extends Model
{
    protected $table = 'store_settings';
    protected $primaryKey = 'setting_key';
    protected $returnType = 'array';
    protected $useAutoIncrement = false;
    protected $allowedFields = ['setting_key', 'setting_value', 'updated_by'];
}
