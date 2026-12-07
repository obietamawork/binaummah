<?php
class Donasi extends Controller {
    public function index() {
        $this->loadView('donasi', [], 'donasi');
    }
}
