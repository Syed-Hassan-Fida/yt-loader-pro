<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StaticPageController extends Controller
{
    public function faq()    { return view('pages.faq'); }
    public function privacy(){ return view('pages.privacy'); }
    public function contact(){ return view('pages.contact'); }
    public function termsOfService(){ return view('pages.terms-of-service'); }

    public function submitContact(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|max:120',
            'email'   => 'required|email',
            'message' => 'required|max:2000',
        ]);

        // MVP: log it. (Swap for mail later)
        \Log::info('Contact form', $data);

        return back()->with('success', 'Thanks! We received your message.');
    }
}
