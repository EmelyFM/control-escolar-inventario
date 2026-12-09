<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        $spaFile = FCPATH . 'app.html';
        if (is_file($spaFile)) {
            return (string) file_get_contents($spaFile);
        }

        return view('welcome_message');
    }
}
