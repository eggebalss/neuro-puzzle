<?php
namespace App\Http\Controllers;
use App\Models\{Level, Puzzle, Player, PlayerProgress};
use App\Support\WordPuzzle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller {
    public function loginForm() {
        return Auth::user()?->is_admin ? redirect()->route('admin.index') : view('admin.login');
    }
    public function login(Request $request) {
        $data = $request->validate(['email'=>'required|email|max:255','password'=>'required|string|max:255']);
        if (!Auth::attempt($data + ['is_admin'=>true])) {
            return back()->withErrors(['email'=>'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->route('admin.index');
    }
    public function logout(Request $request) {
        Auth::logout();
        // Rotate the session without removing the separate player profile.
        $request->session()->regenerate(true);
        return redirect()->route('admin.login');
    }
    public function index() {
        $levels = Level::withCount('puzzles')->orderBy('order_number')->get();
        $puzzles = Puzzle::with(['level','material'])->orderBy('level_id')->orderBy('id')->paginate(20);
        $stats = ['levels'=>$levels->count(), 'puzzles'=>Puzzle::count(), 'players'=>Player::count(), 'completed'=>PlayerProgress::whereNotNull('completed_at')->count()];
        return view('admin.index',compact('levels','puzzles','stats'));
    }
    public function levelForm(?Level $level = null) {
        return view('admin.level', ['level'=>$level ?? new Level(['is_active'=>true])]);
    }
    public function saveLevel(Request $request, ?Level $level = null) {
        $level ??= new Level;
        $unique = Rule::unique('levels','order_number');
        if ($level->exists) $unique->ignore($level->id);
        $data = $request->validate(['name'=>'required|string|max:100','theme'=>'required|string|max:100','description'=>'nullable|string|max:2000','order_number'=>['required','integer','min:1','max:10000',$unique],'is_active'=>'required|boolean']);
        $level->fill($data)->save();
        return redirect()->route('admin.index')->with('status','Level tersimpan.');
    }
    public function puzzleForm(?Puzzle $puzzle = null) {
        $puzzle ??= new Puzzle(['grid_size'=>3,'jigsaw_size'=>3,'is_active'=>true]);
        $levels = Level::orderBy('order_number')->get();
        return view('admin.puzzle',compact('puzzle','levels'));
    }
    public function savePuzzle(Request $request, ?Puzzle $puzzle = null) {
        $puzzle ??= new Puzzle;
        $data = $request->validate([
            'level_id'=>'required|exists:levels,id','name'=>'required|string|max:80','activity'=>'nullable|string|max:80','description'=>'nullable|string|max:2000',
            'grid_size'=>'required|integer|min:2|max:5','jigsaw_size'=>'required|integer|min:2|max:4','is_active'=>'required|boolean',
            'explanation'=>'required|string|max:10000',
            'image'=>[$puzzle->exists?'nullable':'required','image','mimes:jpg,jpeg,png,webp','extensions:jpg,jpeg,png,webp','max:5120','dimensions:min_width=200,min_height=200,max_width=4096,max_height=4096'],
            'audio'=>'nullable|file|mimes:mp3,wav,ogg,m4a|extensions:mp3,wav,ogg,m4a|max:20480',
            'video'=>'nullable|file|mimes:mp4,webm|extensions:mp4,webm|max:51200',
            'remove_audio'=>'sometimes|boolean','remove_video'=>'sometimes|boolean',
        ]);
        if (count(WordPuzzle::letters($data['name'])) < 1 || count(WordPuzzle::letters($data['name'])) > 80) throw ValidationException::withMessages(['name'=>'Nama harus memiliki 1–80 karakter huruf atau angka yang dapat dimainkan.']);
        if (filled($data['activity'] ?? null) && (count(WordPuzzle::letters($data['activity'])) < 1 || count(WordPuzzle::letters($data['activity'])) > 80)) throw ValidationException::withMessages(['activity'=>'Aktivitas harus memiliki 1–80 karakter huruf atau angka yang dapat dimainkan.']);
        $newFiles = [];
        try {
            DB::transaction(function () use ($request,$puzzle,$data,&$newFiles) {
                $puzzle->fill(collect($data)->only(['level_id','name','activity','description','grid_size','jigsaw_size','is_active'])->all());
                if ($request->hasFile('image')) $puzzle->image_path = 'storage/'.$this->store($request,'image',$newFiles);
                $puzzle->save();
                $material = ['explanation'=>$data['explanation']];
                foreach (['audio','video'] as $kind) {
                    if ($request->hasFile($kind)) $material[$kind.'_path'] = $this->store($request,$kind,$newFiles);
                    elseif ($request->boolean('remove_'.$kind)) $material[$kind.'_path'] = null;
                }
                $puzzle->material()->updateOrCreate([], $material);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($newFiles);
            throw $e;
        }
        return redirect()->route('admin.index')->with('status','Objek dan materi tersimpan.');
    }
    private function store(Request $request,string $kind,array &$newFiles): string {
        $file = $request->file($kind);
        // Random filename and explicit extension allowlist validated above.
        $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('admin-media/'.$kind,$name,'public');
        if (!$path) throw ValidationException::withMessages([$kind=>'File gagal disimpan.']);
        $newFiles[] = $path;
        return $path;
    }
}
