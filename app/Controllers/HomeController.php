<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\StoreSettingModel;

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
