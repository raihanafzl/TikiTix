<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatRequest;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ChatbotController extends Controller
{
    public function __construct(private GeminiService $gemini) {}

    public function send(ChatRequest $request): JsonResponse
    {
        $message = (string) $request->validated('message');
        $history = $request->session()->get('chatbot.history', []);

        $reply = $this->gemini->reply($history, $message);

        $history[] = ['role' => 'user', 'parts' => [['text' => $message]]];
        $history[] = ['role' => 'model', 'parts' => [['text' => $reply]]];

        $request->session()->put('chatbot.history', array_slice($history, -10));

        return response()->json(['reply' => $reply]);
    }

    public function reset(Request $request): Response
    {
        $request->session()->forget('chatbot.history');

        return response()->noContent();
    }
}
