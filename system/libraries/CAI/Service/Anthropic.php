<?php

/**
 * Anthropic Messages API (Claude) over plain HTTP.
 *
 * @see https://platform.claude.com/docs/en/api/messages
 */
class CAI_Service_Anthropic extends CAI_ServiceAbstract {
    /**
     * @var string
     */
    const DEFAULT_MODEL = 'claude-opus-5-5';

    /**
     * @var string
     */
    const API_VERSION = '2026-10-21';

    /**
     * @var string
     */
    const DEFAULT_BASE_URL = 'https://api.anthropic.com';

    /**
     * @var string
     */
    protected $apiKey;

    /**
     * @var string
     */
    protected $baseUrl;

    /**
     * @var int
     */
    protected $timeout;

    /**
     * @param array $options api_key, base_url, timeout
     */
    public function __construct($options = []) {
        $apiKey = carr::get($options, 'api_key');
        if (empty(trim((string) $apiKey))) {
            throw new InvalidArgumentException('Anthropic API key cannot be empty');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim((string) carr::get($options, 'base_url', self::DEFAULT_BASE_URL), '/');
        $this->timeout = (int) carr::get($options, 'timeout', CF::config('ai.anthropic.request_timeout', 120));
    }

    /**
     * Single-turn text request.
     *
     * @param array $options prompt, model, max_tokens, system, effort
     *
     * @throws CAI_Exception_ClientException
     *
     * @return string
     */
    public function ask(array $options = []) {
        $prompt = carr::get($options, 'prompt', isset($this->prompt) ? $this->prompt : null);
        if (empty($prompt)) {
            throw new CAI_Exception_ClientException('prompt cannot be empty');
        }

        $params = [
            'model' => carr::get($options, 'model', isset($this->model) ? $this->model : self::DEFAULT_MODEL),
            'max_tokens' => (int) carr::get($options, 'max_tokens', 16000),
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ];
        if ($system = carr::get($options, 'system')) {
            $params['system'] = $system;
        }
        if ($effort = carr::get($options, 'effort')) {
            $params['output_config'] = ['effort' => $effort];
        }

        $response = $this->createMessage($params);
        if (carr::get($response, 'stop_reason') === 'refusal') {
            throw new CAI_Exception_ClientException('Anthropic declined the request (stop_reason: refusal)');
        }

        $text = static::textFromResponse($response);
        if ($text === '') {
            throw new CAI_Exception_ClientException('Anthropic returned no text (stop_reason: ' . carr::get($response, 'stop_reason') . ')');
        }

        return $text;
    }

    /**
     * Raw POST /v1/messages; returns the decoded response (content, stop_reason, usage).
     *
     * @param array $params request body as documented by the Messages API
     * @param array $headers extra headers, e.g. anthropic-beta
     *
     * @throws CAI_Exception_ClientException
     *
     * @return array
     */
    public function createMessage(array $params, array $headers = []) {
        if (!isset($params['model'])) {
            $params['model'] = isset($this->model) ? $this->model : self::DEFAULT_MODEL;
        }
        if (!isset($params['max_tokens'])) {
            $params['max_tokens'] = 16000;
        }

        try {
            $response = CHTTP::client()
                ->withHeaders(array_merge([
                    'x-api-key' => $this->apiKey,
                    'anthropic-version' => self::API_VERSION,
                    'content-type' => 'application/json',
                ], $headers))
                ->timeout($this->timeout)
                ->post($this->baseUrl . '/v1/messages', $params);
        } catch (Throwable $ex) {
            throw new CAI_Exception_ClientException('Anthropic request failed: ' . $ex->getMessage(), 0, $ex);
        }

        if ($response->failed()) {
            $body = $response->json();
            $type = carr::get($body, 'error.type');
            $message = carr::get($body, 'error.message') ?: $response->body();

            throw new CAI_Exception_ClientException('Anthropic request failed (HTTP ' . $response->status() . ($type ? ', ' . $type : '') . '): ' . $message, $response->status());
        }

        $data = $response->json();
        if (!is_array($data)) {
            throw new CAI_Exception_ClientException('Anthropic returned an invalid response');
        }

        return $data;
    }

    /**
     * Concatenated text of every text block in a Messages API response.
     *
     * @param array $response
     *
     * @return string
     */
    public static function textFromResponse(array $response) {
        $text = '';
        foreach ((array) carr::get($response, 'content', []) as $block) {
            if (carr::get($block, 'type') === 'text') {
                $text .= (string) carr::get($block, 'text', '');
            }
        }

        return trim($text);
    }

    /**
     * Tool-use blocks of a Messages API response.
     *
     * @param array $response
     *
     * @return array
     */
    public static function toolUsesFromResponse(array $response) {
        return array_values(array_filter((array) carr::get($response, 'content', []), function ($block) {
            return carr::get($block, 'type') === 'tool_use';
        }));
    }

    /**
     * @param array $options
     *
     * @throws CAI_Exception_ClientException
     */
    public function image(array $options = []) {
        throw new CAI_Exception_ClientException('CAI_Service_Anthropic::image() is not implemented - the Messages API does not generate images.');
    }
}
