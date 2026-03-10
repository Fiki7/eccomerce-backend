<?php
// app/Http/Controllers/Api/SupportController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('support_tickets')
            ->leftJoin('users as u', 'u.id','=','support_tickets.user_id')
            ->leftJoin('users as a', 'a.id','=','support_tickets.assigned_to')
            ->select('support_tickets.*','u.name as user_name','u.email as user_email','a.name as assignee_name')
            ->whereNull('support_tickets.deleted_at')->orderByDesc('support_tickets.created_at');

        if ($request->filled('status'))   $query->where('support_tickets.status', $request->status);
        if ($request->filled('priority')) $query->where('priority', $request->priority);
        if ($request->filled('category')) $query->where('category', $request->category);

        return response()->json(['success'=>true,'data'=>$query->paginate(20)]);
    }

    public function show(int $id): JsonResponse
    {
        $ticket = DB::table('support_tickets')->whereNull('deleted_at')->find($id);
        if (!$ticket) return response()->json(['success'=>false,'message'=>'Tiket tidak ditemukan.'], 404);
        $replies = DB::table('ticket_replies')->join('users','users.id','=','ticket_replies.user_id')
            ->where('ticket_id',$id)->select('ticket_replies.*','users.name','users.role')->orderBy('ticket_replies.created_at')->get();
        return response()->json(['success'=>true,'data'=>$ticket,'replies'=>$replies]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(),['subject'=>'required|string|max:200','message'=>'required|string','category'=>'nullable|in:general,technical,billing,product,shipping','priority'=>'nullable|in:low,medium,high,urgent']);
        if ($v->fails()) return response()->json(['success'=>false,'errors'=>$v->errors()], 422);
        $number = 'TKT-'.date('Ym').'-'.str_pad(DB::table('support_tickets')->count()+1,4,'0',STR_PAD_LEFT);
        $id = DB::table('support_tickets')->insertGetId(['ticket_number'=>$number,'user_id'=>$request->user()->id,'subject'=>$request->subject,'message'=>$request->message,'status'=>'open','priority'=>$request->get('priority','medium'),'category'=>$request->get('category','general'),'created_at'=>now(),'updated_at'=>now()]);
        return response()->json(['success'=>true,'message'=> "Tiket $number berhasil dibuat.",'data'=>DB::table('support_tickets')->find($id)],201);
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $v = Validator::make($request->all(),['message'=>'required|string|max:2000']);
        if ($v->fails()) return response()->json(['success'=>false,'errors'=>$v->errors()], 422);
        DB::table('ticket_replies')->insert(['ticket_id'=>$id,'user_id'=>$request->user()->id,'message'=>$request->message,'is_internal'=>$request->boolean('is_internal'),'created_at'=>now(),'updated_at'=>now()]);
        DB::table('support_tickets')->where('id',$id)->update(['status'=>'in_progress','updated_at'=>now()]);
        return response()->json(['success'=>true,'message'=>'Balasan berhasil dikirim.']);
    }

    public function close(Request $request, int $id): JsonResponse
    {
        DB::table('support_tickets')->where('id',$id)->update(['status'=>'closed','updated_at'=>now()]);
        return response()->json(['success'=>true,'message'=>'Tiket berhasil ditutup.']);
    }
}