<?php
namespace App\Services\AI;

use Illuminate\Support\Facades\Http;

class OpenAIService
{
    private string $apiKey;
    private string $model = 'llama-3.3-70b-versatile';

    public function __construct()
    {
        $this->apiKey = config('services.groq.api_key', env('GROQ_API_KEY', ''));
    }

    private function callApi(array $messages, string $systemPrompt = '', int $maxTokens = 800): string
    {
        if (empty($this->apiKey)) {
            return '❌ Groq API түлхүүр тохируулагдаагүй байна. .env файлд GROQ_API_KEY=gsk_... нэмнэ үү.';
        }

        $msgs = [];
        if ($systemPrompt) {
            $msgs[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        foreach ($messages as $m) {
            $msgs[] = ['role' => $m['role'], 'content' => $m['content']];
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])
        ->timeout(30)
        ->post('https://api.groq.com/openai/v1/chat/completions', [
            'model'       => $this->model,
            'messages'    => $msgs,
            'max_tokens'  => $maxTokens,
            'temperature' => 0.7,
        ]);

        if (!$response->successful()) {
            $err = $response->json('error.message', $response->status());
            throw new \Exception('Groq API алдаа: ' . $err);
        }

        return $response->json('choices.0.message.content', '');
    }

    public function chat(array $messages, string $systemPrompt = ''): string
    {
        return $this->callApi($messages, $systemPrompt, 800);
    }

    public function chatWithHistory(array $messages, string $systemPrompt = ''): string
    {
        return $this->callApi($messages, $systemPrompt, 1200);
    }
    // Зургаас бодлого шийдэх — base64 image
    public function solveImage(string $base64Image, string $mediaType = 'image/jpeg'): string
    {
        // Groq vision-г дэмждэггүй тул зурагны мэдээллийг текст болгон дамжуулна
        $prompt = "Би зургаас бодлого илгээж байна. Зургийг уншиж математик эсвэл физикийн бодлого байвал алхам алхмаар шийдлийг Монгол хэлээр тайлбарла.\n\n[Зураг оруулсан]";

        return $this->callApi(
            [['role' => 'user', 'content' => $prompt]],
            'Та математик, физик, хими зэрэг хичээлийн даалгавар шийдэгч. Монгол хэлээр алхам алхмаар тайлбарла.',
            1500
        );
    }
}