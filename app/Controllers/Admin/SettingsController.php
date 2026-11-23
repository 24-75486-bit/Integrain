<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Store\StoreSettingModel;

class SettingsController extends BaseController
{
    public function index() { return $this->response->setJSON((new StoreSettingModel())->findAll()); }
}
