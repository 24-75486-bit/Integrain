<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\Product\ProductModel;
use App\Models\Store\StoreSettingModel;

class HomeController extends BaseController
{
    public function index()
    {
        return view('home', [
            'products' => (new ProductModel())->catalogue(),
            'settings' => array_column((new StoreSettingModel())->findAll(), 'setting_value', 'setting_key'),
        ]);
    }
}
