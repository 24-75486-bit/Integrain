<?php

namespace App\Controllers;

use App\Models\StoreSettingModel;

class SettingsController extends BaseController
{
    public function index() { return $this->response->setJSON((new StoreSettingModel())->findAll()); }
}
