<?php

class CBroadcast_SSE {
    /**
     * @return CBroadcast_SSE_ServerSentEventStream
     */
    /**
     * Whether the /cresenity/sse endpoint is enabled for the current app.
     *
     * @return bool
     */
    public static function isEnabled() {
        $enabled = CF::config('broadcast.sse.enabled');
        if ($enabled === null) {
            return CF::config('broadcast.default') === 'sse';
        }

        return (bool) $enabled;
    }

    public static function createServerSentEventStream() {
        $eventSubscriber = new CBroadcast_SSE_Subscriber_RedisSubscriber();
        $store = new CBroadcast_SSE_Storage_PresenceChannelUsersRedisRepository();
        $eventHistory = new CBroadcast_SSE_Storage_BroadcastEventHistoryCached();
        $sseStream = new CBroadcast_SSE_ServerSentEventStream($eventSubscriber, $store, $eventHistory);

        return $sseStream;
    }
}
