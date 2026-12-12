<?php
class OpenAIService {
    private $apiKey;

    public function __construct() {
        $this->apiKey = ($_ENV['API_KEY_OPEN_AI'] ?? getenv('API_KEY_OPEN_AI')) ?: ($_ENV['OPENAI_API_KEY'] ?? getenv('OPENAI_API_KEY'));
    }

    public function sendMessage($messages){

        if (!$this->apiKey) {
            throw new RuntimeException('Missing chat credentials');
        }
        $data = [
            "model" => "gpt-4.1-mini",
            "messages" => $messages,
            "temperature" => 0.7
        ];

        $ch = curl_init("https://api.openai.com/v1/chat/completions");

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "Authorization: Bearer ".$this->apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode($data)
        ]);

        $response = curl_exec($ch);

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        curl_close($ch);
        if ($errno || $status !== 200) {
            throw new RuntimeException('Chat upstream failed', $errno ?: $status);
        }
        $result = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        return $result['choices'][0]['message']['content'] ?? '';
    }
}
