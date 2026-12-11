<?php
namespace App\Http\Controllers;

use App\Models\{Channel, Event, Room, Session, Ticket};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form() { return view('login'); }

    public function login(Request $request)
    {
        $data = ['email' => (string) $request->input('email'), 'password' => (string) $request->input('password')];
        if (! auth()->attempt($data)) {
            return back()->withInput($request->only('email'))->with('error', 'Email or password not correct');
        }
        $request->session()->regenerate();
        return redirect()->route('events.index');
    }

    public function logout(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
