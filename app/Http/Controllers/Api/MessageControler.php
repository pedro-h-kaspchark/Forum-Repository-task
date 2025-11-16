<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Http\Requests\UpdateMessageRequest;
use App\Models\Message;
use App\Models\Chat;
use App\Events\MessageSent;
use App\Jobs\ProcessMessageFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    public function index($chatId, Request $request)
    {
        $perPage = (int) $request->get('per_page', 50);

        $messages = Message::where('chat_id', $chatId)
            ->with('user:id,name')
            ->orderBy('created_at', 'asc')
            ->paginate($perPage);

        return response()->json($messages);
    }

    public function store(StoreMessageRequest $request, $chatId)
    {
        $user = Auth::user();

        // (opcional) verificar se chat existe e user pertence
        // $chat = Chat::findOrFail($chatId);

        // salvar arquivos temporariamente se existirem
        $tmpImagePath = null;
        $tmpFilePath = null;

        if ($request->hasFile('image')) {
            $tmpImagePath = $request->file('image')->store('tmp/messages', null);
        }

        if ($request->hasFile('file')) {
            $tmpFilePath = $request->file('file')->store('tmp/messages', null);
        }

        $message = Message::create([
            'chat_id' => $chatId,
            'user_id' => $user->id,
            'content' => $request->input('content'),
            'image_path' => $tmpImagePath,
            'file_path' => $tmpFilePath,
            'caption' => $request->input('caption'),
            'upload_processing' => $tmpImagePath || $tmpFilePath ? true : false,
        ]);

        if ($tmpImagePath || $tmpFilePath) {
            ProcessMessageFiles::dispatch($message->id, $tmpImagePath, $tmpFilePath);
        }

        broadcast(new MessageSent($message->load('user')))->toOthers();

        return response()->json($message->load('user'), 201);
    }
    public function update(UpdateMessageRequest $request, $id)
    {
        $message = Message::findOrFail($id);
        $user = Auth::user();

        if ($message->user_id !== $user->id) {
            return response()->json(['message' => 'Apenas o autor pode editar a mensagem.'], 403);
        }

        if ($message->created_at->diffInSeconds(now()) > 120) {
            return response()->json(['message' => 'Tempo para editar a mensagem expirou (2 minutos).'], 403);
        }

        $message->content = $request->input('content');
        $message->caption = $request->input('caption');
        $message->edited_at = now();
        $message->save();

        broadcast(new MessageSent($message->fresh()->load('user')))->toOthers();

        return response()->json($message->fresh()->load('user'));
    }

    public function destroy($id)
    {
        $message = Message::findOrFail($id);
        $user = Auth::user();

        if ($message->user_id !== $user->id) {
            return response()->json(['message' => 'Apenas o autor pode remover a mensagem.'], 403);
        }

        $message->delete();

        broadcast(new MessageSent($message))->toOthers();

        return response()->json(['message' => 'Mensagem removida.']);
    }
}
