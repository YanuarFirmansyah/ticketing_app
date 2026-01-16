<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function show(Event $event)
    {   
        // Eager loading: load relasi tikets, kategori, user sekaligus
        // Ini mencegah N+1 Query Problem
        // Load kategori untuk ditampilkan
        $event->load(['tikets', 'kategori', 'user']);

        return view('events.show', compact('event'));
    }
}
