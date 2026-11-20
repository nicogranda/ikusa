<?php
class OpenAIService {
    private $apiKey;

    public function __construct() {
        $this->apiKey = $_ENV['API_KEY_OPEN_AI'] ?? '';
    }

    public function sendMessage($messages, bool $strict = false){

        $data = [
            "model" => "gpt-4.1-mini",
            "messages" => $messages,
            "temperature" => 0.7
        ];

        $ch = curl_init("https://api.openai.com/v1/chat/completions");

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "Authorization: Bearer ".$this->apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode($data)
        ]);

        if ($strict) {
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        }

        $response = curl_exec($ch);

        if ($strict) {
            $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            $result = is_string($response) ? json_decode($response, true) : null;
            $content = $result['choices'][0]['message']['content'] ?? null;
            if ($status < 200 || $status >= 300 || !is_string($content) || trim($content) === '') {
                throw new RuntimeException('OpenAI did not return a chat response');
            }
            return $content;
        }

        if(curl_errno($ch)){
            return "Curl error: " . curl_error($ch);
        }

        curl_close($ch);

        $result = json_decode($response,true);

        if(isset($result['error'])){
            return "API Error: ".$result['error']['message'];
        }

        return $result['choices'][0]['message']['content'] ?? "Sin respuesta";
    }
}
