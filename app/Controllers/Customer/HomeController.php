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
            'openPositions' => db_connect()->table('job_openings')->select('opening_id, description')->where('is_open', 1)->where('slots >', 0)->orderBy('description')->get()->getResultArray(),
        ]);
    }

    public function login()
    {
        return view('home', [
            'initialPage' => 'login',
            'openPositions' => db_connect()->table('job_openings')->select('opening_id, description')->where('is_open', 1)->where('slots >', 0)->orderBy('description')->get()->getResultArray(),
        ]);
    }
}
