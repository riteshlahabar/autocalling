<?php

namespace App\Http\Controllers\Spreadsheet;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\UserFile;

class FilesController extends Controller
{
    public function index(Request $r)
    {
        $q = $r->string('q')->toString();
        $users = User::query()
            ->select('id','name','email','role','active')
            ->when($q, fn($qr) => $qr->where(function($w) use ($q) {
                $like = "%$q%";
                $w->where('name','like',$like)->orWhere('email','like',$like);
            }))
            ->orderBy('name')
            ->paginate(10)->withQueryString();

        $counts = UserFile::select('user_id', DB::raw('COUNT(*) cnt'))
            ->groupBy('user_id')->pluck('cnt','user_id');

        return view('admin.files.index', [
            'users' => $users,
            'fileCounts' => $counts,
            'q' => $q,
        ]);
    }

    public function create(User $user)
    {
        return view('admin.files.upload', compact('user'));
    }

    public function store(Request $request, User $user)
    {
        $request->validate([
            'file' => ['required','file','mimes:xlsx,csv,txt','max:51200'],
        ]);

        $uploaded = $request->file('file');

        $disk = 'public'; // or 'local'/'s3'
        $dir  = "user-files/{$user->id}";

        $ext = $uploaded->getClientOriginalExtension();
        $base = pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME);
        $filename = Str::slug($base) . '-' . Str::uuid() . '.' . $ext;

        $path = $uploaded->storeAs($dir, $filename, $disk);

        UserFile::create([
            'user_id'       => $user->id,
            'disk'          => $disk,
            'path'          => $path,
            'original_name' => $uploaded->getClientOriginalName(),
            'mime'          => $uploaded->getClientMimeType(),
            'size'          => $uploaded->getSize(),
        ]);

        return redirect()->route('files.index')->with('success','File uploaded');
    }

    public function showUserFiles(User $user)
    {
        $files = $user->files()->latest()->paginate(12)->withQueryString();
        return view('admin.files.user_files', compact('user','files'));
    }
}
