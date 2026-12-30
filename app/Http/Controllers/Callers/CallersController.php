<?php

namespace App\Http\Controllers\Callers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Caller;
use Illuminate\Support\Facades\Hash;

class CallersController extends Controller
{
   public function index()
{
    $q = request('q');

    $callers = \App\Models\Caller::query()
        ->when($q, fn($qr) => $qr->where(function ($w) use ($q) {
            $like = "%{$q}%";
            $w->where('name', 'like', $like)
              ->orWhere('mobile_number', 'like', $like);
        }))
        ->orderBy('name')
        ->paginate(12)
        ->withQueryString();

    return view('callers.index', compact('callers', 'q'));
}


public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'nullable|email|unique:callers,email', // Add email validation
        'mobile_number' => 'required|string|unique:callers',
        'password' => 'required|string|min:6',
    ]);

    Caller::create([
        'name' => $request->name,
        'email' => $request->email, // Add email
        'mobile_number' => $request->mobile_number,
        'password' => bcrypt($request->password),
    ]);

    return redirect()->route('callers.index')->with('success', 'Caller created successfully');
}



public function update(Request $request, Caller $caller)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'nullable|email|unique:callers,email,' . $caller->id, // Add email validation
        'mobile_number' => 'required|string|unique:callers,mobile_number,' . $caller->id,
        'password' => 'nullable|string|min:6',
    ]);

    $caller->update([
        'name' => $request->name,
        'email' => $request->email, // Add email
        'mobile_number' => $request->mobile_number,
    ]);

    if ($request->filled('password')) {
        $caller->update(['password' => bcrypt($request->password)]);
    }

    return redirect()->route('callers.index')->with('success', 'Caller updated successfully');
}


public function destroy(Caller $caller)
{
    $caller->tokens()->delete();
    $caller->delete();

    return redirect()->route('callers.index')->with('success', 'Caller deleted successfully');
}


}
