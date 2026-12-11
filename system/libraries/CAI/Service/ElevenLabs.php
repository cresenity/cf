<?php

/**
 * ElevenLabs REST API (https://elevenlabs.io/docs) - text-to-speech, speech-to-text and instant voice cloning.
 * Doesn't fit CAI_ServiceAbstract's text/image shape at all (output is raw
 * audio bytes, not JSON), same reasoning CAI_Service_Fal added video() as a
 * new method beyond the abstract contract - ask()/image() both throw "not
 * implemented" here, the real capability is speech().
 *
 * @see https://elevenlabs.io/docs/api-reference/text-to-speech/convert
 */
class CAI_Service_ElevenLabs extends CAI_ServiceAbstract {
    /**
     * @var string
     */
    const DEFAULT_MODEL = 'eleven_multilingual_v2';

    /**
     * Rachel - a stock voice ElevenLabs' own docs use as the default
     * example; [VERIFIKASI] against a real account before production use,
     * voice availability can change.
     *
     * @var string
     */
    const DEFAULT_VOICE_ID = '21m00Tcm4TlvDq8ikWAM';

    /**
     * @var string
     */
    const DEFAULT_STT_MODEL = 'scribe_v1';

    /**
     * @var string
     */
    protected $apiKey;

    /**
     * @param array $options
     */
    public function __construct($options = []) {
        $apiKey = carr::get($options, 'api_key');
        if (empty(trim((string) $apiKey))) {
            throw new InvalidArgumentException('ElevenLabs API key cannot be empty');
        }
        $this->apiKey = $apiKey;
    }

    /**
     * @param array $options
     *
     * @throws CAI_Exception_ClientException
     */
    public function ask(array $options = []) {
        throw new CAI_Exception_ClientException('CAI_Service_ElevenLabs::ask() is not implemented - this service only supports speech().');
    }

    /**
     * @param array $options
     *
     * @throws CAI_Exception_ClientException
     */
    public function image(array $options = []) {
        throw new CAI_Exception_ClientException('CAI_Service_ElevenLabs::image() is not implemented - this service only supports speech().');
    }

    /**
     * @param array $options text, voice_id (default DEFAULT_VOICE_ID),
     *                        model (default eleven_multilingual_v2),
     *                        output_format (default mp3_44100_128),
     *                        language_code (ISO 639-1, optional),
     *                        stability/similarity_boost/style/use_speaker_boost
     *                        (voice_settings, all optional)
     *
     * @throws CAI_Exception_ClientException
     *
     * @return array {audio: raw bytes (string), content_type: string, characters: int}
     */
    public function speech(array $options = []) {
        $text = carr::get($options, 'text', carr::get($options, 'prompt'));
        if (empty($text)) {
            throw new CAI_Exception_ClientException('text cannot be empty');
        }

        $voiceId = carr::get($options, 'voice_id', self::DEFAULT_VOICE_ID);
        $model = carr::get($options, 'model', self::DEFAULT_MODEL);
        $outputFormat = carr::get($options, 'output_format', 'mp3_44100_128');

        $voiceSettings = [];
        foreach (['stability', 'similarity_boost', 'style', 'use_speaker_boost'] as $key) {
            if (array_key_exists($key, $options)) {
                $voiceSettings[$key] = $options[$key];
            }
        }

        $payload = ['text' => $text, 'model_id' => $model];
        $languageCode = carr::get($options, 'language_code');
        if (!empty($languageCode)) {
            $payload['language_code'] = (string) $languageCode;
        }
        if (!empty($voiceSettings)) {
            $payload['voice_settings'] = $voiceSettings;
        }

        try {
            $response = CHTTP::client()
                ->withHeaders(['xi-api-key' => $this->apiKey, 'Content-Type' => 'application/json'])
                ->timeout(60)
                ->post("https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}?output_format={$outputFormat}", $payload);
        } catch (Throwable $ex) {
            throw new CAI_Exception_ClientException('ElevenLabs request failed: ' . $ex->getMessage(), 0, $ex);
        }

        if ($response->failed()) {
            $message = $response->body();
            // error responses are JSON, successful ones are raw audio - only try decoding on failure
            $decoded = json_decode($message, true);
            if (is_array($decoded)) {
                $message = carr::get($decoded, 'detail.message') ?: carr::get($decoded, 'detail') ?: $message;
            }

            throw new CAI_Exception_ClientException('ElevenLabs request failed (HTTP ' . $response->status() . '): ' . (is_string($message) ? $message : json_encode($message)));
        }

        $audio = $response->body();
        if (empty($audio)) {
            throw new CAI_Exception_ClientException('ElevenLabs returned no audio');
        }

        return [
            'audio' => $audio,
            'content_type' => $response->header('Content-Type') ?: 'audio/mpeg',
            'characters' => mb_strlen($text),
        ];
    }

    /**
     * Transcribe audio or video (Scribe).
     *
     * @param array $options audio (raw bytes) or file (local path), filename, model (default scribe_v1),
     *                       language_code, diarize (bool), keyterms (string[], needs scribe_v2 or later),
     *                       timeout (seconds, default 300)
     *
     * @throws CAI_Exception_ClientException
     *
     * @return array decoded response: text, language_code, language_probability, words
     *
     * @see https://elevenlabs.io/docs/api-reference/speech-to-text/convert
     */
    public function speechToText(array $options = []) {
        $audio = carr::get($options, 'audio');
        $file = carr::get($options, 'file');
        if (($audio === null || $audio === '') && $file !== null) {
            $audio = is_file($file) ? file_get_contents($file) : false;
            if ($audio === false) {
                throw new CAI_Exception_ClientException('Cannot read audio file ' . basename((string) $file));
            }
        }
        if ($audio === null || $audio === '') {
            throw new CAI_Exception_ClientException('audio cannot be empty');
        }
        $filename = (string) carr::get($options, 'filename', $file !== null ? basename((string) $file) : 'audio');

        $form = ['model_id' => carr::get($options, 'model', self::DEFAULT_STT_MODEL)];
        $languageCode = carr::get($options, 'language_code');
        if ($languageCode !== null && $languageCode !== '') {
            $form['language_code'] = $languageCode;
        }
        if (carr::get($options, 'diarize')) {
            $form['diarize'] = 'true';
        }
        foreach ((array) carr::get($options, 'keyterms', []) as $keyterm) {
            $form[] = ['name' => 'keyterms', 'contents' => (string) $keyterm];
        }

        try {
            $response = $this->client()->timeout((int) carr::get($options, 'timeout', 300))
                ->attach('file', $audio, $filename)
                ->post('https://api.elevenlabs.io/v1/speech-to-text', $form);
        } catch (Throwable $ex) {
            throw new CAI_Exception_ClientException('ElevenLabs request failed: ' . $ex->getMessage(), 0, $ex);
        }

        return $this->decode($response);
    }

    /**
     * Instant voice clone from one or more audio samples.
     *
     * @param string $name
     * @param array  $files       list of ['path' => local file, 'name' => file name]
     * @param array  $options     description, labels (array), remove_background_noise (bool)
     *
     * @throws CAI_Exception_ClientException
     *
     * @return array {voice_id: string, requires_verification: bool}
     */
    public function addVoice($name, array $files, array $options = []) {
        if (trim((string) $name) === '' || empty($files)) {
            throw new CAI_Exception_ClientException('name and files cannot be empty');
        }
        $request = $this->client()->timeout(180)->asMultipart();
        $handles = [];
        try {
            foreach ($files as $file) {
                $handle = fopen($file['path'], 'r');
                if (!$handle) {
                    throw new CAI_Exception_ClientException('Cannot read sample ' . $file['name']);
                }
                $handles[] = $handle;
                $request = $request->attach('files', $handle, $file['name']);
            }
            $data = ['name' => $name];
            if (!empty($options['description'])) {
                $data['description'] = $options['description'];
            }
            if (!empty($options['labels'])) {
                $data['labels'] = json_encode($options['labels']);
            }
            if (array_key_exists('remove_background_noise', $options)) {
                $data['remove_background_noise'] = $options['remove_background_noise'] ? 'true' : 'false';
            }
            $response = $request->post('https://api.elevenlabs.io/v1/voices/add', $data);
        } catch (CAI_Exception_ClientException $ex) {
            throw $ex;
        } catch (Throwable $ex) {
            throw new CAI_Exception_ClientException('ElevenLabs request failed: ' . $ex->getMessage(), 0, $ex);
        } finally {
            foreach ($handles as $handle) {
                if (is_resource($handle)) {
                    fclose($handle);
                }
            }
        }
        $json = $this->decode($response);
        if (empty($json['voice_id'])) {
            throw new CAI_Exception_ClientException('ElevenLabs returned no voice_id');
        }

        return ['voice_id' => (string) $json['voice_id'], 'requires_verification' => (bool) carr::get($json, 'requires_verification', false)];
    }

    /**
     * @param string $voiceId
     *
     * @throws CAI_Exception_ClientException
     *
     * @return void
     */
    public function deleteVoice($voiceId) {
        try {
            $response = $this->client()->timeout(30)->delete('https://api.elevenlabs.io/v1/voices/' . rawurlencode($voiceId));
        } catch (Throwable $ex) {
            throw new CAI_Exception_ClientException('ElevenLabs request failed: ' . $ex->getMessage(), 0, $ex);
        }
        if ($response->status() !== 404) {
            $this->decode($response);
        }
    }

    /**
     * Voices visible to this account (premade and cloned).
     *
     * @throws CAI_Exception_ClientException
     *
     * @return array list of {voice_id, name, category, labels, preview_url}
     */
    public function voices() {
        try {
            $response = $this->client()->timeout(30)->get('https://api.elevenlabs.io/v1/voices');
        } catch (Throwable $ex) {
            throw new CAI_Exception_ClientException('ElevenLabs request failed: ' . $ex->getMessage(), 0, $ex);
        }

        return (array) carr::get($this->decode($response), 'voices', []);
    }

    /**
     * @return CHTTP_Client_PendingRequest
     */
    protected function client() {
        return CHTTP::client()->withHeaders(['xi-api-key' => $this->apiKey]);
    }

    /**
     * @param CHTTP_Client_Response $response
     *
     * @throws CAI_Exception_ClientException
     *
     * @return array
     */
    protected function decode($response) {
        $decoded = json_decode((string) $response->body(), true);
        if ($response->failed()) {
            $message = is_array($decoded) ? (carr::get($decoded, 'detail.message') ?: carr::get($decoded, 'detail') ?: $response->body()) : $response->body();

            throw new CAI_Exception_ClientException('ElevenLabs request failed (HTTP ' . $response->status() . '): ' . (is_string($message) ? $message : json_encode($message)));
        }

        return is_array($decoded) ? $decoded : [];
    }
}
