<?php

namespace Cresenity\Vendor\Wago;

/**
 * Pesan masuk dari webhook WA-GO `device:message:incoming`, dibaca dari `message.normalized` bila ada, selain itu dari pesan mentah.
 */
class IncomingMessage {
    const WRAPPERS = ['ephemeralMessage', 'viewOnceMessage', 'viewOnceMessageV2', 'viewOnceMessageV2Extension', 'documentWithCaptionMessage', 'editedMessage'];

    const MEDIA_TYPES = [
        'imageMessage' => 'image',
        'videoMessage' => 'video',
        'documentMessage' => 'document',
        'stickerMessage' => 'sticker',
        'locationMessage' => 'location',
        'contactMessage' => 'vcard',
        'reactionMessage' => 'reaction',
        'pollCreationMessage' => 'poll',
    ];

    /**
     * @var array
     */
    protected $message;

    /**
     * @var array
     */
    protected $normalized;

    /**
     * @param array $message isi `data.message` webhook
     */
    public function __construct(array $message) {
        $this->message = $message;
        $normalized = $message['normalized'] ?? null;
        $this->normalized = is_array($normalized) ? $normalized : $this->normalizeRaw($message);
    }

    /**
     * Terima body webhook utuh (`{type, data: {message}}`), `data`, atau `message`.
     *
     * @param array $payload
     *
     * @return static
     */
    public static function fromWebhook(array $payload) {
        if (isset($payload['data']['message']) && is_array($payload['data']['message'])) {
            return new static($payload['data']['message']);
        }
        if (isset($payload['message']) && is_array($payload['message'])) {
            return new static($payload['message']);
        }

        return new static($payload);
    }

    /**
     * @return null|string
     */
    public function messageId() {
        return $this->normalized['messageId'] ?? null;
    }

    /**
     * Jid percakapan: `<id>@g.us` untuk grup, `<nomor>@s.whatsapp.net` untuk pribadi.
     *
     * @return null|string
     */
    public function chatJid() {
        return $this->normalized['chatJid'] ?? null;
    }

    /**
     * @return bool
     */
    public function isGroup() {
        return (bool) ($this->normalized['isGroup'] ?? false);
    }

    /**
     * @return bool
     */
    public function fromMe() {
        return (bool) ($this->normalized['fromMe'] ?? false);
    }

    /**
     * Jid nomor pengirim; bisa tetap `@lid` bila nomornya belum terpetakan.
     *
     * @return null|string
     */
    public function senderJid() {
        return $this->normalized['senderJid'] ?? null;
    }

    /**
     * @return null|string
     */
    public function senderLid() {
        return $this->normalized['senderLid'] ?? null;
    }

    /**
     * Nomor pengirim tanpa domain jid, null bila belum terpetakan.
     *
     * @return null|string
     */
    public function senderPhone() {
        $jid = (string) $this->senderJid();

        return substr($jid, -15) === '@s.whatsapp.net' ? substr($jid, 0, -15) : null;
    }

    /**
     * @return null|string
     */
    public function senderName() {
        return $this->normalized['senderName'] ?? null;
    }

    /**
     * chat, image, video, document, audio, ptt, sticker, location, vcard, reaction, poll, atau null.
     *
     * @return null|string
     */
    public function type() {
        return $this->normalized['type'] ?? null;
    }

    /**
     * Teks pesan atau caption media.
     *
     * @return string
     */
    public function text() {
        return (string) ($this->normalized['text'] ?? '');
    }

    /**
     * @return array<int, array{jid: null|string, lid: null|string}>
     */
    public function mentions() {
        return (array) ($this->normalized['mentions'] ?? []);
    }

    /**
     * Apakah salah satu jid (nomor atau lid) disebut di pesan ini.
     *
     * @param string[] $jids
     *
     * @return bool
     */
    public function mentionsAny(array $jids) {
        $jids = array_filter(array_map([static::class, 'bareJid'], $jids));
        foreach ($this->mentions() as $mention) {
            if (in_array($mention['jid'] ?? null, $jids, true) || in_array($mention['lid'] ?? null, $jids, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pesan yang dibalas: `{messageId, senderJid, senderLid, type, text}`, atau null.
     *
     * @return null|array
     */
    public function quoted() {
        $quoted = $this->normalized['quoted'] ?? null;

        return is_array($quoted) ? $quoted : null;
    }

    /**
     * @return null|string
     */
    public function quotedMessageId() {
        $quoted = $this->quoted();

        return $quoted ? ($quoted['messageId'] ?? null) : null;
    }

    /**
     * @return null|int
     */
    public function timestamp() {
        $timestamp = $this->normalized['timestamp'] ?? null;

        return $timestamp ? (int) $timestamp : null;
    }

    /**
     * @return bool
     */
    public function hasMedia() {
        return (bool) ($this->message['hasMedia'] ?? false);
    }

    /**
     * @return array
     */
    public function toArray() {
        return $this->normalized;
    }

    /**
     * Payload mentah, untuk kebutuhan di luar bentuk rapi.
     *
     * @return array
     */
    public function raw() {
        return $this->message;
    }

    /**
     * @param mixed $jid
     *
     * @return null|string
     */
    public static function bareJid($jid) {
        if (!is_string($jid) || $jid === '') {
            return null;
        }

        return preg_replace('/:\d+@/', '@', $jid);
    }

    /**
     * Cadangan untuk node WA-GO yang belum mengirim `normalized`.
     *
     * @param array $message
     *
     * @return array
     */
    protected function normalizeRaw(array $message) {
        $key = is_array($message['key'] ?? null) ? $message['key'] : [];
        $raw = $message['raw'] ?? ($message['rawFull']['message'] ?? []);
        $content = static::contentOf(is_array($raw) ? $raw : []);
        $contextInfo = is_array($content['node']['contextInfo'] ?? null) ? $content['node']['contextInfo'] : [];
        $remoteJid = static::bareJid($key['remoteJid'] ?? null);
        $isGroup = $remoteJid !== null && substr($remoteJid, -5) === '@g.us';
        $fromMe = (bool) ($key['fromMe'] ?? ($message['fromMe'] ?? false));

        $resolved = [];
        foreach ((array) ($message['mentionedJidList'] ?? []) as $item) {
            if (is_array($item) && !empty($item['raw']) && !empty($item['jid'])) {
                $resolved[static::bareJid($item['raw'])] = static::bareJid($item['jid']);
            }
        }

        $chatJid = $isGroup ? $remoteJid : static::phoneJid($remoteJid, $key['remoteJidAlt'] ?? ($key['senderPn'] ?? null), $resolved);
        $senderJid = null;
        $senderLid = null;
        if ($isGroup) {
            $participant = static::bareJid($key['participant'] ?? null);
            $senderLid = static::isLid($participant) ? $participant : null;
            $senderJid = static::phoneJid($participant, $key['participantAlt'] ?? ($key['participantPn'] ?? null), $resolved);
        } elseif (!$fromMe) {
            $senderLid = static::isLid($remoteJid) ? $remoteJid : null;
            $senderJid = $chatJid;
        }

        $mentions = [];
        foreach ((array) ($contextInfo['mentionedJid'] ?? []) as $jid) {
            $jid = static::bareJid($jid);
            $mentions[] = ['jid' => static::phoneJid($jid, null, $resolved), 'lid' => static::isLid($jid) ? $jid : null];
        }

        $quoted = null;
        if (!empty($contextInfo['stanzaId'])) {
            $quotedContent = static::contentOf(is_array($contextInfo['quotedMessage'] ?? null) ? $contextInfo['quotedMessage'] : []);
            $participant = static::bareJid($contextInfo['participant'] ?? null);
            $quoted = [
                'messageId' => (string) $contextInfo['stanzaId'],
                'senderJid' => $participant ? static::phoneJid($participant, null, $resolved) : null,
                'senderLid' => static::isLid($participant) ? $participant : null,
                'type' => $quotedContent['type'],
                'text' => $quotedContent['text'],
            ];
        }

        $timestamp = $message['timestamp'] ?? ($message['rawFull']['messageTimestamp'] ?? null);
        if (is_array($timestamp)) {
            $timestamp = $timestamp['low'] ?? null;
        }

        return [
            'messageId' => $key['id'] ?? ($message['id']['id'] ?? null),
            'chatJid' => $chatJid,
            'isGroup' => $isGroup,
            'fromMe' => $fromMe,
            'senderJid' => $senderJid,
            'senderLid' => $senderLid,
            'senderName' => $message['pushName'] ?? null,
            'type' => $content['type'],
            'text' => $content['text'],
            'mentions' => $mentions,
            'quoted' => $quoted,
            'timestamp' => $timestamp ? (int) $timestamp : null,
        ];
    }

    /**
     * @param array $message isi pesan baileys (`message.raw`)
     *
     * @return array{type: null|string, text: string, node: null|array}
     */
    protected static function contentOf(array $message) {
        for ($i = 0; $i < 4; $i++) {
            $unwrapped = false;
            foreach (static::WRAPPERS as $wrapper) {
                if (isset($message[$wrapper]['message']) && is_array($message[$wrapper]['message'])) {
                    $message = $message[$wrapper]['message'];
                    $unwrapped = true;

                    break;
                }
            }
            if (!$unwrapped) {
                break;
            }
        }
        if (isset($message['conversation'])) {
            return ['type' => 'chat', 'text' => (string) $message['conversation'], 'node' => null];
        }
        if (isset($message['extendedTextMessage']) && is_array($message['extendedTextMessage'])) {
            return ['type' => 'chat', 'text' => (string) ($message['extendedTextMessage']['text'] ?? ''), 'node' => $message['extendedTextMessage']];
        }
        if (isset($message['audioMessage']) && is_array($message['audioMessage'])) {
            return ['type' => empty($message['audioMessage']['ptt']) ? 'audio' : 'ptt', 'text' => '', 'node' => $message['audioMessage']];
        }
        foreach (static::MEDIA_TYPES as $name => $type) {
            if (isset($message[$name]) && is_array($message[$name])) {
                $node = $message[$name];

                return ['type' => $type, 'text' => (string) ($node['caption'] ?? ($node['text'] ?? '')), 'node' => $node];
            }
        }

        return ['type' => null, 'text' => '', 'node' => null];
    }

    /**
     * @param null|string $jid
     * @param null|string $alt
     * @param array       $resolved lid => jid nomor
     *
     * @return null|string
     */
    protected static function phoneJid($jid, $alt, array $resolved) {
        $jid = static::bareJid($jid);
        if (!static::isLid($jid)) {
            return $jid;
        }
        if ($alt) {
            return static::bareJid($alt);
        }

        return $resolved[$jid] ?? $jid;
    }

    /**
     * @param null|string $jid
     *
     * @return bool
     */
    protected static function isLid($jid) {
        return is_string($jid) && substr($jid, -4) === '@lid';
    }
}
