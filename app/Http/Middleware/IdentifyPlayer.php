<?php
namespace App\Http\Middleware;
use App\Models\Player;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
class IdentifyPlayer {
    public function handle(Request $request, Closure $next) {
        $cookie = $request->cookie('neuro_player');
        $token = $cookie ?: $request->session()->get('neuro_player_token');
        $player = is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token)
            ? Player::where('token_hash', hash('sha256',$token))->first() : null;
        if (!$player) {
            $token = bin2hex(random_bytes(32));
            $player = Player::create(['token_hash'=>hash('sha256',$token),'name'=>$request->session()->get('player_name')]);
        }
        if ($cookie !== $token) Cookie::queue(Cookie::make('neuro_player',$token,525600,'/',null,$request->isSecure(),true,false,'lax'));
        $request->session()->put('neuro_player_token',$token);
        if ($player->name) $request->session()->put('player_name',$player->name);
        else $request->session()->forget('player_name');
        $request->attributes->set('neuro_player',$player);
        return $next($request);
    }
}
