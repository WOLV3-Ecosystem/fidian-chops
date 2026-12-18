<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Support\CurrentBranch;

class PageController extends Controller
{
    private function data(): array
    {
        return ['branches' => Branch::orderBy('id')->get(), 'branch' => CurrentBranch::get()];
    }

    public function home() { return view('site.home', $this->data()); }
    public function menu() { return view('site.menu', $this->data()); }
    public function branches() { return view('site.branches', $this->data()); }
    public function services() { return view('site.services', $this->data()); }
    public function about() { return view('site.about', $this->data()); }
    public function contact() { return view('site.contact', $this->data()); }
}
